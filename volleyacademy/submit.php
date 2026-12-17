<?php
/**
 * Richiesta informazioni convenzione Volley Academy Bastia - ACTON
 *
 * Riusa PHPMailer, lib/sheet.php e smtp-config.php: nel bundle di deploy
 * sono copiati accanto a questo file (vedi .github/workflows/deploy.yml).
 */

$destinatario = "comunicazioni@forini.com";

function redirect_con_esito($esito) {
    header("Location: /?sent=" . $esito . "#richiesta");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_con_esito('0');
}

// Honeypot anti-spam: se compilato è un bot
if (!empty($_POST['website'])) {
    redirect_con_esito('1');
}

function campo_testo($chiave) {
    return (isset($_POST[$chiave]) && is_string($_POST[$chiave])) ? trim($_POST[$chiave]) : '';
}

$nome     = campo_testo('nome');
$cognome  = campo_testo('cognome');
$email    = campo_testo('email');
$telefono = campo_testo('telefono');
$privacy  = !empty($_POST['privacy']);

if ($nome === '' || $cognome === '' || $email === '' || $telefono === '' || !$privacy) {
    redirect_con_esito('0');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_con_esito('0');
}

$nome     = str_replace(array("\r", "\n"), '', $nome);
$cognome  = str_replace(array("\r", "\n"), '', $cognome);
$email    = str_replace(array("\r", "\n"), '', $email);
$telefono = str_replace(array("\r", "\n"), '', $telefono);

$root = is_dir(__DIR__ . '/../lib/PHPMailer') ? __DIR__ . '/..' : __DIR__;
$files = array(
    $root . '/lib/PHPMailer/src/Exception.php',
    $root . '/lib/PHPMailer/src/PHPMailer.php',
    $root . '/lib/PHPMailer/src/SMTP.php',
    $root . '/smtp-config.php',
);
foreach ($files as $f) {
    if (!file_exists($f)) {
        redirect_con_esito('0');
    }
}

require $files[0];
require $files[1];
require $files[2];

$smtp = require $files[3];

$sheet = $root . '/lib/sheet.php';
if (file_exists($sheet)) {
    require $sheet;
}

$corpo  = "Nuova richiesta di informazioni dalla landing convenzione Volley Academy Bastia (volleyacademy.actonpoint.it)\n\n";
$corpo .= "Nome: " . $nome . " " . $cognome . "\n";
$corpo .= "Email: " . $email . "\n";
$corpo .= "Telefono: " . $telefono . "\n\n";
$corpo .= "Consenso privacy e ricontatto: si\n";
$corpo .= "Data richiesta: " . date('d/m/Y H:i') . "\n";

$inviata = false;
$mail = new PHPMailer\PHPMailer\PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = $smtp['host'];
    $mail->Port       = $smtp['port'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp['username'];
    $mail->Password   = $smtp['password'];
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom($smtp['username'], 'ACTON');
    $mail->addAddress($destinatario);
    $mail->addReplyTo($email, $nome . ' ' . $cognome);

    $mail->Subject = "Richiesta info convenzione Volley Academy Bastia - " . $nome . " " . $cognome;
    $mail->Body    = $corpo;

    $mail->send();
    $inviata = true;
} catch (PHPMailer\PHPMailer\Exception $e) {
    $inviata = false;
}

// Registra il contatto nel foglio Google condiviso (se configurato)
if (function_exists('sheet_log')) {
    sheet_log($smtp, array(
        'type'     => 'lead',
        'landing'  => 'volleyacademy',
        'nome'     => $nome,
        'cognome'  => $cognome,
        'email'    => $email,
        'telefono' => $telefono,
        'mail'     => $inviata ? 'si' : 'no',
    ));
}

redirect_con_esito($inviata ? '1' : '0');

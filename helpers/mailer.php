<?php
// helpers/mailer.php - sends email through SMTP (settings come from configs/config.local.php)
require_once ROOT . 'library/phpmailer/Exception.php';
require_once ROOT . 'library/phpmailer/PHPMailer.php';
require_once ROOT . 'library/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

// Returns true when the mail was handed to the SMTP server. Never throws.
function send_mail($to, $subject, $html, $text = '')
{
    $cfg = $GLOBALS['configs']['mail'] ?? [];
    if (empty($cfg['username']) || empty($cfg['password'])) {
        error_log('Mail is not configured (see config.local.example.php)');
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $cfg['host'] ?? 'smtp.gmail.com';
        $mail->Port       = (int) ($cfg['port'] ?? 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($cfg['from_email'] ?? $cfg['username'], $cfg['from_name'] ?? 'CareerConnect');
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text !== '' ? $text : strip_tags($html);
        $mail->send();
        return true;
    } catch (Throwable $e) {
        error_log('Mail failed: ' . $e->getMessage());
        return false;
    }
}
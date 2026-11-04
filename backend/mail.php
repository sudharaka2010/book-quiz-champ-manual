<?php

// Local development only: Mailpit captures messages and does not deliver them.
function sendVerificationMail(string $email, string $code): bool
{
    try {
        require_once __DIR__ . '/../vendor/autoload.php';
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = '127.0.0.1';
        $mail->Port = 1025;
        $mail->SMTPAuth = false;
        $mail->SMTPSecure = '';
        $mail->SMTPAutoTLS = false;
        $mail->Timeout = 5;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom('no-reply@bookquiz.test', 'Book Quiz Champ');
        $mail->addAddress($email);
        $mail->Subject = 'Verify your Book Quiz Champ email';
        $mail->Body = "Your verification code is: $code\n\nIt expires in five minutes. Use only the most recent code.";
        return $mail->send();
    } catch (Throwable $e) {
        // Do not log SMTP payloads, codes or recipient addresses.
        error_log('Book Quiz Champ: verification email delivery failed. Check local Mailpit and Composer setup.');
        return false;
    }
}

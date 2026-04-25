<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// FIXED: manual include (since no Composer autoload)
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';

function sendOtpEmail($toEmail, $toName, $otpCode)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = 'paulgabrielzambo19@gmail.com';
        $mail->Password = 'xnch ncct gbhi lzwe';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('paulgabrielzambo19@gmail.com', 'Smart Workforce System');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Code - Smart Workforce';
        $mail->Body = "
            <div style='font-family:Segoe UI,Arial,sans-serif; padding:20px; color:#111827;'>
                <h2>Smart Workforce OTP Verification</h2>
                <p>Hello <strong>{$toName}</strong>,</p>
                <p>Your OTP code is:</p>
                <div style='font-size:28px; font-weight:700; letter-spacing:4px; padding:12px 16px; background:#eff6ff; border:1px solid #bfdbfe; display:inline-block; border-radius:10px;'>
                    {$otpCode}
                </div>
                <p style='margin-top:16px;'>This OTP will expire in <strong>5 minutes</strong>.</p>
            </div>
        ";

        return $mail->send();
    } catch (Exception $e) {
        return false;
    }
}
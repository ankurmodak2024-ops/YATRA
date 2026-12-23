<?php
/**
 * PHPMailer Gmail SMTP configuration and Login OTP sender.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/env.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
}
if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', (int) (getenv('SMTP_PORT') ?: 587));
}
if (!defined('SMTP_USERNAME')) {
    define('SMTP_USERNAME', getenv('SMTP_USERNAME') ?: '');
}
if (!defined('SMTP_PASSWORD')) {
    define('SMTP_PASSWORD', getenv('SMTP_PASSWORD') ?: '');
}
if (!defined('SMTP_FROM_NAME')) {
    define('SMTP_FROM_NAME', 'YATRA');
}

/**
 * Send a 6-digit login OTP email via Gmail SMTP.
 */
function yatra_send_login_otp(string $toEmail, string $toName, string $otp): array
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 15;

        $mail->setFrom(SMTP_USERNAME, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName !== '' ? $toName : $toEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Your YATRA Login OTP: ' . $otp;

        $safeName = htmlspecialchars($toName !== '' ? $toName : 'Traveler');
        $safeOtp = htmlspecialchars($otp);

        $mail->Body = '
            <div style="font-family: Arial, sans-serif; max-width: 520px; margin: 0 auto; padding: 24px; border: 1px solid #e6ebf3; border-radius: 12px; background: #ffffff;">
                <h2 style="margin: 0 0 12px; color: #101d38;">YATRA Sign-In Verification</h2>
                <p style="color: #475569; font-size: 14px; line-height: 1.6;">
                    Hi ' . $safeName . ',<br>
                    Use the one-time password (OTP) below to complete your sign in to YATRA:
                </p>
                <div style="margin: 20px 0; padding: 16px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; text-align: center;">
                    <span style="font-size: 28px; font-weight: 800; letter-spacing: 6px; color: #101d38;">' . $safeOtp . '</span>
                </div>
                <p style="color: #64748b; font-size: 12px; margin: 0;">
                    This OTP expires in 5 minutes. If you did not request this sign-in, you can ignore this email.
                </p>
            </div>
        ';
        $mail->AltBody = "Your YATRA Login OTP is: {$otp}. It expires in 5 minutes.";

        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (Exception $e) {
        return ['ok' => false, 'error' => 'Failed to send OTP email: ' . $mail->ErrorInfo];
    }
}

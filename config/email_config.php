<?php
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Your Gmail Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'qaiserth2005@gmail.com'); // ← Gmail address
define('SMTP_PASSWORD', 'ewplspafkwrpdiks'); // ← App Password
define('SMTP_FROM_EMAIL', 'qaiserth2005@gmail.com'); // ← SMTP_USERNAME
define('SMTP_FROM_NAME', 'LoanTracker');

// Send email function
function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->SMTPDebug = 0;
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $mail->ErrorInfo];
    }
}

// Generate 6-digit code
function generateVerificationCode() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Create beautiful email template
function createVerificationEmailTemplate($code, $email) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    </head>
    <body style='margin: 0; padding: 0; background: #f4f4f4; font-family: Arial, sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0' style='background: #f4f4f4; padding: 20px;'>
            <tr>
                <td align='center'>
                    <table width='600' cellpadding='0' cellspacing='0' style='background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                        
                        <!-- Header -->
                        <tr>
                            <td style='background: linear-gradient(135deg, #2E8B57 0%, #1a5c3a 100%); padding: 40px; text-align: center;'>
                                <h1 style='color: white; margin: 0; font-size: 32px;'>LoanTracker</h1>
                                <p style='color: #E8F5E9; margin: 10px 0 0 0; font-size: 16px;'>Email Verification</p>
                            </td>
                        </tr>
                        
                        <!-- Content -->
                        <tr>
                            <td style='padding: 40px;'>
                                <h2 style='color: #2E8B57; margin: 0 0 20px 0;'>Welcome to LoanTracker!</h2>
                                <p style='color: #333; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;'>
                                    Thank you for registering with LoanTracker. To complete your registration, please verify your email address.
                                </p>
                                
                                <p style='color: #333; font-size: 16px; margin: 0 0 10px 0;'>
                                    Your verification code is:
                                </p>
                                
                                <!-- Code Box -->
                                <table width='100%' cellpadding='0' cellspacing='0'>
                                    <tr>
                                        <td align='center' style='padding: 20px;'>
                                            <div style='background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%); padding: 30px; border-radius: 10px; border: 2px dashed #2E8B57;'>
                                                <p style='margin: 0 0 10px 0; color: #666; font-size: 14px;'>VERIFICATION CODE</p>
                                                <h1 style='margin: 0; color: #2E8B57; font-size: 48px; letter-spacing: 10px; font-family: monospace;'>{$code}</h1>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p style='color: #666; font-size: 14px; line-height: 1.6; margin: 20px 0 0 0;'>
                                    ⏰ This code will expire in <strong>15 minutes</strong>.<br>
                                    📧 This code was sent to: <strong>{$email}</strong>
                                </p>
                                
                                <div style='background: #FFF9E6; border-left: 4px solid #FFC107; padding: 15px; margin: 20px 0; border-radius: 4px;'>
                                    <p style='margin: 0; color: #856404; font-size: 14px;'>
                                        ⚠️ <strong>Security Notice:</strong> If you didn't request this code, please ignore this email.
                                    </p>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Footer -->
                        <tr>
                            <td style='background: #f8f9fa; padding: 30px; text-align: center; border-top: 1px solid #e0e0e0;'>
                                <p style='margin: 0 0 10px 0; color: #999; font-size: 12px;'>
                                    This is an automated message from LoanTracker System
                                </p>
                                <p style='margin: 0; color: #999; font-size: 12px;'>
                                    &copy; 2024 LoanTracker. All rights reserved.
                                </p>
                            </td>
                        </tr>
                        
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>
    ";
}
?>
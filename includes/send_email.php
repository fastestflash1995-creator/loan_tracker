<?php
// Manual PHPMailer includes (adjust path if needed)
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load email configuration
require_once __DIR__ . '/../config/email_config.php';

/**
 * Send email using PHPMailer
 * 
 * @param string $to_email Recipient email address
 * @param string $to_name Recipient name
 * @param string $subject Email subject
 * @param string $message Email body (HTML)
 * @return array ['success' => bool, 'message' => string]
 */
function sendEmail($to_email, $to_name, $subject, $message) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        
        // For local testing - disable SSL verification
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = getEmailTemplate($message, $subject);
        $mail->AltBody = strip_tags($message);
        
        $mail->send();
        return [
            'success' => true, 
            'message' => 'Email sent successfully to ' . $to_email
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false, 
            'message' => 'Email failed: ' . $mail->ErrorInfo
        ];
    }
}

/**
 * Get HTML email template
 */
function getEmailTemplate($content, $title = 'LoanShark Notification') {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { 
                font-family: Arial, sans-serif; 
                line-height: 1.6; 
                color: #333; 
                margin: 0;
                padding: 0;
            }
            .container { 
                max-width: 600px; 
                margin: 0 auto; 
                padding: 20px; 
            }
            .header { 
                background: #667eea; 
                color: white; 
                padding: 30px; 
                text-align: center; 
                border-radius: 8px 8px 0 0; 
            }
            .header h1 { 
                margin: 0; 
                font-size: 28px; 
            }
            .content { 
                background: white; 
                padding: 30px; 
                border: 1px solid #ddd; 
                border-top: none; 
            }
            .footer { 
                background: #f8f9fa; 
                padding: 20px; 
                text-align: center; 
                font-size: 12px; 
                color: #666; 
                border-radius: 0 0 8px 8px; 
            }
            .button { 
                display: inline-block; 
                padding: 12px 30px; 
                background: #667eea; 
                color: white; 
                text-decoration: none; 
                border-radius: 5px; 
                margin: 20px 0; 
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🦈 LoanShark</h1>
                <p style="margin: 5px 0;">Loan Management System</p>
            </div>
            <div class="content">
                ' . $content . '
            </div>
            <div class="footer">
                <p><strong>LoanShark System</strong></p>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; ' . date('Y') . ' LoanShark. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ';
}

/**
 * Pre-made email templates
 */
function getEmailTemplates($type, $data = []) {
    switch($type) {
        case 'loan_approved':
            return [
                'subject' => 'Loan Application Approved! ',
                'message' => '
                    <h2>Congratulations!</h2>
                    <p>Dear ' . htmlspecialchars($data['name']) . ',</p>
                    <p>We are pleased to inform you that your loan application has been <strong>approved</strong>!</p>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;">
                        <strong>Loan Details:</strong><br>
                        Loan ID: #' . $data['loan_id'] . '<br>
                        Type: ' . htmlspecialchars($data['loan_type']) . '<br>
                        Amount: ₱' . number_format($data['amount'], 2) . '<br>
                        Monthly Payment: ₱' . number_format($data['monthly_payment'], 2) . '<br>
                        First Payment Due: ' . date('F d, Y', strtotime($data['due_date'])) . '
                    </div>
                    <p>Thank you for choosing LoanShark!</p>
                '
            ];
            
        case 'payment_received':
            return [
                'subject' => 'Payment Received - Thank You! ',
                'message' => '
                    <h2>Payment Confirmed</h2>
                    <p>Dear ' . htmlspecialchars($data['name']) . ',</p>
                    <p>We have successfully received your payment.</p>
                    <div style="background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;">
                        <strong>Payment Details:</strong><br>
                        Amount Paid: ₱' . number_format($data['amount'], 2) . '<br>
                        Payment Date: ' . date('F d, Y h:i A') . '<br>
                        New Balance: ₱' . number_format($data['remaining_balance'], 2) . '
                    </div>
                    <p>Thank you for your timely payment!</p>
                '
            ];
            
        case 'custom':
            return [
                'subject' => $data['subject'] ?? 'Notification from LoanShark',
                'message' => '<p>' . nl2br(htmlspecialchars($data['message'])) . '</p>'
            ];
            
        default:
            return [
                'subject' => 'Notification from LoanShark',
                'message' => '<p>You have a new notification from LoanShark System.</p>'
            ];
    }
}
?>
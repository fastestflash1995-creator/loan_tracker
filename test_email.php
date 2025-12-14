<?php
include('config/email_config.php');

echo "<h2>Testing Email Configuration</h2>";

// Check if credentials are set
echo "<p><strong>SMTP Host:</strong> " . SMTP_HOST . "</p>";
echo "<p><strong>SMTP Port:</strong> " . SMTP_PORT . "</p>";
echo "<p><strong>SMTP Username:</strong> " . SMTP_USERNAME . "</p>";
echo "<p><strong>SMTP Password:</strong> " . (SMTP_PASSWORD ? str_repeat('*', 16) : 'NOT SET') . "</p>";

// Test email
$testEmail = 'qaiserth2005@gmail.com'; // Replace with your email

echo "<hr><h3>Sending test email...</h3>";

$result = sendEmail(
    $testEmail,
    'Test Email - LoanTracker',
    '<h1>Success!</h1><p>Your email system is working!</p>'
);

if ($result['success']) {
    echo "<p style='color: green; font-size: 20px;'>✅ Email sent successfully! Check your inbox.</p>";
} else {
    echo "<p style='color: red; font-size: 20px;'>❌ Error: " . $result['error'] . "</p>";
}
?>
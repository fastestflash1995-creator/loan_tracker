<?php
// Database configuration for InfinityFree hosting
// IMPORTANT: Keep this file secure and never share these credentials

$host = 'sql200.infinityfree.com';
$user = 'if0_40678004';
$pass = '94fc2zPn3lt';
$db = 'if0_40678004_loan_tracker_db';
$port = 3306;

// Disable error reporting for production
mysqli_report(MYSQLI_REPORT_OFF);

// Create database connection
$conn = new mysqli($host, $user, $pass, $db, $port);

// Check connection
if ($conn->connect_error) {
    // Log error securely (don't show details to users)
    error_log('Database connection failed: ' . $conn->connect_error);
    
    // Show generic error message
    die('Unable to connect to database. Please try again later or contact support.');
}

// Set charset for proper encoding
$conn->set_charset('utf8mb4');

// Optional: Set timezone if needed
// $conn->query("SET time_zone = '+08:00'"); // Philippine Time

?>
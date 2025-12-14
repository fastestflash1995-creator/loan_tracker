<?php
session_start();
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){ header('Location: ../auth/login.php'); exit; }

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
  // Get loan details
  $loan = $conn->query("SELECT user_id, loan_amount FROM loans WHERE id=$id")->fetch_assoc();
  
  // Update loan status
  $stmt = $conn->prepare("UPDATE loans SET status='Approved' WHERE id=?");
  $stmt->bind_param('i', $id); 
  $stmt->execute();
  
  // Create notification
  if ($loan) {
    $notif_msg = "Your loan application #$id for ₱" . number_format($loan['loan_amount'], 2) . " has been approved!";
    $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'approval')");
    $notif_stmt->bind_param('is', $loan['user_id'], $notif_msg);
    $notif_stmt->execute();
  }
}
header('Location: loans.php');
exit;
?>



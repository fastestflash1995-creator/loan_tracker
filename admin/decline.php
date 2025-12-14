<?php
session_start();
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){ header('Location: ../auth/login.php'); exit; }

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
  $stmt = $conn->prepare("UPDATE loans SET status='Declined' WHERE id=?");
  $stmt->bind_param('i', $id); $stmt->execute();
}
header('Location: loans.php');
exit;
?>

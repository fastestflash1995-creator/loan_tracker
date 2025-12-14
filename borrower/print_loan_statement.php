<?php
session_start(); 
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='borrower'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

$loan_id = intval($_GET['loan_id'] ?? 0);
$stmt = $conn->prepare("
  SELECT l.*, u.firstname, u.lastname, u.email
  FROM loans l
  JOIN users u ON l.user_id = u.id
  WHERE l.id = ? AND l.user_id = ?
");
$stmt->bind_param('ii', $loan_id, $_SESSION['user_id']);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if (!$loan) {
  die('Loan not found');
}

// Get payments
$payments = $conn->prepare("SELECT * FROM payments WHERE loan_id = ? ORDER BY paid_at ASC");
$payments->bind_param('i', $loan_id);
$payments->execute();
$payment_list = $payments->get_result();

$total_paid = 0;
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Loan Statement - #<?= $loan_id ?></title>
<style>
@media print {
  /* Hide non-printable elements */
  .no-print, .navbar, button, .btn, nav, .back-btn {
    display: none !important;
  }
  
  /* Page setup */
  @page {
    size: A4;
    margin: 1.5cm;
  }
  
  body {
    font-size: 11pt;
    line-height: 1.4;
    color: #000;
    background: white;
  }
  
  /* Prevent page breaks inside elements */
  .container, .card, .section, table, tr, .info-row {
    page-break-inside: avoid;
  }
  
  /* Table improvements */
  table {
    width: 100%;
    border-collapse: collapse;
    page-break-inside: auto;
  }
  
  tr {
    page-break-inside: avoid;
    page-break-after: auto;
  }
  
  thead {
    display: table-header-group; /* Repeat on each page */
  }
  
  tfoot {
    display: table-footer-group;
  }
  
  /* Ensure colors print */
  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  
  /* Headers and borders */
  .header, .statement-header {
    background-color: #667eea !important;
    color: white !important;
  }
  
  table th {
    background-color: #667eea !important;
    color: white !important;
  }
  
  /* Signatures */
  .signature-line {
    border-top: 2px solid #000 !important;
  }
}
</style>
</head>
<body>

<div class="no-print" style="text-align: right; margin-bottom: 20px;">
  <button onclick="window.print()" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin-right: 10px;">🖨️ Print Statement</button>
  <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">✖ Close</button>
</div>

<div class="container">
  <div class="statement-header">
    <h1>📄 LOAN STATEMENT</h1>
    <p style="font-size: 18px;">Loan #<?= str_pad($loan_id, 6, '0', STR_PAD_LEFT) ?> | <?= htmlspecialchars($loan['firstname'] . ' ' . $loan['lastname']) ?></p>
    <p style="font-size: 14px;">Generated: <?= date('F d, Y h:i A') ?></p>
  </div>

  <div class="info-grid">
    <div class="info-item">
      <div class="label">Loan Type</div>
      <div class="value"><?= htmlspecialchars($loan['loan_type']) ?> Loan</div>
    </div>
    <div class="info-item">
      <div class="label">Status</div>
      <div class="value" style="color: <?= $loan['status']==='Approved' ? '#28a745' : '#ffc107' ?>">
        <?= $loan['status'] ?>
      </div>
    </div>
    <div class="info-item">
      <div class="label">Application Date</div>
      <div class="value"><?= date('M d, Y', strtotime($loan['applied_at'])) ?></div>
    </div>
    <div class="info-item">
      <div class="label">Next Due Date</div>
      <div class="value"><?= date('M d, Y', strtotime($loan['due_date'])) ?></div>
    </div>
  </div>

  <div class="summary-box">
    <div class="summary-item">
      <div class="label">Principal Amount</div>
      <div class="value">₱<?= number_format($loan['loan_amount'], 2) ?></div>
    </div>
    <div class="summary-item">
      <div class="label">Total Payable</div>
      <div class="value">₱<?= number_format($loan['total_payable'], 2) ?></div>
    </div>
    <div class="summary-item green">
      <div class="label">Amount Paid</div>
      <div class="value">₱<?= number_format($loan['total_payable'] - $loan['remaining_balance'], 2) ?></div>
    </div>
    <div class="summary-item red">
      <div class="label">Remaining Balance</div>
      <div class="value">₱<?= number_format($loan['remaining_balance'], 2) ?></div>
    </div>
  </div>

  <h3 style="color: #667eea; margin-top: 40px; margin-bottom: 15px;">Payment History</h3>
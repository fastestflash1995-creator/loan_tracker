<?php
session_start(); 
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

$loan_id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("
  SELECT l.*, u.firstname, u.lastname, u.email 
  FROM loans l 
  JOIN users u ON l.user_id = u.id 
  WHERE l.id = ?
");
$stmt->bind_param('i', $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if (!$loan) {
  die('Loan not found');
}

// Get payment history
$payments = $conn->prepare("SELECT * FROM payments WHERE loan_id = ? ORDER BY paid_at DESC");
$payments->bind_param('i', $loan_id);
$payments->execute();
$payment_history = $payments->get_result();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Loan Agreement - #<?= $loan_id ?></title>
  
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
  <button onclick="window.print()" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin-right: 10px;">🖨️ Print Document</button>
  <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">✖ Close</button>
</div>

<div class="container">
  <div class="header">
    <h1>LOANSHARK SYSTEM</h1>
    <p style="font-size: 18px; margin: 10px 0;">Loan Agreement & Payment Record</p>
    <p style="color: #333; font-weight: bold;">Document #<?= str_pad($loan_id, 6, '0', STR_PAD_LEFT) ?></p>
  </div>

  <div class="section">
    <div class="section-title">BORROWER INFORMATION</div>
    <div class="info-row">
      <div class="info-label">Full Name:</div>
      <div class="info-value"><?= htmlspecialchars($loan['firstname'] . ' ' . $loan['lastname']) ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Email Address:</div>
      <div class="info-value"><?= htmlspecialchars($loan['email']) ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Borrower ID:</div>
      <div class="info-value">#<?= $loan['user_id'] ?></div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">LOAN DETAILS</div>
    <div class="info-row">
      <div class="info-label">Loan ID:</div>
      <div class="info-value">#<?= $loan['id'] ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Loan Type:</div>
      <div class="info-value"><?= htmlspecialchars($loan['loan_type']) ?> Loan</div>
    </div>
    <div class="info-row">
      <div class="info-label">Principal Amount:</div>
      <div class="info-value">₱<?= number_format($loan['loan_amount'], 2) ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Interest Rate:</div>
      <div class="info-value"><?= $loan['interest_rate'] ?>% per annum</div>
    </div>
    <div class="info-row">
      <div class="info-label">Loan Term:</div>
      <div class="info-value"><?= $loan['tenor'] ?> months</div>
    </div>
    <div class="info-row">
      <div class="info-label">Total Payable:</div>
      <div class="info-value" style="font-weight: bold; font-size: 18px;">₱<?= number_format($loan['total_payable'], 2) ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Monthly Payment:</div>
      <div class="info-value" style="font-weight: bold; font-size: 18px;">₱<?= number_format($loan['monthly_payment'], 2) ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Due Date:</div>
      <div class="info-value"><?= date('F d, Y', strtotime($loan['due_date'])) ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Remaining Balance:</div>
      <div class="info-value" style="color: <?= $loan['remaining_balance'] > 0 ? '#dc3545' : '#28a745' ?>; font-weight: bold; font-size: 18px;">
        ₱<?= number_format($loan['remaining_balance'], 2) ?>
      </div>
    </div>
    <div class="info-row">
      <div class="info-label">Status:</div>
      <div class="info-value" style="font-weight: bold;"><?= $loan['status'] ?></div>
    </div>
    <div class="info-row">
      <div class="info-label">Application Date:</div>
      <div class="info-value"><?= date('F d, Y h:i A', strtotime($loan['applied_at'])) ?></div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">PAYMENT SCHEDULE & HISTORY</div>
    
    <?php if ($payment_history->num_rows > 0): ?>
      <table>
        <thead>
          <tr>
            <th>Payment #</th>
            <th>Date</th>
            <th>Amount Paid</th>
            <th>Payment Mode</th>
            <th>Month</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          $total_paid = 0;
          while($payment = $payment_history->fetch_assoc()): 
            $total_paid += $payment['amount'];
          ?>
          <tr>
            <td>#<?= $payment['id'] ?></td>
            <td><?= date('M d, Y', strtotime($payment['paid_at'])) ?></td>
            <td>₱<?= number_format($payment['amount'], 2) ?></td>
            <td><?= htmlspecialchars($payment['payment_mode']) ?></td>
            <td><?= htmlspecialchars($payment['payment_month']) ?></td>
          </tr>
          <?php endwhile; ?>
          <tr style="background: #f8f9fa; font-weight: bold;">
            <td colspan="2">TOTAL PAID:</td>
            <td>₱<?= number_format($total_paid, 2) ?></td>
            <td colspan="2"></td>
          </tr>
        </tbody>
      </table>
    <?php else: ?>
      <p style="text-align: center; color: #999; padding: 30px;">No payments recorded yet</p>
    <?php endif; ?>
  </div>

  <div class="section terms">
    <div class="section-title">TERMS & CONDITIONS</div>
    <ol>
      <li>The borrower agrees to pay the monthly installment of ₱<?= number_format($loan['monthly_payment'], 2) ?> on or before the due date each month.</li>
      <li>A penalty of 2% will be charged for late payments beyond the due date.</li>
      <li>Full payment must be completed within <?= $loan['tenor'] ?> months from the loan approval date.</li>
      <li>The borrower may opt for early payment without additional charges.</li>
      <li>Failure to pay for 3 consecutive months may result in legal action.</li>
    </ol>
  </div>

  <div class="signature-section">
    <div class="signature-box">
      <div class="signature-line">
        <?= htmlspecialchars($loan['firstname'] . ' ' . $loan['lastname']) ?><br>
        <span style="font-weight: normal; font-size: 12px;">Borrower Signature & Date</span>
      </div>
    </div>
    <div class="signature-box">
      <div class="signature-line">
        LoanShark Administrator<br>
        <span style="font-weight: normal; font-size: 12px;">Lender Signature & Date</span>
      </div>
    </div>
  </div>

  <div class="footer">
    <p>This document was generated on <?= date('F d, Y h:i A') ?></p>
    <p>LoanShark Loan Management System | For official use only</p>
  </div>
</div>

</body>
</html>
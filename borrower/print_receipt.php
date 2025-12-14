<?php
session_start();
include('../config/database.php');
include('../config/helpers.php'); // Add this line

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'borrower') { 
  header('Location: ../auth/login.php'); 
  exit; 
}

$payment_id = intval($_GET['id'] ?? 0);

// Get payment details using helper
$result = getPaymentDetails($conn, $payment_id);
$data = $result ? $result->fetch_assoc() : null;

if (!$data || $data['user_id'] != $_SESSION['user_id']) {
  die('Payment not found');
}


?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Payment Receipt #<?= $payment_id ?></title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: Arial, sans-serif;
      padding: 20px;
      background: #f5f5f5;
    }
    .receipt {
      max-width: 800px;
      margin: 0 auto;
      background: white;
      padding: 40px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    .header {
      text-align: center;
      border-bottom: 3px solid #2E8B57;
      padding-bottom: 20px;
      margin-bottom: 30px;
    }
    .logo {
      font-size: 32px;
      font-weight: bold;
      color: #2E8B57;
      margin-bottom: 5px;
    }
    .company-info {
      font-size: 12px;
      color: #666;
    }
    .receipt-title {
      font-size: 24px;
      font-weight: bold;
      text-align: center;
      margin: 20px 0;
      color: #333;
    }
    .receipt-number {
      text-align: center;
      font-size: 14px;
      color: #666;
      margin-bottom: 30px;
    }
    .info-section {
      display: flex;
      justify-content: space-between;
      margin-bottom: 30px;
    }
    .info-box {
      width: 48%;
    }
    .info-box h3 {
      font-size: 14px;
      color: #2E8B57;
      margin-bottom: 10px;
      border-bottom: 2px solid #E8F5E9;
      padding-bottom: 5px;
    }
    .info-row {
      display: flex;
      padding: 8px 0;
      border-bottom: 1px solid #f0f0f0;
    }
    .info-label {
      width: 140px;
      color: #666;
      font-size: 13px;
    }
    .info-value {
      flex: 1;
      font-weight: 500;
      font-size: 13px;
    }
    .payment-details {
      background: #E8F5E9;
      padding: 20px;
      border-radius: 8px;
      margin: 30px 0;
    }
    .payment-details h3 {
      font-size: 16px;
      color: #2E8B57;
      margin-bottom: 15px;
    }
    .amount-box {
      background: white;
      padding: 20px;
      border-radius: 5px;
      text-align: center;
      margin-top: 15px;
    }
    .amount-label {
      font-size: 14px;
      color: #666;
      margin-bottom: 5px;
    }
    .amount-value {
      font-size: 36px;
      font-weight: bold;
      color: #2E8B57;
    }
    .footer {
      margin-top: 40px;
      padding-top: 20px;
      border-top: 2px solid #E8F5E9;
      text-align: center;
    }
    .signature-box {
      display: flex;
      justify-content: space-around;
      margin-top: 40px;
    }
    .signature {
      text-align: center;
      width: 200px;
    }
    .signature-line {
      border-top: 2px solid #333;
      margin-top: 50px;
      margin-bottom: 5px;
    }
    .print-btn {
      background: #2E8B57;
      color: white;
      padding: 12px 30px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      margin: 20px 0;
    }
    .print-btn:hover {
      background: #27664B;
    }
    @media print {
      body { background: white; padding: 0; }
      .receipt { box-shadow: none; }
      .print-btn, .no-print { display: none; }
    }
    .watermark {
      text-align: center;
      font-size: 60px;
      color: rgba(76, 175, 80, 0.1);
      font-weight: bold;
      transform: rotate(-45deg);
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%) rotate(-45deg);
      z-index: 0;
      pointer-events: none;
    }
    .content {
      position: relative;
      z-index: 1;
    }
  </style>
</head>
<body>
  <div class="no-print" style="text-align: center; margin-bottom: 20px;">
    <button class="print-btn" onclick="window.print()">🖨️ Print Receipt</button>
    <button class="print-btn" onclick="window.close()" style="background: #666;">✕ Close</button>
  </div>

  <div class="receipt">
    <div class="watermark">PAID</div>
    
    <div class="content">
      <div class="header">
        <div class="logo">🏦 LoanTracker</div>
        <div class="company-info">
          Loan Management System<br>
          123 Finance Street, Business District<br>
          Phone: (123) 456-7890 | Email: info@loantracker.com
        </div>
      </div>

      <div class="receipt-title">PAYMENT RECEIPT</div>
      <div class="receipt-number">Receipt No: #<?= str_pad($payment_id, 8, '0', STR_PAD_LEFT) ?></div>

      <div class="info-section">
        <div class="info-box">
          <h3>Borrower Information</h3>
          <div class="info-row">
            <span class="info-label">Name:</span>
            <span class="info-value"><?= htmlspecialchars($data['firstname'].' '.$data['lastname']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Email:</span>
            <span class="info-value"><?= htmlspecialchars($data['email']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">User ID:</span>
            <span class="info-value">#<?= $data['user_id'] ?></span>
          </div>
        </div>

        <div class="info-box">
          <h3>Payment Information</h3>
          <div class="info-row">
            <span class="info-label">Payment Date:</span>
            <span class="info-value"><?= date('F d, Y', strtotime($data['payment_date'])) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Payment Time:</span>
            <span class="info-value"><?= date('h:i A', strtotime($data['payment_date'])) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Payment Mode:</span>
            <span class="info-value"><?= htmlspecialchars($data['payment_mode']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Payment Month:</span>
            <span class="info-value"><?= htmlspecialchars($data['payment_month']) ?></span>
          </div>
        </div>
      </div>

      <div class="info-section">
        <div class="info-box" style="width: 100%;">
          <h3>Loan Details</h3>
          <div class="info-row">
            <span class="info-label">Loan ID:</span>
            <span class="info-value">#<?= $data['loan_id'] ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Loan Type:</span>
            <span class="info-value"><?= htmlspecialchars($data['loan_type']) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Loan Amount:</span>
            <span class="info-value">₱<?= number_format($data['loan_amount'], 2) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Interest Rate:</span>
            <span class="info-value"><?= $data['interest_rate'] ?>%</span>
          </div>
          <div class="info-row">
            <span class="info-label">Monthly Payment:</span>
            <span class="info-value">₱<?= number_format($data['monthly_payment'], 2) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Remaining Balance:</span>
            <span class="info-value">₱<?= number_format($data['remaining_balance'], 2) ?></span>
          </div>
        </div>
      </div>

      <div class="payment-details">
        <h3>Payment Summary</h3>
        <div class="info-row">
          <span class="info-label">Payment Amount:</span>
          <span class="info-value">₱<?= number_format($data['payment_amount'], 2) ?></span>
        </div>
        <div class="info-row">
          <span class="info-label">Processing Fee:</span>
          <span class="info-value">₱0.00</span>
        </div>
        <div class="info-row" style="border-top: 2px solid #2E8B57; padding-top: 15px; margin-top: 10px;">
          <span class="info-label" style="font-size: 16px; font-weight: bold;">Total Paid:</span>
          <span class="info-value" style="font-size: 16px; font-weight: bold; color: #2E8B57;">₱<?= number_format($data['payment_amount'], 2) ?></span>
        </div>

        <div class="amount-box">
          <div class="amount-label">Amount Paid</div>
          <div class="amount-value">₱<?= number_format($data['payment_amount'], 2) ?></div>
        </div>
      </div>

      <div class="footer">
        <p style="font-size: 12px; color: #666; margin-bottom: 10px;">
          This is a computer-generated receipt and does not require a signature.
        </p>
        <p style="font-size: 11px; color: #999;">
          Thank you for your payment! For inquiries, please contact our support team.
        </p>
        
        <div style="margin-top: 30px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
          <p style="font-size: 11px; color: #666; margin: 5px 0;">
            <strong>Important:</strong> Please keep this receipt for your records.
          </p>
          <p style="font-size: 11px; color: #666; margin: 5px 0;">
            Generated on: <?= date('F d, Y h:i A') ?>
          </p>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
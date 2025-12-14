<?php
session_start(); 
include('../config/database.php');
include('../config/helpers.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
  header('Location: ../auth/login.php'); 
  exit; 
}

// Get statistics using helper function
$stats = getAdminStatistics($conn);
$pending = $conn->query("SELECT COUNT(*) as cnt FROM loans WHERE status='Pending'")->fetch_assoc()['cnt'];
$approved = $conn->query("SELECT COUNT(*) as cnt FROM loans WHERE status='Approved'")->fetch_assoc()['cnt'];
$declined = $conn->query("SELECT COUNT(*) as cnt FROM loans WHERE status='Declined'")->fetch_assoc()['cnt'];


// Get loan type breakdown
$type_breakdown = $conn->query("
  SELECT 
    lt.type_name,
    COUNT(l.id) as count,
    SUM(l.loan_amount) as total_amount,
    SUM(l.loan_amount + (l.loan_amount * (lt.interest_rate/100) * (l.tenor/12))) as total_payable
  FROM loans l
  JOIN loan_types lt ON l.loan_type_id = lt.id
  GROUP BY lt.type_name
  ORDER BY count DESC
");

// Handle Excel Export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
  header('Content-Type: application/vnd.ms-excel');
  header('Content-Disposition: attachment; filename="LoanTracker_KPI_Report_' . date('Y-m-d') . '.xls"');
  
  echo "<html>";
  echo "<head><meta charset='utf-8'></head>";
  echo "<body>";
  echo "<h2>LoanTracker - KPI Report</h2>";
  echo "<p>Generated: " . date('F d, Y h:i A') . "</p>";
  echo "<br>";
  
  echo "<h3>Summary Statistics</h3>";
  echo "<table border='1' cellpadding='5'>";
  echo "<tr><th>Metric</th><th>Value</th></tr>";
  echo "<tr><td>Total Loans</td><td>" . ($stats['total_loans'] ?? 0) . "</td></tr>";
  echo "<tr><td>Total Borrowers</td><td>" . ($stats['total_borrowers'] ?? 0) . "</td></tr>";
  echo "<tr><td>Pending Loans</td><td>" . $pending . "</td></tr>";
  echo "<tr><td>Approved Loans</td><td>" . $approved . "</td></tr>";
  echo "<tr><td>Declined Loans</td><td>" . $declined . "</td></tr>";
  echo "<tr><td>Total Payable</td><td>₱" . number_format($stats['total_payable'] ?? 0, 2) . "</td></tr>";
  echo "<tr><td>Total Collected</td><td>₱" . number_format($stats['total_collected'] ?? 0, 2) . "</td></tr>";
  echo "<tr><td>Total Outstanding</td><td>₱" . number_format($stats['total_outstanding'] ?? 0, 2) . "</td></tr>";
  $collection_rate = $stats['total_payable'] > 0 ? round(($stats['total_collected'] / $stats['total_payable']) * 100, 2) : 0;
  echo "<tr><td>Collection Rate</td><td>" . $collection_rate . "%</td></tr>";
  echo "</table>";
  
  echo "<br><br>";
  echo "<h3>Loan Type Breakdown</h3>";
  echo "<table border='1' cellpadding='5'>";
  echo "<tr><th>Loan Type</th><th>Count</th><th>Total Amount</th><th>Total Payable</th></tr>";
  $type_breakdown->data_seek(0);
  while($row = $type_breakdown->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['type_name'] . "</td>";
    echo "<td>" . $row['count'] . "</td>";
    echo "<td>₱" . number_format($row['total_amount'], 2) . "</td>";
    echo "<td>₱" . number_format($row['total_payable'], 2) . "</td>";
    echo "</tr>";
  }
  echo "</table>";
  
  echo "</body></html>";
  exit;
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0">Admin Dashboard</h4>
  <div class="d-flex gap-2">
    <button class="btn btn-success" onclick="exportExcel()">📊 Export to Excel</button>
    <button class="btn btn-outline-ocean" onclick="window.print()">🖨️ Print Report</button>
  </div>
</div>

<!-- Print Header (hidden on screen) -->
<div class="print-only" style="display: none;">
  <div style="text-align: center; margin-bottom: 40px; padding-bottom: 30px; border-bottom: 4px solid #2E8B57;">
    <div style="font-size: 48px; margin-bottom: 10px;">🏦</div>
    <h1 style="color: #2E8B57; margin: 0; font-size: 36px;">LoanTracker</h1>
    <h2 style="color: #666; margin: 10px 0; font-size: 20px;">Key Performance Indicators Report</h2>
    <p style="margin: 5px 0; color: #999; font-size: 14px;">
      Loan Management System<br>
      Generated on: <?= date('l, F d, Y') ?> at <?= date('h:i A') ?>
    </p>
  </div>
</div>

<div id="kpiContent">
  <!-- Simple KPI Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="card p-3 text-center">
        <h2 class="mb-1"><?= $stats['total_loans'] ?? 0 ?></h2>
        <small class="text-muted">Total Loans</small>
      </div>
    </div>
    
    <div class="col-md-3">
      <div class="card p-3 text-center">
        <h2 class="mb-1 text-warning"><?= $pending ?></h2>
        <small class="text-muted">Pending</small>
      </div>
    </div>
    
    <div class="col-md-3">
      <div class="card p-3 text-center">
        <h2 class="mb-1 text-danger">₱<?= number_format($stats['total_outstanding'] ?? 0, 0) ?></h2>
        <small class="text-muted">Outstanding</small>
      </div>
    </div>
    
    <div class="col-md-3">
      <div class="card p-3 text-center">
        <h2 class="mb-1 text-success">₱<?= number_format($stats['total_collected'] ?? 0, 0) ?></h2>
        <small class="text-muted">Collected</small>
      </div>
    </div>
  </div>

  <!-- Detailed Statistics Table -->
  <div class="card p-4 mb-4">
    <h5 class="mb-4" style="color: #2E8B57; border-bottom: 2px solid #E8F5E9; padding-bottom: 10px;">
      📊 Summary Statistics
    </h5>
    <table class="table table-bordered" style="border: 2px solid #E8F5E9;">
      <thead style="background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);">
        <tr>
          <th style="width: 50%; padding: 15px;">Metric</th>
          <th style="width: 50%; padding: 15px;">Value</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="padding: 12px;"><strong>Total Loans</strong></td>
          <td style="padding: 12px; font-weight: 600;"><?= $stats['total_loans'] ?? 0 ?></td>
        </tr>
        <tr style="background: #fafafa;">
          <td style="padding: 12px;"><strong>Total Borrowers</strong></td>
          <td style="padding: 12px; font-weight: 600;"><?= $stats['total_borrowers'] ?? 0 ?></td>
        </tr>
        <tr>
          <td style="padding: 12px;"><strong>Pending Loans</strong></td>
          <td style="padding: 12px; font-weight: 600; color: #FFC107;"><?= $pending ?></td>
        </tr>
        <tr style="background: #fafafa;">
          <td style="padding: 12px;"><strong>Approved Loans</strong></td>
          <td style="padding: 12px; font-weight: 600; color: #4CAF50;"><?= $approved ?></td>
        </tr>
        <tr>
          <td style="padding: 12px;"><strong>Declined Loans</strong></td>
          <td style="padding: 12px; font-weight: 600; color: #F44336;"><?= $declined ?></td>
        </tr>
        <tr style="background: #FFF9E6;">
          <td style="padding: 12px;"><strong>Total Payable Amount</strong></td>
          <td style="padding: 12px; font-weight: 600; font-size: 18px;">₱<?= number_format($stats['total_payable'] ?? 0, 2) ?></td>
        </tr>
        <tr style="background: #E8F5E9;">
          <td style="padding: 12px;"><strong>Total Collected</strong></td>
          <td style="padding: 12px; font-weight: 600; color: #4CAF50; font-size: 18px;">₱<?= number_format($stats['total_collected'] ?? 0, 2) ?></td>
        </tr>
        <tr style="background: #FFEBEE;">
          <td style="padding: 12px;"><strong>Total Outstanding</strong></td>
          <td style="padding: 12px; font-weight: 600; color: #F44336; font-size: 18px;">₱<?= number_format($stats['total_outstanding'] ?? 0, 2) ?></td>
        </tr>
        <tr style="background: #E3F2FD; border-top: 3px solid #2E8B57;">
          <td style="padding: 15px;"><strong style="font-size: 16px;">Collection Rate</strong></td>
          <td style="padding: 15px; font-weight: 700; font-size: 20px; color: #2E8B57;">
            <?php 
            $collection_rate = $stats['total_payable'] > 0 ? 
              round(($stats['total_collected'] / $stats['total_payable']) * 100, 2) : 0;
            echo $collection_rate;
            ?>%
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Loan Type Breakdown -->
  <div class="card p-4 mb-4">
    <h5 class="mb-4" style="color: #2E8B57; border-bottom: 2px solid #E8F5E9; padding-bottom: 10px;">
      📋 Loan Type Breakdown
    </h5>
    <table class="table table-bordered" style="border: 2px solid #E8F5E9;">
      <thead style="background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);">
        <tr>
          <th style="padding: 15px;">Loan Type</th>
          <th style="padding: 15px; text-align: center;">Count</th>
          <th style="padding: 15px; text-align: right;">Total Amount</th>
          <th style="padding: 15px; text-align: right;">Total Payable</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        $type_breakdown->data_seek(0);
        $alt = false;
        while($row = $type_breakdown->fetch_assoc()): 
        ?>
        <tr style="<?= $alt ? 'background: #fafafa;' : '' ?>">
          <td style="padding: 12px;"><strong><?= htmlspecialchars($row['type_name']) ?></strong></td>
          <td style="padding: 12px; text-align: center; font-weight: 600;"><?= $row['count'] ?></td>
          <td style="padding: 12px; text-align: right; font-weight: 600;">₱<?= number_format($row['total_amount'], 2) ?></td>
          <td style="padding: 12px; text-align: right; font-weight: 600;">₱<?= number_format($row['total_payable'], 2) ?></td>
        </tr>
        <?php 
        $alt = !$alt;
        endwhile; 
        ?>
      </tbody>
    </table>
  </div>

  <!-- Print Footer -->
  <div class="print-only" style="display: none;">
    <div style="margin-top: 60px; padding-top: 30px; border-top: 2px solid #E8F5E9; text-align: center;">
      <p style="color: #666; font-size: 12px; margin: 5px 0;">
        This report is computer-generated and confidential.
      </p>
      <p style="color: #999; font-size: 11px; margin: 5px 0;">
        LoanTracker Loan Management System | www.loantracker.com | support@loantracker.com
      </p>
      <p style="color: #999; font-size: 11px; margin: 5px 0;">
        © <?= date('Y') ?> LoanTracker. All rights reserved.
      </p>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div class="card p-4 no-print">
  <div class="d-flex gap-2">
    <a class="btn btn-ocean" href="loans.php">Manage Loans</a>
    <a class="btn btn-outline-ocean" href="payments.php">View Payments</a>
    <a class="btn btn-outline-ocean" href="loan_types.php">Loan Types</a>
  </div>
</div>

<script>
function exportExcel() {
  window.location.href = '?export=excel';
}
</script>

<style>
@media print {
  /* Hide screen-only elements */
  .no-print, nav, .btn, button, .back-btn, .d-flex.gap-2 {
    display: none !important;
  }
  
  /* Show print-only elements */
  .print-only {
    display: block !important;
  }
  
  /* Page setup */
  @page {
    size: A4;
    margin: 20mm;
  }
  
  body {
    background: white !important;
    padding: 0;
    margin: 0;
  }
  
  .container {
    max-width: 100% !important;
    padding: 0 !important;
  }
  
  /* Card styles for print */
  .card {
    box-shadow: none !important;
    border: 2px solid #E8F5E9 !important;
    page-break-inside: avoid;
    margin-bottom: 30px;
  }
  
  /* Typography */
  h2, h5 {
    color: #2E8B57 !important;
  }
  
  /* Table styles */
  table {
    page-break-inside: avoid;
    width: 100%;
  }
  
  th {
    background: #E8F5E9 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  
  /* KPI Cards */
  .row {
    display: flex !important;
    flex-wrap: wrap !important;
  }
  
  .col-md-3 {
    width: 25% !important;
    padding: 0 5px !important;
  }
  
  .text-warning { color: #FFC107 !important; -webkit-print-color-adjust: exact; }
  .text-danger { color: #F44336 !important; -webkit-print-color-adjust: exact; }
  .text-success { color: #4CAF50 !important; -webkit-print-color-adjust: exact; }
  
  /* Preserve background colors */
  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}

/* Screen styles */
@media screen {
  .print-only {
    display: none !important;
  }
}
</style>

<?php include('../includes/footer.php'); ?>
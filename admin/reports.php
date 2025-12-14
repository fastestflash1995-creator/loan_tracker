<?php
session_start(); 
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $report_type = $_GET['report_type'] ?? 'summary';
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-t');
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="LoanShark_Report_' . $report_type . '_' . date('Ymd') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Add report header
    fputcsv($output, ['LoanShark Loan Management System']);
    fputcsv($output, ['Report Type: ' . ucfirst($report_type)]);
    fputcsv($output, ['Date Range: ' . date('M d, Y', strtotime($start_date)) . ' to ' . date('M d, Y', strtotime($end_date))]);
    fputcsv($output, ['Generated: ' . date('F d, Y h:i A')]);
    fputcsv($output, []); // Empty row
    
    if ($report_type === 'summary') {
        $data = $conn->query("
            SELECT 
                COUNT(*) AS total_loans,
                COUNT(CASE WHEN status='Approved' THEN 1 END) AS approved,
                COUNT(CASE WHEN status='Pending' THEN 1 END) AS pending,
                COUNT(CASE WHEN status='Declined' THEN 1 END) AS declined,
                COALESCE(SUM(loan_amount),0) AS total_amount,
                COALESCE(SUM(remaining_balance),0) AS remaining
            FROM loans
            WHERE applied_at BETWEEN '$start_date' AND '$end_date'
        ")->fetch_assoc();
        
        fputcsv($output, ['Metric', 'Value']);
        fputcsv($output, ['Total Loans', $data['total_loans']]);
        fputcsv($output, ['Approved Loans', $data['approved']]);
        fputcsv($output, ['Pending Loans', $data['pending']]);
        fputcsv($output, ['Declined Loans', $data['declined']]);
        fputcsv($output, ['Total Disbursed', '₱' . number_format($data['total_amount'], 2)]);
        fputcsv($output, ['Outstanding Balance', '₱' . number_format($data['remaining'], 2)]);
        
    } elseif ($report_type === 'loans') {
        fputcsv($output, ['Loan ID', 'Borrower Name', 'Email', 'Loan Type', 'Amount', 'Interest Rate', 'Term (months)', 'Monthly Payment', 'Remaining Balance', 'Status', 'Application Date']);
        
        $result = $conn->query("
            SELECT l.*, u.firstname, u.lastname, u.email
            FROM loans l
            JOIN users u ON l.user_id = u.id
            WHERE l.applied_at BETWEEN '$start_date' AND '$end_date'
            ORDER BY l.applied_at DESC
        ");
        
        while($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['firstname'] . ' ' . $row['lastname'],
                $row['email'],
                $row['loan_type'],
                '₱' . number_format($row['loan_amount'], 2),
                $row['interest_rate'] . '%',
                $row['tenor'],
                '₱' . number_format($row['monthly_payment'], 2),
                '₱' . number_format($row['remaining_balance'], 2),
                $row['status'],
                date('M d, Y', strtotime($row['applied_at']))
            ]);
        }
        
    } elseif ($report_type === 'payments') {
        fputcsv($output, ['Payment ID', 'Borrower Name', 'Loan Type', 'Amount', 'Payment Mode', 'Payment Month', 'Date Paid']);
        
        $result = $conn->query("
            SELECT p.*, l.loan_type, u.firstname, u.lastname
            FROM payments p
            JOIN loans l ON p.loan_id = l.id
            JOIN users u ON l.user_id = u.id
            WHERE p.paid_at BETWEEN '$start_date' AND '$end_date'
            ORDER BY p.paid_at DESC
        ");
        
        $total = 0;
        while($row = $result->fetch_assoc()) {
            $total += $row['amount'];
            fputcsv($output, [
                $row['id'],
                $row['firstname'] . ' ' . $row['lastname'],
                $row['loan_type'],
                '₱' . number_format($row['amount'], 2),
                $row['payment_mode'],
                $row['payment_month'],
                date('M d, Y h:i A', strtotime($row['paid_at']))
            ]);
        }
        
        fputcsv($output, []); // Empty row
        fputcsv($output, ['TOTAL COLLECTED', '', '', '₱' . number_format($total, 2)]);
        
    } elseif ($report_type === 'collection') {
        fputcsv($output, ['Date', 'Number of Payments', 'Total Collected']);
        
        $result = $conn->query("
            SELECT 
                DATE_FORMAT(paid_at, '%Y-%m-%d') AS date,
                COUNT(*) AS payment_count,
                COALESCE(SUM(amount),0) AS total_collected
            FROM payments
            WHERE paid_at BETWEEN '$start_date' AND '$end_date'
            GROUP BY DATE_FORMAT(paid_at, '%Y-%m-%d')
            ORDER BY date DESC
        ");
        
        $grand_total = 0;
        while($row = $result->fetch_assoc()) {
            $grand_total += $row['total_collected'];
            fputcsv($output, [
                date('M d, Y', strtotime($row['date'])),
                $row['payment_count'],
                '₱' . number_format($row['total_collected'], 2)
            ]);
        }
        
        fputcsv($output, []); // Empty row
        fputcsv($output, ['GRAND TOTAL', '', '₱' . number_format($grand_total, 2)]);
    }
    
    fclose($output);
    exit;
}

// Regular report viewing code...
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$report_type = $_GET['report_type'] ?? 'summary';

// [Rest of your existing reports.php code for displaying reports...]
// Just add the export button in the HTML section

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<style>
@media print {
  .no-print { display: none !important; }
  body { font-size: 12px; }
  table { font-size: 11px; page-break-inside: auto; }
  tr { page-break-inside: avoid; page-break-after: auto; }
  thead { display: table-header-group; }
  tfoot { display: table-footer-group; }
}
.report-header {
  text-align: center;
  margin-bottom: 30px;
  border-bottom: 3px solid #667eea;
  padding-bottom: 20px;
}
</style>

<div class="report-header">
  <h2>LoanShark System</h2>
  <p class="text-muted">Financial Reports & Analytics</p>
  <p><strong>Generated:</strong> <?= date('F d, Y h:i A') ?></p>
</div>

<div class="card p-3 no-print mb-3">
  <form method="GET" class="row g-3">
    <div class="col-md-3">
      <label>Report Type</label>
      <select name="report_type" class="form-select">
        <option value="summary" <?= $report_type==='summary'?'selected':'' ?>>Summary Report</option>
        <option value="loans" <?= $report_type==='loans'?'selected':'' ?>>Detailed Loans</option>
        <option value="payments" <?= $report_type==='payments'?'selected':'' ?>>Payment History</option>
        <option value="collection" <?= $report_type==='collection'?'selected':'' ?>>Daily Collections</option>
      </select>
    </div>
    <div class="col-md-3">
      <label>Start Date</label>
      <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
    </div>
    <div class="col-md-3">
      <label>End Date</label>
      <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
    </div>
    <div class="col-md-3">
      <label>&nbsp;</label>
      <button class="btn btn-ocean w-100">Generate</button>
    </div>
  </form>
</div>

<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4>📋 <?= ucfirst(str_replace('_', ' ', $report_type)) ?> Report</h4>
    <div>
      <button onclick="window.print()" class="btn btn-sm btn-ocean">🖨️ Print</button>
      <a href="?report_type=<?= $report_type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&export=csv" class="btn btn-sm btn-success">📥 Export CSV</a>
    </div>
  </div>
  
  <p>Period: <?= date('M d, Y', strtotime($start_date)) ?> to <?= date('M d, Y', strtotime($end_date)) ?></p>
  
  <!-- [Include your existing report display HTML here] -->
  
</div>

<div class="mt-3 no-print">
  <button class="back-btn" onclick="window.location.href='dashboard.php'">← Back</button>
</div>

<?php include('../includes/footer.php'); ?>

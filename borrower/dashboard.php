<?php
session_start();
include('../config/database.php');
include('../config/helpers.php'); // Add this line

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'borrower') {
  header('Location: ../auth/login.php'); 
  exit;
}

$uid = $_SESSION['user_id'];

// Use helper function
$stat = getBorrowerSummary($conn, $uid);
if (!$stat || $stat['total_loans'] === null) {
  $stat = ['total_loans' => 0, 'total_balance' => 0];
} else {
  $stat['cnt'] = $stat['total_loans'];
  $stat['total'] = $stat['total_balance'];
}


include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Welcome, <?= htmlspecialchars($_SESSION['firstname'] . ' ' . $_SESSION['lastname']) ?></h4>
  
  <div class="row mt-4">
    <div class="col-md-6 mb-3">
      <div class="card p-3" style="background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%); border-left: 4px solid var(--primary-green);">
        <small class="text-muted">Total Loans</small>
        <h3 class="mb-0 text-ocean"><?= $stat['cnt'] ?></h3>
      </div>
    </div>
    
    <div class="col-md-6 mb-3">
      <div class="card p-3" style="background: linear-gradient(135deg, #FFF9E6 0%, #FFF3CD 100%); border-left: 4px solid #FFC107;">
        <small class="text-muted">Total Balance</small>
        <h3 class="mb-0" style="color: #FF6F00;">₱<?= number_format($stat['total'], 2) ?></h3>
      </div>
    </div>
  </div>
  
  <div class="d-flex gap-2 mt-3">
    <a class="btn btn-ocean" href="apply_loan.php">Apply for Loan</a>
    <a class="btn btn-outline-ocean" href="my_loans.php">My Loans</a>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
<?php
session_start();
include('../config/database.php');
include('../config/helpers.php'); // Add this line

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='borrower'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

$loan_id = intval($_GET['loan_id'] ?? 0);

// Use helper function
$loan = getSingleLoanDetails($conn, $loan_id, $_SESSION['user_id']);

if (!$loan || $loan['status'] !== 'Approved') { 
  header('Location: my_loans.php'); 
  exit; 
}

// In the POST section after payment, update to:
if ($ins->execute()) {
  $next_due = date('Y-m-d', strtotime('+1 month', strtotime($loan['due_date'])));
  $upd = $conn->prepare("UPDATE loans SET due_date = ? WHERE id = ?");
  $upd->bind_param('si', $next_due, $loan_id);
  $upd->execute();

  // Recalculate balance using helper
  $loan = getSingleLoanDetails($conn, $loan_id, $_SESSION['user_id']);
  
  $msg = "Payment recorded successfully! ";
  if ($penalty > 0) {
    $msg .= "A late penalty of ₱" . number_format($penalty, 2) . " was applied. ";
  }
  $msg .= "New balance: ₱" . number_format($loan['remaining_balance'], 2);
}

// For payment history, replace with:
$pstmt = $conn->prepare("SELECT * FROM payments WHERE loan_id = ? ORDER BY paid_at DESC");
$pstmt->bind_param('i', $loan_id);
$pstmt->execute();
$pres = $pstmt->get_result();

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Pay Loan #<?= $loan_id ?> - <?= htmlspecialchars($loan['loan_type']) ?></h4>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
  <?php endif; ?>
  
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= $err ?></div>
  <?php endif; ?>

  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card p-3" style="background: #FFF9E6; border-left: 4px solid #FFC107;">
        <small class="text-muted">Remaining Balance</small>
        <h4 class="mb-0" style="color: #FF6F00;">₱<?= number_format($loan['remaining_balance'], 2) ?></h4>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3" style="background: #E8F5E9; border-left: 4px solid var(--primary-green);">
        <small class="text-muted">Monthly Payment</small>
        <h4 class="mb-0 text-ocean">₱<?= number_format($loan['monthly_payment'], 2) ?></h4>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3" style="background: #E3F2FD; border-left: 4px solid #2196F3;">
        <small class="text-muted">Due Date</small>
        <h4 class="mb-0" style="color: #1976D2;"><?= date('M d, Y', strtotime($loan['due_date'])) ?></h4>
      </div>
    </div>
  </div>

  <?php if ($loan['remaining_balance'] <= 0): ?>
    <div class="alert alert-success">
      <strong>✓ Loan Fully Paid!</strong> This loan has been completely paid off.
    </div>
  <?php else: ?>
    <form method="POST">
      <div class="mb-3">
        <label>Amount to Pay (PHP)</label>
        <input class="form-control form-control-lg" name="amount" type="number" step="0.01" min="0.01" required>
        <small class="text-muted">Enter any amount. Recommended: ₱<?= number_format($loan['monthly_payment'], 2) ?></small>
      </div>

      <div class="mb-3">
        <label>Mode of Payment</label>
        <select class="form-select" name="payment_mode" required>
          <option value="">Select Payment Method</option>
          <option>GCash</option>
          <option>Bank Transfer</option>
          <option>PayMaya</option>
          <option>Cash</option>
          <option>Credit Card</option>
        </select>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-ocean">Submit Payment</button>
        <button type="button" class="back-btn" onclick="window.location.href='my_loans.php'">← Go Back</button>
      </div>
    </form>
  <?php endif; ?>

<h5 class="mt-4 mb-3">Payment History</h5>
<div class="table-responsive">
  <table class="table table-hover">
    <thead>
      <tr>
        <th>#</th>
        <th>Amount</th>
        <th>Mode</th>
        <th>Month</th>
        <th>Date</th>
        <th>Receipt</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $pstmt = $conn->prepare("SELECT * FROM payments WHERE loan_id = ? ORDER BY paid_at DESC");
      $pstmt->bind_param('i', $loan_id);
      $pstmt->execute();
      $pres = $pstmt->get_result();
      
      if ($pres->num_rows === 0):
      ?>
        <tr>
          <td colspan="6" class="text-center text-muted">No payments yet</td>
        </tr>
      <?php else: ?>
        <?php while ($row = $pres->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><strong>₱<?= number_format($row['amount'], 2) ?></strong></td>
            <td><?= htmlspecialchars($row['payment_mode']) ?></td>
            <td><?= htmlspecialchars($row['payment_month']) ?></td>
            <td><?= date('M d, Y g:i A', strtotime($row['paid_at'])) ?></td>
            <td>
              <a href="print_receipt.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-outline-ocean">
                🖨️ Print Receipt
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include('../includes/footer.php'); ?>
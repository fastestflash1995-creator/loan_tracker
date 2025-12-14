<?php
session_start(); 
include('../config/database.php');
include('../config/helpers.php'); // Add this line

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

// Use helper function
$res = getPaymentDetails($conn);

// Rest of the code stays the same...

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Payment History</h4>
  
  <?php if ($res->num_rows === 0): ?>
    <div class="alert alert-info">
      No payments recorded yet.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Borrower</th>
            <th>Loan Type</th>
            <th>Loan ID</th>
            <th>Amount</th>
            <th>Mode</th>
            <th>Month</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php while($r = $res->fetch_assoc()): ?>
            <tr>
              <td><?= $r['id'] ?></td>
              <td><?= htmlspecialchars($r['firstname'].' '.$r['lastname']) ?></td>
              <td><?= htmlspecialchars($r['loan_type']) ?></td>
              <td><span class="badge bg-secondary">#<?= $r['loan_id'] ?></span></td>
              <td><strong>₱<?= number_format($r['amount'],2) ?></strong></td>
              <td><?= htmlspecialchars($r['payment_mode']) ?></td>
              <td><?= htmlspecialchars($r['payment_month']) ?></td>
              <td><?= date('M d, Y g:i A', strtotime($r['paid_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  
  <div class="mt-3">
    <button class="back-btn" onclick="window.location.href='dashboard.php'">← Go Back</button>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
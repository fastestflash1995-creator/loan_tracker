<?php
session_start();
include('../config/database.php');
include('../config/helpers.php'); // Add this line

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='borrower'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

$uid = $_SESSION['user_id'];

// Use helper function
$res = getLoanDetails($conn, null, $uid);


include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>My Loans</h4>
  
  <?php if ($res->num_rows === 0): ?>
    <div class="alert alert-info">
      <strong>No loans found.</strong> You haven't applied for any loans yet.
    </div>
    <a href="apply_loan.php" class="btn btn-ocean">Apply for Your First Loan</a>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover">
        <thead>
          <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Amount</th>
            <th>Interest</th>
            <th>Term</th>
            <th>Monthly</th>
            <th>Remaining</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($r = $res->fetch_assoc()): ?>
          <tr>
            <td><span class="badge bg-secondary">#<?= $r['id'] ?></span></td>
            <td><?= htmlspecialchars($r['loan_type']) ?></td>
            <td>₱<?= number_format($r['loan_amount'], 2) ?></td>
            <td><?= $r['interest_rate'] ?>%</td>
            <td><?= $r['tenor'] ?> mo</td>
            <td>₱<?= number_format($r['monthly_payment'], 2) ?></td>
            <td>
              <strong class="<?= $r['remaining_balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                ₱<?= number_format($r['remaining_balance'], 2) ?>
              </strong>
            </td>
            <td>
              <?php if ($r['status'] === 'Pending'): ?>
                <span class="badge bg-warning">Pending</span>
              <?php elseif ($r['status'] === 'Approved'): ?>
                <span class="badge bg-success">Approved</span>
              <?php else: ?>
                <span class="badge bg-danger">Declined</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($r['status'] === 'Approved' && $r['remaining_balance'] > 0): ?>
                <a class="btn btn-sm btn-ocean" href="pay.php?loan_id=<?= $r['id'] ?>">Pay</a>
              <?php elseif ($r['remaining_balance'] <= 0): ?>
                <span class="badge bg-success">✓ Paid</span>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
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
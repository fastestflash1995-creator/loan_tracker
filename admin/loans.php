<?php
session_start(); 
include('../config/database.php');
include('../config/helpers.php'); // Add this line

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
  header('Location: ../auth/login.php'); 
  exit; 
}

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
  $res = searchLoans($conn, $search);
} else {
  $res = getLoanDetails($conn);
}


include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Loan Applications</h4>

  <form class="row g-2 mb-3" method="GET">
    <div class="col-md-8">
      <input class="form-control" name="q" placeholder="Search by name, loan ID, or type"
             value="<?= htmlspecialchars($search, ENT_QUOTES) ?>">
    </div>
    <div class="col-md-2">
      <button class="btn btn-outline-ocean w-100">Search</button>
    </div>
    <div class="col-md-2">
      <a href="loans.php" class="btn btn-outline-ocean w-100">Clear</a>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>ID</th>
          <th>Borrower</th>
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
        <?php if ($res->num_rows === 0): ?>
          <tr>
            <td colspan="10" class="text-center text-muted">No loans found</td>
          </tr>
        <?php else: ?>
          <?php while ($r = $res->fetch_assoc()): ?>
            <tr>
              <td><span class="badge bg-secondary">#<?= $r['id'] ?></span></td>
              <td><?= htmlspecialchars($r['firstname'] . ' ' . $r['lastname']) ?></td>
              <td><?= htmlspecialchars($r['loan_type']) ?></td>
              <td>₱<?= number_format($r['loan_amount'], 2) ?></td>
              <td><?= $r['interest_rate'] ?>%</td>
              <td><?= $r['tenor'] ?> mo</td>
              <td>₱<?= number_format($r['monthly_payment'], 2) ?></td>
              <td>₱<?= number_format($r['remaining_balance'], 2) ?></td>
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
                <?php if ($r['status'] === 'Pending'): ?>
                  <a class="btn btn-success btn-sm" href="approve.php?id=<?= $r['id'] ?>">Approve</a>
                  <a class="btn btn-danger btn-sm" href="decline.php?id=<?= $r['id'] ?>">Decline</a>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    <button class="back-btn" onclick="window.location.href='dashboard.php'">← Go Back</button>
  </div>
</div>

<?php include('../includes/footer.php'); ?>

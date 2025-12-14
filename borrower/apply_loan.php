<?php
session_start();
include('../config/database.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'borrower') { 
  header('Location: ../auth/login.php'); 
  exit; 
}

$msg = ''; 
$err = '';
$user_id = $_SESSION['user_id'];

// Get loan types that user DOESN'T have yet (only pending or approved)
$existing_types = $conn->query("
  SELECT loan_type_id 
  FROM loans 
  WHERE user_id = $user_id 
  AND status IN ('Pending', 'Approved')
");

$excluded_ids = [];
while($row = $existing_types->fetch_assoc()) {
  $excluded_ids[] = $row['loan_type_id'];
}

// Get available loan types (excluding ones user already has)
if (count($excluded_ids) > 0) {
  $excluded_str = implode(',', $excluded_ids);
  $loan_types = $conn->query("
    SELECT * FROM loan_types 
    WHERE id NOT IN ($excluded_str) 
    ORDER BY interest_rate ASC
  ");
} else {
  $loan_types = $conn->query("SELECT * FROM loan_types ORDER BY interest_rate ASC");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $loan_type_id = intval($_POST['loan_type_id']);
  $loan_amount = floatval($_POST['loan_amount']);
  $tenor = max(1, intval($_POST['tenor']));
  
  // Double-check user doesn't already have this loan type
  $check = $conn->prepare("
    SELECT COUNT(*) as cnt 
    FROM loans 
    WHERE user_id = ? AND loan_type_id = ? AND status IN ('Pending', 'Approved')
  ");
  $check->bind_param('ii', $user_id, $loan_type_id);
  $check->execute();
  $exists = $check->get_result()->fetch_assoc()['cnt'];
  
  if ($exists > 0) {
    $err = "You already have a pending or active loan of this type. Please complete or cancel your existing loan first.";
  } else {
    // Get loan type details
    $lt_stmt = $conn->prepare("SELECT * FROM loan_types WHERE id = ?");
    $lt_stmt->bind_param('i', $loan_type_id);
    $lt_stmt->execute();
    $loan_type = $lt_stmt->get_result()->fetch_assoc();
    
    if (!$loan_type) {
      $err = "Invalid loan type selected.";
    } else {
      // Calculate due date (1 month from now)
      $due = date('Y-m-d', strtotime('+1 month'));
      
      // Insert loan (only base values, calculations done in view)
      $stmt = $conn->prepare("
        INSERT INTO loans (user_id, loan_type_id, loan_amount, tenor, due_date) 
        VALUES (?, ?, ?, ?, ?)
      ");
      $stmt->bind_param('iidis', $user_id, $loan_type_id, $loan_amount, $tenor, $due);
      
      if ($stmt->execute()) {
        $loan_id = $stmt->insert_id;
        
        // Get calculated values from view
        $calc = $conn->query("SELECT * FROM loan_details WHERE id = $loan_id")->fetch_assoc();
        
        $msg = "Loan application submitted successfully!<br>";
        $msg .= "<strong>Loan Details:</strong><br>";
        $msg .= "Type: " . htmlspecialchars($calc['loan_type']) . "<br>";
        $msg .= "Amount: ₱" . number_format($calc['loan_amount'], 2) . "<br>";
        $msg .= "Interest Rate: " . $calc['interest_rate'] . "%<br>";
        $msg .= "Term: " . $calc['tenor'] . " months<br>";
        $msg .= "Total Payable: ₱" . number_format($calc['total_payable'], 2) . "<br>";
        $msg .= "Monthly Payment: ₱" . number_format($calc['monthly_payment'], 2);
      } else {
        $err = "Failed to apply: " . $conn->error;
      }
    }
  }
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Apply for Loan</h4>
  
  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
    <a href="my_loans.php" class="btn btn-ocean">View My Loans</a>
  <?php endif; ?>
  
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= $err ?></div>
  <?php endif; ?>

  <?php if (!$msg): ?>
    <?php if ($loan_types->num_rows === 0): ?>
      <div class="alert alert-warning">
        <strong>No loan types available.</strong><br>
        You already have pending or active loans for all available loan types. 
        Please complete your existing loans before applying for new ones.
      </div>
      <a href="my_loans.php" class="btn btn-outline-ocean">View My Loans</a>
    <?php else: ?>
      <form method="POST" id="loanForm">
        <div class="mb-3">
          <label>Loan Type</label>
          <select name="loan_type_id" id="loanType" class="form-select" required>
            <option value="">Select Loan Type</option>
            <?php while ($lt = $loan_types->fetch_assoc()): ?>
              <option 
                value="<?= $lt['id'] ?>" 
                data-rate="<?= $lt['interest_rate'] ?>"
                data-description="<?= htmlspecialchars($lt['description']) ?>">
                <?= htmlspecialchars($lt['type_name']) ?> - <?= $lt['interest_rate'] ?>% interest
              </option>
            <?php endwhile; ?>
          </select>
          <small class="text-muted" id="loanDescription"></small>
        </div>

        <div class="mb-3">
          <label>Loan Amount (PHP)</label>
          <input class="form-control" name="loan_amount" id="loanAmount" type="number" step="0.01" min="1000" required>
          <small class="text-muted">Minimum: ₱1,000</small>
        </div>

        <div class="mb-3">
          <label>Term (months)</label>
          <input class="form-control" name="tenor" id="tenor" type="number" value="12" min="1" max="360" required>
          <small class="text-muted">Choose between 1-360 months</small>
        </div>

        <!-- Loan Calculator Preview -->
        <div id="calculatorPreview" class="card p-3 mb-3" style="background: #E8F5E9; display: none;">
          <h6 class="text-ocean">Loan Preview</h6>
          <div class="row">
            <div class="col-md-4">
              <small class="text-muted">Total Payable</small>
              <div class="fw-bold" id="previewTotal">₱0.00</div>
            </div>
            <div class="col-md-4">
              <small class="text-muted">Monthly Payment</small>
              <div class="fw-bold" id="previewMonthly">₱0.00</div>
            </div>
            <div class="col-md-4">
              <small class="text-muted">Total Interest</small>
              <div class="fw-bold" id="previewInterest">₱0.00</div>
            </div>
          </div>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-ocean" type="submit">Submit Application</button>
          <button type="button" class="back-btn" onclick="window.location.href='dashboard.php'">Go Back</button>
        </div>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script>
// Real-time loan calculator
function calculateLoan() {
  const loanType = document.getElementById('loanType');
  const amount = parseFloat(document.getElementById('loanAmount').value) || 0;
  const tenor = parseInt(document.getElementById('tenor').value) || 12;
  const rate = parseFloat(loanType.options[loanType.selectedIndex]?.dataset.rate) || 0;
  
  if (amount > 0 && rate > 0 && tenor > 0) {
    const interest = amount * (rate / 100) * (tenor / 12);
    const total = amount + interest;
    const monthly = total / tenor;
    
    document.getElementById('previewTotal').textContent = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('previewMonthly').textContent = '₱' + monthly.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('previewInterest').textContent = '₱' + interest.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('calculatorPreview').style.display = 'block';
  } else {
    document.getElementById('calculatorPreview').style.display = 'none';
  }
}

// Show loan type description
document.getElementById('loanType')?.addEventListener('change', function() {
  const description = this.options[this.selectedIndex]?.dataset.description || '';
  document.getElementById('loanDescription').textContent = description;
  calculateLoan();
});

document.getElementById('loanAmount')?.addEventListener('input', calculateLoan);
document.getElementById('tenor')?.addEventListener('input', calculateLoan);
</script>

<?php include('../includes/footer.php'); ?>
<?php
session_start();
include('../config/database.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header('Location: ../auth/login.php');
  exit;
}

$msg = '';
$err = '';

// Add/Update loan type
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = intval($_POST['id'] ?? 0);
  $type_name = $conn->real_escape_string(trim($_POST['type_name']));
  $interest_rate = floatval($_POST['interest_rate']);
  $penalty_rate = floatval($_POST['penalty_rate']);
  $description = $conn->real_escape_string(trim($_POST['description']));
  
  if ($id > 0) {
    // Update
    $stmt = $conn->prepare("UPDATE loan_types SET type_name=?, interest_rate=?, penalty_rate=?, description=? WHERE id=?");
    $stmt->bind_param('sddsi', $type_name, $interest_rate, $penalty_rate, $description, $id);
  } else {
    // Insert
    $stmt = $conn->prepare("INSERT INTO loan_types (type_name, interest_rate, penalty_rate, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('sdds', $type_name, $interest_rate, $penalty_rate, $description);
  }
  
  if ($stmt->execute()) {
    $msg = $id > 0 ? "Loan type updated successfully!" : "Loan type added successfully!";
  } else {
    $err = "Failed: " . $conn->error;
  }
}

// Delete loan type
if (isset($_GET['delete'])) {
  $id = intval($_GET['delete']);
  
  // Check if any loans use this type
  $check = $conn->query("SELECT COUNT(*) as cnt FROM loans WHERE loan_type_id = $id")->fetch_assoc();
  
  if ($check['cnt'] > 0) {
    $err = "Cannot delete this loan type. It is being used by " . $check['cnt'] . " loan(s).";
  } else {
    $conn->query("DELETE FROM loan_types WHERE id = $id");
    $msg = "Loan type deleted successfully!";
  }
}

$loan_types = $conn->query("SELECT * FROM loan_types ORDER BY interest_rate ASC");

include('../includes/header.php');
include('../includes/navbar.php');
?>

<div class="card p-4">
  <h4>Manage Loan Types</h4>
  
  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
  <?php endif; ?>
  
  <?php if ($err): ?>
    <div class="alert alert-danger"><?= $err ?></div>
  <?php endif; ?>

  <button class="btn btn-ocean mb-3" onclick="document.getElementById('addForm').style.display='block'">+ Add New Loan Type</button>

  <div id="addForm" style="display:none;" class="card p-3 mb-3" style="background: #E8F5E9;">
    <h5>Add/Edit Loan Type</h5>
    <form method="POST">
      <input type="hidden" name="id" id="editId">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label>Type Name</label>
          <input class="form-control" name="type_name" id="editName" required>
        </div>
        <div class="col-md-3 mb-3">
          <label>Interest Rate (%)</label>
          <input class="form-control" name="interest_rate" id="editRate" type="number" step="0.01" required>
        </div>
        <div class="col-md-3 mb-3">
          <label>Penalty Rate (%)</label>
          <input class="form-control" name="penalty_rate" id="editPenalty" type="number" step="0.01" value="0.05" required>
        </div>
      </div>
      <div class="mb-3">
        <label>Description</label>
        <textarea class="form-control" name="description" id="editDesc" rows="2"></textarea>
      </div>
      <button class="btn btn-ocean">Save</button>
      <button type="button" class="btn btn-outline-ocean" onclick="document.getElementById('addForm').style.display='none';clearForm()">Cancel</button>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Type</th>
          <th>Interest Rate</th>
          <th>Penalty Rate</th>
          <th>Description</th>
          <th>Loans Using This</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        $loan_types->data_seek(0);
        while ($lt = $loan_types->fetch_assoc()): 
          $count = $conn->query("SELECT COUNT(*) as cnt FROM loans WHERE loan_type_id = " . $lt['id'])->fetch_assoc();
        ?>
          <tr>
            <td><strong><?= htmlspecialchars($lt['type_name']) ?></strong></td>
            <td><?= $lt['interest_rate'] ?>%</td>
            <td><?= $lt['penalty_rate'] ?>%</td>
            <td><?= htmlspecialchars($lt['description']) ?></td>
            <td><span class="badge bg-info"><?= $count['cnt'] ?> loans</span></td>
            <td>
              <button class="btn btn-sm btn-outline-ocean" onclick="editType(<?= htmlspecialchars(json_encode($lt)) ?>)">Edit</button>
              <?php if ($count['cnt'] == 0): ?>
                <a class="btn btn-sm btn-danger" href="?delete=<?= $lt['id'] ?>" onclick="return confirm('Delete this loan type?')">Delete</a>
              <?php else: ?>
                <button class="btn btn-sm btn-secondary" disabled title="Cannot delete - in use">Delete</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    <button class="back-btn" onclick="window.location.href='dashboard.php'">← Go Back</button>
  </div>
</div>

<script>
function editType(data) {
  document.getElementById('editId').value = data.id;
  document.getElementById('editName').value = data.type_name;
  document.getElementById('editRate').value = data.interest_rate;
  document.getElementById('editPenalty').value = data.penalty_rate;
  document.getElementById('editDesc').value = data.description || '';
  document.getElementById('addForm').style.display = 'block';
}

function clearForm() {
  document.getElementById('editId').value = '';
  document.getElementById('editName').value = '';
  document.getElementById('editRate').value = '';
  document.getElementById('editPenalty').value = '0.05';
  document.getElementById('editDesc').value = '';
}
</script>

<?php include('../includes/footer.php'); ?>
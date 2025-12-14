<?php
session_start(); 
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

// Get system notifications (recent activities)
$activities = $conn->query("
  SELECT 'loan' as type, id, user_id, loan_type, loan_amount, status, applied_at as activity_date
  FROM loans 
  ORDER BY applied_at DESC 
  LIMIT 20
");

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<style>
.notification-item {
  background: white;
  border-left: 4px solid #667eea;
  padding: 15px;
  margin-bottom: 10px;
  border-radius: 4px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.notification-item:hover {
  background: #f8f9fa;
}

.notification-icon {
  font-size: 24px;
  margin-right: 10px;
  float: left;
}

.notification-time {
  color: #999;
  font-size: 12px;
}

.filter-tabs {
  margin-bottom: 20px;
}

.filter-tabs button {
  margin-right: 10px;
  margin-bottom: 10px;
}
</style>

<h4>System Notifications</h4>

<div class="card p-3">
  <div class="filter-tabs no-print">
    <button class="btn btn-sm btn-ocean" onclick="filterNotifications('all')">All</button>
    <button class="btn btn-sm btn-outline-ocean" onclick="filterNotifications('pending')">Pending</button>
    <button class="btn btn-sm btn-outline-ocean" onclick="filterNotifications('approved')">Approved</button>
    <button class="btn btn-sm btn-outline-ocean" onclick="filterNotifications('overdue')">Overdue</button>
  </div>

  <div id="notificationsList">
    <?php while($activity = $activities->fetch_assoc()): 
      // Get user info
      $user_result = $conn->query("SELECT firstname, lastname, email FROM users WHERE id=" . $activity['user_id']);
      $user = $user_result->fetch_assoc();
      
      // Determine icon and color
      $icon = '📋';
      $border_color = '#667eea';
      if ($activity['status'] === 'Approved') {
        $icon = '✅';
        $border_color = '#28a745';
      } elseif ($activity['status'] === 'Declined') {
        $icon = '❌';
        $border_color = '#dc3545';
      }
    ?>
      <div class="notification-item" style="border-left-color: <?= $border_color ?>" data-status="<?= strtolower($activity['status']) ?>">
        <span class="notification-icon"><?= $icon ?></span>
        <div>
          <strong><?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></strong> 
          applied for a <strong><?= htmlspecialchars($activity['loan_type']) ?> Loan</strong>
          <br>
          <span class="text-muted">
            Amount: ₱<?= number_format($activity['loan_amount'], 2) ?> | 
            Status: <?= $activity['status'] ?> |
            Loan ID: #<?= $activity['id'] ?>
          </span>
          <br>
          <span class="notification-time">
            <?= date('M d, Y h:i A', strtotime($activity['activity_date'])) ?>
          </span>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

<div class="mt-3 no-print">
  <button class="back-btn" onclick="window.location.href='dashboard.php'">← Back to Dashboard</button>
</div>

<script>
function filterNotifications(status) {
  const items = document.querySelectorAll('.notification-item');
  items.forEach(item => {
    if (status === 'all' || item.dataset.status === status) {
      item.style.display = 'block';
    } else {
      item.style.display = 'none';
    }
  });
  
  // Update button styles
  document.querySelectorAll('.filter-tabs button').forEach(btn => {
    btn.className = 'btn btn-sm btn-outline-ocean';
  });
  event.target.className = 'btn btn-sm btn-ocean';
}
</script>

<?php include('../includes/footer.php'); ?>
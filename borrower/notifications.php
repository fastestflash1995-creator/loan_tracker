<?php
session_start();
include('../config/database.php');
if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='borrower'){ 
  header('Location: ../auth/login.php'); 
  exit; 
}

$uid = $_SESSION['user_id'];

// Mark all as read when page is viewed
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");

// Get all notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$stmt->bind_param('i', $uid);
$stmt->execute();
$notifications = $stmt->get_result();

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<style>
.notif-card {
  border-left: 4px solid #667eea;
  transition: all 0.3s;
}
.notif-card:hover {
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  transform: translateX(5px);
}
.notif-icon {
  font-size: 1.5rem;
  margin-right: 10px;
}
.notif-approval { border-left-color: #28a745; }
.notif-payment { border-left-color: #17a2b8; }
.notif-reminder { border-left-color: #ffc107; }
</style>

<div class="card p-4">
  <h4>📬 Notifications</h4>
  
  <?php if ($notifications->num_rows === 0): ?>
    <p class="text-muted">No notifications yet.</p>
  <?php else: ?>
    <div class="mt-3">
      <?php while ($notif = $notifications->fetch_assoc()): 
        $icon_map = [
          'approval' => '✅',
          'payment' => '💰',
          'reminder' => '⏰',
          'default' => '📢'
        ];
        $icon = $icon_map[$notif['type']] ?? $icon_map['default'];
        $card_class = 'notif-' . $notif['type'];
      ?>
        <div class="card notif-card <?= $card_class ?> mb-3 p-3">
          <div class="d-flex align-items-start">
            <span class="notif-icon"><?= $icon ?></span>
            <div class="flex-grow-1">
              <p class="mb-1"><?= htmlspecialchars($notif['message']) ?></p>
              <small class="text-muted"><?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?></small>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>
  
  <button class="back-btn mt-3" onclick="window.location.href='dashboard.php'">← Go Back</button>
</div>

<?php include('../includes/footer.php'); ?>
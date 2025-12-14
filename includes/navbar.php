<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Include database connection if not already included
if (!isset($conn)) {
    require_once __DIR__ . '/../config/database.php';
}

$role = $_SESSION['role'] ?? null;
$name = trim(($_SESSION['firstname'] ?? '') . ' ' . ($_SESSION['lastname'] ?? ''));

// Get unread notifications count - with error handling
$unread_count = 0;
if (isset($_SESSION['user_id']) && $conn) {
    try {
        // Check if notifications table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'notifications'");
        
        if ($table_check && $table_check->num_rows > 0) {
            $notif_stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id=? AND is_read=0");
            if ($notif_stmt) {
                $notif_stmt->bind_param('i', $_SESSION['user_id']);
                $notif_stmt->execute();
                $result = $notif_stmt->get_result();
                if ($result) {
                    $unread_count = $result->fetch_assoc()['count'] ?? 0;
                }
                $notif_stmt->close();
            }
        }
    } catch (Exception $e) {
        // Silently fail if table doesn't exist
        $unread_count = 0;
    }
}

// Determine base path dynamically
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$base = $protocol . "://" . $host . "/loan_tracker_db";
?>

<style>
.notification-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: #dc3545;
  color: white;
  border-radius: 50%;
  padding: 2px 6px;
  font-size: 0.7rem;
  font-weight: bold;
}
.notif-bell {
  position: relative;
  display: inline-block;
}
</style>

<nav class="navbar navbar-expand-lg navbar-dark bg-ocean mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= $base ?>/">LoanShark</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navmenu">
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if(!$role): ?>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/auth/login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/auth/register.php">Register</a></li>
        <?php elseif($role==='borrower'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/borrower/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/borrower/my_loans.php">My Loans</a></li>
          <li class="nav-item">
            <a class="nav-link notif-bell" href="<?= $base ?>/borrower/notifications.php">
              🔔
              <?php if ($unread_count > 0): ?>
                <span class="notification-badge"><?= $unread_count ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item"><span class="nav-link">Hi, <?= htmlspecialchars($name) ?></span></li>
          <li class="nav-item">
            <a class="btn btn-sm btn-light text-ocean fw-bold ms-2" href="<?= $base ?>/auth/logout.php">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/loans.php">Loans</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $base ?>/admin/payments.php">Payments</a></li>
          <li class="nav-item"><span class="nav-link">Hi, <?= htmlspecialchars($name) ?></span></li>
          <li class="nav-item">
            <a class="btn btn-sm btn-light text-ocean fw-bold ms-2" href="<?= $base ?>/auth/logout.php">Logout</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container mt-4">
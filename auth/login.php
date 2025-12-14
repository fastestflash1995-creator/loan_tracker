<?php
session_start();
include('../config/database.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $conn->real_escape_string(trim($_POST['email']));
  $password = $conn->real_escape_string($_POST['password']);

  // Get user from database
  $stmt = $conn->prepare("SELECT id, firstname, lastname, password, role FROM users WHERE email = ? LIMIT 1");
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $res = $stmt->get_result();
  
  if ($res && $res->num_rows === 1) {
    $user = $res->fetch_assoc();
    
    // Check password (plaintext for demo - in production use password_hash/password_verify)
    if ($password === $user['password']) {
      // Login successful - Set session variables
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['firstname'] = $user['firstname'];
      $_SESSION['lastname'] = $user['lastname'];
      $_SESSION['role'] = $user['role'];
      
      // Redirect based on role
      if ($user['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
      } else {
        header('Location: ../borrower/dashboard.php');
      }
      exit;
    } else {
      $error = 'Invalid email or password.';
    }
  } else {
    $error = 'Invalid email or password.';
  }
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<div class="row justify-content-center mt-5">
  <div class="col-md-5">
    <div class="card p-4">
      <div class="text-center mb-4">
        <div style="font-size: 48px;">🔐</div>
        <h4 class="mt-2">Welcome Back!</h4>
        <p class="text-muted">Login to your LoanTracker account</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger">
          <strong>❌ Error!</strong> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>
      
      <form method="POST">
        <div class="mb-3">
          <label>Email Address</label>
          <input class="form-control" name="email" type="email" placeholder="your-email@example.com" required autofocus>
        </div>
        
        <div class="mb-3">
          <label>Password</label>
          <input class="form-control" name="password" type="password" placeholder="Enter your password" required>
        </div>
        
        <button class="btn btn-ocean w-100 btn-lg">Login →</button>
      </form>
      
      <div class="mt-4 text-center">
        <p class="text-muted">Don't have an account? <a href="register.php" class="text-ocean fw-bold">Create one</a></p>
      </div>
    </div>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
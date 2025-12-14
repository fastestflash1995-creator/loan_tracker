<?php 
// Include database before header/navbar
include('config/database.php');
include('includes/header.php'); 
include('includes/navbar.php'); 
?>

<div class="card p-4 shadow-sm">
  <h1>LoanShark</h1>
  <p class="lead">LoanShark – apply for loans and track payments.</p>
  <div class="mt-3">
    <a class="btn btn-ocean" href="auth/login.php">Login</a>
    <a class="btn btn-outline-ocean ms-2" href="auth/register.php">Register</a>
  </div>
</div>

<?php include('includes/footer.php'); ?>
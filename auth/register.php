<?php
session_start();
include('../config/database.php');
include('../config/email_config.php');

$success = '';
$error = '';
$step = $_POST['step'] ?? $_GET['step'] ?? 'email';

// STEP 1: Send verification code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'send_code') {
    $email = $conn->real_escape_string(trim($_POST['email']));
    
    // Check if email already registered
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->bind_param('s', $email);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $error = "This email is already registered. Please <a href='login.php'>login</a> instead.";
        $step = 'email';
    } else {
        // Generate verification code
        $code = generateVerificationCode();
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        
        // Delete old codes for this email
        $conn->query("DELETE FROM email_verifications WHERE email = '$email'");
        
        // Store new verification code
        $stmt = $conn->prepare("INSERT INTO email_verifications (email, verification_code, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $email, $code, $expires);
        
        if ($stmt->execute()) {
            // Send email with beautiful template
            $subject = "🔐 LoanTracker - Email Verification Code";
            $body = createVerificationEmailTemplate($code, $email);
            
            $emailResult = sendEmail($email, $subject, $body);
            
            if ($emailResult['success']) {
                $_SESSION['verification_email'] = $email;
                $_SESSION['code_sent_time'] = time();
                $success = "Verification code sent successfully! Please check your email inbox (and spam folder).";
                $step = 'verify';
            } else {
                $error = "Failed to send email: " . ($emailResult['error'] ?? 'Unknown error');
                $step = 'email';
            }
        } else {
            $error = "Database error. Please try again.";
            $step = 'email';
        }
    }
    $check->close();
}

// STEP 2: Verify code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'verify_code') {
    $email = $_SESSION['verification_email'] ?? '';
    $code = $conn->real_escape_string(trim($_POST['verification_code']));
    
    if (empty($email)) {
        $error = "Session expired. Please start over.";
        $step = 'email';
    } else {
        // Check verification code
        $stmt = $conn->prepare("SELECT id, expires_at FROM email_verifications WHERE email = ? AND verification_code = ? AND is_verified = FALSE LIMIT 1");
        $stmt->bind_param('ss', $email, $code);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            // Check if expired
            if (strtotime($row['expires_at']) < time()) {
                $error = "Verification code has expired. Please request a new code.";
                $step = 'verify';
            } else {
                // Mark as verified
                $update = $conn->prepare("UPDATE email_verifications SET is_verified = TRUE WHERE email = ? AND verification_code = ?");
                $update->bind_param('ss', $email, $code);
                $update->execute();
                
                $_SESSION['email_verified'] = true;
                $success = "Email verified successfully! Please complete your registration below.";
                $step = 'register';
            }
        } else {
            $error = "Invalid verification code. Please check and try again.";
            $step = 'verify';
        }
    }
}

// STEP 3: Complete registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'complete_registration') {
    $email = $_SESSION['verification_email'] ?? '';
    $verified = $_SESSION['email_verified'] ?? false;
    
    if (!$verified || empty($email)) {
        $error = "Email not verified. Please verify your email first.";
        $step = 'email';
    } else {
        $firstname = $conn->real_escape_string(trim($_POST['firstname']));
        $lastname = $conn->real_escape_string(trim($_POST['lastname']));
        $password = $conn->real_escape_string($_POST['password']);
        
        if (empty($firstname) || empty($lastname) || empty($password)) {
            $error = "All fields are required.";
            $step = 'register';
        } else {
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, email, password, role) VALUES (?, ?, ?, ?, 'borrower')");
            $stmt->bind_param('ssss', $firstname, $lastname, $email, $password);
            
            if ($stmt->execute()) {
                // Clean up session
                unset($_SESSION['verification_email']);
                unset($_SESSION['email_verified']);
                unset($_SESSION['code_sent_time']);
                
                // Clean up verification table
                $conn->query("DELETE FROM email_verifications WHERE email = '$email'");
                
                $success = "Registration completed successfully! You can now login.";
                $step = 'completed';
            } else {
                $error = "Registration failed: " . $stmt->error;
                $step = 'register';
            }
        }
    }
}

include('../includes/header.php'); 
include('../includes/navbar.php');
?>

<style>
.verification-step {
    text-align: center;
    margin-bottom: 30px;
}
.verification-icon {
    font-size: 72px;
    margin-bottom: 20px;
}
.step-indicator {
    display: flex;
    justify-content: center;
    margin-bottom: 40px;
    gap: 20px;
    position: relative;
}
.step-item {
    text-align: center;
    position: relative;
    flex: 1;
    max-width: 150px;
}
.step-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: #e0e0e0;
    color: #999;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 20px;
    margin: 0 auto 10px;
    transition: all 0.3s ease;
}
.step-item.active .step-circle {
    background: var(--primary-green);
    color: white;
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(46, 139, 87, 0.4);
}
.step-item.completed .step-circle {
    background: var(--success-green);
    color: white;
}
.step-label {
    font-size: 12px;
    color: #666;
    font-weight: 500;
}
.verification-code-input {
    font-size: 28px !important;
    letter-spacing: 12px !important;
    text-align: center !important;
    font-weight: bold !important;
    font-family: monospace !important;
    padding: 20px !important;
}
</style>

<div class="row justify-content-center mt-4">
  <div class="col-md-7">
    <div class="card p-4">
      
      <!-- Step Indicator -->
      <div class="step-indicator">
        <div class="step-item <?= ($step === 'email' || $step === 'send_code') ? 'active' : ($step !== 'email' && $step !== 'send_code' ? 'completed' : '') ?>">
          <div class="step-circle">1</div>
          <div class="step-label">Enter Email</div>
        </div>
        <div class="step-item <?= ($step === 'verify' || $step === 'verify_code') ? 'active' : ($step === 'register' || $step === 'complete_registration' || $step === 'completed' ? 'completed' : '') ?>">
          <div class="step-circle">2</div>
          <div class="step-label">Verify Code</div>
        </div>
        <div class="step-item <?= ($step === 'register' || $step === 'complete_registration' || $step === 'completed') ? 'active' : '' ?>">
          <div class="step-circle">3</div>
          <div class="step-label">Complete</div>
        </div>
      </div>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <strong>✅ Success!</strong> <?= $success ?>
        </div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div class="alert alert-danger">
          <strong>❌ Error!</strong> <?= $error ?>
        </div>
      <?php endif; ?>

      <?php if ($step === 'email' || $step === 'send_code'): ?>
        <!-- STEP 1: Enter Email -->
        <div class="verification-step">
          <div class="verification-icon">📧</div>
          <h4>Create Your Account</h4>
          <p class="text-muted">Enter your email address to get started</p>
        </div>
        
        <form method="POST">
          <input type="hidden" name="step" value="send_code">
          
          <div class="mb-3">
            <label>Email Address</label>
            <input class="form-control form-control-lg" name="email" type="email" placeholder="your-email@example.com" required autofocus>
            <small class="text-muted">We'll send a verification code to this email</small>
          </div>

          <button class="btn btn-ocean w-100 btn-lg">Send Verification Code →</button>
        </form>

        <div class="mt-4 text-center">
          <p class="text-muted">Already have an account? <a href="login.php" class="text-ocean fw-bold">Login here</a></p>
        </div>

      <?php elseif ($step === 'verify' || $step === 'verify_code'): ?>
        <!-- STEP 2: Verify Code -->
        <div class="verification-step">
          <div class="verification-icon">🔐</div>
          <h4>Check Your Email</h4>
          <p class="text-muted">We sent a 6-digit verification code to<br><strong class="text-ocean"><?= htmlspecialchars($_SESSION['verification_email'] ?? '') ?></strong></p>
        </div>
        
        <form method="POST">
          <input type="hidden" name="step" value="verify_code">
          
          <div class="mb-4">
            <label class="text-center d-block mb-2">Enter Verification Code</label>
            <input class="form-control verification-code-input" name="verification_code" type="text" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autofocus>
            <small class="text-muted d-block text-center mt-2">⏰ Code expires in 15 minutes</small>
          </div>

          <button class="btn btn-ocean w-100 btn-lg mb-2">Verify Code ✓</button>
        </form>
        
        <div class="text-center mt-3">
          <form method="POST" style="display: inline;">
            <input type="hidden" name="step" value="send_code">
            <input type="hidden" name="email" value="<?= htmlspecialchars($_SESSION['verification_email'] ?? '') ?>">
            <p class="text-muted mb-2">Didn't receive the code?</p>
            <button type="submit" class="btn btn-outline-ocean">🔄 Resend Code</button>
          </form>
        </div>

        <div class="info-box mt-4" style="background: #E3F2FD; border-left: 4px solid #2196F3; padding: 15px; border-radius: 6px;">
          <p class="mb-0" style="color: #1565C0; font-size: 14px;">
            💡 <strong>Tip:</strong> Check your spam folder if you don't see the email in your inbox.
          </p>
        </div>

      <?php elseif ($step === 'register' || $step === 'complete_registration'): ?>
        <!-- STEP 3: Complete Registration -->
        <div class="verification-step">
          <div class="verification-icon">✅</div>
          <h4>Email Verified!</h4>
          <p class="text-muted">Now complete your profile to finish registration</p>
        </div>
        
        <form method="POST">
          <input type="hidden" name="step" value="complete_registration">
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label>First Name</label>
              <input class="form-control" name="firstname" placeholder="John" required autofocus>
            </div>
            <div class="col-md-6 mb-3">
              <label>Last Name</label>
              <input class="form-control" name="lastname" placeholder="Doe" required>
            </div>
          </div>
          
          <div class="mb-3">
            <label>Email Address (Verified)</label>
            <input class="form-control" type="email" value="<?= htmlspecialchars($_SESSION['verification_email'] ?? '') ?>" readonly style="background: #e8f5e9;">
            <small class="text-success">✓ Verified</small>
          </div>
          
          <div class="mb-4">
            <label>Password</label>
            <input class="form-control" name="password" type="password" placeholder="Create a strong password" required>
            <small class="text-muted">Choose a password with at least 8 characters</small>
          </div>

          <button class="btn btn-ocean w-100 btn-lg">Complete Registration 🎉</button>
        </form>

      <?php else: ?>
        <!-- COMPLETED -->
        <div class="verification-step">
          <div class="verification-icon">🎉</div>
          <h4 class="text-success mb-3">Registration Successful!</h4>
          <p class="text-muted mb-4">Your account has been created successfully. You can now login and start using LoanTracker.</p>
          <a class="btn btn-ocean w-100 btn-lg" href="login.php">Login to Your Account →</a>
        </div>
        
        <div class="text-center mt-4 p-3" style="background: #E8F5E9; border-radius: 8px;">
          <p class="mb-0 text-success"><strong>Welcome to LoanTracker!</strong><br>
          <small class="text-muted">Manage your loans efficiently and securely</small></p>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php include('../includes/footer.php'); ?>
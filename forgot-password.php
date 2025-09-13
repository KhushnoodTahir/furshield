<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect to dashboard if already logged in
if (is_logged_in()) {
    header('Location: ' . get_dashboard_url(get_user_role()));
    exit();
}

$error_message = '';
$success_message = '';
$step = 'request'; // request, reset

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_reset'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $email = sanitize_input($_POST['email']);
        
        if (empty($email)) {
            $error_message = 'Please enter your email address.';
        } elseif (!validate_email($email)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            $result = generate_reset_token($email);
            
            if ($result['success']) {
                // In a real application, send email with reset link
                $reset_link = SITE_URL . '/forgot-password.php?token=' . $result['token'];
                $success_message = 'Password reset instructions have been sent to your email address. For demo purposes, use this link: <a href="' . $reset_link . '">Reset Password</a>';
            } else {
                $error_message = $result['message'];
            }
        }
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $token = sanitize_input($_POST['token']);
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($new_password) || empty($confirm_password)) {
            $error_message = 'Please fill in all fields.';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'Passwords do not match.';
        } else {
            $result = reset_password($token, $new_password);
            
            if ($result['success']) {
                $success_message = 'Your password has been reset successfully. You can now login with your new password.';
                $step = 'complete';
            } else {
                $error_message = $result['message'];
            }
        }
    }
}

// Check if token is provided for reset step
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = sanitize_input($_GET['token']);
    $verification = verify_reset_token($token);
    
    if ($verification['success']) {
        $step = 'reset';
    } else {
        $error_message = $verification['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light-custom">
    <!-- Loading Screen -->
    <div class="loading">
        <div class="spinner"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="login.php">Login</a>
                <a class="nav-link" href="register.php">Register</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-5">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                <div class="card shadow-custom border-0">
                    <div class="card-body p-5">
                        <?php if ($step == 'request'): ?>
                            <div class="text-center mb-4">
                                <i class="fas fa-key fa-3x text-warning mb-3"></i>
                                <h2 class="h3 mb-3">Forgot Password?</h2>
                                <p class="text-muted">Enter your email address and we'll send you instructions to reset your password.</p>
                            </div>

                            <?php if ($error_message): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($success_message): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="forgot-password.php">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                
                                <div class="form-group mb-4">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                               required>
                                    </div>
                                </div>

                                <button type="submit" name="request_reset" class="btn btn-primary w-100 mb-3">
                                    <i class="fas fa-paper-plane me-2"></i>Send Reset Instructions
                                </button>
                            </form>

                        <?php elseif ($step == 'reset'): ?>
                            <div class="text-center mb-4">
                                <i class="fas fa-lock fa-3x text-primary mb-3"></i>
                                <h2 class="h3 mb-3">Reset Password</h2>
                                <p class="text-muted">Enter your new password below.</p>
                            </div>

                            <?php if ($error_message): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="forgot-password.php">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                
                                <div class="form-group mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    </div>
                                    <small class="text-muted">Minimum 8 characters</small>
                                </div>

                                <div class="form-group mb-4">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>

                                <button type="submit" name="reset_password" class="btn btn-primary w-100 mb-3">
                                    <i class="fas fa-save me-2"></i>Reset Password
                                </button>
                            </form>

                        <?php elseif ($step == 'complete'): ?>
                            <div class="text-center mb-4">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <h2 class="h3 mb-3">Password Reset Complete</h2>
                                <p class="text-muted">Your password has been successfully reset.</p>
                            </div>

                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            </div>

                            <a href="login.php" class="btn btn-primary w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Login Now
                            </a>
                        <?php endif; ?>

                        <hr class="my-4">

                        <div class="text-center">
                            <p class="text-muted mb-0">Remember your password?</p>
                            <a href="login.php" class="text-decoration-none">Back to Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>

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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $data = array(
            'name' => sanitize_input($_POST['name']),
            'email' => sanitize_input($_POST['email']),
            'password' => $_POST['password'],
            'role' => sanitize_input($_POST['role']),
            'phone' => sanitize_input($_POST['phone']),
            'address' => sanitize_input($_POST['address']),
            'city' => sanitize_input($_POST['city']),
            'state' => sanitize_input($_POST['state']),
            'zip_code' => sanitize_input($_POST['zip_code'])
        );
        
        // Role-specific fields
        if ($data['role'] == 'vet') {
            $data['specialization'] = sanitize_input($_POST['specialization']);
            $data['license_number'] = sanitize_input($_POST['license_number']);
        } elseif ($data['role'] == 'shelter') {
            $data['shelter_name'] = sanitize_input($_POST['shelter_name']);
        }
        
        // Validate password confirmation
        if ($data['password'] !== $_POST['confirm_password']) {
            $error_message = 'Passwords do not match.';
        } else {
            $result = register_user($data);
            
            if ($result['success']) {
                $success_message = 'Registration successful! You can now login with your credentials.';
            } else {
                $error_message = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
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
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10">
                <div class="card shadow-custom border-0">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                            <h2 class="h3 mb-3">Join FurShield</h2>
                            <p class="text-muted">Create your account and start managing pet care</p>
                        </div>

                        <?php if ($error_message): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success_message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                <div class="mt-2">
                                    <a href="login.php" class="btn btn-success btn-sm">Login Now</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="register.php" id="registerForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            
                            <!-- Account Type Selection -->
                            <div class="form-group mb-4">
                                <label class="form-label">I am a:</label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="role" id="owner" value="owner" 
                                                   <?php echo (isset($_POST['role']) && $_POST['role'] == 'owner') ? 'checked' : 'checked'; ?>>
                                            <label class="form-check-label" for="owner">
                                                <i class="fas fa-user me-2 text-primary"></i>Pet Owner
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="role" id="vet" value="vet"
                                                   <?php echo (isset($_POST['role']) && $_POST['role'] == 'vet') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="vet">
                                                <i class="fas fa-stethoscope me-2 text-success"></i>Veterinarian
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="role" id="shelter" value="shelter"
                                                   <?php echo (isset($_POST['role']) && $_POST['role'] == 'shelter') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="shelter">
                                                <i class="fas fa-home me-2 text-warning"></i>Animal Shelter
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Basic Information -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="name" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <small class="text-muted">Minimum 8 characters</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <input type="text" class="form-control" id="address" name="address" 
                                               value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="city" class="form-label">City</label>
                                        <input type="text" class="form-control" id="city" name="city" 
                                               value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="state" class="form-label">State</label>
                                        <input type="text" class="form-control" id="state" name="state" 
                                               value="<?php echo isset($_POST['state']) ? htmlspecialchars($_POST['state']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="zip_code" class="form-label">ZIP Code</label>
                                        <input type="text" class="form-control" id="zip_code" name="zip_code" 
                                               value="<?php echo isset($_POST['zip_code']) ? htmlspecialchars($_POST['zip_code']) : ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- Veterinarian-specific fields -->
                            <div id="vet-fields" class="role-specific" style="display: none;">
                                <hr class="my-4">
                                <h5 class="text-success mb-3"><i class="fas fa-stethoscope me-2"></i>Veterinarian Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="specialization" class="form-label">Specialization</label>
                                            <select class="form-control" id="specialization" name="specialization">
                                                <option value="">Select Specialization</option>
                                                <option value="Small Animal Medicine">Small Animal Medicine</option>
                                                <option value="Large Animal Medicine">Large Animal Medicine</option>
                                                <option value="Emergency Medicine">Emergency Medicine</option>
                                                <option value="Surgery">Surgery</option>
                                                <option value="Dermatology">Dermatology</option>
                                                <option value="Cardiology">Cardiology</option>
                                                <option value="Oncology">Oncology</option>
                                                <option value="Exotic Animals">Exotic Animals</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="license_number" class="form-label">License Number</label>
                                            <input type="text" class="form-control" id="license_number" name="license_number" 
                                                   value="<?php echo isset($_POST['license_number']) ? htmlspecialchars($_POST['license_number']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Shelter-specific fields -->
                            <div id="shelter-fields" class="role-specific" style="display: none;">
                                <hr class="my-4">
                                <h5 class="text-warning mb-3"><i class="fas fa-home me-2"></i>Shelter Information</h5>
                                <div class="form-group mb-3">
                                    <label for="shelter_name" class="form-label">Shelter Name</label>
                                    <input type="text" class="form-control" id="shelter_name" name="shelter_name" 
                                           value="<?php echo isset($_POST['shelter_name']) ? htmlspecialchars($_POST['shelter_name']) : ''; ?>">
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> and 
                                    <a href="#" class="text-decoration-none">Privacy Policy</a>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>
                        </form>

                        <hr class="my-4">

                        <div class="text-center">
                            <p class="text-muted mb-3">Already have an account?</p>
                            <a href="login.php" class="btn btn-outline-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Sign In
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        
        // Show/hide role-specific fields
        document.querySelectorAll('input[name="role"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                // Hide all role-specific fields
                document.querySelectorAll('.role-specific').forEach(function(field) {
                    field.style.display = 'none';
                });
                
                // Show relevant fields
                if (this.value === 'vet') {
                    document.getElementById('vet-fields').style.display = 'block';
                } else if (this.value === 'shelter') {
                    document.getElementById('shelter-fields').style.display = 'block';
                }
            });
        });
        
        // Initialize on page load
        const checkedRole = document.querySelector('input[name="role"]:checked');
        if (checkedRole) {
            checkedRole.dispatchEvent(new Event('change'));
        }
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>

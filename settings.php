<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$user_id = get_user_id();
$user_role = get_user_role();
$db = get_db_connection();

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'update_profile':
                $name = sanitize_input($_POST['name']);
                $phone = sanitize_input($_POST['phone']);
                $address = sanitize_input($_POST['address']);
                $city = sanitize_input($_POST['city']);
                $state = sanitize_input($_POST['state']);
                $zip_code = sanitize_input($_POST['zip_code']);
                
                // Role-specific fields
                $specialization = ($user_role === 'vet') ? sanitize_input($_POST['specialization']) : null;
                $license_number = ($user_role === 'vet') ? sanitize_input($_POST['license_number']) : null;
                $shelter_name = ($user_role === 'shelter') ? sanitize_input($_POST['shelter_name']) : null;
                
                if (empty($name)) {
                    $error_message = 'Name is required.';
                } else {
                    // Handle profile image upload
                    $profile_image = null;
                    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                        $upload_result = handle_file_upload($_FILES['profile_image'], 'profiles');
                        if ($upload_result['success']) {
                            $profile_image = $upload_result['filename'];
                            
                            // Delete old profile image
                            $stmt = $db->prepare("SELECT profile_image FROM users WHERE user_id = ?");
                            $stmt->execute(array($user_id));
                            $old_image = $stmt->fetchColumn();
                            if ($old_image && file_exists('uploads/profiles/' . $old_image)) {
                                unlink('uploads/profiles/' . $old_image);
                            }
                        } else {
                            $error_message = $upload_result['message'];
                        }
                    }
                    
                    if (empty($error_message)) {
                        $sql = "UPDATE users SET name = ?, phone = ?, address = ?, city = ?, state = ?, zip_code = ?";
                        $params = array($name, $phone, $address, $city, $state, $zip_code);
                        
                        if ($profile_image) {
                            $sql .= ", profile_image = ?";
                            $params[] = $profile_image;
                        }
                        
                        if ($user_role === 'vet') {
                            $sql .= ", specialization = ?, license_number = ?";
                            $params[] = $specialization;
                            $params[] = $license_number;
                        } elseif ($user_role === 'shelter') {
                            $sql .= ", shelter_name = ?";
                            $params[] = $shelter_name;
                        }
                        
                        $sql .= " WHERE user_id = ?";
                        $params[] = $user_id;
                        
                        $stmt = $db->prepare($sql);
                        if ($stmt->execute($params)) {
                            $success_message = 'Profile updated successfully!';
                        } else {
                            $error_message = 'Failed to update profile. Please try again.';
                        }
                    }
                }
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                    $error_message = 'All password fields are required.';
                } elseif ($new_password !== $confirm_password) {
                    $error_message = 'New passwords do not match.';
                } elseif (strlen($new_password) < 6) {
                    $error_message = 'New password must be at least 6 characters long.';
                } else {
                    // Verify current password
                    $stmt = $db->prepare("SELECT password_hash FROM users WHERE user_id = ?");
                    $stmt->execute(array($user_id));
                    $current_hash = $stmt->fetchColumn();
                    
                    if (!password_verify($current_password, $current_hash)) {
                        $error_message = 'Current password is incorrect.';
                    } else {
                        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                        if ($stmt->execute(array($new_hash, $user_id))) {
                            $success_message = 'Password changed successfully!';
                        } else {
                            $error_message = 'Failed to change password. Please try again.';
                        }
                    }
                }
                break;
        }
    }
}

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo get_dashboard_url($user_role); ?>">Dashboard</a>
                    </li>
                    <?php if ($user_role === 'owner'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="modules/pets/manage-pets.php">My Pets</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="modules/appointments/my-appointments.php">Appointments</a>
                        </li>
                    <?php elseif ($user_role === 'vet'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="modules/appointments/manage-appointments.php">Appointments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="modules/patients/patient-records.php">Patients</a>
                        </li>
                    <?php elseif ($user_role === 'shelter'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="modules/adoption/manage-listings.php">Manage Listings</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user_profile['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item active" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="h3 mb-0">Account Settings</h1>
                    <p class="text-muted mb-0">Manage your profile and account preferences</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="profile.php" class="btn btn-outline-primary">
                        <i class="fas fa-eye me-2"></i>View Profile
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Profile Settings -->
            <div class="col-lg-8">
                <div class="dashboard-card">
                    <h5><i class="fas fa-user-edit me-2"></i>Profile Information</h5>
                    
                    <form method="POST" enctype="multipart/form-data" id="profileForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <!-- Profile Image -->
                        <div class="text-center mb-4">
                            <div class="profile-image-container">
                                <?php if ($user_profile['profile_image']): ?>
                                    <img src="uploads/profiles/<?php echo htmlspecialchars($user_profile['profile_image']); ?>" 
                                         class="profile-avatar" alt="Profile" id="profilePreview" style="width: 120px; height: 120px;">
                                <?php else: ?>
                                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                                         style="width: 120px; height: 120px;" id="profilePreview">
                                        <i class="fas fa-user fa-2x"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="mt-3">
                                <label for="profile_image" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-camera me-1"></i>Change Photo
                                </label>
                                <input type="file" class="d-none" id="profile_image" name="profile_image" 
                                       accept="image/*" onchange="previewImage(this)">
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Basic Information -->
                            <div class="col-md-6">
                                <h6 class="mb-3">Basic Information</h6>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($user_profile['name']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" 
                                           value="<?php echo htmlspecialchars($user_profile['email']); ?>" disabled>
                                    <small class="form-text text-muted">Email cannot be changed</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($user_profile['phone']); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Account Type</label>
                                    <input type="text" class="form-control" id="role" 
                                           value="<?php echo ucfirst($user_profile['role']); ?>" disabled>
                                </div>
                            </div>
                            
                            <!-- Address Information -->
                            <div class="col-md-6">
                                <h6 class="mb-3">Address Information</h6>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label">Street Address</label>
                                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($user_profile['address']); ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="city" class="form-label">City</label>
                                            <input type="text" class="form-control" id="city" name="city" 
                                                   value="<?php echo htmlspecialchars($user_profile['city']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="state" class="form-label">State</label>
                                            <input type="text" class="form-control" id="state" name="state" 
                                                   value="<?php echo htmlspecialchars($user_profile['state']); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="zip_code" class="form-label">ZIP Code</label>
                                    <input type="text" class="form-control" id="zip_code" name="zip_code" 
                                           value="<?php echo htmlspecialchars($user_profile['zip_code']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Role-specific fields -->
                        <?php if ($user_role === 'vet'): ?>
                            <div class="row mt-4">
                                <div class="col-12">
                                    <h6 class="mb-3">Professional Information</h6>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="specialization" class="form-label">Specialization</label>
                                        <input type="text" class="form-control" id="specialization" name="specialization" 
                                               value="<?php echo htmlspecialchars($user_profile['specialization']); ?>"
                                               placeholder="e.g., Small Animal Medicine, Surgery">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="license_number" class="form-label">License Number</label>
                                        <input type="text" class="form-control" id="license_number" name="license_number" 
                                               value="<?php echo htmlspecialchars($user_profile['license_number']); ?>">
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($user_role === 'shelter'): ?>
                            <div class="row mt-4">
                                <div class="col-12">
                                    <h6 class="mb-3">Organization Information</h6>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="shelter_name" class="form-label">Shelter/Organization Name</label>
                                        <input type="text" class="form-control" id="shelter_name" name="shelter_name" 
                                               value="<?php echo htmlspecialchars($user_profile['shelter_name']); ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Security Settings -->
            <div class="col-lg-4">
                <div class="dashboard-card">
                    <h5><i class="fas fa-lock me-2"></i>Change Password</h5>
                    
                    <form method="POST" id="passwordForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <small class="form-text text-muted">Minimum 6 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Account Info -->
                <div class="dashboard-card">
                    <h5><i class="fas fa-info-circle me-2"></i>Account Information</h5>
                    
                    <div class="account-info">
                        <p><strong>Member Since:</strong><br>
                        <?php echo format_date($user_profile['registration_date']); ?></p>
                        
                        <p><strong>Last Login:</strong><br>
                        <?php echo $user_profile['last_login'] ? format_date($user_profile['last_login']) : 'Never'; ?></p>
                        
                        <p><strong>Account Status:</strong><br>
                        <span class="badge <?php echo $user_profile['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                            <?php echo $user_profile['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span></p>
                        
                        <p><strong>Email Verified:</strong><br>
                        <span class="badge <?php echo $user_profile['email_verified'] ? 'bg-success' : 'bg-warning'; ?>">
                            <?php echo $user_profile['email_verified'] ? 'Verified' : 'Pending'; ?>
                        </span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profilePreview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        // Replace the placeholder div with an img
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'profile-avatar';
                        img.style.width = '120px';
                        img.style.height = '120px';
                        img.id = 'profilePreview';
                        preview.parentNode.replaceChild(img, preview);
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Password confirmation validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                showAlert('New passwords do not match.', 'danger');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                showAlert('Password must be at least 6 characters long.', 'danger');
                return false;
            }
        });
        
        // Profile form validation
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            
            if (!name) {
                e.preventDefault();
                showAlert('Name is required.', 'danger');
                return false;
            }
        });
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>

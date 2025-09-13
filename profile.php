<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$user_id = get_user_id();
$user_role = get_user_role();
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo SITE_NAME; ?></title>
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
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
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
                    <h1 class="h3 mb-0">My Profile</h1>
                    <p class="text-muted mb-0">View your account information and details</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="settings.php" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Edit Profile
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row">
            <!-- Profile Card -->
            <div class="col-lg-4">
                <div class="dashboard-card text-center">
                    <div class="profile-image mb-3">
                        <?php if ($user_profile['profile_image']): ?>
                            <img src="uploads/profiles/<?php echo htmlspecialchars($user_profile['profile_image']); ?>" 
                                 class="profile-avatar" alt="Profile" style="width: 150px; height: 150px;">
                        <?php else: ?>
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                                 style="width: 150px; height: 150px;">
                                <i class="fas fa-user fa-3x"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h4 class="mb-2"><?php echo htmlspecialchars($user_profile['name']); ?></h4>
                    <p class="text-muted mb-3">
                        <i class="fas fa-user-tag me-1"></i>
                        <?php echo ucfirst($user_profile['role']); ?>
                    </p>
                    
                    <div class="profile-stats mb-4">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="stat-item">
                                    <div class="stat-value">
                                        <span class="badge <?php echo $user_profile['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $user_profile['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                    <div class="stat-label">Status</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-item">
                                    <div class="stat-value">
                                        <span class="badge <?php echo $user_profile['email_verified'] ? 'bg-success' : 'bg-warning'; ?>">
                                            <?php echo $user_profile['email_verified'] ? 'Verified' : 'Pending'; ?>
                                        </span>
                                    </div>
                                    <div class="stat-label">Email</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="settings.php" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i>Edit Profile
                        </a>
                        <a href="<?php echo get_dashboard_url($user_role); ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Profile Details -->
            <div class="col-lg-8">
                <!-- Contact Information -->
                <div class="dashboard-card mb-4">
                    <h5><i class="fas fa-address-card me-2"></i>Contact Information</h5>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Email Address</label>
                                <p class="mb-0">
                                    <i class="fas fa-envelope me-2"></i>
                                    <?php echo htmlspecialchars($user_profile['email']); ?>
                                </p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Phone Number</label>
                                <p class="mb-0">
                                    <i class="fas fa-phone me-2"></i>
                                    <?php echo $user_profile['phone'] ? htmlspecialchars($user_profile['phone']) : 'Not provided'; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Address</label>
                                <p class="mb-0">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    <?php if ($user_profile['address']): ?>
                                        <?php echo htmlspecialchars($user_profile['address']); ?><br>
                                        <?php if ($user_profile['city'] || $user_profile['state'] || $user_profile['zip_code']): ?>
                                            <?php echo htmlspecialchars($user_profile['city']); ?>
                                            <?php if ($user_profile['city'] && $user_profile['state']): ?>, <?php endif; ?>
                                            <?php echo htmlspecialchars($user_profile['state']); ?>
                                            <?php echo htmlspecialchars($user_profile['zip_code']); ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Professional Information (for vets and shelters) -->
                <?php if ($user_role === 'vet' || $user_role === 'shelter'): ?>
                    <div class="dashboard-card mb-4">
                        <h5>
                            <i class="fas fa-briefcase me-2"></i>
                            <?php echo $user_role === 'vet' ? 'Professional Information' : 'Organization Information'; ?>
                        </h5>
                        
                        <div class="row">
                            <?php if ($user_role === 'vet'): ?>
                                <div class="col-md-6">
                                    <div class="info-item mb-3">
                                        <label class="form-label text-muted">Specialization</label>
                                        <p class="mb-0">
                                            <i class="fas fa-stethoscope me-2"></i>
                                            <?php echo $user_profile['specialization'] ? htmlspecialchars($user_profile['specialization']) : 'Not specified'; ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-item mb-3">
                                        <label class="form-label text-muted">License Number</label>
                                        <p class="mb-0">
                                            <i class="fas fa-certificate me-2"></i>
                                            <?php echo $user_profile['license_number'] ? htmlspecialchars($user_profile['license_number']) : 'Not provided'; ?>
                                        </p>
                                    </div>
                                </div>
                            <?php elseif ($user_role === 'shelter'): ?>
                                <div class="col-md-6">
                                    <div class="info-item mb-3">
                                        <label class="form-label text-muted">Organization Name</label>
                                        <p class="mb-0">
                                            <i class="fas fa-home me-2"></i>
                                            <?php echo $user_profile['shelter_name'] ? htmlspecialchars($user_profile['shelter_name']) : 'Not specified'; ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Account Information -->
                <div class="dashboard-card">
                    <h5><i class="fas fa-info-circle me-2"></i>Account Information</h5>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Member Since</label>
                                <p class="mb-0">
                                    <i class="fas fa-calendar-plus me-2"></i>
                                    <?php echo format_date($user_profile['registration_date']); ?>
                                </p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Last Login</label>
                                <p class="mb-0">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    <?php echo $user_profile['last_login'] ? format_date($user_profile['last_login']) : 'Never'; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Account Status</label>
                                <p class="mb-0">
                                    <i class="fas fa-shield-alt me-2"></i>
                                    <span class="badge <?php echo $user_profile['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $user_profile['is_active'] ? 'Active Account' : 'Inactive Account'; ?>
                                    </span>
                                </p>
                            </div>
                            
                            <div class="info-item mb-3">
                                <label class="form-label text-muted">Email Verification</label>
                                <p class="mb-0">
                                    <i class="fas fa-envelope-check me-2"></i>
                                    <span class="badge <?php echo $user_profile['email_verified'] ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo $user_profile['email_verified'] ? 'Email Verified' : 'Verification Pending'; ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <style>
        .info-item {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .stat-item {
            padding: 10px;
        }
        
        .stat-value {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .profile-avatar {
            border: 4px solid #fff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</body>
</html>

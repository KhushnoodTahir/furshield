<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_role(array('shelter'));

$user_id = get_user_id();
$db = get_db_connection();

// Get user profile
$user_profile = get_user_profile($user_id);

// Get adoption statistics
$stmt = $db->prepare("SELECT COUNT(*) as total_listings FROM adoption_listings WHERE shelter_id = ?");
$stmt->execute(array($user_id));
$total_listings = $stmt->fetch()['total_listings'];

$stmt = $db->prepare("SELECT COUNT(*) as available_pets FROM adoption_listings WHERE shelter_id = ? AND status = 'available'");
$stmt->execute(array($user_id));
$available_pets = $stmt->fetch()['available_pets'];

$stmt = $db->prepare("SELECT COUNT(*) as pending_applications FROM adoption_applications aa JOIN adoption_listings al ON aa.listing_id = al.listing_id WHERE al.shelter_id = ? AND aa.status = 'pending'");
$stmt->execute(array($user_id));
$pending_applications = $stmt->fetch()['pending_applications'];

$stmt = $db->prepare("SELECT COUNT(*) as adopted_pets FROM adoption_listings WHERE shelter_id = ? AND status = 'adopted'");
$stmt->execute(array($user_id));
$adopted_pets = $stmt->fetch()['adopted_pets'];

// Get recent adoption applications
$stmt = $db->prepare("
    SELECT aa.*, al.pet_name, u.name as applicant_name, u.email as applicant_email
    FROM adoption_applications aa 
    JOIN adoption_listings al ON aa.listing_id = al.listing_id 
    JOIN users u ON aa.applicant_id = u.user_id 
    WHERE al.shelter_id = ? AND aa.status = 'pending'
    ORDER BY aa.application_date DESC 
    LIMIT 5
");
$stmt->execute(array($user_id));
$recent_applications = $stmt->fetchAll();

// Get recent adoptions
$stmt = $db->prepare("
    SELECT al.*, aa.application_date, u.name as adopter_name
    FROM adoption_listings al 
    JOIN adoption_applications aa ON al.listing_id = aa.listing_id 
    JOIN users u ON aa.applicant_id = u.user_id 
    WHERE al.shelter_id = ? AND al.status = 'adopted' AND aa.status = 'approved'
    ORDER BY aa.reviewed_date DESC 
    LIMIT 5
");
$stmt->execute(array($user_id));
$recent_adoptions = $stmt->fetchAll();

// Get available pets
$stmt = $db->prepare("
    SELECT * FROM adoption_listings 
    WHERE shelter_id = ? AND status = 'available' 
    ORDER BY created_date DESC 
    LIMIT 6
");
$stmt->execute(array($user_id));
$available_listings = $stmt->fetchAll();

// Get notifications
$notifications = get_unread_notifications($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shelter Dashboard - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="shelter-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/adoption/manage-listings.php">Manage Listings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/adoption/applications.php">Applications</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/adoption/adopted-pets.php">Adopted Pets</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if (count($notifications) > 0): ?>
                                <span class="notification-badge"><?php echo count($notifications); ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (count($notifications) > 0): ?>
                                <?php foreach ($notifications as $notification): ?>
                                    <li><a class="dropdown-item notification-item" href="#" data-notification-id="<?php echo $notification['notification_id']; ?>">
                                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($notification['message']); ?></small>
                                    </a></li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li><span class="dropdown-item text-muted">No new notifications</span></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-home me-1"></i><?php echo htmlspecialchars($user_profile['shelter_name'] ?: $user_profile['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="../settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="h3 mb-0">Welcome, <?php echo htmlspecialchars($user_profile['shelter_name'] ?: $user_profile['name']); ?>!</h1>
                    <p class="text-muted mb-0">Manage your adoption listings and help pets find loving homes</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="../modules/adoption/add-listing.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add New Listing
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo $total_listings; ?></span>
                    <div class="stat-label">Total Listings</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo $available_pets; ?></span>
                    <div class="stat-label">Available for Adoption</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo $pending_applications; ?></span>
                    <div class="stat-label">Pending Applications</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo $adopted_pets; ?></span>
                    <div class="stat-label">Successfully Adopted</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Pending Applications -->
            <div class="col-lg-6 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-file-alt me-2 text-warning"></i>Pending Applications</h5>
                        <a href="../modules/adoption/applications.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <?php if (count($recent_applications) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_applications as $application): ?>
                                <div class="list-group-item border-0 px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($application['pet_name']); ?></h6>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($application['applicant_name']); ?></p>
                                            <small class="text-muted">
                                                Applied: <?php echo time_ago($application['application_date']); ?>
                                            </small>
                                        </div>
                                        <div class="btn-group btn-group-sm">
                                            <a href="../modules/adoption/view-application.php?id=<?php echo $application['application_id']; ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button class="btn btn-outline-success" onclick="updateApplicationStatus(<?php echo $application['application_id']; ?>, 'approved')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="updateApplicationStatus(<?php echo $application['application_id']; ?>, 'rejected')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No pending applications</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Adoptions -->
            <div class="col-lg-6 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-heart me-2 text-success"></i>Recent Adoptions</h5>
                        <a href="../modules/adoption/adopted-pets.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <?php if (count($recent_adoptions) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_adoptions as $adoption): ?>
                                <div class="list-group-item border-0 px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($adoption['pet_name']); ?></h6>
                                            <p class="mb-1 text-muted">Adopted by <?php echo htmlspecialchars($adoption['adopter_name']); ?></p>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo time_ago($adoption['application_date']); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-success">Adopted</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent adoptions</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Available Pets -->
        <div class="row">
            <div class="col-12">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-paw me-2 text-primary"></i>Available for Adoption</h5>
                        <a href="../modules/adoption/manage-listings.php" class="btn btn-sm btn-outline-primary">Manage All</a>
                    </div>
                    
                    <?php if (count($available_listings) > 0): ?>
                        <div class="row">
                            <?php foreach ($available_listings as $listing): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card pet-card">
                                        <?php if ($listing['listing_image']): ?>
                                            <img src="../uploads/adoption/<?php echo htmlspecialchars($listing['listing_image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($listing['pet_name']); ?>">
                                        <?php else: ?>
                                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                                <i class="fas fa-paw fa-3x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($listing['pet_name']); ?></h5>
                                            <p class="card-text">
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($listing['species'] . ' • ' . $listing['breed']); ?><br>
                                                    <?php echo $listing['age']; ?> years old • <?php echo ucfirst($listing['gender']); ?><br>
                                                    Size: <?php echo ucfirst($listing['size']); ?>
                                                </small>
                                            </p>
                                            <p class="card-text"><?php echo htmlspecialchars(substr($listing['description'], 0, 100)) . (strlen($listing['description']) > 100 ? '...' : ''); ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-primary fw-bold">$<?php echo number_format($listing['adoption_fee'], 2); ?></span>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../modules/adoption/edit-listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="../modules/adoption/view-listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-success">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-paw fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No pets available for adoption</h5>
                            <p class="text-muted">Add your first pet listing to help them find loving homes.</p>
                            <a href="../modules/adoption/add-listing.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add Pet Listing
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="dashboard-card">
                    <h5 class="mb-3"><i class="fas fa-bolt me-2 text-primary"></i>Quick Actions</h5>
                    <div class="row">
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/adoption/add-listing.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-plus fa-2x mb-2 d-block"></i>
                                Add New Pet
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/adoption/applications.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-file-alt fa-2x mb-2 d-block"></i>
                                Review Applications
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/adoption/manage-listings.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-list fa-2x mb-2 d-block"></i>
                                Manage Listings
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../profile.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-home fa-2x mb-2 d-block"></i>
                                Update Shelter Info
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
        const userId = <?php echo $user_id; ?>;
        
        function updateApplicationStatus(applicationId, status) {
            const action = status === 'approved' ? 'approve' : 'reject';
            if (confirm('Are you sure you want to ' + action + ' this application?')) {
                fetch(siteUrl + '/api/adoption.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'update_application_status',
                        application_id: applicationId,
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error updating application: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            }
        }
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>

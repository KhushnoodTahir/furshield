<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Get user's adoption applications
$stmt = $db->prepare("
    SELECT aa.*, al.name as animal_name, al.species, al.breed, al.photo, al.age, al.size,
           u.name as shelter_name, u.city, u.state
    FROM adoption_applications aa
    JOIN adoption_listings al ON aa.listing_id = al.listing_id
    JOIN users u ON al.shelter_id = u.user_id
    WHERE aa.applicant_id = ?
    ORDER BY aa.application_date DESC
");
$stmt->execute(array($user_id));
$applications = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../index.php">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../../dashboard/owner-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../pets/manage-pets.php">My Pets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../appointments/book-appointment.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../products/catalog.php">Products</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="adoptionDropdown" role="button" data-bs-toggle="dropdown">
                            Adoption
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="browse.php">Browse Animals</a></li>
                            <li><a class="dropdown-item active" href="my-applications.php">My Applications</a></li>
                        </ul>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user_profile['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../../profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="../../settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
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
                    <h1 class="h3 mb-0">My Adoption Applications</h1>
                    <p class="text-muted mb-0">Track your adoption application status</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="browse.php" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Browse More Animals
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if (count($applications) > 0): ?>
            <!-- Applications List -->
            <div class="row">
                <?php foreach ($applications as $app): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card h-100 application-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><?php echo htmlspecialchars($app['animal_name']); ?></h6>
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                switch ($app['status']) {
                                    case 'pending':
                                        $status_class = 'bg-warning';
                                        $status_icon = 'fas fa-clock';
                                        break;
                                    case 'approved':
                                        $status_class = 'bg-success';
                                        $status_icon = 'fas fa-check';
                                        break;
                                    case 'rejected':
                                        $status_class = 'bg-danger';
                                        $status_icon = 'fas fa-times';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>">
                                    <i class="<?php echo $status_icon; ?> me-1"></i><?php echo ucfirst($app['status']); ?>
                                </span>
                            </div>
                            
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-4">
                                        <?php if ($app['photo']): ?>
                                            <img src="../../uploads/adoption/<?php echo htmlspecialchars($app['photo']); ?>" 
                                                 class="img-fluid rounded" alt="<?php echo htmlspecialchars($app['animal_name']); ?>">
                                        <?php else: ?>
                                            <div class="bg-light p-3 text-center rounded">
                                                <i class="fas fa-paw fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-8">
                                        <div class="animal-info">
                                            <p class="mb-1"><strong>Species:</strong> <?php echo ucfirst($app['species']); ?></p>
                                            <?php if ($app['breed']): ?>
                                                <p class="mb-1"><strong>Breed:</strong> <?php echo htmlspecialchars($app['breed']); ?></p>
                                            <?php endif; ?>
                                            <p class="mb-1"><strong>Age:</strong> <?php echo $app['age']; ?> years</p>
                                            <p class="mb-0"><strong>Size:</strong> <?php echo ucfirst($app['size']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Shelter Info -->
                                <div class="shelter-info mb-3 p-2 bg-light rounded">
                                    <small>
                                        <i class="fas fa-home me-1"></i><strong><?php echo htmlspecialchars($app['shelter_name']); ?></strong>
                                        <?php if ($app['city'] && $app['state']): ?>
                                            <br><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($app['city'] . ', ' . $app['state']); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                
                                <!-- Application Details -->
                                <div class="application-details">
                                    <p class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>Applied: <?php echo format_date($app['application_date']); ?>
                                        </small>
                                    </p>
                                    
                                    <?php if ($app['notes']): ?>
                                        <div class="alert alert-info alert-sm">
                                            <strong>Shelter Notes:</strong><br>
                                            <?php echo htmlspecialchars($app['notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-footer">
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary btn-sm" onclick="viewApplication(<?php echo $app['application_id']; ?>)">
                                        <i class="fas fa-eye me-1"></i>View Details
                                    </button>
                                    <?php if ($app['status'] === 'pending'): ?>
                                        <button class="btn btn-outline-danger btn-sm" onclick="withdrawApplication(<?php echo $app['application_id']; ?>)">
                                            <i class="fas fa-times me-1"></i>Withdraw
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Statistics -->
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="dashboard-card">
                        <h5 class="mb-3">Application Statistics</h5>
                        <div class="row text-center">
                            <?php
                            $total = count($applications);
                            $pending = count(array_filter($applications, function($app) { return $app['status'] === 'pending'; }));
                            $approved = count(array_filter($applications, function($app) { return $app['status'] === 'approved'; }));
                            $rejected = count(array_filter($applications, function($app) { return $app['status'] === 'rejected'; }));
                            ?>
                            <div class="col-3">
                                <div class="stat-card">
                                    <div class="stat-number text-primary"><?php echo $total; ?></div>
                                    <div class="stat-label">Total Applications</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="stat-card">
                                    <div class="stat-number text-warning"><?php echo $pending; ?></div>
                                    <div class="stat-label">Pending</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="stat-card">
                                    <div class="stat-number text-success"><?php echo $approved; ?></div>
                                    <div class="stat-label">Approved</div>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="stat-card">
                                    <div class="stat-number text-danger"><?php echo $rejected; ?></div>
                                    <div class="stat-label">Rejected</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Empty State -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Applications Yet</h4>
                <p class="text-muted mb-4">You haven't submitted any adoption applications yet. Browse our available animals to find your perfect companion!</p>
                <a href="browse.php" class="btn btn-primary">
                    <i class="fas fa-search me-2"></i>Browse Animals
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Application Details Modal -->
    <div class="modal fade" id="applicationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="applicationModalTitle">Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="applicationModalBody">
                    <!-- Application details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalTitle">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="confirmModalBody">
                    Are you sure you want to proceed?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmModalAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        const applications = <?php echo json_encode($applications); ?>;
        
        function viewApplication(applicationId) {
            const app = applications.find(a => a.application_id == applicationId);
            if (!app) return;
            
            document.getElementById('applicationModalTitle').textContent = `Application for ${app.animal_name}`;
            document.getElementById('applicationModalBody').innerHTML = `
                <div class="row">
                    <div class="col-md-4">
                        ${app.photo ? 
                            `<img src="${siteUrl}/uploads/adoption/${app.photo}" class="img-fluid rounded mb-3" alt="${app.animal_name}">` :
                            '<div class="bg-light p-4 text-center rounded mb-3"><i class="fas fa-paw fa-3x text-muted"></i></div>'
                        }
                        <div class="animal-summary p-3 bg-light rounded">
                            <h6>${app.animal_name}</h6>
                            <p class="mb-1"><strong>Species:</strong> ${app.species}</p>
                            ${app.breed ? `<p class="mb-1"><strong>Breed:</strong> ${app.breed}</p>` : ''}
                            <p class="mb-1"><strong>Age:</strong> ${app.age} years</p>
                            <p class="mb-0"><strong>Size:</strong> ${app.size}</p>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="application-info">
                            <div class="mb-3">
                                <strong>Application Status:</strong>
                                <span class="badge ${app.status === 'pending' ? 'bg-warning' : app.status === 'approved' ? 'bg-success' : 'bg-danger'} ms-2">
                                    ${app.status.charAt(0).toUpperCase() + app.status.slice(1)}
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Application Date:</strong>
                                <span class="ms-2">${new Date(app.application_date).toLocaleDateString()}</span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Shelter:</strong>
                                <span class="ms-2">${app.shelter_name}</span>
                                ${app.city && app.state ? `<br><small class="text-muted ms-2">${app.city}, ${app.state}</small>` : ''}
                            </div>
                            
                            <hr>
                            
                            <div class="mb-3">
                                <strong>Pet Ownership Experience:</strong>
                                <p class="mt-2">${app.experience}</p>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Living Situation:</strong>
                                <p class="mt-2">${app.living_situation}</p>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Reason for Adoption:</strong>
                                <p class="mt-2">${app.reason}</p>
                            </div>
                            
                            ${app.notes ? `
                                <div class="alert alert-info">
                                    <strong>Shelter Notes:</strong><br>
                                    ${app.notes}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
            new bootstrap.Modal(document.getElementById('applicationModal')).show();
        }
        
        function withdrawApplication(applicationId) {
            const app = applications.find(a => a.application_id == applicationId);
            if (!app) return;
            
            document.getElementById('confirmModalTitle').textContent = 'Withdraw Application';
            document.getElementById('confirmModalBody').textContent = `Are you sure you want to withdraw your application for ${app.animal_name}? This action cannot be undone.`;
            
            document.getElementById('confirmModalAction').onclick = () => {
                // For now, just show a message since we haven't implemented the withdrawal API
                bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
                showAlert('Application withdrawal functionality will be implemented in the next phase.', 'info');
            };
            
            new bootstrap.Modal(document.getElementById('confirmModal')).show();
        }
    </script>
    <script src="../../assets/js/main.js"></script>
    
    <style>
        .application-card {
            transition: transform 0.2s ease-in-out;
        }
        
        .application-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .animal-info {
            font-size: 0.9rem;
        }
        
        .shelter-info {
            font-size: 0.85rem;
        }
        
        .alert-sm {
            padding: 0.5rem;
            font-size: 0.85rem;
        }
        
        .stat-card {
            padding: 1rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
        }
    </style>
</body>
</html>

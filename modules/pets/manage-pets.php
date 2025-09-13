<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Handle pet deletion
if (isset($_POST['delete_pet']) && verify_csrf_token($_POST['csrf_token'])) {
    $pet_id = (int)$_POST['pet_id'];
    
    // Verify ownership
    $stmt = $db->prepare("SELECT owner_id FROM pets WHERE pet_id = ?");
    $stmt->execute(array($pet_id));
    $pet = $stmt->fetch();
    
    if ($pet && $pet['owner_id'] == $user_id) {
        $stmt = $db->prepare("UPDATE pets SET is_active = FALSE WHERE pet_id = ?");
        if ($stmt->execute(array($pet_id))) {
            $success_message = 'Pet removed successfully.';
        } else {
            $error_message = 'Failed to remove pet.';
        }
    } else {
        $error_message = 'Pet not found or access denied.';
    }
}

// Get user's pets
$stmt = $db->prepare("
    SELECT p.*, 
           COUNT(hr.record_id) as health_records_count,
           COUNT(a.appointment_id) as appointments_count,
           MAX(hr.visit_date) as last_visit_date
    FROM pets p 
    LEFT JOIN health_records hr ON p.pet_id = hr.pet_id 
    LEFT JOIN appointments a ON p.pet_id = a.pet_id 
    WHERE p.owner_id = ? AND p.is_active = TRUE 
    GROUP BY p.pet_id 
    ORDER BY p.created_date DESC
");
$stmt->execute(array($user_id));
$pets = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pets - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="manage-pets.php">My Pets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../appointments/book-appointment.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../products/catalog.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../adoption/browse.php">Adoption</a>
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
                    <h1 class="h3 mb-0">My Pets</h1>
                    <p class="text-muted mb-0">Manage your pet profiles and health information</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="add-pet.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add New Pet
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (count($pets) > 0): ?>
            <div class="row">
                <?php foreach ($pets as $pet): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card pet-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <?php if ($pet['profile_image']): ?>
                                        <img src="../../uploads/pets/<?php echo htmlspecialchars($pet['profile_image']); ?>" 
                                             class="pet-avatar me-3" alt="<?php echo htmlspecialchars($pet['name']); ?>">
                                    <?php else: ?>
                                        <div class="pet-avatar me-3 bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-paw fa-2x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($pet['name']); ?></h5>
                                        <p class="text-muted mb-0"><?php echo htmlspecialchars($pet['species'] . ' • ' . $pet['breed']); ?></p>
                                    </div>
                                </div>

                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <div class="border-end">
                                            <div class="fw-bold text-primary"><?php echo $pet['age']; ?></div>
                                            <small class="text-muted">Years Old</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border-end">
                                            <div class="fw-bold text-success"><?php echo $pet['health_records_count']; ?></div>
                                            <small class="text-muted">Records</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="fw-bold text-info"><?php echo $pet['appointments_count']; ?></div>
                                        <small class="text-muted">Appointments</small>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Gender:</small><br>
                                            <span class="badge bg-<?php echo $pet['gender'] == 'male' ? 'primary' : 'pink'; ?>">
                                                <i class="fas fa-<?php echo $pet['gender'] == 'male' ? 'mars' : 'venus'; ?> me-1"></i>
                                                <?php echo ucfirst($pet['gender']); ?>
                                            </span>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Weight:</small><br>
                                            <span><?php echo $pet['weight'] ? $pet['weight'] . ' lbs' : 'Not set'; ?></span>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($pet['last_visit_date']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">Last Visit:</small><br>
                                        <span><?php echo format_date($pet['last_visit_date'], 'M d, Y'); ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($pet['medical_notes']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">Notes:</small><br>
                                        <small><?php echo htmlspecialchars(substr($pet['medical_notes'], 0, 100)) . (strlen($pet['medical_notes']) > 100 ? '...' : ''); ?></small>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="card-footer bg-transparent">
                                <div class="d-flex justify-content-between">
                                    <div class="btn-group">
                                        <a href="view-pet.php?id=<?php echo $pet['pet_id']; ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>View
                                        </a>
                                        <a href="edit-pet.php?id=<?php echo $pet['pet_id']; ?>" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                    </div>
                                    <div class="btn-group">
                                        <a href="health-records.php?pet_id=<?php echo $pet['pet_id']; ?>" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-notes-medical me-1"></i>Health
                                        </a>
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete(<?php echo $pet['pet_id']; ?>, '<?php echo htmlspecialchars($pet['name']); ?>')">
                                            <i class="fas fa-trash me-1"></i>Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Quick Actions -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="dashboard-card">
                        <h5 class="mb-3"><i class="fas fa-bolt me-2 text-primary"></i>Quick Actions</h5>
                        <div class="row">
                            <div class="col-lg-3 col-md-6 mb-3">
                                <a href="add-pet.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-plus fa-2x mb-2 d-block"></i>
                                    Add New Pet
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-3">
                                <a href="../appointments/book-appointment.php" class="btn btn-outline-success w-100">
                                    <i class="fas fa-calendar-plus fa-2x mb-2 d-block"></i>
                                    Book Appointment
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-3">
                                <a href="health-records.php" class="btn btn-outline-info w-100">
                                    <i class="fas fa-notes-medical fa-2x mb-2 d-block"></i>
                                    View All Records
                                </a>
                            </div>
                            <div class="col-lg-3 col-md-6 mb-3">
                                <a href="../products/catalog.php" class="btn btn-outline-warning w-100">
                                    <i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>
                                    Browse Products
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Empty State -->
            <div class="row">
                <div class="col-12">
                    <div class="dashboard-card text-center py-5">
                        <i class="fas fa-paw fa-4x text-muted mb-4"></i>
                        <h3 class="text-muted mb-3">No Pets Added Yet</h3>
                        <p class="text-muted mb-4">Start by adding your first pet to track their health and manage their care.</p>
                        <a href="add-pet.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus me-2"></i>Add Your First Pet
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Removal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to remove <strong id="petName"></strong> from your pets?</p>
                    <p class="text-muted small">This will not delete the pet's health records, but will hide the pet from your active pets list.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="pet_id" id="deletePetId">
                        <button type="submit" name="delete_pet" class="btn btn-danger">Remove Pet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        
        function confirmDelete(petId, petName) {
            document.getElementById('petName').textContent = petName;
            document.getElementById('deletePetId').value = petId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

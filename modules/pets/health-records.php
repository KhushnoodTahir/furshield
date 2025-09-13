<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$pet_id = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;

$db = get_db_connection();

// If pet_id is provided, verify ownership
$pet = null;
if ($pet_id) {
    $stmt = $db->prepare("SELECT * FROM pets WHERE pet_id = ? AND owner_id = ?");
    $stmt->execute(array($pet_id, $user_id));
    $pet = $stmt->fetch();
    
    if (!$pet) {
        header('Location: manage-pets.php');
        exit;
    }
}

// Get all user's pets for dropdown
$stmt = $db->prepare("SELECT pet_id, name, species FROM pets WHERE owner_id = ? ORDER BY name");
$stmt->execute(array($user_id));
$user_pets = $stmt->fetchAll();

// Get health records
$health_records = array();
if ($pet_id) {
    $stmt = $db->prepare("
        SELECT hr.*, u.name as vet_name
        FROM health_records hr
        JOIN users u ON hr.vet_id = u.user_id
        WHERE hr.pet_id = ?
        ORDER BY hr.visit_date DESC
    ");
    $stmt->execute(array($pet_id));
    $health_records = $stmt->fetchAll();
}

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Records<?php echo $pet ? ' - ' . htmlspecialchars($pet['name']) : ''; ?> - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link" href="../appointments/my-appointments.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../products/catalog.php">Products</a>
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
                    <h1 class="h3 mb-0">Health Records<?php echo $pet ? ' - ' . htmlspecialchars($pet['name']) : ''; ?></h1>
                    <p class="text-muted mb-0">View your pet's complete medical history</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <?php if ($pet): ?>
                        <a href="view-pet.php?id=<?php echo $pet_id; ?>" class="btn btn-outline-primary me-2">
                            <i class="fas fa-eye me-2"></i>View Pet Profile
                        </a>
                    <?php endif; ?>
                    <a href="manage-pets.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Pets
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Pet Selection -->
        <?php if (count($user_pets) > 1 || !$pet_id): ?>
            <div class="dashboard-card mb-4">
                <h5><i class="fas fa-paw me-2"></i>Select Pet</h5>
                <form method="GET" class="row align-items-end">
                    <div class="col-md-6">
                        <label for="pet_id" class="form-label">Choose a pet to view health records:</label>
                        <select class="form-control" id="pet_id" name="pet_id" onchange="this.form.submit()">
                            <option value="">Select a pet...</option>
                            <?php foreach ($user_pets as $user_pet): ?>
                                <option value="<?php echo $user_pet['pet_id']; ?>" 
                                        <?php echo $pet_id == $user_pet['pet_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user_pet['name']); ?> (<?php echo ucfirst($user_pet['species']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($pet_id && $pet): ?>
            <!-- Pet Info Header -->
            <div class="dashboard-card mb-4">
                <div class="row align-items-center">
                    <div class="col-md-2 text-center">
                        <?php if ($pet['profile_image']): ?>
                            <img src="../../uploads/pets/<?php echo htmlspecialchars($pet['profile_image']); ?>" 
                                 class="pet-avatar" alt="<?php echo htmlspecialchars($pet['name']); ?>" style="width: 80px; height: 80px;">
                        <?php else: ?>
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                <i class="fas fa-paw fa-2x"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-10">
                        <h4 class="mb-1"><?php echo htmlspecialchars($pet['name']); ?></h4>
                        <p class="text-muted mb-0">
                            <?php echo ucfirst($pet['species']); ?> • 
                            <?php echo $pet['age']; ?> years old • 
                            <?php echo ucfirst($pet['gender']); ?>
                            <?php if ($pet['breed']): ?>
                                • <?php echo htmlspecialchars($pet['breed']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Health Records -->
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5><i class="fas fa-file-medical me-2"></i>Medical History</h5>
                    <span class="badge bg-info"><?php echo count($health_records); ?> Records</span>
                </div>

                <?php if (count($health_records) > 0): ?>
                    <div class="timeline">
                        <?php foreach ($health_records as $record): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker bg-primary"></div>
                                <div class="timeline-content">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="mb-1">
                                                <?php
                                                $record_type_icons = array(
                                                    'checkup' => 'fas fa-stethoscope',
                                                    'vaccination' => 'fas fa-syringe',
                                                    'surgery' => 'fas fa-user-md',
                                                    'emergency' => 'fas fa-ambulance',
                                                    'treatment' => 'fas fa-notes-medical'
                                                );
                                                $icon = isset($record_type_icons[$record['visit_type']]) ? $record_type_icons[$record['visit_type']] : 'fas fa-notes-medical';
                                                ?>
                                                <i class="<?php echo $icon; ?> me-2"></i>
                                                <?php echo ucfirst(str_replace('_', ' ', $record['visit_type'])); ?>
                                            </h6>
                                            <div class="text-muted small">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo format_date($record['visit_date']); ?>
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-user-md me-1"></i>
                                                Dr. <?php echo htmlspecialchars($record['vet_name']); ?>
                                            </div>
                                        </div>
                                        <?php if ($record['weight']): ?>
                                            <div class="text-end">
                                                <small class="text-muted">Weight: <?php echo $record['weight']; ?> lbs</small>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($record['diagnosis']): ?>
                                        <div class="mb-2">
                                            <strong>Diagnosis:</strong>
                                            <p class="mb-1"><?php echo htmlspecialchars($record['diagnosis']); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($record['treatment']): ?>
                                        <div class="mb-2">
                                            <strong>Treatment:</strong>
                                            <p class="mb-1"><?php echo htmlspecialchars($record['treatment']); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($record['medications']): ?>
                                        <div class="mb-2">
                                            <strong>Medications:</strong>
                                            <p class="mb-1"><?php echo htmlspecialchars($record['medications']); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($record['notes']): ?>
                                        <div class="mb-2">
                                            <strong>Notes:</strong>
                                            <p class="mb-1"><?php echo nl2br(htmlspecialchars($record['notes'])); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($record['next_visit_date']): ?>
                                        <div class="alert alert-info mb-0">
                                            <i class="fas fa-calendar-plus me-2"></i>
                                            <strong>Next Visit:</strong> <?php echo format_date($record['next_visit_date']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="text-center py-5">
                        <i class="fas fa-file-medical fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted mb-3">No Health Records Yet</h4>
                        <p class="text-muted mb-4">
                            <?php echo htmlspecialchars($pet['name']); ?>'s health records will appear here after veterinary visits.
                        </p>
                        <a href="../appointments/book-appointment.php?pet_id=<?php echo $pet_id; ?>" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Book First Appointment
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif (count($user_pets) == 0): ?>
            <!-- No Pets -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-paw fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Pets Registered</h4>
                <p class="text-muted mb-4">You need to add a pet first before viewing health records.</p>
                <a href="add-pet.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add Your First Pet
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    
    <style>
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        
        .timeline-marker {
            position: absolute;
            left: -35px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        
        .timeline-item:not(:last-child)::before {
            content: '';
            position: absolute;
            left: -31px;
            top: 15px;
            width: 2px;
            height: calc(100% + 15px);
            background: #e0e0e0;
        }
        
        .timeline-content {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .timeline-content:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transition: box-shadow 0.3s ease;
        }
    </style>
</body>
</html>

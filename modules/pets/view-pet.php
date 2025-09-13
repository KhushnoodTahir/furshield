<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$pet_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$pet_id) {
    header('Location: manage-pets.php');
    exit;
}

$db = get_db_connection();

// Get pet details
$stmt = $db->prepare("SELECT * FROM pets WHERE pet_id = ? AND owner_id = ?");
$stmt->execute(array($pet_id, $user_id));
$pet = $stmt->fetch();

if (!$pet) {
    header('Location: manage-pets.php');
    exit;
}

// Get recent health records
$stmt = $db->prepare("
    SELECT hr.*, u.name as vet_name 
    FROM health_records hr 
    JOIN users u ON hr.vet_id = u.user_id 
    WHERE hr.pet_id = ? 
    ORDER BY hr.visit_date DESC 
    LIMIT 5
");
$stmt->execute(array($pet_id));
$health_records = $stmt->fetchAll();

// Get recent appointments
$stmt = $db->prepare("
    SELECT a.*, u.name as vet_name 
    FROM appointments a 
    JOIN users u ON a.vet_id = u.user_id 
    WHERE a.pet_id = ? 
    ORDER BY a.appointment_date DESC 
    LIMIT 5
");
$stmt->execute(array($pet_id));
$appointments = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pet['name']); ?> - Pet Profile - <?php echo SITE_NAME; ?></title>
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
                    <h1 class="h3 mb-0"><?php echo htmlspecialchars($pet['name']); ?>'s Profile</h1>
                    <p class="text-muted mb-0">Complete pet information and medical history</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="edit-pet.php?id=<?php echo $pet_id; ?>" class="btn btn-primary me-2">
                        <i class="fas fa-edit me-2"></i>Edit Profile
                    </a>
                    <a href="manage-pets.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Pets
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row">
            <!-- Pet Information -->
            <div class="col-lg-4">
                <div class="dashboard-card text-center">
                    <div class="pet-profile-image mb-3">
                        <?php if ($pet['profile_image']): ?>
                            <img src="../../uploads/pets/<?php echo htmlspecialchars($pet['profile_image']); ?>" 
                                 class="pet-avatar" alt="<?php echo htmlspecialchars($pet['name']); ?>" style="width: 150px; height: 150px;">
                        <?php else: ?>
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 150px; height: 150px;">
                                <i class="fas fa-paw fa-3x"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h4 class="mb-3"><?php echo htmlspecialchars($pet['name']); ?></h4>
                    
                    <div class="pet-basic-info">
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <div class="info-item">
                                    <i class="fas fa-paw text-primary"></i>
                                    <div><strong><?php echo ucfirst($pet['species']); ?></strong></div>
                                    <small class="text-muted">Species</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-item">
                                    <i class="fas fa-birthday-cake text-primary"></i>
                                    <div><strong><?php echo $pet['age']; ?> years</strong></div>
                                    <small class="text-muted">Age</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <div class="info-item">
                                    <i class="fas fa-venus-mars text-primary"></i>
                                    <div><strong><?php echo ucfirst($pet['gender']); ?></strong></div>
                                    <small class="text-muted">Gender</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-item">
                                    <i class="fas fa-weight text-primary"></i>
                                    <div><strong><?php echo $pet['weight'] ? $pet['weight'] . ' lbs' : 'N/A'; ?></strong></div>
                                    <small class="text-muted">Weight</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="pet-details text-start">
                        <?php if ($pet['breed']): ?>
                            <p><strong>Breed:</strong> <?php echo htmlspecialchars($pet['breed']); ?></p>
                        <?php endif; ?>
                        <?php if ($pet['color']): ?>
                            <p><strong>Color:</strong> <?php echo htmlspecialchars($pet['color']); ?></p>
                        <?php endif; ?>
                        <?php if ($pet['microchip_id']): ?>
                            <p><strong>Microchip ID:</strong> <?php echo htmlspecialchars($pet['microchip_id']); ?></p>
                        <?php endif; ?>
                        <p><strong>Registered:</strong> <?php echo format_date($pet['created_date']); ?></p>
                    </div>
                    
                    <div class="d-grid gap-2 mt-4">
                        <a href="../appointments/book-appointment.php?pet_id=<?php echo $pet_id; ?>" class="btn btn-success">
                            <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                        </a>
                        <a href="health-records.php?pet_id=<?php echo $pet_id; ?>" class="btn btn-outline-info">
                            <i class="fas fa-file-medical me-2"></i>View Health Records
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Medical Notes & History -->
            <div class="col-lg-8">
                <!-- Medical Notes -->
                <?php if ($pet['medical_notes']): ?>
                    <div class="dashboard-card mb-4">
                        <h5><i class="fas fa-notes-medical me-2"></i>Medical Notes</h5>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($pet['medical_notes'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Health Records -->
                <div class="dashboard-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-file-medical me-2"></i>Recent Health Records</h5>
                        <a href="health-records.php?pet_id=<?php echo $pet_id; ?>" class="btn btn-outline-primary btn-sm">
                            View All Records
                        </a>
                    </div>
                    
                    <?php if (count($health_records) > 0): ?>
                        <div class="timeline">
                            <?php foreach ($health_records as $record): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-primary"></div>
                                    <div class="timeline-content">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo ucfirst(str_replace('_', ' ', $record['visit_type'])); ?></h6>
                                                <small class="text-muted">Dr. <?php echo htmlspecialchars($record['vet_name']); ?> • <?php echo format_date($record['visit_date']); ?></small>
                                            </div>
                                        </div>
                                        <?php if ($record['diagnosis']): ?>
                                            <p class="mb-1"><strong>Diagnosis:</strong> <?php echo htmlspecialchars($record['diagnosis']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($record['treatment']): ?>
                                            <p class="mb-1"><strong>Treatment:</strong> <?php echo htmlspecialchars($record['treatment']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($record['notes']): ?>
                                            <p class="mb-0"><strong>Notes:</strong> <?php echo htmlspecialchars(substr($record['notes'], 0, 100)) . (strlen($record['notes']) > 100 ? '...' : ''); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-file-medical fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No health records yet. Records will appear here after veterinary visits.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Appointments -->
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-calendar-alt me-2"></i>Recent Appointments</h5>
                        <a href="../appointments/my-appointments.php" class="btn btn-outline-primary btn-sm">
                            View All Appointments
                        </a>
                    </div>
                    
                    <?php if (count($appointments) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Veterinarian</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $appointment): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y g:i A', strtotime($appointment['appointment_date'])); ?></td>
                                            <td>Dr. <?php echo htmlspecialchars($appointment['vet_name']); ?></td>
                                            <td><?php echo ucfirst(str_replace('_', ' ', $appointment['appointment_type'])); ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($appointment['status']) {
                                                    case 'pending': $status_class = 'bg-warning'; break;
                                                    case 'confirmed': $status_class = 'bg-primary'; break;
                                                    case 'completed': $status_class = 'bg-success'; break;
                                                    case 'cancelled': $status_class = 'bg-danger'; break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No appointments yet. Book your first appointment to get started!</p>
                            <a href="../appointments/book-appointment.php?pet_id=<?php echo $pet_id; ?>" class="btn btn-primary">
                                <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/main.js"></script>
    
    <style>
        .info-item {
            padding: 10px;
        }
        
        .info-item i {
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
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
            height: calc(100% + 10px);
            background: #e0e0e0;
        }
        
        .timeline-content {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 3px solid var(--primary-color);
        }
    </style>
</body>
</html>

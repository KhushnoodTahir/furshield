<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Get user profile
$user_profile = get_user_profile($user_id);

// Get pets count
$stmt = $db->prepare("SELECT COUNT(*) as pet_count FROM pets WHERE owner_id = ? AND is_active = TRUE");
$stmt->execute(array($user_id));
$pet_stats = $stmt->fetch();

// Get upcoming appointments
$stmt = $db->prepare("
    SELECT a.*, p.name as pet_name, u.name as vet_name 
    FROM appointments a 
    JOIN pets p ON a.pet_id = p.pet_id 
    JOIN users u ON a.vet_id = u.user_id 
    WHERE a.owner_id = ? AND a.appointment_date >= CURDATE() 
    ORDER BY a.appointment_date ASC, a.appointment_time ASC 
    LIMIT 5
");
$stmt->execute(array($user_id));
$upcoming_appointments = $stmt->fetchAll();

// Get recent health records
$stmt = $db->prepare("
    SELECT hr.*, p.name as pet_name 
    FROM health_records hr 
    JOIN pets p ON hr.pet_id = p.pet_id 
    WHERE p.owner_id = ? 
    ORDER BY hr.visit_date DESC 
    LIMIT 5
");
$stmt->execute(array($user_id));
$recent_records = $stmt->fetchAll();

// Get vaccination reminders (due within 30 days)
$stmt = $db->prepare("
    SELECT v.*, p.name as pet_name 
    FROM vaccinations v 
    JOIN pets p ON v.pet_id = p.pet_id 
    WHERE p.owner_id = ? AND v.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY v.next_due_date ASC
");
$stmt->execute(array($user_id));
$vaccination_reminders = $stmt->fetchAll();

// Get notifications
$notifications = get_unread_notifications($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="owner-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/pets/manage-pets.php">My Pets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/appointments/book-appointment.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/products/catalog.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/adoption/browse.php">Adoption</a>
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
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user_profile['name']); ?>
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
                    <h1 class="h3 mb-0">Welcome back, <?php echo htmlspecialchars($user_profile['name']); ?>!</h1>
                    <p class="text-muted mb-0">Manage your pets' health and care from your dashboard</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="../modules/pets/add-pet.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add New Pet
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
                    <span class="stat-number"><?php echo $pet_stats['pet_count']; ?></span>
                    <div class="stat-label">My Pets</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo count($upcoming_appointments); ?></span>
                    <div class="stat-label">Upcoming Appointments</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo count($vaccination_reminders); ?></span>
                    <div class="stat-label">Vaccination Reminders</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo count($recent_records); ?></span>
                    <div class="stat-label">Recent Records</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Upcoming Appointments -->
            <div class="col-lg-6 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2 text-primary"></i>Upcoming Appointments</h5>
                        <a href="../modules/appointments/my-appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <?php if (count($upcoming_appointments) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcoming_appointments as $appointment): ?>
                                <div class="list-group-item border-0 px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($appointment['pet_name']); ?></h6>
                                            <p class="mb-1 text-muted">
                                                <i class="fas fa-user-md me-1"></i>Dr. <?php echo htmlspecialchars($appointment['vet_name']); ?>
                                            </p>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo format_date($appointment['appointment_date'], 'M d, Y'); ?>
                                                <i class="fas fa-clock ms-2 me-1"></i><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                            </small>
                                        </div>
                                        <span class="status-<?php echo $appointment['status']; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No upcoming appointments</p>
                            <a href="../modules/appointments/book-appointment.php" class="btn btn-primary">Book Appointment</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Vaccination Reminders -->
            <div class="col-lg-6 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-syringe me-2 text-warning"></i>Vaccination Reminders</h5>
                        <a href="../modules/pets/health-records.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <?php if (count($vaccination_reminders) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($vaccination_reminders as $reminder): ?>
                                <div class="list-group-item border-0 px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($reminder['pet_name']); ?></h6>
                                            <p class="mb-1"><?php echo htmlspecialchars($reminder['vaccine_name']); ?></p>
                                            <small class="text-muted">
                                                Due: <?php echo format_date($reminder['next_due_date'], 'M d, Y'); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-warning">Due Soon</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-muted">All vaccinations are up to date!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Health Records -->
        <div class="row">
            <div class="col-12">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-notes-medical me-2 text-success"></i>Recent Health Records</h5>
                        <a href="../modules/pets/health-records.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <?php if (count($recent_records) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Pet</th>
                                        <th>Visit Date</th>
                                        <th>Type</th>
                                        <th>Diagnosis</th>
                                        <th>Treatment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_records as $record): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($record['pet_name']); ?></strong></td>
                                            <td><?php echo format_date($record['visit_date'], 'M d, Y'); ?></td>
                                            <td><span class="badge bg-info"><?php echo ucfirst($record['visit_type']); ?></span></td>
                                            <td><?php echo htmlspecialchars(substr($record['diagnosis'], 0, 50)) . (strlen($record['diagnosis']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo htmlspecialchars(substr($record['treatment'], 0, 50)) . (strlen($record['treatment']) > 50 ? '...' : ''); ?></td>
                                            <td>
                                                <a href="../modules/pets/view-record.php?id=<?php echo $record['record_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-notes-medical fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No health records yet</p>
                            <a href="../modules/pets/manage-pets.php" class="btn btn-primary">Manage Pets</a>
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
                            <a href="../modules/pets/add-pet.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-plus fa-2x mb-2 d-block"></i>
                                Add New Pet
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/appointments/book-appointment.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-calendar-plus fa-2x mb-2 d-block"></i>
                                Book Appointment
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/products/catalog.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>
                                Browse Products
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/adoption/browse.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-heart fa-2x mb-2 d-block"></i>
                                Find Pets for Adoption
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
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>

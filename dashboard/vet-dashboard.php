<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

require_role(array('vet'));

$user_id = get_user_id();
$db = get_db_connection();

// Get user profile
$user_profile = get_user_profile($user_id);

// Get today's appointments
$stmt = $db->prepare("
    SELECT a.*, p.name as pet_name, p.species, p.breed, u.name as owner_name, u.phone as owner_phone
    FROM appointments a 
    JOIN pets p ON a.pet_id = p.pet_id 
    JOIN users u ON a.owner_id = u.user_id 
    WHERE a.vet_id = ? AND a.appointment_date = CURDATE() 
    ORDER BY a.appointment_time ASC
");
$stmt->execute(array($user_id));
$todays_appointments = $stmt->fetchAll();

// Get upcoming appointments (next 7 days)
$stmt = $db->prepare("
    SELECT a.*, p.name as pet_name, u.name as owner_name 
    FROM appointments a 
    JOIN pets p ON a.pet_id = p.pet_id 
    JOIN users u ON a.owner_id = u.user_id 
    WHERE a.vet_id = ? AND a.appointment_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY a.appointment_date ASC, a.appointment_time ASC 
    LIMIT 10
");
$stmt->execute(array($user_id));
$upcoming_appointments = $stmt->fetchAll();

// Get pending appointment requests
$stmt = $db->prepare("
    SELECT a.*, p.name as pet_name, u.name as owner_name, u.phone as owner_phone
    FROM appointments a 
    JOIN pets p ON a.pet_id = p.pet_id 
    JOIN users u ON a.owner_id = u.user_id 
    WHERE a.vet_id = ? AND a.status = 'pending' 
    ORDER BY a.created_date DESC
");
$stmt->execute(array($user_id));
$pending_requests = $stmt->fetchAll();

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total_appointments FROM appointments WHERE vet_id = ? AND appointment_date = CURDATE()");
$stmt->execute(array($user_id));
$today_count = $stmt->fetch()['total_appointments'];

$stmt = $db->prepare("SELECT COUNT(*) as pending_count FROM appointments WHERE vet_id = ? AND status = 'pending'");
$stmt->execute(array($user_id));
$pending_count = $stmt->fetch()['pending_count'];

$stmt = $db->prepare("SELECT COUNT(*) as total_patients FROM appointments WHERE vet_id = ? GROUP BY pet_id");
$stmt->execute(array($user_id));
$total_patients = $stmt->rowCount();

// Get notifications
$notifications = get_unread_notifications($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veterinarian Dashboard - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="vet-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/appointments/vet-appointments.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/appointments/schedule.php">Schedule</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../modules/pets/patient-records.php">Patient Records</a>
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
                            <i class="fas fa-user-md me-1"></i>Dr. <?php echo htmlspecialchars($user_profile['name']); ?>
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
                    <h1 class="h3 mb-0">Good day, Dr. <?php echo htmlspecialchars($user_profile['name']); ?>!</h1>
                    <p class="text-muted mb-0">
                        <?php if ($user_profile['specialization']): ?>
                            Specialization: <?php echo htmlspecialchars($user_profile['specialization']); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <span class="badge bg-primary fs-6 me-2">Today: <?php echo date('M d, Y'); ?></span>
                    <?php if ($pending_count > 0): ?>
                        <span class="badge bg-warning fs-6"><?php echo $pending_count; ?> Pending Requests</span>
                    <?php endif; ?>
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
                    <span class="stat-number"><?php echo $today_count; ?></span>
                    <div class="stat-label">Today's Appointments</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo $pending_count; ?></span>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo count($upcoming_appointments); ?></span>
                    <div class="stat-label">Upcoming This Week</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="dashboard-card stat-card">
                    <span class="stat-number"><?php echo $total_patients; ?></span>
                    <div class="stat-label">Total Patients</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Today's Appointments -->
            <div class="col-lg-8 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-calendar-day me-2 text-primary"></i>Today's Schedule</h5>
                        <a href="../modules/appointments/vet-appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    
                    <?php if (count($todays_appointments) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Pet</th>
                                        <th>Owner</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($todays_appointments as $appointment): ?>
                                        <tr>
                                            <td><strong><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></strong></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($appointment['pet_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($appointment['species'] . ' - ' . $appointment['breed']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($appointment['owner_name']); ?><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($appointment['owner_phone']); ?></small>
                                            </td>
                                            <td><span class="badge bg-info"><?php echo ucfirst($appointment['appointment_type']); ?></span></td>
                                            <td><span class="status-<?php echo $appointment['status']; ?>"><?php echo ucfirst($appointment['status']); ?></span></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../modules/appointments/view-appointment.php?id=<?php echo $appointment['appointment_id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($appointment['status'] == 'confirmed'): ?>
                                                        <a href="../modules/appointments/start-consultation.php?id=<?php echo $appointment['appointment_id']; ?>" class="btn btn-outline-success">
                                                            <i class="fas fa-play"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No appointments scheduled for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pending Requests -->
            <div class="col-lg-4 mb-4">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-clock me-2 text-warning"></i>Pending Requests</h5>
                        <?php if ($pending_count > 0): ?>
                            <span class="badge bg-warning"><?php echo $pending_count; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (count($pending_requests) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($pending_requests, 0, 5) as $request): ?>
                                <div class="list-group-item border-0 px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($request['pet_name']); ?></h6>
                                            <p class="mb-1 text-muted small"><?php echo htmlspecialchars($request['owner_name']); ?></p>
                                            <small class="text-muted">
                                                <?php echo format_date($request['appointment_date'], 'M d'); ?> at 
                                                <?php echo date('g:i A', strtotime($request['appointment_time'])); ?>
                                            </small>
                                        </div>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-success btn-sm" onclick="updateAppointmentStatus(<?php echo $request['appointment_id']; ?>, 'confirmed')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm" onclick="updateAppointmentStatus(<?php echo $request['appointment_id']; ?>, 'cancelled')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($pending_requests) > 5): ?>
                            <div class="text-center mt-3">
                                <a href="../modules/appointments/pending-requests.php" class="btn btn-sm btn-outline-primary">
                                    View All <?php echo count($pending_requests); ?> Requests
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-muted">No pending requests</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Appointments -->
        <div class="row">
            <div class="col-12">
                <div class="dashboard-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-calendar-week me-2 text-success"></i>Upcoming This Week</h5>
                        <a href="../modules/appointments/schedule.php" class="btn btn-sm btn-outline-primary">View Schedule</a>
                    </div>
                    
                    <?php if (count($upcoming_appointments) > 0): ?>
                        <div class="row">
                            <?php foreach ($upcoming_appointments as $appointment): ?>
                                <div class="col-lg-6 col-xl-4 mb-3">
                                    <div class="card border-left-primary">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($appointment['pet_name']); ?></h6>
                                                    <p class="mb-1 text-muted small"><?php echo htmlspecialchars($appointment['owner_name']); ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i><?php echo format_date($appointment['appointment_date'], 'M d'); ?>
                                                        <i class="fas fa-clock ms-2 me-1"></i><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-<?php echo $appointment['status'] == 'confirmed' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-check fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No upcoming appointments this week</p>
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
                            <a href="../modules/appointments/vet-appointments.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-calendar-alt fa-2x mb-2 d-block"></i>
                                View All Appointments
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/pets/patient-records.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-notes-medical fa-2x mb-2 d-block"></i>
                                Patient Records
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../modules/appointments/schedule.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-clock fa-2x mb-2 d-block"></i>
                                Manage Schedule
                            </a>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <a href="../profile.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-user-md fa-2x mb-2 d-block"></i>
                                Update Profile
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
        
        function updateAppointmentStatus(appointmentId, status) {
            if (confirm('Are you sure you want to ' + status + ' this appointment?')) {
                fetch(siteUrl + '/api/appointments.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'update_status',
                        appointment_id: appointmentId,
                        status: status
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error updating appointment: ' + data.message);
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

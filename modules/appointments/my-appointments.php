<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Get user's appointments
$stmt = $db->prepare("
    SELECT a.*, p.name as pet_name, p.species, u.name as vet_name
    FROM appointments a
    JOIN pets p ON a.pet_id = p.pet_id
    JOIN users u ON a.vet_id = u.user_id
    WHERE a.owner_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->execute(array($user_id));
$appointments = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="my-appointments.php">My Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="book-appointment.php">Book Appointment</a>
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
                    <h1 class="h3 mb-0">My Appointments</h1>
                    <p class="text-muted mb-0">View and manage your pet appointments</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="book-appointment.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Book New Appointment
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if (count($appointments) > 0): ?>
            <div class="row">
                <?php foreach ($appointments as $appointment): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><?php echo htmlspecialchars($appointment['pet_name']); ?></h6>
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
                            </div>
                            
                            <div class="card-body">
                                <div class="appointment-info mb-3">
                                    <p class="mb-2">
                                        <i class="fas fa-calendar me-2"></i>
                                        <strong><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></strong>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-clock me-2"></i>
                                        <?php echo date('g:i A', strtotime($appointment['appointment_date'])); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-user-md me-2"></i>
                                        Dr. <?php echo htmlspecialchars($appointment['vet_name']); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-tag me-2"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', $appointment['appointment_type'])); ?>
                                    </p>
                                </div>
                                
                                <?php if ($appointment['reason']): ?>
                                    <div class="mb-3">
                                        <strong>Reason:</strong>
                                        <p class="text-muted"><?php echo htmlspecialchars($appointment['reason']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($appointment['notes']): ?>
                                    <div class="mb-3">
                                        <strong>Notes:</strong>
                                        <p class="text-muted"><?php echo htmlspecialchars($appointment['notes']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-footer">
                                <div class="d-grid gap-2">
                                    <?php if ($appointment['status'] === 'pending'): ?>
                                        <button class="btn btn-outline-danger btn-sm" onclick="cancelAppointment(<?php echo $appointment['appointment_id']; ?>)">
                                            <i class="fas fa-times me-1"></i>Cancel Appointment
                                        </button>
                                    <?php endif; ?>
                                    <a href="../pets/view-pet.php?id=<?php echo $appointment['pet_id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-paw me-1"></i>View Pet Profile
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Appointments Yet</h4>
                <p class="text-muted mb-4">You haven't booked any appointments yet. Schedule your first appointment to get started!</p>
                <a href="book-appointment.php" class="btn btn-primary">
                    <i class="fas fa-calendar-plus me-2"></i>Book Your First Appointment
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cancelAppointment(appointmentId) {
            if (confirm('Are you sure you want to cancel this appointment?')) {
                // Implementation for canceling appointment
                showAlert('Appointment cancellation functionality will be implemented in the next phase.', 'info');
            }
        }
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

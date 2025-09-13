<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('vet'));

$user_id = get_user_id();
$db = get_db_connection();

// Handle appointment status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $action = sanitize_input($_POST['action']);
    
    // Verify appointment belongs to this vet
    $stmt = $db->prepare("SELECT appointment_id FROM appointments WHERE appointment_id = ? AND vet_id = ?");
    $stmt->execute(array($appointment_id, $user_id));
    
    if ($stmt->fetch()) {
        switch ($action) {
            case 'confirm':
                $status = 'confirmed';
                break;
            case 'complete':
                $status = 'completed';
                break;
            case 'cancel':
                $status = 'cancelled';
                break;
            default:
                $status = null;
        }
        
        if ($status) {
            $update_stmt = $db->prepare("UPDATE appointments SET status = ?, updated_at = NOW() WHERE appointment_id = ?");
            $update_stmt->execute(array($status, $appointment_id));
            
            $success_message = "Appointment " . ucfirst($status) . " successfully!";
        }
    }
}

// Get filter parameters
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$date = isset($_GET['date']) ? sanitize_input($_GET['date']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query
$where_conditions = array("a.vet_id = ?");
$params = array($user_id);

if (!empty($status)) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status;
}

if (!empty($date)) {
    $where_conditions[] = "DATE(a.appointment_date) = ?";
    $params[] = $date;
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM appointments a WHERE $where_clause";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_appointments = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_appointments, $page);

// Get appointments
$query = "
    SELECT a.*, p.name as pet_name, p.species, p.breed, p.age, p.weight, 
           u.name as owner_name, u.phone as owner_phone, u.email as owner_email
    FROM appointments a 
    JOIN pets p ON a.pet_id = p.pet_id 
    JOIN users u ON a.owner_id = u.user_id 
    WHERE $where_clause 
    ORDER BY a.appointment_date ASC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";

$stmt = $db->prepare($query);
$stmt->execute($params);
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
    <style>
        .appointment-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
        }
        .appointment-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .status-pending { border-left-color: #ffc107; }
        .status-confirmed { border-left-color: #28a745; }
        .status-completed { border-left-color: #6c757d; }
        .status-cancelled { border-left-color: #dc3545; }
        .pet-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .action-buttons .btn {
            margin: 2px;
        }
    </style>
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
                        <a class="nav-link" href="../../dashboard/vet-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="vet-appointments.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">Schedule</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../pets/patient-records.php">Patient Records</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($user_profile['name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../../profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="../../settings.php">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-calendar-check me-2"></i>My Appointments</h2>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $status === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($date); ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="vet-appointments.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Appointments List -->
                <?php if (empty($appointments)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No appointments found</h4>
                        <p class="text-muted">No appointments match your current filters.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($appointments as $appointment): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card appointment-card status-<?php echo $appointment['status']; ?>">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">
                                            <i class="fas fa-clock me-2"></i>
                                            <?php echo date('M j, Y - g:i A', strtotime($appointment['appointment_date'])); ?>
                                        </h6>
                                        <span class="badge bg-<?php 
                                            echo $appointment['status'] === 'pending' ? 'warning' : 
                                                ($appointment['status'] === 'confirmed' ? 'success' : 
                                                ($appointment['status'] === 'completed' ? 'secondary' : 'danger')); 
                                        ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <!-- Pet Information -->
                                        <div class="pet-info">
                                            <h6><i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($appointment['pet_name']); ?></h6>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">Species:</small><br>
                                                    <strong><?php echo htmlspecialchars($appointment['species']); ?></strong>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Breed:</small><br>
                                                    <strong><?php echo htmlspecialchars($appointment['breed']); ?></strong>
                                                </div>
                                                <?php if ($appointment['age']): ?>
                                                <div class="col-6 mt-2">
                                                    <small class="text-muted">Age:</small><br>
                                                    <strong><?php echo htmlspecialchars($appointment['age']); ?> years</strong>
                                                </div>
                                                <?php endif; ?>
                                                <?php if ($appointment['weight']): ?>
                                                <div class="col-6 mt-2">
                                                    <small class="text-muted">Weight:</small><br>
                                                    <strong><?php echo htmlspecialchars($appointment['weight']); ?> kg</strong>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Owner Information -->
                                        <div class="mb-3">
                                            <h6><i class="fas fa-user me-2"></i>Owner: <?php echo htmlspecialchars($appointment['owner_name']); ?></h6>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">Phone:</small><br>
                                                    <a href="tel:<?php echo htmlspecialchars($appointment['owner_phone']); ?>" class="text-decoration-none">
                                                        <?php echo htmlspecialchars($appointment['owner_phone']); ?>
                                                    </a>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Email:</small><br>
                                                    <a href="mailto:<?php echo htmlspecialchars($appointment['owner_email']); ?>" class="text-decoration-none">
                                                        <?php echo htmlspecialchars($appointment['owner_email']); ?>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Appointment Details -->
                                        <?php if ($appointment['reason']): ?>
                                            <div class="mb-3">
                                                <small class="text-muted">Reason for visit:</small><br>
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($appointment['reason'])); ?></p>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($appointment['notes']): ?>
                                            <div class="mb-3">
                                                <small class="text-muted">Notes:</small><br>
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($appointment['notes'])); ?></p>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Action Buttons -->
                                        <div class="action-buttons">
                                            <?php if ($appointment['status'] === 'pending'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                                    <input type="hidden" name="action" value="confirm">
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="fas fa-check me-1"></i>Confirm
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                                        <i class="fas fa-times me-1"></i>Cancel
                                                    </button>
                                                </form>
                                            <?php elseif ($appointment['status'] === 'confirmed'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                                    <input type="hidden" name="action" value="complete">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-check-circle me-1"></i>Mark Complete
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                                        <i class="fas fa-times me-1"></i>Cancel
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Appointments pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($pagination['current_page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

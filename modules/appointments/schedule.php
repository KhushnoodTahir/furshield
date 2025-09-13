<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$user_role = get_user_role();
$db = get_db_connection();

// Get selected date (default to today)
$selected_date = isset($_GET['date']) ? sanitize_input($_GET['date']) : date('Y-m-d');
$selected_vet = isset($_GET['vet_id']) ? (int)$_GET['vet_id'] : 0;

// Get available vets
$vets_query = "
    SELECT user_id, name, specialization, phone, email 
    FROM users 
    WHERE role = 'vet' AND is_active = 1 
    ORDER BY name ASC
";
$stmt = $db->prepare($vets_query);
$stmt->execute();
$available_vets = $stmt->fetchAll();

// Get user's pets if they are an owner
$user_pets = array();
if ($user_role === 'owner') {
    $pets_query = "
        SELECT pet_id, name, species, breed, age 
        FROM pets 
        WHERE owner_id = ? AND is_active = 1 
        ORDER BY name ASC
    ";
    $stmt = $db->prepare($pets_query);
    $stmt->execute(array($user_id));
    $user_pets = $stmt->fetchAll();
}

// Get appointments for selected date and vet (if specified)
$appointments_conditions = array("DATE(appointment_date) = ?");
$appointments_params = array($selected_date);

if ($selected_vet > 0) {
    $appointments_conditions[] = "vet_id = ?";
    $appointments_params[] = $selected_vet;
}

$appointments_query = "
    SELECT a.*, 
           u_owner.name as owner_name,
           u_vet.name as vet_name,
           p.name as pet_name, p.species
    FROM appointments a
    JOIN users u_owner ON a.owner_id = u_owner.user_id
    JOIN users u_vet ON a.vet_id = u_vet.user_id
    LEFT JOIN pets p ON a.pet_id = p.pet_id
    WHERE " . implode(" AND ", $appointments_conditions) . "
    ORDER BY a.appointment_date ASC
";
$stmt = $db->prepare($appointments_query);
$stmt->execute($appointments_params);
$appointments = $stmt->fetchAll();

// Generate time slots (9 AM to 5 PM, 30-minute intervals)
$time_slots = array();
$start_time = strtotime('09:00');
$end_time = strtotime('17:00');

for ($time = $start_time; $time < $end_time; $time += 1800) { // 1800 seconds = 30 minutes
    $time_slots[] = date('H:i', $time);
}

// Check which time slots are booked
$booked_slots = array();
foreach ($appointments as $appointment) {
    $slot_time = date('H:i', strtotime($appointment['appointment_date']));
    $vet_key = $appointment['vet_id'] . '_' . $slot_time;
    $booked_slots[$vet_key] = $appointment;
}

$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Appointments - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .schedule-grid {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .time-slot {
            border: 1px solid #e9ecef;
            padding: 10px;
            text-align: center;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .time-slot:hover {
            background-color: #f8f9fa;
        }
        .time-slot.available {
            background-color: #d4edda;
            border-color: #28a745;
        }
        .time-slot.available:hover {
            background-color: #c3e6cb;
        }
        .time-slot.booked {
            background-color: #f8d7da;
            border-color: #dc3545;
            cursor: not-allowed;
        }
        .time-header {
            background-color: #007bff;
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
        }
        .vet-header {
            background-color: #6c757d;
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
            writing-mode: vertical-rl;
            text-orientation: mixed;
        }
        .appointment-info {
            font-size: 0.8rem;
            line-height: 1.2;
        }
        .legend {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
        .date-navigation {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .quick-book-btn {
            background: linear-gradient(45deg, #28a745, #20c997);
            border: none;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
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
                        <a class="nav-link" href="../../dashboard/<?php echo $user_role; ?>-dashboard.php">Dashboard</a>
                    </li>
                    <?php if ($user_role === 'vet'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="vet-appointments.php">Appointments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="schedule.php">Schedule</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../pets/patient-records.php">Patient Records</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link active" href="schedule.php">Schedule</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="book-appointment.php">Book Appointment</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="my-appointments.php">My Appointments</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($user_profile['name'] ?? 'User'); ?>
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

    <div class="container py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-calendar-alt me-2"></i>Appointment Schedule</h2>
                        <p class="text-muted mb-0">View and manage appointment schedules</p>
                    </div>
                    <?php if ($user_role === 'owner'): ?>
                        <a href="book-appointment.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Book New Appointment
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Date and Vet Selection -->
                <div class="date-navigation">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label for="date" class="form-label">Select Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo $selected_date; ?>" 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="vet_id" class="form-label">Filter by Vet (Optional)</label>
                            <select class="form-select" id="vet_id" name="vet_id">
                                <option value="">All Vets</option>
                                <?php foreach ($available_vets as $vet): ?>
                                    <option value="<?php echo $vet['user_id']; ?>" 
                                            <?php echo $selected_vet == $vet['user_id'] ? 'selected' : ''; ?>>
                                        Dr. <?php echo htmlspecialchars($vet['name']); ?>
                                        <?php if (!empty($vet['specialization'])): ?>
                                            - <?php echo htmlspecialchars($vet['specialization']); ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>View Schedule
                            </button>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex gap-2">
                                <a href="?date=<?php echo date('Y-m-d', strtotime($selected_date . ' -1 day')); ?>&vet_id=<?php echo $selected_vet; ?>" 
                                   class="btn btn-outline-secondary">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                                <a href="?date=<?php echo date('Y-m-d', strtotime($selected_date . ' +1 day')); ?>&vet_id=<?php echo $selected_vet; ?>" 
                                   class="btn btn-outline-secondary">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Legend -->
                <div class="legend">
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #d4edda; border-color: #28a745;"></div>
                        <span>Available</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #f8d7da; border-color: #dc3545;"></div>
                        <span>Booked</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #fff3cd; border-color: #ffc107;"></div>
                        <span>Your Appointment</span>
                    </div>
                </div>

                <!-- Schedule Display -->
                <div class="schedule-grid">
                    <div class="row g-0">
                        <!-- Header Row -->
                        <div class="col-2">
                            <div class="time-header">
                                <?php echo date('l, M j, Y', strtotime($selected_date)); ?>
                            </div>
                        </div>
                        <?php 
                        $display_vets = $selected_vet > 0 ? array_filter($available_vets, function($vet) use ($selected_vet) {
                            return $vet['user_id'] == $selected_vet;
                        }) : $available_vets;
                        ?>
                        <?php foreach ($display_vets as $vet): ?>
                            <div class="col">
                                <div class="time-header">
                                    Dr. <?php echo htmlspecialchars($vet['name']); ?>
                                    <?php if (!empty($vet['specialization'])): ?>
                                        <br><small><?php echo htmlspecialchars($vet['specialization']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Time Slots -->
                    <?php foreach ($time_slots as $time_slot): ?>
                        <div class="row g-0">
                            <div class="col-2">
                                <div class="time-slot" style="background-color: #f8f9fa; font-weight: bold;">
                                    <?php echo date('g:i A', strtotime($time_slot)); ?>
                                </div>
                            </div>
                            <?php foreach ($display_vets as $vet): ?>
                                <div class="col">
                                    <?php 
                                    $slot_key = $vet['user_id'] . '_' . $time_slot;
                                    $is_booked = isset($booked_slots[$slot_key]);
                                    $appointment = $is_booked ? $booked_slots[$slot_key] : null;
                                    $is_user_appointment = $appointment && $appointment['owner_id'] == $user_id;
                                    ?>
                                    
                                    <div class="time-slot <?php echo $is_booked ? 'booked' : 'available'; ?>"
                                         <?php if (!$is_booked && $user_role === 'owner'): ?>
                                             onclick="bookAppointment(<?php echo $vet['user_id']; ?>, '<?php echo $selected_date; ?>', '<?php echo $time_slot; ?>')"
                                         <?php endif; ?>
                                         <?php if ($is_user_appointment): ?>
                                             style="background-color: #fff3cd; border-color: #ffc107;"
                                         <?php endif; ?>>
                                        
                                        <?php if ($is_booked): ?>
                                            <div class="appointment-info">
                                                <strong><?php echo htmlspecialchars($appointment['pet_name'] ?? 'N/A'); ?></strong>
                                                <br>
                                                <small><?php echo htmlspecialchars($appointment['owner_name']); ?></small>
                                                <br>
                                                <small class="text-muted"><?php echo ucfirst($appointment['appointment_type']); ?></small>
                                                <?php if ($is_user_appointment): ?>
                                                    <br><small class="badge bg-warning">Your Pet</small>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <?php if ($user_role === 'owner'): ?>
                                                <div>
                                                    <i class="fas fa-plus text-success"></i>
                                                    <br><small>Available</small>
                                                    <br><button class="quick-book-btn">Quick Book</button>
                                                </div>
                                            <?php else: ?>
                                                <div>
                                                    <i class="fas fa-clock text-muted"></i>
                                                    <br><small>Available</small>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Today's Appointments Summary -->
                <?php if (!empty($appointments)): ?>
                    <div class="mt-4">
                        <h4><i class="fas fa-list me-2"></i>Appointments for <?php echo date('M j, Y', strtotime($selected_date)); ?></h4>
                        <div class="row">
                            <?php foreach ($appointments as $appointment): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title mb-0">
                                                    <?php echo date('g:i A', strtotime($appointment['appointment_date'])); ?>
                                                </h6>
                                                <span class="badge bg-<?php echo $appointment['status'] === 'confirmed' ? 'success' : ($appointment['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </div>
                                            <p class="card-text mb-1">
                                                <strong>Pet:</strong> <?php echo htmlspecialchars($appointment['pet_name'] ?? 'N/A'); ?>
                                                <?php if (!empty($appointment['species'])): ?>
                                                    (<?php echo htmlspecialchars($appointment['species']); ?>)
                                                <?php endif; ?>
                                            </p>
                                            <p class="card-text mb-1">
                                                <strong>Owner:</strong> <?php echo htmlspecialchars($appointment['owner_name']); ?>
                                            </p>
                                            <p class="card-text mb-1">
                                                <strong>Vet:</strong> Dr. <?php echo htmlspecialchars($appointment['vet_name']); ?>
                                            </p>
                                            <p class="card-text mb-0">
                                                <strong>Type:</strong> <?php echo ucfirst($appointment['appointment_type']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function bookAppointment(vetId, date, time) {
            <?php if ($user_role === 'owner' && !empty($user_pets)): ?>
                // Redirect to booking page with pre-filled data
                const url = `book-appointment.php?vet_id=${vetId}&date=${date}&time=${time}`;
                window.location.href = url;
            <?php else: ?>
                alert('Please add a pet to your profile before booking appointments.');
                window.location.href = '../../modules/pets/add-pet.php';
            <?php endif; ?>
        }
        
        // Auto-refresh every 5 minutes to show updated appointments
        setTimeout(function() {
            location.reload();
        }, 300000); // 5 minutes
    </script>
</body>
</html>

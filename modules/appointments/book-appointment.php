<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

$error_message = '';
$success_message = '';

// Get user's pets
$stmt = $db->prepare("SELECT pet_id, name, species, breed FROM pets WHERE owner_id = ? AND is_active = TRUE ORDER BY name");
$stmt->execute(array($user_id));
$user_pets = $stmt->fetchAll();

// Get available veterinarians
$stmt = $db->prepare("SELECT user_id, name, specialization, city, state FROM users WHERE role = 'vet' AND is_active = TRUE ORDER BY name");
$stmt->execute();
$veterinarians = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $pet_id = (int)$_POST['pet_id'];
        $vet_id = (int)$_POST['vet_id'];
        $appointment_date = sanitize_input($_POST['appointment_date']);
        $appointment_time = sanitize_input($_POST['appointment_time']);
        $appointment_type = sanitize_input($_POST['appointment_type']);
        $reason = sanitize_input($_POST['reason']);
        
        // Validate required fields
        if (empty($pet_id) || empty($vet_id) || empty($appointment_date) || empty($appointment_time) || empty($appointment_type)) {
            $error_message = 'Please fill in all required fields.';
        } elseif (strtotime($appointment_date) < strtotime(date('Y-m-d'))) {
            $error_message = 'Appointment date cannot be in the past.';
        } else {
            // Verify pet ownership
            $stmt = $db->prepare("SELECT owner_id FROM pets WHERE pet_id = ? AND owner_id = ?");
            $stmt->execute(array($pet_id, $user_id));
            if (!$stmt->fetch()) {
                $error_message = 'Invalid pet selected.';
            } else {
                // Check if the time slot is available
                $stmt = $db->prepare("
                    SELECT appointment_id FROM appointments 
                    WHERE vet_id = ? AND appointment_date = ? AND appointment_time = ? 
                    AND status IN ('pending', 'confirmed')
                ");
                $stmt->execute(array($vet_id, $appointment_date, $appointment_time));
                
                if ($stmt->fetch()) {
                    $error_message = 'This time slot is already booked. Please choose a different time.';
                } else {
                    // Create appointment
                    $stmt = $db->prepare("
                        INSERT INTO appointments (pet_id, owner_id, vet_id, appointment_date, appointment_time, appointment_type, reason, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    
                    if ($stmt->execute(array($pet_id, $user_id, $vet_id, $appointment_date, $appointment_time, $appointment_type, $reason))) {
                        $appointment_id = $db->lastInsertId();
                        
                        // Send notification to vet
                        $pet_name = '';
                        $stmt = $db->prepare("SELECT name FROM pets WHERE pet_id = ?");
                        $stmt->execute(array($pet_id));
                        $pet_result = $stmt->fetch();
                        if ($pet_result) {
                            $pet_name = $pet_result['name'];
                        }
                        
                        add_notification(
                            $vet_id,
                            'New Appointment Request',
                            "New appointment request for {$pet_name} on " . format_date($appointment_date, 'M d, Y') . " at " . date('g:i A', strtotime($appointment_time)),
                            'appointment'
                        );
                        
                        $success_message = 'Appointment request submitted successfully! The veterinarian will review and confirm your appointment.';
                        $_POST = array(); // Clear form
                    } else {
                        $error_message = 'Failed to book appointment. Please try again.';
                    }
                }
            }
        }
    }
}

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="book-appointment.php">Appointments</a>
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
                    <h1 class="h3 mb-0">Book Appointment</h1>
                    <p class="text-muted mb-0">Schedule a visit with a veterinarian for your pet</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="my-appointments.php" class="btn btn-outline-primary">
                        <i class="fas fa-calendar-alt me-2"></i>My Appointments
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if (count($user_pets) == 0): ?>
                    <div class="dashboard-card text-center">
                        <i class="fas fa-paw fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted mb-3">No Pets Found</h4>
                        <p class="text-muted mb-4">You need to add at least one pet before booking an appointment.</p>
                        <a href="../pets/add-pet.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add Your First Pet
                        </a>
                    </div>
                <?php else: ?>
                    <div class="dashboard-card">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                <div class="mt-2">
                                    <a href="my-appointments.php" class="btn btn-success btn-sm me-2">View My Appointments</a>
                                    <a href="book-appointment.php" class="btn btn-outline-primary btn-sm">Book Another</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($error_message): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="book-appointment.php">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            
                            <!-- Pet Selection -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="text-primary mb-3"><i class="fas fa-paw me-2"></i>Select Pet</h5>
                                </div>
                            </div>

                            <div class="form-group mb-4">
                                <label for="pet_id" class="form-label">Which pet needs care? <span class="text-danger">*</span></label>
                                <select class="form-control" id="pet_id" name="pet_id" required>
                                    <option value="">Select a pet</option>
                                    <?php foreach ($user_pets as $pet): ?>
                                        <option value="<?php echo $pet['pet_id']; ?>" 
                                                <?php echo (isset($_POST['pet_id']) && $_POST['pet_id'] == $pet['pet_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($pet['name'] . ' (' . $pet['species'] . ' - ' . $pet['breed'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Veterinarian Selection -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="text-primary mb-3"><i class="fas fa-user-md me-2"></i>Choose Veterinarian</h5>
                                </div>
                            </div>

                            <div class="form-group mb-4">
                                <label for="vet_id" class="form-label">Select Veterinarian <span class="text-danger">*</span></label>
                                <select class="form-control" id="vet_id" name="vet_id" required>
                                    <option value="">Choose a veterinarian</option>
                                    <?php foreach ($veterinarians as $vet): ?>
                                        <option value="<?php echo $vet['user_id']; ?>" 
                                                <?php echo (isset($_POST['vet_id']) && $_POST['vet_id'] == $vet['user_id']) ? 'selected' : ''; ?>>
                                            Dr. <?php echo htmlspecialchars($vet['name']); ?>
                                            <?php if ($vet['specialization']): ?>
                                                - <?php echo htmlspecialchars($vet['specialization']); ?>
                                            <?php endif; ?>
                                            <?php if ($vet['city']): ?>
                                                (<?php echo htmlspecialchars($vet['city'] . ', ' . $vet['state']); ?>)
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Appointment Details -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="text-primary mb-3"><i class="fas fa-calendar-alt me-2"></i>Appointment Details</h5>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="appointment_date" class="form-label">Preferred Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                               min="<?php echo date('Y-m-d'); ?>"
                                               value="<?php echo isset($_POST['appointment_date']) ? htmlspecialchars($_POST['appointment_date']) : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="appointment_time" class="form-label">Preferred Time <span class="text-danger">*</span></label>
                                        <select class="form-control" id="appointment_time" name="appointment_time" required>
                                            <option value="">Select time</option>
                                            <option value="09:00:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '09:00:00') ? 'selected' : ''; ?>>9:00 AM</option>
                                            <option value="09:30:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '09:30:00') ? 'selected' : ''; ?>>9:30 AM</option>
                                            <option value="10:00:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '10:00:00') ? 'selected' : ''; ?>>10:00 AM</option>
                                            <option value="10:30:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '10:30:00') ? 'selected' : ''; ?>>10:30 AM</option>
                                            <option value="11:00:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '11:00:00') ? 'selected' : ''; ?>>11:00 AM</option>
                                            <option value="11:30:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '11:30:00') ? 'selected' : ''; ?>>11:30 AM</option>
                                            <option value="14:00:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '14:00:00') ? 'selected' : ''; ?>>2:00 PM</option>
                                            <option value="14:30:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '14:30:00') ? 'selected' : ''; ?>>2:30 PM</option>
                                            <option value="15:00:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '15:00:00') ? 'selected' : ''; ?>>3:00 PM</option>
                                            <option value="15:30:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '15:30:00') ? 'selected' : ''; ?>>3:30 PM</option>
                                            <option value="16:00:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '16:00:00') ? 'selected' : ''; ?>>4:00 PM</option>
                                            <option value="16:30:00" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '16:30:00') ? 'selected' : ''; ?>>4:30 PM</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mb-4">
                                <label for="appointment_type" class="form-label">Appointment Type <span class="text-danger">*</span></label>
                                <select class="form-control" id="appointment_type" name="appointment_type" required>
                                    <option value="">Select type</option>
                                    <option value="checkup" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == 'checkup') ? 'selected' : ''; ?>>Regular Checkup</option>
                                    <option value="vaccination" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == 'vaccination') ? 'selected' : ''; ?>>Vaccination</option>
                                    <option value="consultation" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == 'consultation') ? 'selected' : ''; ?>>Consultation</option>
                                    <option value="surgery" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == 'surgery') ? 'selected' : ''; ?>>Surgery</option>
                                    <option value="emergency" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == 'emergency') ? 'selected' : ''; ?>>Emergency</option>
                                </select>
                            </div>

                            <div class="form-group mb-4">
                                <label for="reason" class="form-label">Reason for Visit</label>
                                <textarea class="form-control" id="reason" name="reason" rows="4"
                                          placeholder="Please describe the reason for this appointment, symptoms, or concerns..."><?php echo isset($_POST['reason']) ? htmlspecialchars($_POST['reason']) : ''; ?></textarea>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-between">
                                <a href="../../dashboard/owner-dashboard.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

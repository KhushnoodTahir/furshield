<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $name = sanitize_input($_POST['name']);
        $species = sanitize_input($_POST['species']);
        $breed = sanitize_input($_POST['breed']);
        $age = (int)$_POST['age'];
        $gender = sanitize_input($_POST['gender']);
        $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
        $color = sanitize_input($_POST['color']);
        $microchip_id = sanitize_input($_POST['microchip_id']);
        $medical_notes = sanitize_input($_POST['medical_notes']);
        
        // Validate required fields
        if (empty($name) || empty($species) || empty($gender)) {
            $error_message = 'Please fill in all required fields.';
        } elseif ($age < 0 || $age > 30) {
            $error_message = 'Please enter a valid age.';
        } else {
            $profile_image = null;
            
            // Handle file upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == UPLOAD_ERR_OK) {
                $upload_result = upload_file($_FILES['profile_image'], 'pets');
                if ($upload_result['success']) {
                    $profile_image = $upload_result['filename'];
                } else {
                    $error_message = $upload_result['message'];
                }
            }
            
            if (empty($error_message)) {
                $stmt = $db->prepare("
                    INSERT INTO pets (owner_id, name, species, breed, age, gender, weight, color, microchip_id, profile_image, medical_notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                if ($stmt->execute(array($user_id, $name, $species, $breed, $age, $gender, $weight, $color, $microchip_id, $profile_image, $medical_notes))) {
                    $success_message = 'Pet added successfully!';
                    
                    // Clear form data on success
                    $_POST = array();
                } else {
                    $error_message = 'Failed to add pet. Please try again.';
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
    <title>Add Pet - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link" href="manage-pets.php">My Pets</a>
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
                    <h1 class="h3 mb-0">Add New Pet</h1>
                    <p class="text-muted mb-0">Add your pet's information to start tracking their health and care</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="manage-pets.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to My Pets
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="dashboard-card">
                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            <div class="mt-2">
                                <a href="manage-pets.php" class="btn btn-success btn-sm me-2">View My Pets</a>
                                <a href="add-pet.php" class="btn btn-outline-primary btn-sm">Add Another Pet</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="add-pet.php" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <!-- Basic Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3"><i class="fas fa-paw me-2"></i>Basic Information</h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="name" class="form-label">Pet Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="species" class="form-label">Species <span class="text-danger">*</span></label>
                                    <select class="form-control" id="species" name="species" required>
                                        <option value="">Select Species</option>
                                        <option value="Dog" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Dog') ? 'selected' : ''; ?>>Dog</option>
                                        <option value="Cat" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Cat') ? 'selected' : ''; ?>>Cat</option>
                                        <option value="Bird" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Bird') ? 'selected' : ''; ?>>Bird</option>
                                        <option value="Fish" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Fish') ? 'selected' : ''; ?>>Fish</option>
                                        <option value="Rabbit" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Rabbit') ? 'selected' : ''; ?>>Rabbit</option>
                                        <option value="Hamster" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Hamster') ? 'selected' : ''; ?>>Hamster</option>
                                        <option value="Guinea Pig" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Guinea Pig') ? 'selected' : ''; ?>>Guinea Pig</option>
                                        <option value="Reptile" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Reptile') ? 'selected' : ''; ?>>Reptile</option>
                                        <option value="Other" <?php echo (isset($_POST['species']) && $_POST['species'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="breed" class="form-label">Breed</label>
                                    <input type="text" class="form-control" id="breed" name="breed" 
                                           value="<?php echo isset($_POST['breed']) ? htmlspecialchars($_POST['breed']) : ''; ?>"
                                           placeholder="e.g., Golden Retriever, Persian, etc.">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="age" class="form-label">Age (years)</label>
                                    <input type="number" class="form-control" id="age" name="age" min="0" max="30"
                                           value="<?php echo isset($_POST['age']) ? htmlspecialchars($_POST['age']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                                    <select class="form-control" id="gender" name="gender" required>
                                        <option value="">Select Gender</option>
                                        <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="weight" class="form-label">Weight (lbs)</label>
                                    <input type="number" class="form-control" id="weight" name="weight" step="0.1" min="0"
                                           value="<?php echo isset($_POST['weight']) ? htmlspecialchars($_POST['weight']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="color" class="form-label">Color/Markings</label>
                                    <input type="text" class="form-control" id="color" name="color" 
                                           value="<?php echo isset($_POST['color']) ? htmlspecialchars($_POST['color']) : ''; ?>"
                                           placeholder="e.g., Golden, Black and White, etc.">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="microchip_id" class="form-label">Microchip ID</label>
                                    <input type="text" class="form-control" id="microchip_id" name="microchip_id" 
                                           value="<?php echo isset($_POST['microchip_id']) ? htmlspecialchars($_POST['microchip_id']) : ''; ?>"
                                           placeholder="15-digit microchip number">
                                </div>
                            </div>
                        </div>

                        <!-- Profile Image -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3"><i class="fas fa-camera me-2"></i>Profile Photo</h5>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <label for="profile_image" class="form-label">Upload Photo</label>
                            <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                            <small class="text-muted">Accepted formats: JPG, PNG, GIF. Max size: 5MB</small>
                        </div>

                        <!-- Medical Notes -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3"><i class="fas fa-notes-medical me-2"></i>Medical Information</h5>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <label for="medical_notes" class="form-label">Medical Notes</label>
                            <textarea class="form-control" id="medical_notes" name="medical_notes" rows="4"
                                      placeholder="Any important medical information, allergies, special needs, etc."><?php echo isset($_POST['medical_notes']) ? htmlspecialchars($_POST['medical_notes']) : ''; ?></textarea>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-between">
                            <a href="manage-pets.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Add Pet
                            </button>
                        </div>
                    </form>
                </div>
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

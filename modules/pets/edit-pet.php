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

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        
        if (empty($name) || empty($species) || empty($gender) || $age < 0) {
            $error_message = 'Please fill in all required fields.';
        } else {
            // Handle file upload
            $profile_image = $pet['profile_image']; // Keep existing image by default
            
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $upload_result = handle_file_upload($_FILES['profile_image'], 'pets');
                if ($upload_result['success']) {
                    // Delete old image if it exists
                    if ($pet['profile_image'] && file_exists('../../uploads/pets/' . $pet['profile_image'])) {
                        unlink('../../uploads/pets/' . $pet['profile_image']);
                    }
                    $profile_image = $upload_result['filename'];
                } else {
                    $error_message = $upload_result['message'];
                }
            }
            
            if (empty($error_message)) {
                $stmt = $db->prepare("
                    UPDATE pets 
                    SET name = ?, species = ?, breed = ?, age = ?, gender = ?, weight = ?, 
                        color = ?, microchip_id = ?, medical_notes = ?, profile_image = ?
                    WHERE pet_id = ? AND owner_id = ?
                ");
                
                if ($stmt->execute(array($name, $species, $breed, $age, $gender, $weight, $color, $microchip_id, $medical_notes, $profile_image, $pet_id, $user_id))) {
                    $success_message = 'Pet profile updated successfully!';
                    // Refresh pet data
                    $stmt = $db->prepare("SELECT * FROM pets WHERE pet_id = ? AND owner_id = ?");
                    $stmt->execute(array($pet_id, $user_id));
                    $pet = $stmt->fetch();
                } else {
                    $error_message = 'Failed to update pet profile. Please try again.';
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
    <title>Edit <?php echo htmlspecialchars($pet['name']); ?> - <?php echo SITE_NAME; ?></title>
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
                    <h1 class="h3 mb-0">Edit <?php echo htmlspecialchars($pet['name']); ?></h1>
                    <p class="text-muted mb-0">Update your pet's profile information</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="view-pet.php?id=<?php echo $pet_id; ?>" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-eye me-2"></i>View Profile
                    </a>
                    <a href="manage-pets.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Pets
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
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="editPetForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <!-- Current Profile Image -->
                        <div class="text-center mb-4">
                            <div class="current-image mb-3">
                                <?php if ($pet['profile_image']): ?>
                                    <img src="../../uploads/pets/<?php echo htmlspecialchars($pet['profile_image']); ?>" 
                                         class="pet-avatar" alt="<?php echo htmlspecialchars($pet['name']); ?>" 
                                         style="width: 120px; height: 120px;" id="currentImage">
                                <?php else: ?>
                                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                                         style="width: 120px; height: 120px;" id="currentImage">
                                        <i class="fas fa-paw fa-2x"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h5><?php echo htmlspecialchars($pet['name']); ?></h5>
                        </div>

                        <div class="row">
                            <!-- Basic Information -->
                            <div class="col-md-6">
                                <h6 class="mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">Pet Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($pet['name']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="species" class="form-label">Species *</label>
                                    <select class="form-control" id="species" name="species" required>
                                        <option value="">Select Species</option>
                                        <option value="dog" <?php echo $pet['species'] == 'dog' ? 'selected' : ''; ?>>Dog</option>
                                        <option value="cat" <?php echo $pet['species'] == 'cat' ? 'selected' : ''; ?>>Cat</option>
                                        <option value="bird" <?php echo $pet['species'] == 'bird' ? 'selected' : ''; ?>>Bird</option>
                                        <option value="rabbit" <?php echo $pet['species'] == 'rabbit' ? 'selected' : ''; ?>>Rabbit</option>
                                        <option value="fish" <?php echo $pet['species'] == 'fish' ? 'selected' : ''; ?>>Fish</option>
                                        <option value="reptile" <?php echo $pet['species'] == 'reptile' ? 'selected' : ''; ?>>Reptile</option>
                                        <option value="other" <?php echo $pet['species'] == 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="breed" class="form-label">Breed</label>
                                    <input type="text" class="form-control" id="breed" name="breed" 
                                           value="<?php echo htmlspecialchars($pet['breed']); ?>" 
                                           placeholder="e.g., Golden Retriever, Persian">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="age" class="form-label">Age (years) *</label>
                                            <input type="number" class="form-control" id="age" name="age" 
                                                   value="<?php echo $pet['age']; ?>" min="0" max="50" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="gender" class="form-label">Gender *</label>
                                            <select class="form-control" id="gender" name="gender" required>
                                                <option value="">Select Gender</option>
                                                <option value="male" <?php echo $pet['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                                                <option value="female" <?php echo $pet['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Additional Details -->
                            <div class="col-md-6">
                                <h6 class="mb-3"><i class="fas fa-clipboard-list me-2"></i>Additional Details</h6>
                                
                                <div class="mb-3">
                                    <label for="weight" class="form-label">Weight (lbs)</label>
                                    <input type="number" class="form-control" id="weight" name="weight" 
                                           value="<?php echo $pet['weight']; ?>" step="0.1" min="0" 
                                           placeholder="e.g., 25.5">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="color" class="form-label">Color/Markings</label>
                                    <input type="text" class="form-control" id="color" name="color" 
                                           value="<?php echo htmlspecialchars($pet['color']); ?>" 
                                           placeholder="e.g., Brown and White">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="microchip_id" class="form-label">Microchip ID</label>
                                    <input type="text" class="form-control" id="microchip_id" name="microchip_id" 
                                           value="<?php echo htmlspecialchars($pet['microchip_id']); ?>" 
                                           placeholder="e.g., 123456789012345">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="profile_image" class="form-label">Update Profile Photo</label>
                                    <input type="file" class="form-control" id="profile_image" name="profile_image" 
                                           accept="image/*" onchange="previewImage(this)">
                                    <small class="form-text text-muted">
                                        Choose a new photo to update the current one. Leave empty to keep current photo.
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Medical Notes -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6 class="mb-3"><i class="fas fa-notes-medical me-2"></i>Medical Notes</h6>
                                <div class="mb-3">
                                    <label for="medical_notes" class="form-label">Medical History & Notes</label>
                                    <textarea class="form-control" id="medical_notes" name="medical_notes" rows="4" 
                                              placeholder="Any medical conditions, allergies, medications, or special care instructions..."><?php echo htmlspecialchars($pet['medical_notes']); ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="view-pet.php?id=<?php echo $pet_id; ?>" class="btn btn-outline-secondary me-md-2">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Pet Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const currentImage = document.getElementById('currentImage');
                    if (currentImage.tagName === 'IMG') {
                        currentImage.src = e.target.result;
                    } else {
                        // Replace the placeholder div with an img
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'pet-avatar';
                        img.style.width = '120px';
                        img.style.height = '120px';
                        img.id = 'currentImage';
                        currentImage.parentNode.replaceChild(img, currentImage);
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Form validation
        document.getElementById('editPetForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const species = document.getElementById('species').value;
            const age = document.getElementById('age').value;
            const gender = document.getElementById('gender').value;
            
            if (!name || !species || !age || !gender) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'danger');
                return false;
            }
            
            if (age < 0 || age > 50) {
                e.preventDefault();
                showAlert('Please enter a valid age between 0 and 50 years.', 'danger');
                return false;
            }
        });
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

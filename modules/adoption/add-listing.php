<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('shelter'));

$user_id = get_user_id();
$db = get_db_connection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_name = sanitize_input($_POST['pet_name']);
    $species = sanitize_input($_POST['species']);
    $breed = sanitize_input($_POST['breed']);
    $age = (int)$_POST['age'];
    $gender = sanitize_input($_POST['gender']);
    $size = sanitize_input($_POST['size']);
    $color = sanitize_input($_POST['color']);
    $description = sanitize_input($_POST['description']);
    $medical_status = sanitize_input($_POST['medical_status']);
    $behavior_notes = sanitize_input($_POST['behavior_notes']);
    $adoption_fee = (float)$_POST['adoption_fee'];
    $is_vaccinated = isset($_POST['is_vaccinated']) ? 1 : 0;
    $is_spayed_neutered = isset($_POST['is_spayed_neutered']) ? 1 : 0;
    
    $errors = array();
    
    // Validation
    if (empty($pet_name)) {
        $errors[] = "Pet name is required";
    }
    if (empty($species)) {
        $errors[] = "Species is required";
    }
    if (empty($gender)) {
        $errors[] = "Gender is required";
    }
    if (empty($size)) {
        $errors[] = "Size is required";
    }
    if ($adoption_fee < 0) {
        $errors[] = "Adoption fee cannot be negative";
    }
    
    // Handle file upload
    $listing_image = null;
    if (isset($_FILES['listing_image']) && $_FILES['listing_image']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_file($_FILES['listing_image'], 'adoption');
        if ($upload_result['success']) {
            $listing_image = $upload_result['filename'];
        } else {
            $errors[] = $upload_result['message'];
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO adoption_listings 
                (shelter_id, pet_name, species, breed, age, gender, size, color, description, 
                 medical_status, behavior_notes, adoption_fee, listing_image, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')
            ");
            
            $result = $stmt->execute(array(
                $user_id, $pet_name, $species, $breed, $age, $gender, $size, $color,
                $description, $medical_status, $behavior_notes, $adoption_fee, $listing_image
            ));
            
            if ($result) {
                $success_message = "Adoption listing created successfully!";
                // Clear form data
                $_POST = array();
            } else {
                $errors[] = "Failed to create listing. Please try again.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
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
    <title>Add Adoption Listing - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .form-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .section-title {
            color: #007bff;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .image-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            margin-top: 10px;
        }
        .required {
            color: #dc3545;
        }
        .form-help {
            font-size: 0.875rem;
            color: #6c757d;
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
                        <a class="nav-link" href="../../dashboard/shelter-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-listings.php">Manage Listings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="applications.php">Applications</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="browse.php">Browse Adoptions</a>
                    </li>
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
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-plus-circle me-2"></i>Add New Adoption Listing</h2>
                        <p class="text-muted mb-0">Create a new listing to help find homes for animals</p>
                    </div>
                    <a href="manage-listings.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Listings
                    </a>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-paw me-2"></i>Basic Information</h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="pet_name" class="form-label">Pet Name <span class="required">*</span></label>
                                <input type="text" class="form-control" id="pet_name" name="pet_name" 
                                       value="<?php echo htmlspecialchars($_POST['pet_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="species" class="form-label">Species <span class="required">*</span></label>
                                <select class="form-select" id="species" name="species" required>
                                    <option value="">Select Species</option>
                                    <option value="dog" <?php echo (($_POST['species'] ?? '') === 'dog') ? 'selected' : ''; ?>>Dog</option>
                                    <option value="cat" <?php echo (($_POST['species'] ?? '') === 'cat') ? 'selected' : ''; ?>>Cat</option>
                                    <option value="bird" <?php echo (($_POST['species'] ?? '') === 'bird') ? 'selected' : ''; ?>>Bird</option>
                                    <option value="rabbit" <?php echo (($_POST['species'] ?? '') === 'rabbit') ? 'selected' : ''; ?>>Rabbit</option>
                                    <option value="other" <?php echo (($_POST['species'] ?? '') === 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="breed" class="form-label">Breed</label>
                                <input type="text" class="form-control" id="breed" name="breed" 
                                       value="<?php echo htmlspecialchars($_POST['breed'] ?? ''); ?>"
                                       placeholder="e.g., Labrador Mix, Domestic Shorthair">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="age" class="form-label">Age (years)</label>
                                <input type="number" class="form-control" id="age" name="age" min="0" max="30"
                                       value="<?php echo htmlspecialchars($_POST['age'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="gender" class="form-label">Gender <span class="required">*</span></label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo (($_POST['gender'] ?? '') === 'male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo (($_POST['gender'] ?? '') === 'female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="size" class="form-label">Size <span class="required">*</span></label>
                                <select class="form-select" id="size" name="size" required>
                                    <option value="">Select Size</option>
                                    <option value="small" <?php echo (($_POST['size'] ?? '') === 'small') ? 'selected' : ''; ?>>Small</option>
                                    <option value="medium" <?php echo (($_POST['size'] ?? '') === 'medium') ? 'selected' : ''; ?>>Medium</option>
                                    <option value="large" <?php echo (($_POST['size'] ?? '') === 'large') ? 'selected' : ''; ?>>Large</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="color" class="form-label">Color</label>
                                <input type="text" class="form-control" id="color" name="color" 
                                       value="<?php echo htmlspecialchars($_POST['color'] ?? ''); ?>"
                                       placeholder="e.g., Black, Brown, Tabby">
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-align-left me-2"></i>Description & Details</h4>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                      placeholder="Tell potential adopters about this pet's personality, habits, and what makes them special..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <div class="form-help">Describe the pet's personality, energy level, and ideal home environment.</div>
                        </div>
                        <div class="mb-3">
                            <label for="behavior_notes" class="form-label">Behavior Notes</label>
                            <textarea class="form-control" id="behavior_notes" name="behavior_notes" rows="3"
                                      placeholder="Any behavioral notes, training status, or special considerations..."><?php echo htmlspecialchars($_POST['behavior_notes'] ?? ''); ?></textarea>
                            <div class="form-help">Include information about training, socialization, and any behavioral considerations.</div>
                        </div>
                    </div>

                    <!-- Health Information -->
                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-heartbeat me-2"></i>Health Information</h4>
                        <div class="mb-3">
                            <label for="medical_status" class="form-label">Medical Status</label>
                            <textarea class="form-control" id="medical_status" name="medical_status" rows="3"
                                      placeholder="Current health status, any medical conditions, medications, or special needs..."><?php echo htmlspecialchars($_POST['medical_status'] ?? ''); ?></textarea>
                            <div class="form-help">Include vaccination status, spay/neuter status, and any ongoing medical needs.</div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_vaccinated" name="is_vaccinated" 
                                           <?php echo isset($_POST['is_vaccinated']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_vaccinated">
                                        <i class="fas fa-syringe me-1"></i>Up to date on vaccinations
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_spayed_neutered" name="is_spayed_neutered"
                                           <?php echo isset($_POST['is_spayed_neutered']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_spayed_neutered">
                                        <i class="fas fa-check-circle me-1"></i>Spayed/Neutered
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Photo & Adoption Fee -->
                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-camera me-2"></i>Photo & Adoption Details</h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="listing_image" class="form-label">Pet Photo</label>
                                <input type="file" class="form-control" id="listing_image" name="listing_image" 
                                       accept="image/*" onchange="previewImage(this)">
                                <div class="form-help">Upload a clear, high-quality photo of the pet. JPG, PNG, or GIF format.</div>
                                <img id="image_preview" class="image-preview" style="display: none;">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="adoption_fee" class="form-label">Adoption Fee ($)</label>
                                <input type="number" class="form-control" id="adoption_fee" name="adoption_fee" 
                                       min="0" step="0.01" value="<?php echo htmlspecialchars($_POST['adoption_fee'] ?? '0'); ?>">
                                <div class="form-help">Set to 0 for free adoption. Fee helps cover medical care and shelter costs.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-section">
                        <div class="d-flex justify-content-between">
                            <a href="manage-listings.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Create Listing
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage(input) {
            const preview = document.getElementById('image_preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }
    </script>
</body>
</html>

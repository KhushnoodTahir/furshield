<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$age_group = isset($_GET['age_group']) ? sanitize_input($_GET['age_group']) : '';
$size = isset($_GET['size']) ? sanitize_input($_GET['size']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query
$where_conditions = array("a.status = 'available'");
$params = array();

if (!empty($search)) {
    $where_conditions[] = "(a.name LIKE ? OR a.description LIKE ? OR a.breed LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($species)) {
    $where_conditions[] = "a.species = ?";
    $params[] = $species;
}

if (!empty($age_group)) {
    switch ($age_group) {
        case 'young':
            $where_conditions[] = "a.age <= 2";
            break;
        case 'adult':
            $where_conditions[] = "a.age BETWEEN 3 AND 7";
            break;
        case 'senior':
            $where_conditions[] = "a.age >= 8";
            break;
    }
}

if (!empty($size)) {
    $where_conditions[] = "a.size = ?";
    $params[] = $size;
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM adoption_listings a JOIN users u ON a.shelter_id = u.user_id WHERE $where_clause";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_animals = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_animals, $page);

// Get adoption listings
$query = "
    SELECT a.*, u.name as shelter_name, u.city, u.state 
    FROM adoption_listings a 
    JOIN users u ON a.shelter_id = u.user_id 
    WHERE $where_clause 
    ORDER BY a.created_date DESC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$animals = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Adoption - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link" href="../appointments/book-appointment.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../products/catalog.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="browse.php">Adoption</a>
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
                    <h1 class="h3 mb-0">Pet Adoption</h1>
                    <p class="text-muted mb-0">Find your perfect companion</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="my-applications.php" class="btn btn-outline-primary">
                        <i class="fas fa-file-alt me-2"></i>My Applications
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Search and Filters -->
        <div class="dashboard-card mb-4">
            <form method="GET" action="browse.php" class="row g-3">
                <div class="col-md-4">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="form-control search-input" name="search" 
                               placeholder="Search by name, breed, or description..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="species">
                        <option value="">All Species</option>
                        <option value="dog" <?php echo $species == 'dog' ? 'selected' : ''; ?>>Dogs</option>
                        <option value="cat" <?php echo $species == 'cat' ? 'selected' : ''; ?>>Cats</option>
                        <option value="bird" <?php echo $species == 'bird' ? 'selected' : ''; ?>>Birds</option>
                        <option value="rabbit" <?php echo $species == 'rabbit' ? 'selected' : ''; ?>>Rabbits</option>
                        <option value="other" <?php echo $species == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="age_group">
                        <option value="">All Ages</option>
                        <option value="young" <?php echo $age_group == 'young' ? 'selected' : ''; ?>>Young (0-2 years)</option>
                        <option value="adult" <?php echo $age_group == 'adult' ? 'selected' : ''; ?>>Adult (3-7 years)</option>
                        <option value="senior" <?php echo $age_group == 'senior' ? 'selected' : ''; ?>>Senior (8+ years)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="size">
                        <option value="">All Sizes</option>
                        <option value="small" <?php echo $size == 'small' ? 'selected' : ''; ?>>Small</option>
                        <option value="medium" <?php echo $size == 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="large" <?php echo $size == 'large' ? 'selected' : ''; ?>>Large</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="browse.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>

        <!-- Animals Grid -->
        <?php if (count($animals) > 0): ?>
            <div class="row">
                <?php foreach ($animals as $animal): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 adoption-card">
                            <?php if ($animal['photo']): ?>
                                <img src="../../uploads/adoption/<?php echo htmlspecialchars($animal['photo'] ?? ''); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($animal['name'] ?? 'Pet Photo'); ?>" style="height: 250px; object-fit: cover;">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 250px;">
                                    <i class="fas fa-paw fa-4x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($animal['name'] ?? 'Unnamed Pet'); ?></h5>
                                    <span class="badge bg-primary"><?php echo ucfirst($animal['species'] ?? 'Unknown'); ?></span>
                                </div>
                                
                                <div class="animal-info mb-3">
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <small class="text-muted d-block">Age</small>
                                            <strong><?php echo htmlspecialchars($animal['age'] ?? 'Unknown'); ?> years</strong>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted d-block">Size</small>
                                            <strong><?php echo ucfirst($animal['size'] ?? 'Unknown'); ?></strong>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted d-block">Gender</small>
                                            <strong><?php echo ucfirst($animal['gender'] ?? 'Unknown'); ?></strong>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($animal['breed'])): ?>
                                    <p class="text-muted small mb-2">
                                        <i class="fas fa-tag me-1"></i>Breed: <?php echo htmlspecialchars($animal['breed'] ?? 'Mixed'); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <p class="card-text flex-grow-1">
                                    <?php 
                                    $description = $animal['description'] ?? 'No description available.';
                                    echo htmlspecialchars(substr($description, 0, 120)) . (strlen($description) > 120 ? '...' : ''); 
                                    ?>
                                </p>
                                
                                <!-- Health Status -->
                                <div class="mb-3">
                                    <div class="row">
                                        <div class="col-6">
                                            <?php if (!empty($animal['is_vaccinated'])): ?>
                                                <small class="text-success"><i class="fas fa-check-circle me-1"></i>Vaccinated</small>
                                            <?php else: ?>
                                                <small class="text-warning"><i class="fas fa-exclamation-circle me-1"></i>Not Vaccinated</small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-6">
                                            <?php if (!empty($animal['is_spayed_neutered'])): ?>
                                                <small class="text-success"><i class="fas fa-check-circle me-1"></i>Spayed/Neutered</small>
                                            <?php else: ?>
                                                <small class="text-warning"><i class="fas fa-exclamation-circle me-1"></i>Not Fixed</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Shelter Info -->
                                <div class="shelter-info mb-3 p-2 bg-light rounded">
                                    <small class="text-muted">
                                        <i class="fas fa-home me-1"></i>
                                        <?php echo htmlspecialchars($animal['shelter_name'] ?? 'Unknown Shelter'); ?>
                                        <?php if (!empty($animal['city']) && !empty($animal['state'])): ?>
                                            <br><i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars(($animal['city'] ?? '') . ', ' . ($animal['state'] ?? '')); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                
                                <div class="mt-auto">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary" onclick="viewAnimal(<?php echo $animal['listing_id'] ?? 0; ?>)">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </button>
                                        <button class="btn btn-success" onclick="applyForAdoption(<?php echo $animal['listing_id'] ?? 0; ?>)">
                                            <i class="fas fa-heart me-1"></i>Apply to Adopt
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <nav aria-label="Adoption pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_previous']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>&age_group=<?php echo urlencode($age_group); ?>&size=<?php echo urlencode($size); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>&age_group=<?php echo urlencode($age_group); ?>&size=<?php echo urlencode($size); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>&age_group=<?php echo urlencode($age_group); ?>&size=<?php echo urlencode($size); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php else: ?>
            <!-- Empty State -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-paw fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Animals Found</h4>
                <p class="text-muted mb-4">
                    <?php if (!empty($search) || !empty($species) || !empty($age_group) || !empty($size)): ?>
                        No animals match your search criteria. Try adjusting your filters.
                    <?php else: ?>
                        No animals are currently available for adoption.
                    <?php endif; ?>
                </p>
                <?php if (!empty($search) || !empty($species) || !empty($age_group) || !empty($size)): ?>
                    <a href="browse.php" class="btn btn-primary">
                        <i class="fas fa-paw me-2"></i>View All Animals
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Animal Details Modal -->
    <div class="modal fade" id="animalModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="animalModalTitle">Animal Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="animalModalBody">
                    <!-- Animal details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Application Modal -->
    <div class="modal fade" id="applicationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adoption Application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="applicationForm">
                    <div class="modal-body">
                        <input type="hidden" id="applicationListingId" name="listing_id">
                        
                        <div class="mb-3">
                            <label for="experience" class="form-label">Pet Ownership Experience</label>
                            <textarea class="form-control" id="experience" name="experience" rows="3" 
                                      placeholder="Tell us about your experience with pets..." required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="living_situation" class="form-label">Living Situation</label>
                            <textarea class="form-control" id="living_situation" name="living_situation" rows="3" 
                                      placeholder="Describe your home environment, yard, other pets, etc..." required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="reason" class="form-label">Why do you want to adopt this pet?</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" 
                                      placeholder="Tell us why you're interested in this particular animal..." required></textarea>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the adoption terms and conditions and understand that this application will be reviewed by the shelter.
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        
        function viewAnimal(listingId) {
            fetch(siteUrl + '/api/adoption.php?action=get_animal&id=' + listingId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const animal = data.animal;
                    document.getElementById('animalModalTitle').textContent = animal.name;
                    document.getElementById('animalModalBody').innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                ${animal.photo ? 
                                    `<img src="${siteUrl}/uploads/adoption/${animal.photo}" class="img-fluid rounded mb-3" alt="${animal.name}">` :
                                    '<div class="bg-light p-5 text-center rounded mb-3"><i class="fas fa-paw fa-4x text-muted"></i></div>'
                                }
                                <div class="shelter-contact p-3 bg-light rounded">
                                    <h6><i class="fas fa-home me-2"></i>Shelter Information</h6>
                                    <p class="mb-1"><strong>${animal.shelter_name}</strong></p>
                                    ${animal.city && animal.state ? `<p class="mb-1">${animal.city}, ${animal.state}</p>` : ''}
                                    ${animal.shelter_phone ? `<p class="mb-1"><i class="fas fa-phone me-1"></i> ${animal.shelter_phone}</p>` : ''}
                                    ${animal.shelter_email ? `<p class="mb-0"><i class="fas fa-envelope me-1"></i> ${animal.shelter_email}</p>` : ''}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="animal-details">
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <strong>Species:</strong><br>
                                            <span class="badge bg-primary">${animal.species}</span>
                                        </div>
                                        <div class="col-6">
                                            <strong>Breed:</strong><br>
                                            ${animal.breed || 'Mixed/Unknown'}
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-4">
                                            <strong>Age:</strong><br>
                                            ${animal.age} years
                                        </div>
                                        <div class="col-4">
                                            <strong>Size:</strong><br>
                                            ${animal.size}
                                        </div>
                                        <div class="col-4">
                                            <strong>Gender:</strong><br>
                                            ${animal.gender}
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <strong>Vaccinated:</strong><br>
                                            ${animal.is_vaccinated ? '<span class="text-success"><i class="fas fa-check"></i> Yes</span>' : '<span class="text-warning"><i class="fas fa-times"></i> No</span>'}
                                        </div>
                                        <div class="col-6">
                                            <strong>Spayed/Neutered:</strong><br>
                                            ${animal.is_spayed_neutered ? '<span class="text-success"><i class="fas fa-check"></i> Yes</span>' : '<span class="text-warning"><i class="fas fa-times"></i> No</span>'}
                                        </div>
                                    </div>
                                    ${animal.special_needs ? `<div class="mb-3"><strong>Special Needs:</strong><br><span class="text-info">${animal.special_needs}</span></div>` : ''}
                                    <div class="mb-3">
                                        <strong>Description:</strong><br>
                                        ${animal.description}
                                    </div>
                                    <div class="d-grid">
                                        <button class="btn btn-success" onclick="applyForAdoption(${animal.listing_id}); bootstrap.Modal.getInstance(document.getElementById('animalModal')).hide();">
                                            <i class="fas fa-heart me-1"></i>Apply to Adopt ${animal.name}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    new bootstrap.Modal(document.getElementById('animalModal')).show();
                } else {
                    showAlert('Error loading animal details', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function applyForAdoption(listingId) {
            document.getElementById('applicationListingId').value = listingId;
            document.getElementById('applicationForm').reset();
            document.getElementById('applicationListingId').value = listingId; // Reset clears this, so set it again
            new bootstrap.Modal(document.getElementById('applicationModal')).show();
        }
        
        document.getElementById('applicationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            data.action = 'submit_application';
            
            fetch(siteUrl + '/api/adoption.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('applicationModal')).hide();
                    showAlert('Application submitted successfully! The shelter will review your application and contact you soon.', 'success');
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        });
    </script>
    <script src="../../assets/js/main.js"></script>
    
    <style>
        .adoption-card {
            transition: transform 0.2s ease-in-out;
        }
        
        .adoption-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .animal-info {
            background: #f8f9fa;
            padding: 0.75rem;
            border-radius: 0.375rem;
        }
        
        .shelter-info {
            font-size: 0.85rem;
        }
        
        .animal-details .row {
            margin-bottom: 0.5rem;
        }
        
        .shelter-contact {
            font-size: 0.9rem;
        }
    </style>
</body>
</html>

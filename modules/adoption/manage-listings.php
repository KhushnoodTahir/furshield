<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('shelter'));

$user_id = get_user_id();
$db = get_db_connection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = sanitize_input($_POST['action']);
        $listing_id = (int)$_POST['listing_id'];
        
        // Verify listing belongs to this shelter
        $stmt = $db->prepare("SELECT listing_id FROM adoption_listings WHERE listing_id = ? AND shelter_id = ?");
        $stmt->execute(array($listing_id, $user_id));
        
        if ($stmt->fetch()) {
            switch ($action) {
                case 'update_status':
                    $status = sanitize_input($_POST['status']);
                    $valid_statuses = array('available', 'pending', 'adopted', 'unavailable');
                    
                    if (in_array($status, $valid_statuses)) {
                        $update_stmt = $db->prepare("UPDATE adoption_listings SET status = ?, updated_date = NOW() WHERE listing_id = ?");
                        $update_stmt->execute(array($status, $listing_id));
                        $success_message = "Listing status updated successfully!";
                    }
                    break;
                    
                case 'delete':
                    $delete_stmt = $db->prepare("DELETE FROM adoption_listings WHERE listing_id = ?");
                    $delete_stmt->execute(array($listing_id));
                    $success_message = "Listing deleted successfully!";
                    break;
            }
        }
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query
$where_conditions = array("al.shelter_id = ?");
$params = array($user_id);

if (!empty($search)) {
    $where_conditions[] = "(al.name LIKE ? OR al.description LIKE ? OR al.breed LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status)) {
    $where_conditions[] = "al.status = ?";
    $params[] = $status;
}

if (!empty($species)) {
    $where_conditions[] = "al.species = ?";
    $params[] = $species;
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM adoption_listings al WHERE $where_clause";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_listings = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_listings, $page);

// Get adoption listings
$query = "
    SELECT al.*, 
           (SELECT COUNT(*) FROM adoption_applications WHERE listing_id = al.listing_id) as application_count,
           (SELECT COUNT(*) FROM adoption_applications WHERE listing_id = al.listing_id AND status = 'pending') as pending_applications
    FROM adoption_listings al 
    WHERE $where_clause 
    ORDER BY al.created_date DESC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$listings = $stmt->fetchAll();

// Get available species for filter
$species_query = "SELECT DISTINCT species FROM adoption_listings WHERE shelter_id = ? ORDER BY species ASC";
$stmt = $db->prepare($species_query);
$stmt->execute(array($user_id));
$available_species = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Listings - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .listing-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
        }
        .listing-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .status-available { border-left-color: #28a745; }
        .status-pending { border-left-color: #ffc107; }
        .status-adopted { border-left-color: #6c757d; }
        .status-unavailable { border-left-color: #dc3545; }
        .animal-photo {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
        }
        .stats-badge {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            margin: 2px;
        }
        .quick-actions .btn {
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
                        <a class="nav-link" href="../../dashboard/shelter-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage-listings.php">Manage Listings</a>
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

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-list-alt me-2"></i>Manage Adoption Listings</h2>
                        <p class="text-muted mb-0">Manage your shelter's adoption listings and applications</p>
                    </div>
                    <div>
                        <a href="add-listing.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add New Listing
                        </a>
                    </div>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Search and Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Search by name, breed, or description..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="adopted" <?php echo $status === 'adopted' ? 'selected' : ''; ?>>Adopted</option>
                                    <option value="unavailable" <?php echo $status === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="species" class="form-label">Species</label>
                                <select class="form-select" id="species" name="species">
                                    <option value="">All Species</option>
                                    <?php foreach ($available_species as $spec): ?>
                                        <option value="<?php echo htmlspecialchars($spec['species']); ?>" 
                                                <?php echo $species === $spec['species'] ? 'selected' : ''; ?>>
                                            <?php echo ucfirst(htmlspecialchars($spec['species'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="manage-listings.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Listings -->
                <?php if (empty($listings)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-paw fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No listings found</h4>
                        <p class="text-muted">No adoption listings match your current filters.</p>
                        <a href="add-listing.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Create Your First Listing
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($listings as $listing): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card listing-card status-<?php echo $listing['status']; ?>">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">
                                            <i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($listing['name'] ?? 'Unnamed Pet'); ?>
                                        </h6>
                                        <span class="badge bg-<?php 
                                            echo $listing['status'] === 'available' ? 'success' : 
                                                ($listing['status'] === 'pending' ? 'warning' : 
                                                ($listing['status'] === 'adopted' ? 'secondary' : 'danger')); 
                                        ?>">
                                            <?php echo ucfirst($listing['status'] ?? 'Unknown'); ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex">
                                            <!-- Animal Photo -->
                                            <div class="me-3">
                                                <?php if (!empty($listing['photo'])): ?>
                                                    <img src="../../uploads/adoption/<?php echo htmlspecialchars($listing['photo']); ?>" 
                                                         alt="<?php echo htmlspecialchars($listing['name'] ?? 'Pet'); ?>" 
                                                         class="animal-photo">
                                                <?php else: ?>
                                                    <div class="animal-photo bg-light d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-paw fa-2x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Animal Details -->
                                            <div class="flex-grow-1">
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                                        <small class="text-muted">Species:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($listing['species'] ?? 'Unknown')); ?></strong>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted">Breed:</small><br>
                                                        <strong><?php echo htmlspecialchars($listing['breed'] ?? 'Mixed'); ?></strong>
                                                    </div>
                                                </div>

                                                <div class="row mb-2">
                                                    <div class="col-4">
                                                        <small class="text-muted">Age:</small><br>
                                                        <strong><?php echo htmlspecialchars($listing['age'] ?? 'Unknown'); ?> years</strong>
                                                    </div>
                                                    <div class="col-4">
                                                        <small class="text-muted">Size:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($listing['size'] ?? 'Unknown')); ?></strong>
                                                    </div>
                                                    <div class="col-4">
                                                        <small class="text-muted">Gender:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($listing['gender'] ?? 'Unknown')); ?></strong>
                                                    </div>
                                                </div>

                                                <!-- Statistics -->
                                                <div class="mb-3">
                                                    <span class="stats-badge">
                                                        <i class="fas fa-file-alt me-1"></i><?php echo $listing['application_count']; ?> Applications
                                                    </span>
                                                    <?php if ($listing['pending_applications'] > 0): ?>
                                                        <span class="stats-badge bg-warning">
                                                            <i class="fas fa-clock me-1"></i><?php echo $listing['pending_applications']; ?> Pending
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Description -->
                                                <?php if (!empty($listing['description'])): ?>
                                                    <p class="text-muted small mb-2">
                                                        <?php echo htmlspecialchars(substr($listing['description'], 0, 100)) . (strlen($listing['description']) > 100 ? '...' : ''); ?>
                                                    </p>
                                                <?php endif; ?>

                                                <!-- Quick Actions -->
                                                <div class="quick-actions">
                                                    <a href="edit-listing.php?id=<?php echo $listing['listing_id']; ?>" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="fas fa-edit me-1"></i>Edit
                                                    </a>
                                                    <a href="view-applications.php?listing_id=<?php echo $listing['listing_id']; ?>" 
                                                       class="btn btn-info btn-sm">
                                                        <i class="fas fa-eye me-1"></i>View Applications
                                                    </a>
                                                    
                                                    <!-- Status Update -->
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" 
                                                                data-bs-toggle="dropdown">
                                                            <i class="fas fa-cog me-1"></i>Status
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="update_status">
                                                                    <input type="hidden" name="listing_id" value="<?php echo $listing['listing_id']; ?>">
                                                                    <input type="hidden" name="status" value="available">
                                                                    <button type="submit" class="dropdown-item">
                                                                        <i class="fas fa-check-circle text-success me-2"></i>Available
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="update_status">
                                                                    <input type="hidden" name="listing_id" value="<?php echo $listing['listing_id']; ?>">
                                                                    <input type="hidden" name="status" value="pending">
                                                                    <button type="submit" class="dropdown-item">
                                                                        <i class="fas fa-clock text-warning me-2"></i>Pending
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="update_status">
                                                                    <input type="hidden" name="listing_id" value="<?php echo $listing['listing_id']; ?>">
                                                                    <input type="hidden" name="status" value="adopted">
                                                                    <button type="submit" class="dropdown-item">
                                                                        <i class="fas fa-heart text-secondary me-2"></i>Adopted
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="update_status">
                                                                    <input type="hidden" name="listing_id" value="<?php echo $listing['listing_id']; ?>">
                                                                    <input type="hidden" name="status" value="unavailable">
                                                                    <button type="submit" class="dropdown-item">
                                                                        <i class="fas fa-times-circle text-danger me-2"></i>Unavailable
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this listing? This action cannot be undone.')">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <input type="hidden" name="listing_id" value="<?php echo $listing['listing_id']; ?>">
                                                                    <button type="submit" class="dropdown-item text-danger">
                                                                        <i class="fas fa-trash me-2"></i>Delete
                                                                    </button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer text-muted">
                                        <small>
                                            <i class="fas fa-calendar me-1"></i>
                                            Created: <?php echo date('M j, Y', strtotime($listing['created_date'])); ?>
                                            <?php if ($listing['updated_date'] && $listing['updated_date'] !== $listing['created_date']): ?>
                                                | Updated: <?php echo date('M j, Y', strtotime($listing['updated_date'])); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Listings pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($pagination['current_page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&species=<?php echo urlencode($species); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&species=<?php echo urlencode($species); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&species=<?php echo urlencode($species); ?>">Next</a>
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

<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('shelter'));

$user_id = get_user_id();
$db = get_db_connection();

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$date_from = isset($_GET['date_from']) ? sanitize_input($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize_input($_GET['date_to']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query for adopted pets
$where_conditions = array("al.shelter_id = ?", "al.status = 'adopted'");
$params = array($user_id);

if (!empty($search)) {
    $where_conditions[] = "(al.pet_name LIKE ? OR al.breed LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($species)) {
    $where_conditions[] = "al.species = ?";
    $params[] = $species;
}

if (!empty($date_from)) {
    $where_conditions[] = "al.updated_date >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $where_conditions[] = "al.updated_date <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "
    SELECT COUNT(*) as total 
    FROM adoption_listings al 
    LEFT JOIN adoption_applications aa ON al.listing_id = aa.listing_id AND aa.status = 'approved'
    LEFT JOIN users u ON aa.applicant_id = u.user_id
    WHERE $where_clause
";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_adopted = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_adopted, $page);

// Get adopted pets with adopter information
$query = "
    SELECT al.*, 
           aa.application_date, aa.reviewed_date,
           u.name as adopter_name, u.email as adopter_email, u.phone as adopter_phone,
           u.city as adopter_city, u.state as adopter_state
    FROM adoption_listings al 
    LEFT JOIN adoption_applications aa ON al.listing_id = aa.listing_id AND aa.status = 'approved'
    LEFT JOIN users u ON aa.applicant_id = u.user_id
    WHERE $where_clause 
    ORDER BY al.updated_date DESC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$adopted_pets = $stmt->fetchAll();

// Get available species for filter
$species_query = "
    SELECT DISTINCT species 
    FROM adoption_listings 
    WHERE shelter_id = ? AND status = 'adopted' 
    ORDER BY species ASC
";
$stmt = $db->prepare($species_query);
$stmt->execute(array($user_id));
$available_species = $stmt->fetchAll();

// Get adoption statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_adopted,
        COUNT(CASE WHEN YEAR(updated_date) = YEAR(CURDATE()) THEN 1 END) as adopted_this_year,
        COUNT(CASE WHEN MONTH(updated_date) = MONTH(CURDATE()) AND YEAR(updated_date) = YEAR(CURDATE()) THEN 1 END) as adopted_this_month,
        AVG(adoption_fee) as avg_adoption_fee
    FROM adoption_listings 
    WHERE shelter_id = ? AND status = 'adopted'
";
$stmt = $db->prepare($stats_query);
$stmt->execute(array($user_id));
$stats = $stmt->fetch();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adopted Pets - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .adopted-card {
            border-left: 4px solid #28a745;
            transition: all 0.3s ease;
        }
        .adopted-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .pet-photo {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
        }
        .stats-card {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
        }
        .adopter-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        .success-badge {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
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
                        <a class="nav-link active" href="adopted-pets.php">Adopted Pets</a>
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
                        <h2><i class="fas fa-heart me-2"></i>Adopted Pets</h2>
                        <p class="text-muted mb-0">Track successful adoptions and celebrate happy endings</p>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stats-number"><?php echo $stats['total_adopted'] ?? 0; ?></div>
                                    <div>Total Adopted</div>
                                </div>
                                <i class="fas fa-heart fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stats-number"><?php echo $stats['adopted_this_year'] ?? 0; ?></div>
                                    <div>This Year</div>
                                </div>
                                <i class="fas fa-calendar-alt fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stats-number"><?php echo $stats['adopted_this_month'] ?? 0; ?></div>
                                    <div>This Month</div>
                                </div>
                                <i class="fas fa-calendar-check fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stats-number">$<?php echo number_format($stats['avg_adoption_fee'] ?? 0, 0); ?></div>
                                    <div>Avg. Fee</div>
                                </div>
                                <i class="fas fa-dollar-sign fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Search</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Pet name, breed, or adopter..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <div class="col-md-2">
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
                            <div class="col-md-2">
                                <label for="date_from" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" 
                                       value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="date_to" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" 
                                       value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="adopted-pets.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Adopted Pets List -->
                <?php if (empty($adopted_pets)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No adopted pets found</h4>
                        <p class="text-muted">No adopted pets match your current filters.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($adopted_pets as $pet): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card adopted-card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">
                                            <i class="fas fa-heart me-2 text-success"></i>
                                            Adopted: <?php echo date('M j, Y', strtotime($pet['updated_date'])); ?>
                                        </h6>
                                        <span class="success-badge">
                                            <i class="fas fa-home me-1"></i>Happy Home
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex">
                                            <!-- Pet Photo -->
                                            <div class="me-3">
                                                <?php if (!empty($pet['listing_image'])): ?>
                                                    <img src="../../uploads/adoption/<?php echo htmlspecialchars($pet['listing_image']); ?>" 
                                                         alt="<?php echo htmlspecialchars($pet['pet_name']); ?>" 
                                                         class="pet-photo">
                                                <?php else: ?>
                                                    <div class="pet-photo bg-light d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-paw fa-2x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Pet Details -->
                                            <div class="flex-grow-1">
                                                <h5 class="mb-2">
                                                    <i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($pet['pet_name'] ?? 'Unknown Pet'); ?>
                                                </h5>
                                                
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                                        <small class="text-muted">Species:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($pet['species'] ?? 'Unknown')); ?></strong>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted">Breed:</small><br>
                                                        <strong><?php echo htmlspecialchars($pet['breed'] ?? 'Mixed'); ?></strong>
                                                    </div>
                                                </div>

                                                <div class="row mb-2">
                                                    <div class="col-4">
                                                        <small class="text-muted">Age:</small><br>
                                                        <strong><?php echo htmlspecialchars($pet['age'] ?? 'Unknown'); ?> years</strong>
                                                    </div>
                                                    <div class="col-4">
                                                        <small class="text-muted">Size:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($pet['size'] ?? 'Unknown')); ?></strong>
                                                    </div>
                                                    <div class="col-4">
                                                        <small class="text-muted">Fee:</small><br>
                                                        <strong>$<?php echo number_format($pet['adoption_fee'] ?? 0, 2); ?></strong>
                                                    </div>
                                                </div>

                                                <!-- Description -->
                                                <?php if (!empty($pet['description'])): ?>
                                                    <p class="text-muted small mb-2">
                                                        <?php echo htmlspecialchars(substr($pet['description'], 0, 100)) . (strlen($pet['description']) > 100 ? '...' : ''); ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Adopter Information -->
                                        <?php if (!empty($pet['adopter_name'])): ?>
                                            <div class="adopter-info">
                                                <h6 class="mb-2">
                                                    <i class="fas fa-user-heart me-2"></i>Adopted by: <?php echo htmlspecialchars($pet['adopter_name']); ?>
                                                </h6>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <small class="text-muted">Email:</small><br>
                                                        <?php if (!empty($pet['adopter_email'])): ?>
                                                            <a href="mailto:<?php echo htmlspecialchars($pet['adopter_email']); ?>" 
                                                               class="text-decoration-none">
                                                                <?php echo htmlspecialchars($pet['adopter_email']); ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not available</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted">Phone:</small><br>
                                                        <?php if (!empty($pet['adopter_phone'])): ?>
                                                            <a href="tel:<?php echo htmlspecialchars($pet['adopter_phone']); ?>" 
                                                               class="text-decoration-none">
                                                                <?php echo htmlspecialchars($pet['adopter_phone']); ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not available</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php if (!empty($pet['adopter_city']) || !empty($pet['adopter_state'])): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted">Location:</small><br>
                                                        <?php 
                                                        $location_parts = array_filter([$pet['adopter_city'] ?? '', $pet['adopter_state'] ?? '']);
                                                        echo htmlspecialchars(implode(', ', $location_parts));
                                                        ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($pet['application_date'])): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar me-1"></i>
                                                            Applied: <?php echo date('M j, Y', strtotime($pet['application_date'])); ?>
                                                            <?php if (!empty($pet['reviewed_date'])): ?>
                                                                | Approved: <?php echo date('M j, Y', strtotime($pet['reviewed_date'])); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="adopter-info">
                                                <p class="text-muted mb-0">
                                                    <i class="fas fa-info-circle me-2"></i>
                                                    Adopter information not available
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Adopted pets pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($pagination['current_page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">Next</a>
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

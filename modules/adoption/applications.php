<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('shelter'));

$user_id = get_user_id();
$db = get_db_connection();

// Handle application status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $application_id = (int)$_POST['application_id'];
    $action = sanitize_input($_POST['action']);
    
    // Verify application belongs to this shelter's listing
    $stmt = $db->prepare("
        SELECT aa.application_id 
        FROM adoption_applications aa 
        JOIN adoption_listings al ON aa.listing_id = al.listing_id 
        WHERE aa.application_id = ? AND al.shelter_id = ?
    ");
    $stmt->execute(array($application_id, $user_id));
    
    if ($stmt->fetch()) {
        switch ($action) {
            case 'approve':
                $status = 'approved';
                break;
            case 'reject':
                $status = 'rejected';
                break;
            case 'pending':
                $status = 'pending';
                break;
            default:
                $status = null;
        }
        
        if ($status) {
            $update_stmt = $db->prepare("UPDATE adoption_applications SET status = ?, updated_date = NOW() WHERE application_id = ?");
            $update_stmt->execute(array($status, $application_id));
            
            $success_message = "Application " . ucfirst($status) . " successfully!";
        }
    }
}

// Get filter parameters
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$listing_id = isset($_GET['listing_id']) ? (int)$_GET['listing_id'] : 0;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query
$where_conditions = array("al.shelter_id = ?");
$params = array($user_id);

if (!empty($status)) {
    $where_conditions[] = "aa.status = ?";
    $params[] = $status;
}

if ($listing_id > 0) {
    $where_conditions[] = "aa.listing_id = ?";
    $params[] = $listing_id;
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "
    SELECT COUNT(*) as total 
    FROM adoption_applications aa 
    JOIN adoption_listings al ON aa.listing_id = al.listing_id 
    WHERE $where_clause
";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_applications = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_applications, $page);

// Get applications
$query = "
    SELECT aa.*, al.pet_name as animal_name, al.species, al.breed, al.listing_image as photo, al.age, al.size,
           u.name as applicant_name, u.email as applicant_email, u.phone as applicant_phone,
           u.address, u.city, u.state, u.zip_code
    FROM adoption_applications aa
    JOIN adoption_listings al ON aa.listing_id = al.listing_id
    JOIN users u ON aa.applicant_id = u.user_id
    WHERE $where_clause
    ORDER BY aa.application_date DESC
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll();

//-- Get shelter's listings for filter
$listings_query = "SELECT listing_id, pet_name as name FROM adoption_listings WHERE shelter_id = ? ORDER BY pet_name ASC";
$stmt = $db->prepare($listings_query);
$stmt->execute(array($user_id));
$shelter_listings = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adoption Applications - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .application-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
        }
        .application-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .status-pending { border-left-color: #ffc107; }
        .status-approved { border-left-color: #28a745; }
        .status-rejected { border-left-color: #dc3545; }
        .animal-photo {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
        }
        .applicant-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .action-buttons .btn {
            margin: 2px;
        }
        .application-details {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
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
                        <a class="nav-link active" href="applications.php">Applications</a>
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
                        <h2><i class="fas fa-file-alt me-2"></i>Adoption Applications</h2>
                        <p class="text-muted mb-0">Review and manage adoption applications for your listings</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary fs-6"><?php echo $total_applications; ?> Total Applications</span>
                    </div>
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
                                    <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="listing_id" class="form-label">Animal</label>
                                <select class="form-select" id="listing_id" name="listing_id">
                                    <option value="">All Animals</option>
                                    <?php foreach ($shelter_listings as $listing): ?>
                                        <option value="<?php echo $listing['listing_id']; ?>" 
                                                <?php echo $listing_id == $listing['listing_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($listing['name'] ?? 'Unnamed Pet'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="applications.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Applications List -->
                <?php if (empty($applications)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No applications found</h4>
                        <p class="text-muted">No adoption applications match your current filters.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($applications as $application): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card application-card status-<?php echo $application['status']; ?>">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">
                                            <i class="fas fa-calendar me-2"></i>
                                            Applied: <?php echo date('M j, Y', strtotime($application['application_date'])); ?>
                                        </h6>
                                        <span class="badge bg-<?php 
                                            echo $application['status'] === 'pending' ? 'warning' : 
                                                ($application['status'] === 'approved' ? 'success' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($application['status']); ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <!-- Animal Information -->
                                        <div class="d-flex mb-3">
                                            <div class="me-3">
                                                <?php if (!empty($application['photo'])): ?>
                                                    <img src="../../uploads/adoption/<?php echo htmlspecialchars($application['photo']); ?>" 
                                                         alt="<?php echo htmlspecialchars($application['animal_name']); ?>" 
                                                         class="animal-photo">
                                                <?php else: ?>
                                                    <div class="animal-photo bg-light d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-paw fa-2x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <h6><i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($application['animal_name'] ?? 'Unknown Pet'); ?></h6>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <small class="text-muted">Species:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($application['species'] ?? 'Unknown')); ?></strong>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted">Breed:</small><br>
                                                        <strong><?php echo htmlspecialchars($application['breed'] ?? 'Mixed'); ?></strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Applicant Information -->
                                        <div class="applicant-info">
                                            <h6><i class="fas fa-user me-2"></i>Applicant: <?php echo htmlspecialchars($application['applicant_name'] ?? 'Unknown'); ?></h6>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">Email:</small><br>
                                                    <a href="mailto:<?php echo htmlspecialchars($application['applicant_email'] ?? ''); ?>" 
                                                       class="text-decoration-none">
                                                        <?php echo htmlspecialchars($application['applicant_email'] ?? 'No email'); ?>
                                                    </a>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Phone:</small><br>
                                                    <?php if (!empty($application['applicant_phone'])): ?>
                                                        <a href="tel:<?php echo htmlspecialchars($application['applicant_phone']); ?>" 
                                                           class="text-decoration-none">
                                                            <?php echo htmlspecialchars($application['applicant_phone']); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No phone</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php if (!empty($application['address']) || !empty($application['city']) || !empty($application['state'])): ?>
                                                <div class="mt-2">
                                                    <small class="text-muted">Address:</small><br>
                                                    <?php 
                                                    $address_parts = array_filter([
                                                        $application['address'] ?? '',
                                                        $application['city'] ?? '',
                                                        $application['state'] ?? '',
                                                        $application['zip_code'] ?? ''
                                                    ]);
                                                    echo htmlspecialchars(implode(', ', $address_parts));
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Application Details -->
                                        <div class="application-details">
                                            <?php if (!empty($application['experience'])): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">Pet Experience:</small><br>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($application['experience'])); ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($application['living_situation'])): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">Living Situation:</small><br>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($application['living_situation'])); ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($application['reason'])): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">Reason for Adoption:</small><br>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($application['reason'])); ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($application['additional_info'])): ?>
                                                <div>
                                                    <small class="text-muted">Additional Information:</small><br>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($application['additional_info'])); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="action-buttons">
                                            <?php if ($application['status'] === 'pending'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="application_id" value="<?php echo $application['application_id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="fas fa-check me-1"></i>Approve
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="application_id" value="<?php echo $application['application_id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to reject this application?')">
                                                        <i class="fas fa-times me-1"></i>Reject
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="application_id" value="<?php echo $application['application_id']; ?>">
                                                    <input type="hidden" name="action" value="pending">
                                                    <button type="submit" class="btn btn-warning btn-sm">
                                                        <i class="fas fa-undo me-1"></i>Reset to Pending
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <a href="mailto:<?php echo htmlspecialchars($application['applicant_email'] ?? ''); ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-envelope me-1"></i>Contact Applicant
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Applications pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($pagination['current_page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&status=<?php echo urlencode($status); ?>&listing_id=<?php echo $listing_id; ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>&listing_id=<?php echo $listing_id; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&status=<?php echo urlencode($status); ?>&listing_id=<?php echo $listing_id; ?>">Next</a>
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

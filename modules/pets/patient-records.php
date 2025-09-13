<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$user_role = get_user_role();
$db = get_db_connection();

// If pet_id is provided, redirect to individual pet record view
$pet_id = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;
if ($pet_id) {
    redirect("view-pet.php?pet_id=$pet_id");
}

// For vets, show all their patients; for owners, redirect to manage pets
if ($user_role === 'owner') {
    redirect('manage-pets.php');
}

// Search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$species_filter = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Build WHERE clause for patient search
$where_conditions = array("a.vet_id = ?");
$params = array($user_id);

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR u.name LIKE ? OR p.breed LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($species_filter)) {
    $where_conditions[] = "p.species = ?";
    $params[] = $species_filter;
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "
    SELECT COUNT(DISTINCT p.pet_id) as total 
    FROM pets p
    JOIN appointments a ON p.pet_id = a.pet_id
    JOIN users u ON p.owner_id = u.user_id
    WHERE $where_clause
";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_patients = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_patients, $page);

// Get patients (pets that have had appointments with this vet)
$patients_query = "
    SELECT p.*, u.name as owner_name, u.phone as owner_phone, u.email as owner_email,
           COUNT(a.appointment_id) as total_appointments,
           MAX(a.appointment_date) as last_visit,
           GROUP_CONCAT(DISTINCT a.appointment_type) as visit_types
    FROM pets p
    JOIN appointments a ON p.pet_id = a.pet_id
    JOIN users u ON p.owner_id = u.user_id
    WHERE $where_clause
    GROUP BY p.pet_id
    ORDER BY MAX(a.appointment_date) DESC
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($patients_query);
$stmt->execute($params);
$patients = $stmt->fetchAll();

// Get available species for filter
$species_query = "
    SELECT DISTINCT p.species 
    FROM pets p
    JOIN appointments a ON p.pet_id = a.pet_id
    WHERE a.vet_id = ?
    ORDER BY p.species ASC
";
$stmt = $db->prepare($species_query);
$stmt->execute(array($user_id));
$available_species = $stmt->fetchAll();

// Get statistics for the vet
$stats_query = "
    SELECT 
        COUNT(DISTINCT p.pet_id) as total_patients,
        COUNT(DISTINCT CASE WHEN a.appointment_date >= CURDATE() - INTERVAL 30 DAY THEN p.pet_id END) as recent_patients,
        COUNT(DISTINCT CASE WHEN a.appointment_date = CURDATE() THEN p.pet_id END) as today_patients
    FROM pets p
    JOIN appointments a ON p.pet_id = a.pet_id
    WHERE a.vet_id = ?
";
$stmt = $db->prepare($stats_query);
$stmt->execute(array($user_id));
$stats = $stmt->fetch();

$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Records - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .patient-card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 10px;
            margin-bottom: 20px;
            transition: transform 0.2s ease;
        }
        .patient-card:hover {
            transform: translateY(-2px);
        }
        .pet-photo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #f8f9fa;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            display: block;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .search-filters {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .patient-info {
            flex-grow: 1;
        }
        .last-visit {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .visit-types {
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
                        <a class="nav-link" href="../../dashboard/<?php echo $user_role; ?>-dashboard.php">Dashboard</a>
                    </li>
                    <?php if ($user_role === 'vet'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../appointments/vet-appointments.php">Appointments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../appointments/schedule.php">Schedule</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="patient-records.php">Patient Records</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="manage-pets.php">My Pets</a>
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
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-users me-2"></i>My Patients</h2>
                <p class="text-muted mb-0">Manage and view records for all your patients</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['total_patients']; ?></span>
                    <div class="stat-label">Total Patients</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['recent_patients']; ?></span>
                    <div class="stat-label">Seen This Month</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['today_patients']; ?></span>
                    <div class="stat-label">Appointments Today</div>
                </div>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="search-filters">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">Search Patients</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Pet name, owner name, or breed">
                </div>
                <div class="col-md-3">
                    <label for="species" class="form-label">Species</label>
                    <select class="form-select" id="species" name="species">
                        <option value="">All Species</option>
                        <?php foreach ($available_species as $species): ?>
                            <option value="<?php echo htmlspecialchars($species['species']); ?>" 
                                    <?php echo $species_filter === $species['species'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($species['species']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-1"></i>Search
                    </button>
                    <a href="patient-records.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Patients List -->
        <div class="row">
            <?php if (empty($patients)): ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Patients Found</h5>
                    <p class="text-muted">
                        <?php if (!empty($search) || !empty($species_filter)): ?>
                            No patients match your search criteria. Try adjusting your filters.
                        <?php else: ?>
                            You haven't seen any patients yet.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($patients as $patient): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card patient-card">
                            <div class="card-body">
                                <div class="d-flex align-items-start">
                                    <div class="me-3">
                                        <?php if (!empty($patient['photo'])): ?>
                                            <img src="../../uploads/pets/<?php echo htmlspecialchars($patient['photo']); ?>" 
                                                 alt="<?php echo htmlspecialchars($patient['name']); ?>" class="pet-photo">
                                        <?php else: ?>
                                            <div class="pet-photo d-flex align-items-center justify-content-center bg-light">
                                                <i class="fas fa-paw fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="patient-info">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($patient['name']); ?></h5>
                                            <span class="badge bg-primary"><?php echo ucfirst($patient['species']); ?></span>
                                        </div>
                                        
                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <small class="text-muted">Breed:</small><br>
                                                <strong><?php echo htmlspecialchars($patient['breed']); ?></strong>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Age:</small><br>
                                                <strong><?php echo $patient['age']; ?> years</strong>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted">Owner:</small><br>
                                            <strong><?php echo htmlspecialchars($patient['owner_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($patient['owner_phone']); ?></small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">Total Visits:</small><br>
                                                    <strong><?php echo $patient['total_appointments']; ?></strong>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">Last Visit:</small><br>
                                                    <strong class="last-visit">
                                                        <?php echo $patient['last_visit'] ? date('M j, Y', strtotime($patient['last_visit'])) : 'Never'; ?>
                                                    </strong>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if (!empty($patient['visit_types'])): ?>
                                            <div class="mb-3">
                                                <small class="text-muted">Visit Types:</small><br>
                                                <div class="visit-types">
                                                    <?php 
                                                    $types = explode(',', $patient['visit_types']);
                                                    foreach (array_unique($types) as $type): 
                                                    ?>
                                                        <span class="badge bg-secondary me-1"><?php echo ucfirst(trim($type)); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="view-pet.php?pet_id=<?php echo $patient['pet_id']; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Records
                                            </a>
                                            <a href="../appointments/book-appointment.php?pet_id=<?php echo $patient['pet_id']; ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-calendar-plus me-1"></i>Book Appointment
                                            </a>
                                            <a href="health-records.php?pet_id=<?php echo $patient['pet_id']; ?>" class="btn btn-info btn-sm">
                                                <i class="fas fa-plus me-1"></i>Add Record
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <nav aria-label="Patients pagination">
                <ul class="pagination justify-content-center">
                    <?php if ($pagination['current_page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species_filter); ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species_filter); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species_filter); ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('vet'));

$user_id = get_user_id();
$db = get_db_connection();

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query for pets that have had appointments with this vet
$where_conditions = array("a.vet_id = ?");
$params = array($user_id);

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR u.name LIKE ? OR p.breed LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($species)) {
    $where_conditions[] = "p.species = ?";
    $params[] = $species;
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

// Get patient records
$query = "
    SELECT DISTINCT p.*, u.name as owner_name, u.phone as owner_phone, u.email as owner_email,
           (SELECT COUNT(*) FROM appointments WHERE pet_id = p.pet_id AND vet_id = ? AND status = 'completed') as visit_count,
           (SELECT MAX(appointment_date) FROM appointments WHERE pet_id = p.pet_id AND vet_id = ? AND status = 'completed') as last_visit,
           (SELECT appointment_date FROM appointments WHERE pet_id = p.pet_id AND vet_id = ? ORDER BY appointment_date DESC LIMIT 1) as next_appointment
    FROM pets p 
    JOIN appointments a ON p.pet_id = a.pet_id 
    JOIN users u ON p.owner_id = u.user_id 
    WHERE $where_clause 
    ORDER BY p.name ASC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute(array_merge(array($user_id, $user_id, $user_id), $params));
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

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Patients - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .patient-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }
        .patient-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .pet-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e9ecef;
        }
        .pet-info {
            flex-grow: 1;
        }
        .stats-badge {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin: 2px;
        }
        .owner-contact {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 10px;
            margin-top: 10px;
        }
        .search-filters {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .species-dog { border-left-color: #28a745; }
        .species-cat { border-left-color: #ffc107; }
        .species-bird { border-left-color: #17a2b8; }
        .species-rabbit { border-left-color: #6f42c1; }
        .species-other { border-left-color: #6c757d; }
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
                        <a class="nav-link" href="../../dashboard/vet-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../appointments/vet-appointments.php">My Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="vet-patients.php">My Patients</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($user_profile['name']); ?>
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
                        <h2><i class="fas fa-heart me-2"></i>My Patients</h2>
                        <p class="text-muted mb-0">Manage your patient records and medical history</p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary fs-6"><?php echo $total_patients; ?> Total Patients</span>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div class="search-filters">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label for="search" class="form-label">Search Patients</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Search by pet name, owner name, or breed..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="species" class="form-label">Filter by Species</label>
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
                            <a href="vet-patients.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Patients List -->
                <?php if (empty($patients)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-heart-broken fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No patients found</h4>
                        <p class="text-muted">No patients match your current search criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($patients as $patient): ?>
                            <div class="col-lg-6 col-xl-4 mb-4">
                                <div class="card patient-card species-<?php echo strtolower($patient['species']); ?>">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start">
                                            <!-- Pet Avatar -->
                                            <div class="me-3">
                                                <?php if ($patient['image']): ?>
                                                    <img src="../../uploads/pets/<?php echo htmlspecialchars($patient['image']); ?>" 
                                                         alt="<?php echo htmlspecialchars($patient['name']); ?>" 
                                                         class="pet-avatar">
                                                <?php else: ?>
                                                    <div class="pet-avatar bg-light d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-paw fa-2x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Pet Information -->
                                            <div class="pet-info">
                                                <h5 class="card-title mb-1">
                                                    <i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($patient['name']); ?>
                                                </h5>
                                                
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                                        <small class="text-muted">Species:</small><br>
                                                        <strong><?php echo ucfirst(htmlspecialchars($patient['species'])); ?></strong>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted">Breed:</small><br>
                                                        <strong><?php echo htmlspecialchars($patient['breed']); ?></strong>
                                                    </div>
                                                </div>

                                                <div class="row mb-2">
                                                    <?php if ($patient['age']): ?>
                                                    <div class="col-6">
                                                        <small class="text-muted">Age:</small><br>
                                                        <strong><?php echo htmlspecialchars($patient['age']); ?> years</strong>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($patient['weight']): ?>
                                                    <div class="col-6">
                                                        <small class="text-muted">Weight:</small><br>
                                                        <strong><?php echo htmlspecialchars($patient['weight']); ?> kg</strong>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Statistics -->
                                                <div class="mb-3">
                                                    <span class="stats-badge">
                                                        <i class="fas fa-calendar-check me-1"></i><?php echo $patient['visit_count']; ?> Visits
                                                    </span>
                                                    <?php if ($patient['last_visit']): ?>
                                                        <span class="stats-badge">
                                                            <i class="fas fa-clock me-1"></i>Last: <?php echo date('M j, Y', strtotime($patient['last_visit'])); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Owner Contact -->
                                                <div class="owner-contact">
                                                    <h6 class="mb-2"><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($patient['owner_name']); ?></h6>
                                                    <div class="row">
                                                        <div class="col-12 mb-1">
                                                            <small class="text-muted">Phone:</small>
                                                            <a href="tel:<?php echo htmlspecialchars($patient['owner_phone']); ?>" 
                                                               class="text-decoration-none ms-2">
                                                                <?php echo htmlspecialchars($patient['owner_phone']); ?>
                                                            </a>
                                                        </div>
                                                        <div class="col-12">
                                                            <small class="text-muted">Email:</small>
                                                            <a href="mailto:<?php echo htmlspecialchars($patient['owner_email']); ?>" 
                                                               class="text-decoration-none ms-2">
                                                                <?php echo htmlspecialchars($patient['owner_email']); ?>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Medical Info -->
                                                <?php if ($patient['medical_conditions'] || $patient['allergies']): ?>
                                                <div class="mt-3">
                                                    <?php if ($patient['medical_conditions']): ?>
                                                        <div class="mb-2">
                                                            <small class="text-muted">Medical Conditions:</small><br>
                                                            <span class="badge bg-warning text-dark">
                                                                <?php echo htmlspecialchars($patient['medical_conditions']); ?>
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($patient['allergies']): ?>
                                                        <div>
                                                            <small class="text-muted">Allergies:</small><br>
                                                            <span class="badge bg-danger">
                                                                <?php echo htmlspecialchars($patient['allergies']); ?>
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <?php endif; ?>

                                                <!-- Action Buttons -->
                                                <div class="mt-3 d-flex gap-2">
                                                    <a href="patient-records.php?pet_id=<?php echo $patient['pet_id']; ?>" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="fas fa-file-medical me-1"></i>View Records
                                                    </a>
                                                    <a href="../appointments/book-appointment.php?pet_id=<?php echo $patient['pet_id']; ?>" 
                                                       class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-calendar-plus me-1"></i>Book Appointment
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Patients pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($pagination['current_page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>">Next</a>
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

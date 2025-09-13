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
           (SELECT MAX(appointment_date) FROM appointments WHERE pet_id = p.pet_id AND vet_id = ? AND status = 'completed') as last_visit
    FROM pets p 
    JOIN appointments a ON p.pet_id = a.pet_id 
    JOIN users u ON p.owner_id = u.user_id 
    WHERE $where_clause 
    ORDER BY p.name ASC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute(array_merge(array($user_id, $user_id), $params));
$patients = $stmt->fetchAll();

// Get user profile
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
                        <a class="nav-link" href="../appointments/manage-appointments.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="patient-records.php">Patient Records</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../schedule/availability.php">Schedule</a>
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
                    <h1 class="h3 mb-0">Patient Records</h1>
                    <p class="text-muted mb-0">View and manage your patient medical records</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <button class="btn btn-primary" onclick="addHealthRecord()">
                        <i class="fas fa-plus me-2"></i>Add Health Record
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Search and Filters -->
        <div class="dashboard-card mb-4">
            <form method="GET" action="patient-records.php" class="row g-3">
                <div class="col-md-6">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="form-control search-input" name="search" 
                               placeholder="Search by pet name, owner name, or breed..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-control" name="species">
                        <option value="">All Species</option>
                        <option value="dog" <?php echo $species == 'dog' ? 'selected' : ''; ?>>Dogs</option>
                        <option value="cat" <?php echo $species == 'cat' ? 'selected' : ''; ?>>Cats</option>
                        <option value="bird" <?php echo $species == 'bird' ? 'selected' : ''; ?>>Birds</option>
                        <option value="rabbit" <?php echo $species == 'rabbit' ? 'selected' : ''; ?>>Rabbits</option>
                        <option value="other" <?php echo $species == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-grid gap-2 d-md-flex">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Search
                        </button>
                        <a href="patient-records.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Patient Records -->
        <?php if (count($patients) > 0): ?>
            <div class="row">
                <?php foreach ($patients as $patient): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card h-100 patient-card">
                            <div class="card-body">
                                <div class="d-flex align-items-start mb-3">
                                    <div class="patient-avatar me-3">
                                        <?php if ($patient['profile_image']): ?>
                                            <img src="../../uploads/pets/<?php echo htmlspecialchars($patient['profile_image']); ?>" 
                                                 class="rounded-circle" width="60" height="60" alt="<?php echo htmlspecialchars($patient['name']); ?>">
                                        <?php else: ?>
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                                <i class="fas fa-paw fa-lg"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($patient['name']); ?></h5>
                                        <div class="patient-info">
                                            <span class="badge bg-primary"><?php echo ucfirst($patient['species']); ?></span>
                                            <?php if ($patient['breed']): ?>
                                                <span class="badge bg-secondary ms-1"><?php echo htmlspecialchars($patient['breed']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="patient-details mb-3">
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <small class="text-muted d-block">Age</small>
                                            <strong><?php echo $patient['age']; ?> years</strong>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted d-block">Weight</small>
                                            <strong><?php echo $patient['weight'] ? $patient['weight'] . ' lbs' : 'N/A'; ?></strong>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted d-block">Visits</small>
                                            <strong><?php echo $patient['visit_count']; ?></strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="owner-info mb-3 p-2 bg-light rounded">
                                    <small>
                                        <i class="fas fa-user me-1"></i><strong><?php echo htmlspecialchars($patient['owner_name']); ?></strong>
                                        <?php if ($patient['owner_phone']): ?>
                                            <br><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($patient['owner_phone']); ?>
                                        <?php endif; ?>
                                        <br><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($patient['owner_email']); ?>
                                    </small>
                                </div>

                                <?php if ($patient['last_visit']): ?>
                                    <div class="last-visit mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>Last visit: <?php echo format_date($patient['last_visit']); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2">
                                    <button class="btn btn-primary" onclick="viewPatientRecord(<?php echo $patient['pet_id']; ?>)">
                                        <i class="fas fa-file-medical me-1"></i>View Medical Record
                                    </button>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-outline-info btn-sm" onclick="viewHealthHistory(<?php echo $patient['pet_id']; ?>)">
                                            <i class="fas fa-history me-1"></i>History
                                        </button>
                                        <button class="btn btn-outline-success btn-sm" onclick="addHealthRecord(<?php echo $patient['pet_id']; ?>)">
                                            <i class="fas fa-plus me-1"></i>Add Record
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
                <nav aria-label="Patient records pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_previous']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&species=<?php echo urlencode($species); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php else: ?>
            <!-- Empty State -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-file-medical fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Patient Records Found</h4>
                <p class="text-muted mb-4">
                    <?php if (!empty($search) || !empty($species)): ?>
                        No patients match your search criteria.
                    <?php else: ?>
                        You don't have any patient records yet. Patient records are created when you complete appointments.
                    <?php endif; ?>
                </p>
                <?php if (!empty($search) || !empty($species)): ?>
                    <a href="patient-records.php" class="btn btn-primary">
                        <i class="fas fa-file-medical me-2"></i>View All Patients
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Patient Record Modal -->
    <div class="modal fade" id="patientModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="patientModalTitle">Patient Medical Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="patientModalBody">
                    <!-- Patient record details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Health Record Modal -->
    <div class="modal fade" id="healthRecordModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Health Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="healthRecordForm">
                    <div class="modal-body">
                        <input type="hidden" id="recordPetId" name="pet_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="recordType" class="form-label">Record Type</label>
                                    <select class="form-control" id="recordType" name="record_type" required>
                                        <option value="">Select type...</option>
                                        <option value="checkup">Regular Checkup</option>
                                        <option value="vaccination">Vaccination</option>
                                        <option value="treatment">Treatment</option>
                                        <option value="surgery">Surgery</option>
                                        <option value="emergency">Emergency</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="recordDate" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="recordDate" name="record_date" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="diagnosis" class="form-label">Diagnosis/Condition</label>
                            <input type="text" class="form-control" id="diagnosis" name="diagnosis" placeholder="Enter diagnosis or condition">
                        </div>
                        
                        <div class="mb-3">
                            <label for="treatment" class="form-label">Treatment/Procedure</label>
                            <textarea class="form-control" id="treatment" name="treatment" rows="3" placeholder="Describe treatment, procedure, or medications administered..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Additional Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any additional observations, recommendations, or follow-up instructions..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="weight" class="form-label">Weight (lbs)</label>
                                    <input type="number" class="form-control" id="weight" name="weight" step="0.1" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="temperature" class="form-label">Temperature (°F)</label>
                                    <input type="number" class="form-control" id="temperature" name="temperature" step="0.1" min="90" max="110">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Health Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        const patients = <?php echo json_encode($patients); ?>;
        
        function viewPatientRecord(petId) {
            fetch(siteUrl + '/api/health-records.php?action=get_patient_record&pet_id=' + petId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const patient = data.patient;
                    const records = data.records;
                    
                    document.getElementById('patientModalTitle').textContent = `Medical Record - ${patient.name}`;
                    
                    let recordsHtml = '';
                    if (records.length > 0) {
                        recordsHtml = records.map(record => `
                            <div class="card mb-3">
                                <div class="card-header d-flex justify-content-between">
                                    <strong>${new Date(record.record_date).toLocaleDateString()} - ${record.record_type.replace('_', ' ').toUpperCase()}</strong>
                                    <small class="text-muted">Dr. ${record.vet_name}</small>
                                </div>
                                <div class="card-body">
                                    ${record.diagnosis ? `<p><strong>Diagnosis:</strong> ${record.diagnosis}</p>` : ''}
                                    ${record.treatment ? `<p><strong>Treatment:</strong> ${record.treatment}</p>` : ''}
                                    ${record.notes ? `<p><strong>Notes:</strong> ${record.notes}</p>` : ''}
                                    ${record.weight ? `<p><strong>Weight:</strong> ${record.weight} lbs</p>` : ''}
                                    ${record.temperature ? `<p><strong>Temperature:</strong> ${record.temperature}°F</p>` : ''}
                                </div>
                            </div>
                        `).join('');
                    } else {
                        recordsHtml = '<div class="alert alert-info">No health records found for this patient.</div>';
                    }
                    
                    document.getElementById('patientModalBody').innerHTML = `
                        <div class="row mb-4">
                            <div class="col-md-3">
                                ${patient.profile_image ? 
                                    `<img src="${siteUrl}/uploads/pets/${patient.profile_image}" class="img-fluid rounded" alt="${patient.name}">` :
                                    '<div class="bg-light p-4 text-center rounded"><i class="fas fa-paw fa-3x text-muted"></i></div>'
                                }
                            </div>
                            <div class="col-md-9">
                                <h4>${patient.name}</h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Species:</strong> ${patient.species}</p>
                                        <p><strong>Breed:</strong> ${patient.breed || 'Mixed/Unknown'}</p>
                                        <p><strong>Age:</strong> ${patient.age} years</p>
                                        <p><strong>Gender:</strong> ${patient.gender}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Weight:</strong> ${patient.weight ? patient.weight + ' lbs' : 'Not recorded'}</p>
                                        <p><strong>Color:</strong> ${patient.color || 'Not specified'}</p>
                                        <p><strong>Owner:</strong> ${patient.owner_name}</p>
                                        <p><strong>Phone:</strong> ${patient.owner_phone || 'Not provided'}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <h5>Health Records</h5>
                        ${recordsHtml}
                    `;
                    new bootstrap.Modal(document.getElementById('patientModal')).show();
                } else {
                    showAlert('Error loading patient record', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function viewHealthHistory(petId) {
            viewPatientRecord(petId);
        }
        
        function addHealthRecord(petId = null) {
            document.getElementById('healthRecordForm').reset();
            if (petId) {
                document.getElementById('recordPetId').value = petId;
            }
            document.getElementById('recordDate').value = new Date().toISOString().split('T')[0];
            new bootstrap.Modal(document.getElementById('healthRecordModal')).show();
        }
        
        document.getElementById('healthRecordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            data.action = 'add_health_record';
            
            fetch(siteUrl + '/api/health-records.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('healthRecordModal')).hide();
                    showAlert('Health record added successfully!', 'success');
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
        .patient-card {
            transition: transform 0.2s ease-in-out;
        }
        
        .patient-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .patient-details {
            background: #f8f9fa;
            padding: 0.75rem;
            border-radius: 0.375rem;
        }
        
        .owner-info {
            font-size: 0.85rem;
        }
        
        .last-visit {
            font-size: 0.85rem;
        }
    </style>
</body>
</html>

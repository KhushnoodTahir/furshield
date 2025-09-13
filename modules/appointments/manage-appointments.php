<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('vet'));

$user_id = get_user_id();
$db = get_db_connection();

// Get filter parameters
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$date = isset($_GET['date']) ? sanitize_input($_GET['date']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query
$where_conditions = array("a.vet_id = ?");
$params = array($user_id);

if (!empty($status)) {
    $where_conditions[] = "a.status = ?";
    $params[] = $status;
}

if (!empty($date)) {
    $where_conditions[] = "DATE(a.appointment_date) = ?";
    $params[] = $date;
}

$where_clause = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM appointments a WHERE $where_clause";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_appointments = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_appointments, $page);

// Get appointments
$query = "
    SELECT a.*, p.name as pet_name, p.species, p.breed, u.name as owner_name, u.phone as owner_phone, u.email as owner_email
    FROM appointments a 
    JOIN pets p ON a.pet_id = p.pet_id 
    JOIN users u ON a.owner_id = u.user_id 
    WHERE $where_clause 
    ORDER BY a.appointment_date ASC 
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="manage-appointments.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../patients/patient-records.php">Patient Records</a>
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
                    <h1 class="h3 mb-0">Manage Appointments</h1>
                    <p class="text-muted mb-0">View and manage your appointment schedule</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="../schedule/availability.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-calendar-alt me-2"></i>Set Availability
                    </a>
                    <button class="btn btn-primary" onclick="addTreatmentNote()">
                        <i class="fas fa-plus me-2"></i>Add Treatment Note
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Filters -->
        <div class="dashboard-card mb-4">
            <form method="GET" action="manage-appointments.php" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-control" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($date); ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                    <a href="manage-appointments.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Clear
                    </a>
                </div>
                <div class="col-md-3 d-flex align-items-end justify-content-end">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary" onclick="setDateFilter('today')">Today</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setDateFilter('tomorrow')">Tomorrow</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setDateFilter('week')">This Week</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Appointments List -->
        <?php if (count($appointments) > 0): ?>
            <div class="dashboard-card">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Pet & Owner</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <div class="appointment-datetime">
                                            <strong><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></strong><br>
                                            <small class="text-muted"><?php echo date('g:i A', strtotime($appointment['appointment_date'])); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="pet-owner-info">
                                            <strong><?php echo htmlspecialchars($appointment['pet_name']); ?></strong>
                                            <span class="badge bg-secondary ms-1"><?php echo ucfirst($appointment['species']); ?></span>
                                            <?php if ($appointment['breed']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($appointment['breed']); ?></small>
                                            <?php endif; ?>
                                            <br><small><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($appointment['owner_name']); ?></small>
                                            <?php if ($appointment['owner_phone']): ?>
                                                <br><small><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($appointment['owner_phone']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $appointment['appointment_type'])); ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($appointment['status']) {
                                            case 'pending':
                                                $status_class = 'bg-warning';
                                                break;
                                            case 'confirmed':
                                                $status_class = 'bg-primary';
                                                break;
                                            case 'completed':
                                                $status_class = 'bg-success';
                                                break;
                                            case 'cancelled':
                                                $status_class = 'bg-danger';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($appointment['status']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($appointment['notes']): ?>
                                            <small><?php echo htmlspecialchars(substr($appointment['notes'], 0, 50)) . (strlen($appointment['notes']) > 50 ? '...' : ''); ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">No notes</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button class="btn btn-outline-primary" onclick="viewAppointment(<?php echo $appointment['appointment_id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($appointment['status'] === 'pending'): ?>
                                                <button class="btn btn-outline-success" onclick="updateStatus(<?php echo $appointment['appointment_id']; ?>, 'confirmed')" title="Confirm">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if (in_array($appointment['status'], ['pending', 'confirmed'])): ?>
                                                <button class="btn btn-outline-info" onclick="markCompleted(<?php echo $appointment['appointment_id']; ?>)" title="Mark Completed">
                                                    <i class="fas fa-check-double"></i>
                                                </button>
                                                <button class="btn btn-outline-danger" onclick="updateStatus(<?php echo $appointment['appointment_id']; ?>, 'cancelled')" title="Cancel">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Appointments pagination">
                        <ul class="pagination justify-content-center mt-4">
                            <?php if ($pagination['has_previous']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagination['has_next']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- Empty State -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Appointments Found</h4>
                <p class="text-muted mb-4">
                    <?php if (!empty($status) || !empty($date)): ?>
                        No appointments match your filter criteria.
                    <?php else: ?>
                        You don't have any appointments scheduled yet.
                    <?php endif; ?>
                </p>
                <?php if (!empty($status) || !empty($date)): ?>
                    <a href="manage-appointments.php" class="btn btn-primary">
                        <i class="fas fa-calendar me-2"></i>View All Appointments
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Appointment Details Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="appointmentModalTitle">Appointment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="appointmentModalBody">
                    <!-- Appointment details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Complete Appointment Modal -->
    <div class="modal fade" id="completeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Complete Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="completeForm">
                    <div class="modal-body">
                        <input type="hidden" id="completeAppointmentId" name="appointment_id">
                        
                        <div class="mb-3">
                            <label for="treatmentNotes" class="form-label">Treatment Notes</label>
                            <textarea class="form-control" id="treatmentNotes" name="treatment_notes" rows="4" 
                                      placeholder="Enter treatment details, diagnosis, medications prescribed, etc..." required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="followUpDate" class="form-label">Follow-up Date (Optional)</label>
                            <input type="date" class="form-control" id="followUpDate" name="follow_up_date" min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="followUpNotes" class="form-label">Follow-up Notes (Optional)</label>
                            <textarea class="form-control" id="followUpNotes" name="follow_up_notes" rows="2" 
                                      placeholder="Any specific instructions for follow-up..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Complete Appointment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Treatment Note Modal -->
    <div class="modal fade" id="treatmentNoteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Treatment Note</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="treatmentNoteForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="noteAppointmentId" class="form-label">Select Appointment</label>
                            <select class="form-control" id="noteAppointmentId" name="appointment_id" required>
                                <option value="">Choose an appointment...</option>
                                <?php foreach ($appointments as $apt): ?>
                                    <option value="<?php echo $apt['appointment_id']; ?>">
                                        <?php echo htmlspecialchars($apt['pet_name']); ?> - <?php echo date('M j, Y g:i A', strtotime($apt['appointment_date'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="noteContent" class="form-label">Treatment Note</label>
                            <textarea class="form-control" id="noteContent" name="note_content" rows="4" 
                                      placeholder="Enter treatment details, observations, recommendations..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Note</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        const appointments = <?php echo json_encode($appointments); ?>;
        
        function setDateFilter(period) {
            const today = new Date();
            let targetDate = '';
            
            switch (period) {
                case 'today':
                    targetDate = today.toISOString().split('T')[0];
                    break;
                case 'tomorrow':
                    const tomorrow = new Date(today);
                    tomorrow.setDate(tomorrow.getDate() + 1);
                    targetDate = tomorrow.toISOString().split('T')[0];
                    break;
                case 'week':
                    // For this week, we'll just redirect without date filter but could be enhanced
                    window.location.href = 'manage-appointments.php';
                    return;
            }
            
            const url = new URL(window.location);
            url.searchParams.set('date', targetDate);
            window.location.href = url.toString();
        }
        
        function viewAppointment(appointmentId) {
            const appointment = appointments.find(a => a.appointment_id == appointmentId);
            if (!appointment) return;
            
            document.getElementById('appointmentModalTitle').textContent = `Appointment - ${appointment.pet_name}`;
            document.getElementById('appointmentModalBody').innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Pet Information</h6>
                        <p><strong>Name:</strong> ${appointment.pet_name}</p>
                        <p><strong>Species:</strong> ${appointment.species}</p>
                        ${appointment.breed ? `<p><strong>Breed:</strong> ${appointment.breed}</p>` : ''}
                        
                        <h6 class="mt-4">Owner Information</h6>
                        <p><strong>Name:</strong> ${appointment.owner_name}</p>
                        ${appointment.owner_phone ? `<p><strong>Phone:</strong> ${appointment.owner_phone}</p>` : ''}
                        <p><strong>Email:</strong> ${appointment.owner_email}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Appointment Details</h6>
                        <p><strong>Date:</strong> ${new Date(appointment.appointment_date).toLocaleDateString()}</p>
                        <p><strong>Time:</strong> ${new Date(appointment.appointment_date).toLocaleTimeString()}</p>
                        <p><strong>Type:</strong> ${appointment.appointment_type.replace('_', ' ')}</p>
                        <p><strong>Status:</strong> <span class="badge ${getStatusClass(appointment.status)}">${appointment.status}</span></p>
                        
                        ${appointment.reason ? `<h6 class="mt-4">Reason</h6><p>${appointment.reason}</p>` : ''}
                        ${appointment.notes ? `<h6 class="mt-4">Notes</h6><p>${appointment.notes}</p>` : ''}
                    </div>
                </div>
            `;
            new bootstrap.Modal(document.getElementById('appointmentModal')).show();
        }
        
        function updateStatus(appointmentId, newStatus) {
            fetch(siteUrl + '/api/appointments.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update_status',
                    appointment_id: appointmentId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Appointment status updated successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function markCompleted(appointmentId) {
            document.getElementById('completeAppointmentId').value = appointmentId;
            document.getElementById('completeForm').reset();
            document.getElementById('completeAppointmentId').value = appointmentId; // Reset clears this
            new bootstrap.Modal(document.getElementById('completeModal')).show();
        }
        
        function addTreatmentNote() {
            document.getElementById('treatmentNoteForm').reset();
            new bootstrap.Modal(document.getElementById('treatmentNoteModal')).show();
        }
        
        function getStatusClass(status) {
            switch (status) {
                case 'pending': return 'bg-warning';
                case 'confirmed': return 'bg-primary';
                case 'completed': return 'bg-success';
                case 'cancelled': return 'bg-danger';
                default: return 'bg-secondary';
            }
        }
        
        // Form submissions
        document.getElementById('completeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            data.action = 'complete_appointment';
            
            fetch(siteUrl + '/api/appointments.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('completeModal')).hide();
                    showAlert('Appointment completed successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        });
        
        document.getElementById('treatmentNoteForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            data.action = 'add_treatment_note';
            
            fetch(siteUrl + '/api/appointments.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('treatmentNoteModal')).hide();
                    showAlert('Treatment note added successfully!', 'success');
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
        .appointment-datetime {
            min-width: 120px;
        }
        
        .pet-owner-info {
            min-width: 200px;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .btn-group-sm .btn {
            padding: 0.25rem 0.4rem;
        }
    </style>
</body>
</html>

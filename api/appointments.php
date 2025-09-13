<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(array('success' => false, 'message' => 'Authentication required'), 401);
}

$user_id = get_user_id();
$user_role = get_user_role();
$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(array('success' => false, 'message' => 'POST method required'), 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = isset($input['action']) ? $input['action'] : '';

switch ($action) {
    case 'update_status':
        // Only vets can update appointment status
        if (get_user_role() !== 'vet') {
            json_response(array('success' => false, 'message' => 'Access denied'));
        }
        
        $appointment_id = (int)$input['appointment_id'];
        $status = sanitize_input($input['status']);
        
        if (!in_array($status, array('pending', 'confirmed', 'completed', 'cancelled'))) {
            json_response(array('success' => false, 'message' => 'Invalid status'));
        }
        
        // Verify appointment belongs to this vet
        $stmt = $db->prepare("SELECT vet_id, owner_id FROM appointments WHERE appointment_id = ?");
        $stmt->execute(array($appointment_id));
        $appointment = $stmt->fetch();
        
        if (!$appointment || $appointment['vet_id'] != $user_id) {
            json_response(array('success' => false, 'message' => 'Appointment not found'));
        }
        
        $stmt = $db->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
        if ($stmt->execute(array($status, $appointment_id))) {
            // Send notification to owner
            $notification_message = "Your appointment status has been updated to: " . ucfirst($status);
            add_notification($appointment['owner_id'], $notification_message, 'appointment_update', $appointment_id);
            
            json_response(array('success' => true, 'message' => 'Appointment status updated'));
        } else {
            json_response(array('success' => false, 'message' => 'Failed to update appointment'));
        }
        break;
        
    case 'complete_appointment':
        // Only vets can complete appointments
        if (get_user_role() !== 'vet') {
            json_response(array('success' => false, 'message' => 'Access denied'));
        }
        
        $appointment_id = (int)$input['appointment_id'];
        $treatment_notes = sanitize_input($input['treatment_notes']);
        $follow_up_date = isset($input['follow_up_date']) && !empty($input['follow_up_date']) ? sanitize_input($input['follow_up_date']) : null;
        $follow_up_notes = isset($input['follow_up_notes']) ? sanitize_input($input['follow_up_notes']) : '';
        
        if (empty($treatment_notes)) {
            json_response(array('success' => false, 'message' => 'Treatment notes are required'));
        }
        
        // Verify appointment belongs to this vet
        $stmt = $db->prepare("SELECT vet_id, owner_id, pet_id FROM appointments WHERE appointment_id = ?");
        $stmt->execute(array($appointment_id));
        $appointment = $stmt->fetch();
        
        if (!$appointment || $appointment['vet_id'] != $user_id) {
            json_response(array('success' => false, 'message' => 'Appointment not found'));
        }
        
        try {
            $db->beginTransaction();
            
            // Update appointment status and notes
            $stmt = $db->prepare("UPDATE appointments SET status = 'completed', notes = ? WHERE appointment_id = ?");
            $stmt->execute(array($treatment_notes, $appointment_id));
            
            // Add health record
            $stmt = $db->prepare("
                INSERT INTO health_records (pet_id, vet_id, record_type, record_date, treatment, notes)
                VALUES (?, ?, 'checkup', CURDATE(), ?, ?)
            ");
            $stmt->execute(array($appointment['pet_id'], $user_id, $treatment_notes, $follow_up_notes));
            
            // Schedule follow-up if requested
            if ($follow_up_date) {
                $stmt = $db->prepare("
                    INSERT INTO appointments (pet_id, owner_id, vet_id, appointment_date, appointment_type, reason, status, notes)
                    VALUES (?, ?, ?, ?, 'follow_up', 'Follow-up appointment', 'pending', ?)
                ");
                $stmt->execute(array($appointment['pet_id'], $appointment['owner_id'], $user_id, $follow_up_date . ' 09:00:00', $follow_up_notes));
            }
            
            $db->commit();
            
            // Send notification to owner
            $notification_message = "Your appointment has been completed. Treatment notes have been added to your pet's medical record.";
            add_notification($appointment['owner_id'], $notification_message, 'appointment_completed', $appointment_id);
            
            json_response(array('success' => true, 'message' => 'Appointment completed successfully'));
        } catch (Exception $e) {
            $db->rollBack();
            json_response(array('success' => false, 'message' => 'Failed to complete appointment'));
        }
        break;
        
    case 'add_treatment_note':
        // Only vets can add treatment notes
        if (get_user_role() !== 'vet') {
            json_response(array('success' => false, 'message' => 'Access denied'));
        }
        
        $appointment_id = (int)$input['appointment_id'];
        $note_content = sanitize_input($input['note_content']);
        
        if (empty($note_content)) {
            json_response(array('success' => false, 'message' => 'Note content is required'));
        }
        
        // Verify appointment belongs to this vet
        $stmt = $db->prepare("SELECT vet_id, pet_id FROM appointments WHERE appointment_id = ?");
        $stmt->execute(array($appointment_id));
        $appointment = $stmt->fetch();
        
        if (!$appointment || $appointment['vet_id'] != $user_id) {
            json_response(array('success' => false, 'message' => 'Appointment not found'));
        }
        
        // Add health record
        $stmt = $db->prepare("
            INSERT INTO health_records (pet_id, vet_id, record_type, record_date, notes)
            VALUES (?, ?, 'note', CURDATE(), ?)
        ");
        
        if ($stmt->execute(array($appointment['pet_id'], $user_id, $note_content))) {
            json_response(array('success' => true, 'message' => 'Treatment note added successfully'));
        } else {
            json_response(array('success' => false, 'message' => 'Failed to add treatment note'));
        }
        break;
        
    case 'get_available_times':
        $vet_id = (int)$input['vet_id'];
        $date = sanitize_input($input['date']);
        
        if (empty($vet_id) || empty($date)) {
            json_response(array('success' => false, 'message' => 'Vet ID and date required'));
        }
        
        // Get booked times for the date
        $stmt = $db->prepare("
            SELECT appointment_time FROM appointments 
            WHERE vet_id = ? AND appointment_date = ? AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute(array($vet_id, $date));
        $booked_times = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Available time slots
        $all_times = array(
            '09:00:00', '09:30:00', '10:00:00', '10:30:00', '11:00:00', '11:30:00',
            '14:00:00', '14:30:00', '15:00:00', '15:30:00', '16:00:00', '16:30:00'
        );
        
        $available_times = array_diff($all_times, $booked_times);
        
        json_response(array('success' => true, 'available_times' => array_values($available_times)));
        break;
        
    default:
        json_response(array('success' => false, 'message' => 'Invalid action'), 400);
}
?>

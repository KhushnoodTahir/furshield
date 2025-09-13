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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    switch ($action) {
        case 'get_patient_record':
            if ($user_role !== 'vet') {
                json_response(array('success' => false, 'message' => 'Access denied'), 403);
            }
            
            $pet_id = (int)$_GET['pet_id'];
            
            // Get patient info
            $stmt = $db->prepare("
                SELECT p.*, u.name as owner_name, u.phone as owner_phone, u.email as owner_email
                FROM pets p 
                JOIN users u ON p.owner_id = u.user_id 
                WHERE p.pet_id = ?
            ");
            $stmt->execute(array($pet_id));
            $patient = $stmt->fetch();
            
            if (!$patient) {
                json_response(array('success' => false, 'message' => 'Patient not found'), 404);
            }
            
            // Get health records for this patient from this vet
            $stmt = $db->prepare("
                SELECT hr.*, u.name as vet_name
                FROM health_records hr
                JOIN users u ON hr.vet_id = u.user_id
                WHERE hr.pet_id = ? AND hr.vet_id = ?
                ORDER BY hr.record_date DESC
            ");
            $stmt->execute(array($pet_id, $user_id));
            $records = $stmt->fetchAll();
            
            json_response(array('success' => true, 'patient' => $patient, 'records' => $records));
            break;
            
        case 'get_health_records':
            $pet_id = (int)$_GET['pet_id'];
            
            // Verify access - owners can see their pets, vets can see their patients
            if ($user_role === 'owner') {
                $stmt = $db->prepare("SELECT owner_id FROM pets WHERE pet_id = ?");
                $stmt->execute(array($pet_id));
                $pet = $stmt->fetch();
                if (!$pet || $pet['owner_id'] != $user_id) {
                    json_response(array('success' => false, 'message' => 'Access denied'), 403);
                }
            }
            
            $stmt = $db->prepare("
                SELECT hr.*, u.name as vet_name 
                FROM health_records hr 
                JOIN users u ON hr.vet_id = u.user_id 
                WHERE hr.pet_id = ? 
                ORDER BY hr.visit_date DESC
            ");
            $stmt->execute(array($pet_id));
            $records = $stmt->fetchAll();
            
            json_response(array('success' => true, 'records' => $records));
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : '';
    
    switch ($action) {
        case 'add_health_record':
            if ($user_role !== 'vet') {
                json_response(array('success' => false, 'message' => 'Only veterinarians can add health records'));
            }
            
            $pet_id = (int)$input['pet_id'];
            $visit_type = sanitize_input($input['visit_type']);
            $visit_date = sanitize_input($input['visit_date']);
            $diagnosis = isset($input['diagnosis']) ? sanitize_input($input['diagnosis']) : '';
            $treatment = isset($input['treatment']) ? sanitize_input($input['treatment']) : '';
            $notes = isset($input['notes']) ? sanitize_input($input['notes']) : '';
            $weight = isset($input['weight']) && $input['weight'] !== '' ? (float)$input['weight'] : null;
            $temperature = isset($input['temperature']) && $input['temperature'] !== '' ? (float)$input['temperature'] : null;
            
            if (empty($pet_id) || empty($visit_type) || empty($visit_date)) {
                json_response(array('success' => false, 'message' => 'Pet ID, visit type, and date are required'));
            }
            
            // Verify pet exists
            $stmt = $db->prepare("SELECT pet_id FROM pets WHERE pet_id = ?");
            $stmt->execute(array($pet_id));
            if (!$stmt->fetch()) {
                json_response(array('success' => false, 'message' => 'Pet not found'));
            }
            
            // Insert health record
            $stmt = $db->prepare("
                INSERT INTO health_records 
                (pet_id, vet_id, visit_type, visit_date, diagnosis, treatment, medications, notes, next_visit_date, weight) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute(array($pet_id, $user_id, $visit_type, $visit_date, $diagnosis, $treatment, '', $notes, '', $weight))) {
                // Update pet's weight if provided
                if ($weight !== null) {
                    $stmt = $db->prepare("UPDATE pets SET weight = ? WHERE pet_id = ?");
                    $stmt->execute(array($weight, $pet_id));
                }
                
                json_response(array('success' => true, 'message' => 'Health record added successfully'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to add health record'));
            }
            break;
            
        case 'update_health_record':
            if ($user_role !== 'vet') {
                json_response(array('success' => false, 'message' => 'Only veterinarians can update health records'));
            }
            
            $record_id = (int)$input['record_id'];
            $visit_type = sanitize_input($input['visit_type']);
            $visit_date = sanitize_input($input['visit_date']);
            $diagnosis = isset($input['diagnosis']) ? sanitize_input($input['diagnosis']) : '';
            $treatment = isset($input['treatment']) ? sanitize_input($input['treatment']) : '';
            $notes = isset($input['notes']) ? sanitize_input($input['notes']) : '';
            $weight = isset($input['weight']) && $input['weight'] !== '' ? (float)$input['weight'] : null;
            $temperature = isset($input['temperature']) && $input['temperature'] !== '' ? (float)$input['temperature'] : null;
            
            // Verify record belongs to this vet
            $stmt = $db->prepare("SELECT vet_id, pet_id FROM health_records WHERE record_id = ?");
            $stmt->execute(array($record_id));
            $record = $stmt->fetch();
            
            if (!$record || $record['vet_id'] != $user_id) {
                json_response(array('success' => false, 'message' => 'Health record not found'));
            }
            
            $stmt = $db->prepare("
                UPDATE health_records 
                SET visit_type = ?, visit_date = ?, diagnosis = ?, treatment = ?, 
                    medications = ?, notes = ?, next_visit_date = ?, weight = ?
                WHERE record_id = ? AND vet_id = ?
            ");
            
            if ($stmt->execute(array($visit_type, $visit_date, $diagnosis, $treatment, '', $notes, '', $weight, $record_id, $user_id))) {
                // Update pet's weight if provided
                if ($weight !== null) {
                    $stmt = $db->prepare("UPDATE pets SET weight = ? WHERE pet_id = ?");
                    $stmt->execute(array($weight, $record['pet_id']));
                }
                
                json_response(array('success' => true, 'message' => 'Health record updated successfully'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to update health record'));
            }
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

json_response(array('success' => false, 'message' => 'Method not allowed'), 405);
?>

<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(array('success' => false, 'message' => 'Authentication required'), 401);
}

$user_id = get_user_id();
$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    switch ($action) {
        case 'get_animal':
            $listing_id = (int)$_GET['id'];
            
            $stmt = $db->prepare("
                SELECT a.*, u.name as shelter_name, u.email as shelter_email, u.phone as shelter_phone, 
                       u.city, u.state
                FROM adoption_listings a 
                JOIN users u ON a.shelter_id = u.user_id 
                WHERE a.listing_id = ? AND a.status = 'available'
            ");
            $stmt->execute(array($listing_id));
            $animal = $stmt->fetch();
            
            if ($animal) {
                json_response(array('success' => true, 'animal' => $animal));
            } else {
                json_response(array('success' => false, 'message' => 'Animal not found'), 404);
            }
            break;
            
        case 'get_applications':
            // Only for pet owners to see their applications
            if (get_user_role() !== 'owner') {
                json_response(array('success' => false, 'message' => 'Access denied'), 403);
            }
            
            $stmt = $db->prepare("
                SELECT aa.*, al.name as animal_name, al.species, al.breed, al.photo,
                       u.name as shelter_name
                FROM adoption_applications aa
                JOIN adoption_listings al ON aa.listing_id = al.listing_id
                JOIN users u ON al.shelter_id = u.user_id
                WHERE aa.applicant_id = ?
                ORDER BY aa.application_date DESC
            ");
            $stmt->execute(array($user_id));
            $applications = $stmt->fetchAll();
            
            json_response(array('success' => true, 'applications' => $applications));
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : '';
    
    switch ($action) {
        case 'submit_application':
            // Only pet owners can submit applications
            if (get_user_role() !== 'owner') {
                json_response(array('success' => false, 'message' => 'Only pet owners can submit adoption applications'));
            }
            
            $listing_id = (int)$input['listing_id'];
            $experience = sanitize_input($input['experience']);
            $living_situation = sanitize_input($input['living_situation']);
            $reason = sanitize_input($input['reason']);
            
            if (empty($experience) || empty($living_situation) || empty($reason)) {
                json_response(array('success' => false, 'message' => 'All fields are required'));
            }
            
            // Check if listing exists and is available
            $stmt = $db->prepare("SELECT listing_id, shelter_id FROM adoption_listings WHERE listing_id = ? AND status = 'available'");
            $stmt->execute(array($listing_id));
            $listing = $stmt->fetch();
            
            if (!$listing) {
                json_response(array('success' => false, 'message' => 'Animal listing not found or no longer available'));
            }
            
            // Check if user already applied for this animal
            $stmt = $db->prepare("SELECT application_id FROM adoption_applications WHERE listing_id = ? AND applicant_id = ?");
            $stmt->execute(array($listing_id, $user_id));
            if ($stmt->fetch()) {
                json_response(array('success' => false, 'message' => 'You have already submitted an application for this animal'));
            }
            
            // Insert application
            $stmt = $db->prepare("
                INSERT INTO adoption_applications (listing_id, applicant_id, experience, living_situation, reason, status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            
            if ($stmt->execute(array($listing_id, $user_id, $experience, $living_situation, $reason))) {
                // Send notification to shelter
                $user_profile = get_user_profile($user_id);
                $notification_message = "New adoption application received from " . $user_profile['name'] . " for your animal listing.";
                add_notification($listing['shelter_id'], $notification_message, 'adoption_application', $listing_id);
                
                json_response(array('success' => true, 'message' => 'Application submitted successfully'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to submit application'));
            }
            break;
            
        case 'update_application_status':
            // Only shelters can update application status
            if (get_user_role() !== 'shelter') {
                json_response(array('success' => false, 'message' => 'Access denied'));
            }
            
            $application_id = (int)$input['application_id'];
            $status = sanitize_input($input['status']);
            $notes = isset($input['notes']) ? sanitize_input($input['notes']) : '';
            
            if (!in_array($status, array('pending', 'approved', 'rejected'))) {
                json_response(array('success' => false, 'message' => 'Invalid status'));
            }
            
            // Verify application belongs to shelter's listing
            $stmt = $db->prepare("
                SELECT aa.applicant_id, al.shelter_id, al.name as animal_name
                FROM adoption_applications aa
                JOIN adoption_listings al ON aa.listing_id = al.listing_id
                WHERE aa.application_id = ?
            ");
            $stmt->execute(array($application_id));
            $application = $stmt->fetch();
            
            if (!$application || $application['shelter_id'] != $user_id) {
                json_response(array('success' => false, 'message' => 'Application not found'));
            }
            
            // Update application
            $stmt = $db->prepare("UPDATE adoption_applications SET status = ?, notes = ? WHERE application_id = ?");
            if ($stmt->execute(array($status, $notes, $application_id))) {
                // Send notification to applicant
                $status_message = ucfirst($status);
                $notification_message = "Your adoption application for " . $application['animal_name'] . " has been " . $status_message . ".";
                add_notification($application['applicant_id'], $notification_message, 'adoption_status', $application_id);
                
                json_response(array('success' => true, 'message' => 'Application status updated'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to update application'));
            }
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

json_response(array('success' => false, 'message' => 'Method not allowed'), 405);
?>

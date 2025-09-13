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
    // Get unread notifications count
    $notifications = get_unread_notifications($user_id);
    json_response(array(
        'success' => true, 
        'count' => count($notifications),
        'notifications' => $notifications
    ));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : '';
    
    switch ($action) {
        case 'mark_read':
            $notification_id = (int)$input['notification_id'];
            
            // Verify notification belongs to user
            $stmt = $db->prepare("SELECT user_id FROM notifications WHERE notification_id = ?");
            $stmt->execute(array($notification_id));
            $notification = $stmt->fetch();
            
            if (!$notification || $notification['user_id'] != $user_id) {
                json_response(array('success' => false, 'message' => 'Notification not found'), 404);
            }
            
            if (mark_notification_read($notification_id)) {
                json_response(array('success' => true, 'message' => 'Notification marked as read'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to mark notification as read'));
            }
            break;
            
        case 'mark_all_read':
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
            if ($stmt->execute(array($user_id))) {
                json_response(array('success' => true, 'message' => 'All notifications marked as read'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to mark notifications as read'));
            }
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

json_response(array('success' => false, 'message' => 'Method not allowed'), 405);
?>

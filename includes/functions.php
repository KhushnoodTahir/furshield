<?php
// FurShield Utility Functions

// Security functions
function generate_csrf_token() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verify_csrf_token($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_phone($phone) {
    return preg_match('/^[\+]?[1-9][\d]{0,15}$/', $phone);
}

// Password functions
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

function validate_password($password) {
    return strlen($password) >= PASSWORD_MIN_LENGTH;
}

// Session functions
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function get_user_id() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

function get_user_role() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

function require_role($allowed_roles) {
    require_login();
    if (!in_array(get_user_role(), $allowed_roles)) {
        header('Location: ' . SITE_URL . '/index.php?error=access_denied');
        exit();
    }
}

function logout_user() {
    session_destroy();
    header('Location: ' . SITE_URL . '/index.php');
    exit();
}

// File upload functions
function upload_file($file, $subfolder = '') {
    if (!isset($file['error']) || is_array($file['error'])) {
        return array('success' => false, 'message' => 'Invalid file parameters');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return array('success' => false, 'message' => 'No file sent');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return array('success' => false, 'message' => 'File size exceeds limit');
        default:
            return array('success' => false, 'message' => 'Unknown upload error');
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return array('success' => false, 'message' => 'File size exceeds maximum allowed');
    }

    $file_info = pathinfo($file['name']);
    $extension = strtolower($file_info['extension']);
    
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        return array('success' => false, 'message' => 'File type not allowed');
    }

    $upload_dir = UPLOAD_PATH . $subfolder;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return array('success' => false, 'message' => 'Failed to move uploaded file');
    }

    return array('success' => true, 'filename' => $filename, 'path' => $subfolder . '/' . $filename);
}

// Date and time functions
function format_date($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

function format_datetime($datetime, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($datetime));
}

function time_ago($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

// Notification functions
function add_notification($user_id, $title, $message, $type = 'general') {
    $db = get_db_connection();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    return $stmt->execute(array($user_id, $title, $message, $type));
}

function get_unread_notifications($user_id) {
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = FALSE ORDER BY created_date DESC");
    $stmt->execute(array($user_id));
    return $stmt->fetchAll();
}

function mark_notification_read($notification_id) {
    $db = get_db_connection();
    $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ?");
    return $stmt->execute(array($notification_id));
}

// Pagination functions
function paginate($total_records, $current_page = 1, $records_per_page = RECORDS_PER_PAGE) {
    $total_pages = ceil($total_records / $records_per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $records_per_page;
    
    return array(
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'records_per_page' => $records_per_page,
        'offset' => $offset,
        'has_previous' => $current_page > 1,
        'has_next' => $current_page < $total_pages
    );
}

// Search and filter functions
function build_search_query($base_query, $search_fields, $search_term) {
    if (empty($search_term)) {
        return $base_query;
    }
    
    $search_conditions = array();
    foreach ($search_fields as $field) {
        $search_conditions[] = "$field LIKE :search_term";
    }
    
    $search_clause = "(" . implode(" OR ", $search_conditions) . ")";
    
    if (strpos($base_query, 'WHERE') !== false) {
        return $base_query . " AND " . $search_clause;
    } else {
        return $base_query . " WHERE " . $search_clause;
    }
}

// Email functions
function send_email($to, $subject, $message, $headers = '') {
    if (empty($headers)) {
        $headers = "From: " . SITE_EMAIL . "\r\n";
        $headers .= "Reply-To: " . SITE_EMAIL . "\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    return mail($to, $subject, $message, $headers);
}

// Utility functions
function redirect($url, $permanent = false) {
    if ($permanent) {
        header('HTTP/1.1 301 Moved Permanently');
    }
    header('Location: ' . $url);
    exit();
}

function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function get_age_from_birthdate($birthdate) {
    $birth = new DateTime($birthdate);
    $today = new DateTime();
    return $birth->diff($today)->y;
}

function generate_random_string($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
}

// Debug function
function debug_log($message, $data = null) {
    $log_message = date('Y-m-d H:i:s') . " - " . $message;
    if ($data !== null) {
        $log_message .= " - " . print_r($data, true);
    }
    error_log($log_message . "\n", 3, dirname(__DIR__) . '/debug.log');
}
?>

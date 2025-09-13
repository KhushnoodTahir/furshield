<?php
// FurShield Authentication Functions

function login_user($email, $password) {
    $db = get_db_connection();
    
    $stmt = $db->prepare("SELECT user_id, name, email, password_hash, role, is_active FROM users WHERE email = ? AND is_active = TRUE");
    $stmt->execute(array($email));
    $user = $stmt->fetch();
    
    if ($user && verify_password($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        
        // Update last login
        $update_stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
        $update_stmt->execute(array($user['user_id']));
        
        return array('success' => true, 'user' => $user);
    }
    
    return array('success' => false, 'message' => 'Invalid email or password');
}

function register_user($data) {
    $db = get_db_connection();
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute(array($data['email']));
    if ($stmt->fetch()) {
        return array('success' => false, 'message' => 'Email already registered');
    }
    
    // Validate required fields
    $required_fields = array('name', 'email', 'password', 'role');
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            return array('success' => false, 'message' => 'All fields are required');
        }
    }
    
    // Validate email
    if (!validate_email($data['email'])) {
        return array('success' => false, 'message' => 'Invalid email format');
    }
    
    // Validate password
    if (!validate_password($data['password'])) {
        return array('success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters');
    }
    
    // Validate role
    $allowed_roles = array('owner', 'vet', 'shelter');
    if (!in_array($data['role'], $allowed_roles)) {
        return array('success' => false, 'message' => 'Invalid role selected');
    }
    
    // Hash password
    $password_hash = hash_password($data['password']);
    
    // Insert user
    $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role, phone, address, city, state, zip_code, specialization, license_number, shelter_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $result = $stmt->execute(array(
        $data['name'],
        $data['email'],
        $password_hash,
        $data['role'],
        isset($data['phone']) ? $data['phone'] : null,
        isset($data['address']) ? $data['address'] : null,
        isset($data['city']) ? $data['city'] : null,
        isset($data['state']) ? $data['state'] : null,
        isset($data['zip_code']) ? $data['zip_code'] : null,
        isset($data['specialization']) ? $data['specialization'] : null,
        isset($data['license_number']) ? $data['license_number'] : null,
        isset($data['shelter_name']) ? $data['shelter_name'] : null
    ));
    
    if ($result) {
        $user_id = $db->lastInsertId();
        return array('success' => true, 'user_id' => $user_id, 'message' => 'Registration successful');
    }
    
    return array('success' => false, 'message' => 'Registration failed');
}

function generate_reset_token($email) {
    $db = get_db_connection();
    
    $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ? AND is_active = TRUE");
    $stmt->execute(array($email));
    $user = $stmt->fetch();
    
    if (!$user) {
        return array('success' => false, 'message' => 'Email not found');
    }
    
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE user_id = ?");
    $result = $stmt->execute(array($token, $expires, $user['user_id']));
    
    if ($result) {
        return array('success' => true, 'token' => $token);
    }
    
    return array('success' => false, 'message' => 'Failed to generate reset token');
}

function verify_reset_token($token) {
    $db = get_db_connection();
    
    $stmt = $db->prepare("SELECT user_id, email FROM users WHERE reset_token = ? AND reset_token_expires > NOW() AND is_active = TRUE");
    $stmt->execute(array($token));
    $user = $stmt->fetch();
    
    if ($user) {
        return array('success' => true, 'user' => $user);
    }
    
    return array('success' => false, 'message' => 'Invalid or expired reset token');
}

function reset_password($token, $new_password) {
    $verification = verify_reset_token($token);
    if (!$verification['success']) {
        return $verification;
    }
    
    if (!validate_password($new_password)) {
        return array('success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters');
    }
    
    $db = get_db_connection();
    $password_hash = hash_password($new_password);
    
    $stmt = $db->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE user_id = ?");
    $result = $stmt->execute(array($password_hash, $verification['user']['user_id']));
    
    if ($result) {
        return array('success' => true, 'message' => 'Password reset successful');
    }
    
    return array('success' => false, 'message' => 'Failed to reset password');
}

function get_user_profile($user_id) {
    $db = get_db_connection();
    
    $stmt = $db->prepare("SELECT user_id, name, email, role, phone, address, city, state, zip_code, profile_image, specialization, license_number, shelter_name, registration_date, last_login FROM users WHERE user_id = ? AND is_active = TRUE");
    $stmt->execute(array($user_id));
    
    return $stmt->fetch();
}

function update_user_profile($user_id, $data) {
    $db = get_db_connection();
    
    $allowed_fields = array('name', 'phone', 'address', 'city', 'state', 'zip_code', 'specialization', 'license_number', 'shelter_name');
    $update_fields = array();
    $values = array();
    
    foreach ($allowed_fields as $field) {
        if (isset($data[$field])) {
            $update_fields[] = "$field = ?";
            $values[] = $data[$field];
        }
    }
    
    if (empty($update_fields)) {
        return array('success' => false, 'message' => 'No fields to update');
    }
    
    $values[] = $user_id;
    $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE user_id = ?";
    
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($values);
    
    if ($result) {
        return array('success' => true, 'message' => 'Profile updated successfully');
    }
    
    return array('success' => false, 'message' => 'Failed to update profile');
}

function change_password($user_id, $current_password, $new_password) {
    $db = get_db_connection();
    
    $stmt = $db->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $stmt->execute(array($user_id));
    $user = $stmt->fetch();
    
    if (!$user || !verify_password($current_password, $user['password_hash'])) {
        return array('success' => false, 'message' => 'Current password is incorrect');
    }
    
    if (!validate_password($new_password)) {
        return array('success' => false, 'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters');
    }
    
    $new_hash = hash_password($new_password);
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    $result = $stmt->execute(array($new_hash, $user_id));
    
    if ($result) {
        return array('success' => true, 'message' => 'Password changed successfully');
    }
    
    return array('success' => false, 'message' => 'Failed to change password');
}

function check_session_timeout() {
    if (isset($_SESSION['login_time'])) {
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            session_destroy();
            return false;
        }
        $_SESSION['login_time'] = time(); // Refresh session time
    }
    return true;
}

function get_dashboard_url($role) {
    switch ($role) {
        case 'owner':
            return SITE_URL . '/dashboard/owner-dashboard.php';
        case 'vet':
            return SITE_URL . '/dashboard/vet-dashboard.php';
        case 'shelter':
            return SITE_URL . '/dashboard/shelter-dashboard.php';
        default:
            return SITE_URL . '/index.php';
    }
}
?>

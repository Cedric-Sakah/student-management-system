<?php
require_once 'config.php';
require_once 'functions.php';

// Admin login
function admin_login($username, $password) {
    global $conn;
    
    $username = sanitize_input($username);
    
    $sql = "SELECT id, username, password, full_name FROM admins WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        if (verify_password($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];
            return true;
        }
    }
    return false;
}

// Admin logout
function admin_logout() {
    session_destroy();
    redirect('admin_login.php');
}

// Check admin authentication
function require_admin_login() {
    if (!is_admin_logged_in()) {
        redirect('admin_login.php');
    }
}

// Create default admin if not exists
function create_default_admin() {
    global $conn;
    
    $check_sql = "SELECT id FROM admins LIMIT 1";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows == 0) {
        $username = 'admin';
        $password = hash_password('admin123');
        $full_name = 'System Administrator';
        
        $sql = "INSERT INTO admins (username, password, full_name, created_at) VALUES (?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $username, $password, $full_name);
        $stmt->execute();
    }
}
?>
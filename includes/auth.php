<?php
require_once 'config.php';
require_once 'functions.php';

// Student login
function student_login($email, $password) {
    global $conn;
    
    $email = sanitize_input($email);
    
    $sql = "SELECT id, email, password, first_name, last_name FROM students WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (verify_password($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            return true;
        }
    }
    return false;
}

// Student registration
function student_register($data) {
    global $conn;
    
    // Sanitize inputs
    $first_name = sanitize_input($data['first_name']);
    $last_name = sanitize_input($data['last_name']);
    $email = sanitize_input($data['email']);
    $password = hash_password($data['password']);
    $phone = sanitize_input($data['phone']);
    $address = sanitize_input($data['address']);
    $program_id = (int)$data['program_id'];
    
    // Check if email already exists
    $check_sql = "SELECT id FROM students WHERE email = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        return false; // Email already exists
    }
    
    // Generate student ID
    $student_id = 'STU' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    $sql = "INSERT INTO students (student_id, first_name, last_name, email, password, phone, address, program_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssi", $student_id, $first_name, $last_name, $email, $password, $phone, $address, $program_id);
    
    return $stmt->execute();
}

// Student logout
function student_logout() {
    session_destroy();
    redirect('login.php');
}

// Check authentication
function require_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}
?>
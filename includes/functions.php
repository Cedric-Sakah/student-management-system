<?php
require_once 'config.php';

// Sanitize input data
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if admin is logged in
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Redirect function
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Generate random password
function generate_password($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    return substr(str_shuffle($chars), 0, $length);
}

// Format date
function format_date($date) {
    return date('M d, Y', strtotime($date));
}

// Calculate GPA
function calculate_gpa($marks) {
    if (empty($marks)) return 0;
    
    $total_points = 0;
    $total_credits = 0;
    
    foreach ($marks as $mark) {
        $grade_point = get_grade_point($mark['score']);
        $credits = $mark['credits'] ?? 3; // Default 3 credits
        $total_points += $grade_point * $credits;
        $total_credits += $credits;
    }
    
    return $total_credits > 0 ? round($total_points / $total_credits, 2) : 0;
}

// Get grade point from score
function get_grade_point($score) {
    if ($score >= 90) return 4.0;
    if ($score >= 80) return 3.0;
    if ($score >= 70) return 2.0;
    if ($score >= 60) return 1.0;
    return 0.0;
}

// Get letter grade from score
function get_letter_grade($score) {
    if ($score >= 90) return 'A';
    if ($score >= 80) return 'B';
    if ($score >= 70) return 'C';
    if ($score >= 60) return 'D';
    return 'F';
}

// Validate email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Hash password
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}
?>
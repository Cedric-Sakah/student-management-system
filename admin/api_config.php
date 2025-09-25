<?php
// API Configuration and Helper Functions

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();
require_once '../includes/config.php';
require_once '../includes/admin_auth.php';

// Function to send JSON response
function sendResponse($success, $data = null, $message = '', $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

// Function to validate admin authentication
function validateAdmin() {
    if (!isAdminLoggedIn()) {
        sendResponse(false, null, 'Unauthorized access', 401);
    }
}

// Function to get JSON input
function getJsonInput() {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendResponse(false, null, 'Invalid JSON input', 400);
    }
    
    return $data;
}

// Function to generate unique matricule
function generateMatricule($programCode, $pdo) {
    $year = date('Y');
    
    try {
        // Get or create counter for this program and year
        $stmt = $pdo->prepare("
            INSERT INTO matricule_counter (program_code, year, counter) 
            VALUES (?, ?, 1) 
            ON DUPLICATE KEY UPDATE counter = counter + 1
        ");
        $stmt->execute([$programCode, $year]);
        
        // Get the current counter
        $stmt = $pdo->prepare("
            SELECT counter FROM matricule_counter 
            WHERE program_code = ? AND year = ?
        ");
        $stmt->execute([$programCode, $year]);
        $counter = $stmt->fetchColumn();
        
        // Format: PROGRAMCODE-YEAR-COUNTER (e.g., CS-2025-001)
        return $programCode . '-' . $year . '-' . str_pad($counter, 3, '0', STR_PAD_LEFT);
        
    } catch (PDOException $e) {
        throw new Exception('Error generating matricule: ' . $e->getMessage());
    }
}

// Function to calculate grade from total score
function calculateGrade($totalScore) {
    if ($totalScore >= 90) return ['grade' => 'A+', 'gpa' => 4.0];
    if ($totalScore >= 85) return ['grade' => 'A', 'gpa' => 3.7];
    if ($totalScore >= 80) return ['grade' => 'A-', 'gpa' => 3.3];
    if ($totalScore >= 75) return ['grade' => 'B+', 'gpa' => 3.0];
    if ($totalScore >= 70) return ['grade' => 'B', 'gpa' => 2.7];
    if ($totalScore >= 65) return ['grade' => 'B-', 'gpa' => 2.3];
    if ($totalScore >= 60) return ['grade' => 'C+', 'gpa' => 2.0];
    if ($totalScore >= 55) return ['grade' => 'C', 'gpa' => 1.7];
    if ($totalScore >= 50) return ['grade' => 'C-', 'gpa' => 1.3];
    if ($totalScore >= 45) return ['grade' => 'D', 'gpa' => 1.0];
    return ['grade' => 'F', 'gpa' => 0.0];
}

// Function to log admin activity
function logActivity($adminId, $description, $pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activities (admin_id, description, ip_address) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$adminId, $description, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (PDOException $e) {
        // Log error but don't fail the main operation
        error_log('Failed to log activity: ' . $e->getMessage());
    }
}
?>


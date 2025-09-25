<?php
// Student Management API

require_once 'api_config.php';

validateAdmin();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGetStudents();
        break;
    case 'POST':
        handleAddStudent();
        break;
    case 'PUT':
        handleUpdateStudent();
        break;
    case 'DELETE':
        handleDeleteStudent();
        break;
    default:
        sendResponse(false, null, 'Method not allowed', 405);
}

function handleGetStudents() {
    global $pdo;
    
    try {
        $search = $_GET['search'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(1, min(100, intval($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;
        
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = "WHERE (s.full_name LIKE ? OR s.matricule LIKE ? OR s.email LIKE ? OR p.name LIKE ?)";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
        }
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) 
            FROM students s 
            LEFT JOIN programs p ON s.program_id = p.id 
            $whereClause
        ";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalCount = $stmt->fetchColumn();
        
        // Get students
        $sql = "
            SELECT 
                s.id, s.matricule, s.full_name, s.email, s.username,
                s.is_active, s.created_at, s.updated_at,
                p.id as program_id, p.name as program_name, p.code as program_code,
                sr.admission_date, sr.status
            FROM students s
            LEFT JOIN programs p ON s.program_id = p.id
            LEFT JOIN student_records sr ON s.matricule = sr.matricule
            $whereClause
            ORDER BY s.full_name
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendResponse(true, [
            'students' => $students,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $totalCount,
                'pages' => ceil($totalCount / $limit)
            ]
        ], 'Students retrieved successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, null, 'Database error: ' . $e->getMessage(), 500);
    }
}

function handleAddStudent() {
    global $pdo;
    
    try {
        $data = getJsonInput();
        
        // Validate required fields
        $required = ['full_name', 'email', 'program_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                sendResponse(false, null, "Field '$field' is required", 400);
            }
        }
        
        // Get program code for matricule generation
        $stmt = $pdo->prepare("SELECT code FROM programs WHERE id = ?");
        $stmt->execute([$data['program_id']]);
        $programCode = $stmt->fetchColumn();
        
        if (!$programCode) {
            sendResponse(false, null, 'Invalid program ID', 400);
        }
        
        // Generate matricule
        $matricule = generateMatricule($programCode, $pdo);
        
        // Generate username from full name
        $username = strtolower(str_replace([' ', '.', '-'], ['_', '_', '_'], $data['full_name']));
        $username = preg_replace('/[^a-z0-9_]/', '', $username);
        
        // Check for duplicate username
        $counter = 1;
        $originalUsername = $username;
        while (true) {
            $stmt = $pdo->prepare("SELECT id FROM students WHERE username = ?");
            $stmt->execute([$username]);
            if (!$stmt->fetch()) break;
            $username = $originalUsername . '_' . $counter++;
        }
        
        // Check for duplicate email
        $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            sendResponse(false, null, 'Email already exists', 400);
        }
        
        $pdo->beginTransaction();
        
        // Insert into students table
        $defaultPassword = password_hash('student123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO students (matricule, username, email, password, full_name, program_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $matricule, $username, $data['email'], $defaultPassword, 
            $data['full_name'], $data['program_id']
        ]);
        
        $studentId = $pdo->lastInsertId();
        
        // Insert into student_records table
        $stmt = $pdo->prepare("
            INSERT INTO student_records (matricule, full_name, program_id, admission_date)
            VALUES (?, ?, ?, CURDATE())
        ");
        $stmt->execute([$matricule, $data['full_name'], $data['program_id']]);
        
        $pdo->commit();
        
        // Log activity
        logActivity($_SESSION['admin_id'], "Added student: {$data['full_name']} ($matricule)", $pdo);
        
        // Get the created student data
        $stmt = $pdo->prepare("
            SELECT 
                s.id, s.matricule, s.full_name, s.email, s.username,
                s.is_active, s.created_at,
                p.name as program_name, p.code as program_code
            FROM students s
            LEFT JOIN programs p ON s.program_id = p.id
            WHERE s.id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        sendResponse(true, $student, 'Student added successfully', 201);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        sendResponse(false, null, $e->getMessage(), 500);
    }
}

function handleUpdateStudent() {
    global $pdo;
    
    try {
        $data = getJsonInput();
        
        if (empty($data['id'])) {
            sendResponse(false, null, 'Student ID is required', 400);
        }
        
        // Check if student exists
        $stmt = $pdo->prepare("SELECT id, matricule, full_name FROM students WHERE id = ?");
        $stmt->execute([$data['id']]);
        $existingStudent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$existingStudent) {
            sendResponse(false, null, 'Student not found', 404);
        }
        
        // Build update query dynamically
        $updateFields = [];
        $params = [];
        
        $allowedFields = ['full_name', 'email', 'program_id', 'is_active'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            sendResponse(false, null, 'No valid fields to update', 400);
        }
        
        // Check for duplicate email if email is being updated
        if (isset($data['email'])) {
            $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
            $stmt->execute([$data['email'], $data['id']]);
            if ($stmt->fetch()) {
                sendResponse(false, null, 'Email already exists', 400);
            }
        }
        
        $pdo->beginTransaction();
        
        // Update students table
        $params[] = $data['id'];
        $sql = "UPDATE students SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Update student_records table if full_name or program_id changed
        if (isset($data['full_name']) || isset($data['program_id'])) {
            $recordUpdateFields = [];
            $recordParams = [];
            
            if (isset($data['full_name'])) {
                $recordUpdateFields[] = "full_name = ?";
                $recordParams[] = $data['full_name'];
            }
            
            if (isset($data['program_id'])) {
                $recordUpdateFields[] = "program_id = ?";
                $recordParams[] = $data['program_id'];
            }
            
            if (!empty($recordUpdateFields)) {
                $recordParams[] = $existingStudent['matricule'];
                $recordSql = "UPDATE student_records SET " . implode(', ', $recordUpdateFields) . " WHERE matricule = ?";
                $stmt = $pdo->prepare($recordSql);
                $stmt->execute($recordParams);
            }
        }
        
        $pdo->commit();
        
        // Log activity
        logActivity($_SESSION['admin_id'], "Updated student: {$existingStudent['full_name']} ({$existingStudent['matricule']})", $pdo);
        
        // Get updated student data
        $stmt = $pdo->prepare("
            SELECT 
                s.id, s.matricule, s.full_name, s.email, s.username,
                s.is_active, s.created_at, s.updated_at,
                p.name as program_name, p.code as program_code
            FROM students s
            LEFT JOIN programs p ON s.program_id = p.id
            WHERE s.id = ?
        ");
        $stmt->execute([$data['id']]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        sendResponse(true, $student, 'Student updated successfully');
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        sendResponse(false, null, $e->getMessage(), 500);
    }
}

function handleDeleteStudent() {
    global $pdo;
    
    try {
        $studentId = $_GET['id'] ?? null;
        
        if (empty($studentId)) {
            sendResponse(false, null, 'Student ID is required', 400);
        }
        
        // Check if student exists
        $stmt = $pdo->prepare("SELECT id, matricule, full_name FROM students WHERE id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            sendResponse(false, null, 'Student not found', 404);
        }
        
        $pdo->beginTransaction();
        
        // Delete student (this will cascade to student_records and results due to foreign keys)
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$studentId]);
        
        $pdo->commit();
        
        // Log activity
        logActivity($_SESSION['admin_id'], "Deleted student: {$student['full_name']} ({$student['matricule']})", $pdo);
        
        sendResponse(true, null, 'Student deleted successfully');
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        sendResponse(false, null, $e->getMessage(), 500);
    }
}
?>


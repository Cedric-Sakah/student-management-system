<?php
// Marks/Results Management API

require_once 'api_config.php';

validateAdmin();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'transcript':
                    handleGetTranscript();
                    break;
                case 'student_results':
                    handleGetStudentResults();
                    break;
                default:
                    handleGetResults();
            }
        } else {
            handleGetResults();
        }
        break;
    case 'POST':
        handleSaveMarks();
        break;
    case 'PUT':
        handleUpdateMarks();
        break;
    case 'DELETE':
        handleDeleteResult();
        break;
    default:
        sendResponse(false, null, 'Method not allowed', 405);
}

function handleGetResults() {
    global $pdo;
    
    try {
        $search = $_GET['search'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(1, min(100, intval($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;
        
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = "WHERE (s.full_name LIKE ? OR s.matricule LIKE ? OR c.course_name LIKE ?)";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) 
            FROM results r
            JOIN students s ON r.student_id = s.id
            JOIN courses c ON r.course_id = c.id
            $whereClause
        ";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalCount = $stmt->fetchColumn();
        
        // Get results
        $sql = "
            SELECT 
                r.id, r.midterm_score, r.final_score, r.total_score, 
                r.grade, r.gpa_points, r.created_at, r.updated_at,
                s.id as student_id, s.matricule, s.full_name as student_name,
                c.id as course_id, c.course_code, c.course_name, c.credits,
                sem.name as semester_name
            FROM results r
            JOIN students s ON r.student_id = s.id
            JOIN courses c ON r.course_id = c.id
            LEFT JOIN semesters sem ON r.semester_id = sem.id
            $whereClause
            ORDER BY r.updated_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendResponse(true, [
            'results' => $results,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $totalCount,
                'pages' => ceil($totalCount / $limit)
            ]
        ], 'Results retrieved successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, null, 'Database error: ' . $e->getMessage(), 500);
    }
}

function handleSaveMarks() {
    global $pdo;
    
    try {
        $data = getJsonInput();
        
        // Validate required fields
        $required = ['student_id', 'course_id', 'midterm_score', 'final_score'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                sendResponse(false, null, "Field '$field' is required", 400);
            }
        }
        
        // Validate score ranges
        if ($data['midterm_score'] < 0 || $data['midterm_score'] > 100) {
            sendResponse(false, null, 'Midterm score must be between 0 and 100', 400);
        }
        
        if ($data['final_score'] < 0 || $data['final_score'] > 100) {
            sendResponse(false, null, 'Final score must be between 0 and 100', 400);
        }
        
        // Get active semester
        $stmt = $pdo->prepare("SELECT id FROM semesters WHERE is_active = 1 LIMIT 1");
        $stmt->execute();
        $semesterId = $stmt->fetchColumn();
        
        if (!$semesterId) {
            sendResponse(false, null, 'No active semester found', 400);
        }
        
        // Calculate total score and grade
        $totalScore = $data['midterm_score'] + $data['final_score'];
        $gradeInfo = calculateGrade($totalScore);
        
        // Check if record already exists
        $stmt = $pdo->prepare("
            SELECT id FROM results 
            WHERE student_id = ? AND course_id = ? AND semester_id = ?
        ");
        $stmt->execute([$data['student_id'], $data['course_id'], $semesterId]);
        $existingResult = $stmt->fetch();
        
        $pdo->beginTransaction();
        
        if ($existingResult) {
            // Update existing record
            $stmt = $pdo->prepare("
                UPDATE results 
                SET midterm_score = ?, final_score = ?, grade = ?, gpa_points = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $data['midterm_score'], $data['final_score'], 
                $gradeInfo['grade'], $gradeInfo['gpa'], $existingResult['id']
            ]);
            $resultId = $existingResult['id'];
        } else {
            // Insert new record
            $stmt = $pdo->prepare("
                INSERT INTO results (student_id, course_id, semester_id, midterm_score, final_score, grade, gpa_points)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['student_id'], $data['course_id'], $semesterId,
                $data['midterm_score'], $data['final_score'], 
                $gradeInfo['grade'], $gradeInfo['gpa']
            ]);
            $resultId = $pdo->lastInsertId();
        }
        
        $pdo->commit();
        
        // Get student and course names for logging
        $stmt = $pdo->prepare("
            SELECT s.full_name as student_name, c.course_name
            FROM students s, courses c
            WHERE s.id = ? AND c.id = ?
        ");
        $stmt->execute([$data['student_id'], $data['course_id']]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Log activity
        logActivity($_SESSION['admin_id'], "Saved marks for {$info['student_name']} in {$info['course_name']}", $pdo);
        
        // Get the saved result data
        $stmt = $pdo->prepare("
            SELECT 
                r.id, r.midterm_score, r.final_score, r.total_score, 
                r.grade, r.gpa_points, r.created_at, r.updated_at,
                s.matricule, s.full_name as student_name,
                c.course_code, c.course_name, c.credits,
                sem.name as semester_name
            FROM results r
            JOIN students s ON r.student_id = s.id
            JOIN courses c ON r.course_id = c.id
            LEFT JOIN semesters sem ON r.semester_id = sem.id
            WHERE r.id = ?
        ");
        $stmt->execute([$resultId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        sendResponse(true, $result, 'Marks saved successfully', 201);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        sendResponse(false, null, $e->getMessage(), 500);
    }
}

function handleUpdateMarks() {
    global $pdo;
    
    try {
        $data = getJsonInput();
        
        if (empty($data['id'])) {
            sendResponse(false, null, 'Result ID is required', 400);
        }
        
        // Check if result exists
        $stmt = $pdo->prepare("SELECT id FROM results WHERE id = ?");
        $stmt->execute([$data['id']]);
        if (!$stmt->fetch()) {
            sendResponse(false, null, 'Result not found', 404);
        }
        
        // Build update query dynamically
        $updateFields = [];
        $params = [];
        
        if (isset($data['midterm_score'])) {
            if ($data['midterm_score'] < 0 || $data['midterm_score'] > 100) {
                sendResponse(false, null, 'Midterm score must be between 0 and 100', 400);
            }
            $updateFields[] = "midterm_score = ?";
            $params[] = $data['midterm_score'];
        }
        
        if (isset($data['final_score'])) {
            if ($data['final_score'] < 0 || $data['final_score'] > 100) {
                sendResponse(false, null, 'Final score must be between 0 and 100', 400);
            }
            $updateFields[] = "final_score = ?";
            $params[] = $data['final_score'];
        }
        
        if (empty($updateFields)) {
            sendResponse(false, null, 'No valid fields to update', 400);
        }
        
        // If scores are being updated, recalculate grade
        if (isset($data['midterm_score']) || isset($data['final_score'])) {
            // Get current scores if not provided
            $stmt = $pdo->prepare("SELECT midterm_score, final_score FROM results WHERE id = ?");
            $stmt->execute([$data['id']]);
            $currentScores = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $midterm = $data['midterm_score'] ?? $currentScores['midterm_score'];
            $final = $data['final_score'] ?? $currentScores['final_score'];
            $totalScore = $midterm + $final;
            $gradeInfo = calculateGrade($totalScore);
            
            $updateFields[] = "grade = ?";
            $updateFields[] = "gpa_points = ?";
            $params[] = $gradeInfo['grade'];
            $params[] = $gradeInfo['gpa'];
        }
        
        $updateFields[] = "updated_at = NOW()";
        $params[] = $data['id'];
        
        $sql = "UPDATE results SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Log activity
        logActivity($_SESSION['admin_id'], "Updated marks for result ID: {$data['id']}", $pdo);
        
        // Get updated result data
        $stmt = $pdo->prepare("
            SELECT 
                r.id, r.midterm_score, r.final_score, r.total_score, 
                r.grade, r.gpa_points, r.created_at, r.updated_at,
                s.matricule, s.full_name as student_name,
                c.course_code, c.course_name, c.credits,
                sem.name as semester_name
            FROM results r
            JOIN students s ON r.student_id = s.id
            JOIN courses c ON r.course_id = c.id
            LEFT JOIN semesters sem ON r.semester_id = sem.id
            WHERE r.id = ?
        ");
        $stmt->execute([$data['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        sendResponse(true, $result, 'Marks updated successfully');
        
    } catch (Exception $e) {
        sendResponse(false, null, $e->getMessage(), 500);
    }
}

function handleDeleteResult() {
    global $pdo;
    
    try {
        $resultId = $_GET['id'] ?? null;
        
        if (empty($resultId)) {
            sendResponse(false, null, 'Result ID is required', 400);
        }
        
        // Check if result exists and get info for logging
        $stmt = $pdo->prepare("
            SELECT r.id, s.full_name as student_name, c.course_name
            FROM results r
            JOIN students s ON r.student_id = s.id
            JOIN courses c ON r.course_id = c.id
            WHERE r.id = ?
        ");
        $stmt->execute([$resultId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            sendResponse(false, null, 'Result not found', 404);
        }
        
        // Delete result
        $stmt = $pdo->prepare("DELETE FROM results WHERE id = ?");
        $stmt->execute([$resultId]);
        
        // Log activity
        logActivity($_SESSION['admin_id'], "Deleted marks for {$result['student_name']} in {$result['course_name']}", $pdo);
        
        sendResponse(true, null, 'Result deleted successfully');
        
    } catch (Exception $e) {
        sendResponse(false, null, $e->getMessage(), 500);
    }
}

function handleGetStudentResults() {
    global $pdo;
    
    try {
        $studentId = $_GET['student_id'] ?? null;
        
        if (empty($studentId)) {
            sendResponse(false, null, 'Student ID is required', 400);
        }
        
        $sql = "
            SELECT 
                r.id, r.midterm_score, r.final_score, r.total_score, 
                r.grade, r.gpa_points, r.created_at,
                c.course_code, c.course_name, c.credits,
                sem.name as semester_name
            FROM results r
            JOIN courses c ON r.course_id = c.id
            LEFT JOIN semesters sem ON r.semester_id = sem.id
            WHERE r.student_id = ?
            ORDER BY sem.start_date DESC, c.course_code
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendResponse(true, $results, 'Student results retrieved successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, null, 'Database error: ' . $e->getMessage(), 500);
    }
}

function handleGetTranscript() {
    global $pdo;
    
    try {
        $studentId = $_GET['student_id'] ?? null;
        
        if (empty($studentId)) {
            sendResponse(false, null, 'Student ID is required', 400);
        }
        
        // Get student information
        $stmt = $pdo->prepare("
            SELECT 
                s.matricule, s.full_name, s.email,
                p.name as program_name, p.code as program_code,
                sr.admission_date, sr.status
            FROM students s
            JOIN programs p ON s.program_id = p.id
            LEFT JOIN student_records sr ON s.matricule = sr.matricule
            WHERE s.id = ?
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            sendResponse(false, null, 'Student not found', 404);
        }
        
        // Get results grouped by semester
        $stmt = $pdo->prepare("
            SELECT 
                r.midterm_score, r.final_score, r.total_score, 
                r.grade, r.gpa_points,
                c.course_code, c.course_name, c.credits,
                sem.name as semester_name, sem.start_date
            FROM results r
            JOIN courses c ON r.course_id = c.id
            LEFT JOIN semesters sem ON r.semester_id = sem.id
            WHERE r.student_id = ?
            ORDER BY sem.start_date, c.course_code
        ");
        $stmt->execute([$studentId]);
        $allResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group results by semester
        $semesters = [];
        $totalCredits = 0;
        $totalGradePoints = 0;
        
        foreach ($allResults as $result) {
            $semesterName = $result['semester_name'] ?? 'Unknown Semester';
            
            if (!isset($semesters[$semesterName])) {
                $semesters[$semesterName] = [
                    'name' => $semesterName,
                    'courses' => [],
                    'semester_credits' => 0,
                    'semester_grade_points' => 0
                ];
            }
            
            $semesters[$semesterName]['courses'][] = $result;
            $semesters[$semesterName]['semester_credits'] += $result['credits'];
            $semesters[$semesterName]['semester_grade_points'] += ($result['gpa_points'] * $result['credits']);
            
            $totalCredits += $result['credits'];
            $totalGradePoints += ($result['gpa_points'] * $result['credits']);
        }
        
        // Calculate semester GPAs
        foreach ($semesters as &$semester) {
            $semester['semester_gpa'] = $semester['semester_credits'] > 0 
                ? round($semester['semester_grade_points'] / $semester['semester_credits'], 2)
                : 0;
        }
        
        // Calculate overall GPA
        $overallGPA = $totalCredits > 0 ? round($totalGradePoints / $totalCredits, 2) : 0;
        
        $transcript = [
            'student' => $student,
            'semesters' => array_values($semesters),
            'summary' => [
                'total_credits' => $totalCredits,
                'overall_gpa' => $overallGPA,
                'total_courses' => count($allResults)
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        sendResponse(true, $transcript, 'Transcript generated successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, null, 'Database error: ' . $e->getMessage(), 500);
    }
}
?>


<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

$success_message = '';
$error_message = '';

// Handle grade submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_grade'])) {
    $student_id = (int)$_POST['student_id'];
    $course_id = (int)$_POST['course_id'];
    $semester = sanitize_input($_POST['semester']);
    $academic_year = sanitize_input($_POST['academic_year']);
    $assignment_marks = (float)$_POST['assignment_marks'];
    $midterm_marks = (float)$_POST['midterm_marks'];
    $final_marks = (float)$_POST['final_marks'];
    
    // Calculate total marks and grade
    $total_marks = ($assignment_marks * 0.3) + ($midterm_marks * 0.7) + ($final_marks * 1);
    $grade = get_letter_grade($total_marks);
    $grade_point = get_grade_point($total_marks);
    
    // Check if grade already exists
    $check_sql = "SELECT id FROM marks WHERE student_id = ? AND course_id = ? AND semester = ? AND academic_year = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("iiss", $student_id, $course_id, $semester, $academic_year);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        // Update existing grade
        $update_sql = "UPDATE marks SET assignment_marks = ?, midterm_marks = ?, final_marks = ?, total_marks = ?, grade = ?, grade_point = ? 
                       WHERE student_id = ? AND course_id = ? AND semester = ? AND academic_year = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ddddsdisss", $assignment_marks, $midterm_marks, $final_marks, $total_marks, $grade, $grade_point, $student_id, $course_id, $semester, $academic_year);
    } else {
        // Insert new grade
        $insert_sql = "INSERT INTO marks (student_id, course_id, semester, academic_year, assignment_marks, midterm_marks, final_marks, total_marks, grade, grade_point) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("iissddddsd", $student_id, $course_id, $semester, $academic_year, $assignment_marks, $midterm_marks, $final_marks, $total_marks, $grade, $grade_point);
    }
    
    if ($stmt->execute()) {
        $success_message = "Grade saved successfully.";
    } else {
        $error_message = "Failed to save grade.";
    }
}

// Get students for dropdown
$students_sql = "SELECT id, student_id, first_name, last_name FROM students WHERE status = 'active' ORDER BY first_name, last_name";
$students_result = $conn->query($students_sql);

// Get courses for dropdown
$courses_sql = "SELECT id, course_code, course_name FROM courses ORDER BY course_code";
$courses_result = $conn->query($courses_sql);

// Get all grades
$grades_sql = "SELECT m.*, s.student_id, s.first_name, s.last_name, c.course_code, c.course_name 
               FROM marks m 
               JOIN students s ON m.student_id = s.id 
               JOIN courses c ON m.course_id = c.id 
               ORDER BY m.academic_year DESC, m.semester, s.first_name";
$grades_result = $conn->query($grades_sql);

$page_title = 'Manage Grades';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' - ' . SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <div class="header-content">
                <h1>Manage Grades</h1>
                <div class="admin-info">
                    <a href="admin_dashboard.php" class="btn btn-secondary">Dashboard</a>
                    <a href="admin_logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </div>
        </header>
        
        <main class="admin-main">
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <!-- Add Grade Form -->
            <div class="dashboard-section">
                <h2>Add/Update Grade</h2>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="student_id">Student</label>
                            <select id="student_id" name="student_id" required>
                                <option value="">Select Student</option>
                                <?php while ($student = $students_result->fetch_assoc()): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['first_name'] . ' ' . $student['last_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="course_id">Course</label>
                            <select id="course_id" name="course_id" required>
                                <option value="">Select Course</option>
                                <?php while ($course = $courses_result->fetch_assoc()): ?>
                                    <option value="<?php echo $course['id']; ?>">
                                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="semester">Semester</label>
                            <select id="semester" name="semester" required>
                                <option value="">Select Semester</option>
                                <option value="Fall">Fall</option>
                                <option value="Spring">Spring</option>
                                <option value="Summer">Summer</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="academic_year">Academic Year</label>
                            <input type="text" id="academic_year" name="academic_year" required 
                                   placeholder="e.g., 2024-25" value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="assignment_marks">CA Marks (30%)</label>
                            <input type="number" id="assignment_marks" name="assignment_marks" 
                                   min="0" max="100" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="midterm_marks">Exams Marks (70%)</label>
                            <input type="number" id="midterm_marks" name="midterm_marks" 
                                   min="0" max="100" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="final_marks">Final Marks (100%)</label>
                            <input type="number" id="final_marks" name="final_marks" 
                                   min="0" max="100" step="0.01" required>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="add_grade" class="btn btn-primary">Save Grade</button>
                    </div>
                </form>
            </div>
            
            <!-- Grades List -->
            <div class="dashboard-section">
                <h2>All Grades</h2>
                <?php if ($grades_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>Semester</th>
                                    <th>Year</th>
                                    <th>Assignment</th>
                                    <th>Midterm</th>
                                    <th>Final</th>
                                    <th>Total</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($grade = $grades_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($grade['student_id'] . ' - ' . $grade['first_name'] . ' ' . $grade['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($grade['course_code'] . ' - ' . $grade['course_name']); ?></td>
                                        <td><?php echo $grade['semester']; ?></td>
                                        <td><?php echo $grade['academic_year']; ?></td>
                                        <td><?php echo $grade['assignment_marks']; ?>%</td>
                                        <td><?php echo $grade['midterm_marks']; ?>%</td>
                                        <td><?php echo $grade['final_marks']; ?>%</td>
                                        <td><?php echo number_format($grade['total_marks'], 2); ?>%</td>
                                        <td>
                                            <span class="grade-badge grade-<?php echo strtolower($grade['grade']); ?>">
                                                <?php echo $grade['grade']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No grades found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
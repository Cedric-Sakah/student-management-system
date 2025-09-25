<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$student_id = $_SESSION['user_id'];

// Get student information
$student_sql = "SELECT s.*, p.program_name FROM students s 
                LEFT JOIN programs p ON s.program_id = p.id 
                WHERE s.id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get enrolled courses
$courses_sql = "SELECT c.course_name, c.course_code, c.credits, se.semester, se.academic_year, se.status
                FROM student_enrollments se
                JOIN courses c ON se.course_id = c.id
                WHERE se.student_id = ? AND se.status = 'enrolled'
                ORDER BY se.academic_year DESC, se.semester";
$stmt = $conn->prepare($courses_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$enrolled_courses = $stmt->get_result();

// Get recent grades
$grades_sql = "SELECT c.course_name, c.course_code, m.total_marks, m.grade, m.semester, m.academic_year
               FROM marks m
               JOIN courses c ON m.course_id = c.id
               WHERE m.student_id = ?
               ORDER BY m.created_at DESC
               LIMIT 5";
$stmt = $conn->prepare($grades_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$recent_grades = $stmt->get_result();

$page_title = 'Dashboard';
?>

<?php include 'includes/header.php'; ?>

<div class="dashboard-container">
    <div class="container">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>!</h1>
            <p>Student ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
        </div>
        
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Student Information</h3>
                </div>
                <div class="card-content">
                    <p><strong>Program:</strong> <?php echo htmlspecialchars($student['program_name'] ?? 'Not assigned'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                    <p><strong>Status:</strong> <?php echo ucfirst($student['status']); ?></p>
                    <p><strong>Enrollment Date:</strong> <?php echo format_date($student['enrollment_date']); ?></p>
                </div>
            </div>
            
                    <div class="dashboard-card">
            <div class="card-header">
                <h3>Current Enrollments</h3>
            </div>
            <div class="card-content">
                <?php if ($enrolled_courses->num_rows > 0): ?>
                    <div class="course-list">
                        <?php while ($course = $enrolled_courses->fetch_assoc()): ?>
                            <div class="course-item">
                                <strong><?php echo htmlspecialchars($course['course_code']); ?></strong>
                                <span><?php echo htmlspecialchars($course['course_name']); ?></span>
                                <small>(<?php echo (int)$course['credits']; ?> credits)</small><br>
                                <small><?php echo htmlspecialchars($course['semester'] . ', ' . $course['academic_year']); ?></small>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <?php else: ?>
                        <p>No current enrollments.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Recent Grades</h3>
                </div>
                <div class="card-content">
                    <?php if ($recent_grades->num_rows > 0): ?>
                        <div class="grades-list">
                            <?php while ($grade = $recent_grades->fetch_assoc()): ?>
                                <div class="grade-item">
                                    <div class="grade-course">
                                        <strong><?php echo htmlspecialchars($grade['course_code']); ?></strong>
                                        <span><?php echo htmlspecialchars($grade['course_name']); ?></span>
                                    </div>
                                    <div class="grade-score">
                                        <span class="grade-letter"><?php echo $grade['grade']; ?></span>
                                        <span class="grade-marks"><?php echo $grade['total_marks']; ?>%</span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p>No grades available yet.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-content">
                    <div class="action-buttons">
                        <a href="results.php" class="btn btn-primary">View All Results</a>
                        <a href="transcript.php" class="btn btn-secondary">Generate Transcript</a>
                        <a href="profile.php" class="btn btn-secondary">Edit Profile</a>
                        <a href="courses.php" class="btn btn-secondary">Browse Courses</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$page_title = 'Courses';
$logged_in = is_logged_in();
$student_id = $_SESSION['user_id'] ?? null;

// Handle enrollment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id']) && $logged_in) {
    $course_id = (int)$_POST['course_id'];
    $semester = 'First'; // You can allow user to choose this if needed
    $year = date('Y');
    $academic_year = $year . '/' . ($year + 1);
    $status = 'active';

    // Check if already enrolled
    $check_sql = "SELECT * FROM student_enrollments WHERE student_id = ? AND course_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $student_id, $course_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows === 0) {
        $enroll_sql = "INSERT INTO student_enrollments (student_id, course_id, semester, academic_year, enrollment_date, status) 
                       VALUES (?, ?, ?, ?, NOW(), ?)";
        $stmt = $conn->prepare($enroll_sql);
        $stmt->bind_param("iisss", $student_id, $course_id, $semester, $academic_year, $status);
        $stmt->execute();
    }
}

// Get courses
$courses_sql = "SELECT c.*, p.program_name 
                FROM courses c 
                LEFT JOIN programs p ON c.program_id = p.id 
                ORDER BY p.program_name, c.course_code";
$courses_result = $conn->query($courses_sql);

// Get enrolled courses
$enrolled_courses = [];
if ($logged_in) {
    $enrolled_sql = "SELECT course_id FROM student_enrollments WHERE student_id = ?";
    $stmt = $conn->prepare($enrolled_sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $enrolled_courses[] = $row['course_id'];
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="courses-container">
    <div class="container">
        <h1>Available Courses</h1>

        <?php if ($courses_result->num_rows > 0): ?>
            <div class="courses-grid">
                <?php while ($course = $courses_result->fetch_assoc()): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3><?php echo htmlspecialchars($course['course_code']); ?></h3>
                            <span class="course-credits"><?php echo $course['credits']; ?> Credits</span>
                        </div>
                        <div class="course-content">
                            <h4><?php echo htmlspecialchars($course['course_name']); ?></h4>
                            <p><strong>Program:</strong> <?php echo htmlspecialchars($course['program_name'] ?? 'General'); ?></p>
                            <p><?php echo htmlspecialchars($course['description'] ?? ''); ?></p>

                            <?php if ($logged_in): ?>
                                <?php if (in_array($course['id'], $enrolled_courses)): ?>
                                    <button class="btn btn-success" disabled>Enrolled</button>
                                <?php else: ?>
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" class="btn btn-primary">Enroll</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>No courses available at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

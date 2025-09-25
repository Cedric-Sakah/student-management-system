<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$student_id = $_SESSION['user_id'];
$page_title = 'My Enrolled Courses';

// Fetch enrolled courses for the student
$sql = "SELECT c.course_code, c.course_name, c.credits, se.semester, se.academic_year, se.enrollment_date
        FROM student_enrollment se
        JOIN courses c ON se.course_id = c.id
        WHERE se.student_id = ?
        ORDER BY se.academic_year DESC, se.semester";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <h2>My Enrolled Courses</h2>

    <?php if ($result->num_rows > 0): ?>
        <table class="styled-table">
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Name</th>
                    <th>Credits</th>
                    <th>Semester</th>
                    <th>Academic Year</th>
                    <th>Enrolled On</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['course_code']); ?></td>
                        <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                        <td><?php echo $row['credits']; ?></td>
                        <td><?php echo htmlspecialchars($row['semester']); ?></td>
                        <td><?php echo htmlspecialchars($row['academic_year']); ?></td>
                        <td><?php echo date('d M Y', strtotime($row['enrollment_date'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>You have not enrolled in any courses yet.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

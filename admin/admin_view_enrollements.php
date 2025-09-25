<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

$page_title = 'Student Enrollments';

// Fetch all enrollments
$sql = "SELECT s.student_id AS stu_id, s.first_name, s.last_name, s.email, 
               c.course_code, c.course_name, c.credits,
               se.semester, se.academic_year, se.enrollment_date
        FROM student_enrollments se
        JOIN students s ON se.student_id = s.id
        JOIN courses c ON se.course_id = c.id
        ORDER BY s.last_name, s.first_name";

$result = $conn->query($sql);
?>
<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

$page_title = 'Student Enrollments';

// Fetch all enrollments
$sql = "SELECT s.student_id AS stu_id, s.first_name, s.last_name, s.email, 
               c.course_code, c.course_name, c.credits,
               se.semester, se.academic_year, se.enrollment_date
        FROM student_enrollments se
        JOIN students s ON se.student_id = s.id
        JOIN courses c ON se.course_id = c.id
        ORDER BY s.last_name, s.first_name";

$result = $conn->query($sql);
?>
 <link rel="stylesheet" href="../css/admin_style.css">
 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php include '../includes/header.php'; ?>


<div class="admin-container">
    <div class="container">
        <h2>All Student Enrollments</h2>

        <?php if ($result->num_rows > 0): ?>
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Credits</th>
                        <th>Semester</th>
                        <th>Academic Year</th>
                        <th>Date Enrolled</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['stu_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['course_code'] . ' - ' . $row['course_name']); ?></td>
                            <td><?php echo $row['credits']; ?></td>
                            <td><?php echo htmlspecialchars($row['semester']); ?></td>
                            <td><?php echo htmlspecialchars($row['academic_year']); ?></td>
                            <td><?php echo date('d M Y', strtotime($row['enrollment_date'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No enrollments found.</p>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<?php include '../includes/header.php'; ?>


<div class="admin-container">
    <div class="container">
        <h2>All Student Enrollments</h2>

        <?php if ($result->num_rows > 0): ?>
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Credits</th>
                        <th>Semester</th>
                        <th>Academic Year</th>
                        <th>Date Enrolled</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['stu_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['course_code'] . ' - ' . $row['course_name']); ?></td>
                            <td><?php echo $row['credits']; ?></td>
                            <td><?php echo htmlspecialchars($row['semester']); ?></td>
                            <td><?php echo htmlspecialchars($row['academic_year']); ?></td>
                            <td><?php echo date('d M Y', strtotime($row['enrollment_date'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No enrollments found.</p>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$student_id = $_SESSION['user_id'];

// Get all grades for the student
$grades_sql = "SELECT c.course_name, c.course_code, c.credits, m.assignment_marks, 
               m.midterm_marks, m.final_marks, m.total_marks, m.grade, 
               m.semester, m.academic_year
               FROM marks m
               JOIN courses c ON m.course_id = c.id
               WHERE m.student_id = ?
               ORDER BY m.academic_year DESC, m.semester, c.course_code";
$stmt = $conn->prepare($grades_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$grades = $stmt->get_result();

$page_title = 'Results';
?>

<?php include 'includes/header.php'; ?>

<div class="results-container">
    <div class="container">
        <h1>Academic Results</h1>
        
        <?php if ($grades->num_rows > 0): ?>
            <div class="results-table">
                <table>
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Assignment</th>
                            <th>Midterm</th>
                            <th>Final</th>
                            <th>Total</th>
                            <th>Grade</th>
                            <th>Semester</th>
                            <th>Year</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($grade = $grades->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($grade['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($grade['course_name']); ?></td>
                                <td><?php echo $grade['credits']; ?></td>
                                <td><?php echo $grade['assignment_marks']; ?>%</td>
                                <td><?php echo $grade['midterm_marks']; ?>%</td>
                                <td><?php echo $grade['final_marks']; ?>%</td>
                                <td><?php echo $grade['total_marks']; ?>%</td>
                                <td class="grade-<?php echo strtolower($grade['grade']); ?>">
                                    <?php echo $grade['grade']; ?>
                                </td>
                                <td><?php echo $grade['semester']; ?></td>
                                <td><?php echo $grade['academic_year']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-results">
                <p>No academic results available yet.</p>
                <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
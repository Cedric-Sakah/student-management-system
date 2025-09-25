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

// Get all grades for transcript
$transcript_sql = "SELECT c.course_name, c.course_code, c.credits, 
                   m.assignment_marks, m.midterm_marks, m.final_marks, 
                   m.grade, m.grade_point, m.semester, m.academic_year
                   FROM marks m
                   JOIN courses c ON m.course_id = c.id
                   WHERE m.student_id = ?
                   ORDER BY m.academic_year, m.semester, c.course_code";
$stmt = $conn->prepare($transcript_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$transcript_data = $stmt->get_result();

// Calculate overall GPA
$total_points = 0;
$total_credits = 0;
$transcript_array = [];

while ($row = $transcript_data->fetch_assoc()) {
    $transcript_array[] = $row;
    $total_points += $row['grade_point'] * $row['credits'];
    $total_credits += $row['credits'];
}

$overall_gpa = $total_credits > 0 ? round($total_points / $total_credits, 2) : 0;

$page_title = 'Transcript';
?>

<?php include 'includes/header.php'; ?>

<style>
.transcript-container table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.transcript-container th, 
.transcript-container td {
    border: 1px solid #ccc;
    padding: 8px 12px;
    text-align: center;
}

.transcript-container th {
    background-color: #f5f5f5;
    font-weight: bold;
}

.transcript-container tr:nth-child(even) {
    background-color: #fafafa;
}
</style>

<div class="transcript-container">
    <div class="container">
        <div class="transcript-header">
            <h1><?php echo SITE_NAME; ?></h1>
            <h2>Official Academic Transcript</h2>
        </div>
        
        <div class="student-info">
            <div class="info-row">
                <div class="info-item">
                    <strong>Student Name:</strong> 
                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                </div>
                <div class="info-item">
                    <strong>Student ID:</strong> 
                    <?php echo htmlspecialchars($student['student_id']); ?>
                </div>
            </div>
            <div class="info-row">
                <div class="info-item">
                    <strong>Program:</strong> 
                    <?php echo htmlspecialchars($student['program_name'] ?? 'Not assigned'); ?>
                </div>
                <div class="info-item">
                    <strong>Enrollment Date:</strong> 
                    <?php echo format_date($student['enrollment_date']); ?>
                </div>
            </div>
        </div>
        
        <?php if (count($transcript_array) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Assignment</th>
                        <th>Midterm</th>
                        <th>Final</th>
                        <th>Grade</th>
                        <th>Points</th>
                        <th>Semester</th>
                        <th>Year</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transcript_array as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo $course['credits']; ?></td>
                            <td><?php echo $course['assignment_marks']; ?></td>
                            <td><?php echo $course['midterm_marks']; ?></td>
                            <td><?php echo $course['final_marks']; ?></td>
                            <td><?php echo $course['grade']; ?></td>
                            <td><?php echo $course['grade_point']; ?></td>
                            <td><?php echo $course['semester']; ?></td>
                            <td><?php echo $course['academic_year']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="transcript-summary">
                <div class="summary-item">
                    <strong>Total Credits Earned:</strong> <?php echo $total_credits; ?>
                </div>
                <div class="summary-item">
                    <strong>Overall GPA:</strong> <?php echo $overall_gpa; ?>
                </div>
                <div class="summary-item">
                    <strong>Status:</strong> <?php echo ucfirst($student['status']); ?>
                </div>
            </div>
        <?php else: ?>
            <div class="no-transcript">
                <p>No academic records available for transcript generation.</p>
            </div>
        <?php endif; ?>
        
        <div class="transcript-footer">
            <p>Generated on: <?php echo date('F d, Y'); ?></p>
            <div class="print-actions">
                <button onclick="window.print()" class="btn btn-primary">download Transcript</button>
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
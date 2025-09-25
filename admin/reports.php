<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

// Get system statistics
$stats = [];

// Total students by status
$status_sql = "SELECT status, COUNT(*) as count FROM students GROUP BY status";
$status_result = $conn->query($status_sql);
$student_stats = [];
while ($row = $status_result->fetch_assoc()) {
    $student_stats[$row['status']] = $row['count'];
}

// Students by program
$program_sql = "SELECT p.program_name, COUNT(s.id) as student_count 
                FROM programs p 
                LEFT JOIN students s ON p.id = s.program_id 
                GROUP BY p.id, p.program_name 
                ORDER BY student_count DESC";
$program_result = $conn->query($program_sql);

// Grade distribution
$grade_sql = "SELECT grade, COUNT(*) as count FROM marks GROUP BY grade ORDER BY grade";
$grade_result = $conn->query($grade_sql);

// Recent enrollments
$recent_sql = "SELECT s.student_id, s.first_name, s.last_name, s.enrollment_date, p.program_name 
               FROM students s 
               LEFT JOIN programs p ON s.program_id = p.id 
               ORDER BY s.enrollment_date DESC 
               LIMIT 10";
$recent_result = $conn->query($recent_sql);

$page_title = 'Reports';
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
                <h1>System Reports</h1>
                <div class="admin-info">
                    <a href="admin_dashboard.php" class="btn btn-secondary">Dashboard</a>
                    <a href="admin_logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </div>
        </header>
        
        <main class="admin-main">
            <!-- Student Status Statistics -->
            <div class="dashboard-section">
                <h2>Student Status Distribution</h2>
                <div class="stats-grid">
                    <div class="stat-item">
                        <h3><?php echo $student_stats['active'] ?? 0; ?></h3>
                        <p>Active Students</p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo $student_stats['inactive'] ?? 0; ?></h3>
                        <p>Inactive Students</p>
                    </div>
                    <div class="stat-item">
                        <h3><?php echo $student_stats['graduated'] ?? 0; ?></h3>
                        <p>Graduated Students</p>
                    </div>
                </div>
            </div>
            
            <!-- Students by Program -->
            <div class="dashboard-section">
                <h2>Students by Program</h2>
                <?php if ($program_result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Program</th>
                                <th>Number of Students</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($program = $program_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($program['program_name']); ?></td>
                                    <td><?php echo $program['student_count']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No program data available.</p>
                <?php endif; ?>
            </div>
            
            <!-- Grade Distribution -->
            <div class="dashboard-section">
                <h2>Grade Distribution</h2>
                <?php if ($grade_result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Number of Students</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($grade = $grade_result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="grade-badge grade-<?php echo strtolower($grade['grade']); ?>">
                                            <?php echo $grade['grade']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $grade['count']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No grade data available.</p>
                <?php endif; ?>
            </div>
            
            <!-- Recent Enrollments -->
            <div class="dashboard-section">
                <h2>Recent Enrollments</h2>
                <?php if ($recent_result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Program</th>
                                <th>Enrollment Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($student = $recent_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['program_name'] ?? 'Not assigned'); ?></td>
                                    <td><?php echo format_date($student['enrollment_date']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No recent enrollments.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
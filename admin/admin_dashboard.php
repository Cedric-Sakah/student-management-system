<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

// Get statistics
$stats = [];

// Total students
$students_sql = "SELECT COUNT(*) as total FROM students";
$result = $conn->query($students_sql);
$stats['total_students'] = $result->fetch_assoc()['total'];

// Total programs
$programs_sql = "SELECT COUNT(*) as total FROM programs";
$result = $conn->query($programs_sql);
$stats['total_programs'] = $result->fetch_assoc()['total'];

// Total courses
$courses_sql = "SELECT COUNT(*) as total FROM courses";
$result = $conn->query($courses_sql);
$stats['total_courses'] = $result->fetch_assoc()['total'];

// Recent students
$recent_students_sql = "SELECT s.*, p.program_name FROM students s 
                        LEFT JOIN programs p ON s.program_id = p.id 
                        ORDER BY s.created_at DESC LIMIT 5";
$recent_students = $conn->query($recent_students_sql);

$page_title = 'Admin Dashboard';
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
                <h1>Admin Dashboard</h1>
                <div class="admin-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                    <a href="admin_logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </div>
        </header>
        
        <main class="admin-main">
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_students']; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_programs']; ?></h3>
                        <p>Programs</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_courses']; ?></h3>
                        <p>Courses</p>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-content">
                <div class="dashboard-section">
                    <h2>Quick Actions</h2>
                    <div class="action-buttons">
                        <a href="manage_students.php" class="btn btn-primary">
                            <i class="fas fa-users"></i> Manage Students
                        </a>
                        <a href="manage_courses.php" class="btn btn-primary">
                            <i class="fas fa-book"></i> Manage Courses
                        </a>
                        <a href="manage_grades.php" class="btn btn-primary">
                            <i class="fas fa-chart-line"></i> Manage Grades
                        </a>
                        <a href="reports.php" class="btn btn-primary">
                            <i class="fas fa-file-alt"></i> Reports
                        </a>
                       
                    </div>
                </div>
                
                <div class="dashboard-section">
                    <h2>Recent Students</h2>
                    <?php if ($recent_students->num_rows > 0): ?>
                        <div class="recent-students">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Program</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $recent_students->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                                            <td><?php echo htmlspecialchars($student['program_name'] ?? 'Not assigned'); ?></td>
                                            <td>
                                                <span class="status status-<?php echo $student['status']; ?>">
                                                    <?php echo ucfirst($student['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No students registered yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

$success_message = '';
$error_message = '';

// Handle course deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $course_id = (int)$_GET['delete'];
    
    $delete_sql = "DELETE FROM courses WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $course_id);
    
    if ($stmt->execute()) {
        $success_message = "Course deleted successfully.";
    } else {
        $error_message = "Failed to delete course.";
    }
}

// Get all courses with program information
$courses_sql = "SELECT c.*, p.program_name FROM courses c 
                LEFT JOIN programs p ON c.program_id = p.id 
                ORDER BY p.program_name, c.course_code";
$courses_result = $conn->query($courses_sql);

$page_title = 'Manage Courses';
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
                <h1>Manage Courses</h1>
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
            
            <div class="dashboard-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2>All Courses</h2>
                    <a href="add_course.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Course
                    </a>
                     <a href="admin_view_enrollements.php" class="btn btn-primary">
                            <i class="fas fa-cog"></i> enrollments
                </div>
                
                <?php if ($courses_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Credits</th>
                                    <th>Program</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($course = $courses_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                        <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                        <td><?php echo $course['credits']; ?></td>
                                        <td><?php echo htmlspecialchars($course['program_name'] ?? 'General'); ?></td>
                                        <td><?php echo htmlspecialchars(substr($course['description'] ?? '', 0, 50)) . (strlen($course['description'] ?? '') > 50 ? '...' : ''); ?></td>
                                        <td>
                                            <div class="action-buttons-inline">
                                                <a href="edit_course.php?id=<?php echo $course['id']; ?>" 
                                                   class="btn btn-sm btn-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?php echo $course['id']; ?>" 
                                                   class="btn btn-sm btn-danger" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this course?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No courses found.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
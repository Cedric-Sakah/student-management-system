<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/admin_auth.php';

if (!isAdminLoggedIn()) {
    header("Location: admin_login.php");
    exit();
}

// Get dashboard statistics
$stats = [];
$stats['total_students'] = $pdo->query("SELECT COUNT(*) FROM students WHERE is_active = 1")->fetchColumn();
$stats['total_courses'] = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$stats['active_semester'] = $pdo->query("SELECT name FROM semesters WHERE is_active = 1 LIMIT 1")->fetchColumn();
$stats['total_results'] = $pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();

// Get recent activities
$activities = $pdo->query("
    SELECT a.*, ad.full_name as admin_name 
    FROM admin_activities a
    JOIN admins ad ON a.admin_id = ad.id
    ORDER BY a.activity_date DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Get all students
$students = $pdo->query("
    SELECT s.id, s.matricule, s.full_name, s.email, s.is_active, s.created_at,
           p.name as program_name, p.code as program_code
    FROM students s
    LEFT JOIN programs p ON s.program_id = p.id
    ORDER BY s.full_name
")->fetchAll(PDO::FETCH_ASSOC);

// Get all courses
$courses = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code")->fetchAll(PDO::FETCH_ASSOC);

// Get all programs
$programs = $pdo->query("SELECT id, name, code FROM programs ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get recent grade entries
$grades = $pdo->query("
    SELECT r.id, s.full_name as student_name, c.course_name, c.course_code,
           r.midterm_score, r.final_score, r.total_score, r.grade, r.created_at
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN courses c ON r.course_id = c.id
    ORDER BY r.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Get all enrollments
$enrollments = $pdo->query("
    SELECT s.matricule, s.full_name, s.email,
           c.course_code, c.course_name, c.credits,
           e.semester, e.academic_year, e.enrollment_date
    FROM student_enrollments e
    JOIN students s ON e.student_id = s.id
    JOIN courses c ON e.course_id = c.id
    ORDER BY e.enrollment_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Handle notifications
$notification = null;
$notificationType = 'info';

if (isset($_SESSION['success'])) {
    $notification = $_SESSION['success'];
    $notificationType = 'success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $notification = $_SESSION['error'];
    $notificationType = 'error';
    unset($_SESSION['error']);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Student Management System</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin_style.css">
</head>
<body>
    <header>
        <button class="mobile-menu-btn">
            <i class="material-icons">menu</i>
        </button>
        <div class="header-title">Student Management System</div>
        <button class="logout-btn" onclick="window.location.href='logout.php'">
            <i class="material-icons">exit_to_app</i>
            <span>Logout</span>
        </button>
    </header>

    <div class="container">
        <nav>
            <div class="nav-item active" data-tab="dashboard">
                <i class="material-icons nav-icon">dashboard</i>
                <span>Dashboard</span>
            </div>
            <div class="nav-item" data-tab="students">
                <i class="material-icons nav-icon">people</i>
                <span>Student Management</span>
            </div>
            <div class="nav-item" data-tab="marks">
                <i class="material-icons nav-icon">assignment</i>
                <span>Marks Administration</span>
            </div>
            <div class="nav-item" data-tab="reports">
                <i class="material-icons nav-icon">description</i>
                <span>Reports</span>
            </div>
            <div class="nav-item" data-tab="settings">
                <i class="material-icons nav-icon">settings</i>
                <span>Settings</span>
            </div>
        </nav>

        <main>
            <div class="tabs">
                <div class="tab active" data-tab="dashboard">Dashboard</div>
                <div class="tab" data-tab="students">Students</div>
                <div class="tab" data-tab="marks">Marks</div>
                <div class="tab" data-tab="reports">Reports</div>
            </div>

            <!-- Dashboard Tab -->
            <div id="dashboard" class="tab-content active">
                <h2 class="section-title">Dashboard Overview</h2>
                
                <div class="card-container">
                    <div class="card" data-action="add-student">
                        <h3 class="card-title">
                            <i class="material-icons">person_add</i>
                            Add New Student
                        </h3>
                        <p>Total Students: <?= $stats['total_students'] ?></p>
                    </div>
                    <div class="card" data-action="enter-marks">
                        <h3 class="card-title">
                            <i class="material-icons">grade</i>
                            Enter Marks
                        </h3>
                        <p>Total Courses: <?= $stats['total_courses'] ?></p>
                    </div>
                    <div class="card" data-action="generate-reports">
                        <h3 class="card-title">
                            <i class="material-icons">assessment</i>
                            Generate Reports
                        </h3>
                        <p>Total Results: <?= $stats['total_results'] ?></p>
                    </div>
                    <div class="card">
                        <h3 class="card-title">
                            <i class="material-icons">school</i>
                            Current Semester
                        </h3>
                        <p><?= $stats['active_semester'] ?: 'No active semester' ?></p>
                    </div>
                </div>

                <h2 class="section-title">Recent Activities</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Activity</th>
                            <th>Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activities)): ?>
                            <tr>
                                <td colspan="3" class="text-center">No recent activities</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($activities as $activity): ?>
                                <tr>
                                    <td><?= date('M j, Y H:i', strtotime($activity['activity_date'])) ?></td>
                                    <td><?= htmlspecialchars($activity['description']) ?></td>
                                    <td><?= htmlspecialchars($activity['admin_name']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Students Tab -->
            <div id="students" class="tab-content">
                <h2 class="section-title">Student Management</h2>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                    <input type="text" class="search-bar" placeholder="Search students by name, matricule, or program...">
                    <button class="btn btn-primary" id="addStudentBtn">
                        <i class="material-icons">person_add</i>
                        Add New Student
                    </button>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Matricule</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Program</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="6" class="text-center">No students found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?= htmlspecialchars($student['matricule']) ?></td>
                                    <td><?= htmlspecialchars($student['full_name']) ?></td>
                                    <td><?= htmlspecialchars($student['email']) ?></td>
                                    <td><?= htmlspecialchars($student['program_name'] ?: 'N/A') ?></td>
                                    <td>
                                        <span style="color: <?= $student['is_active'] ? '#4caf50' : '#f44336' ?>;">
                                            <?= $student['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="edit_student.php?id=<?= $student['id'] ?>" class="action-btn" title="Edit">
                                            <i class="material-icons">edit</i>
                                        </a>
                                        <button class="action-btn" onclick="dashboard.generateTranscript(<?= $student['id'] ?>)" title="Transcript">
                                            <i class="material-icons">description</i>
                                        </button>
                                        <a href="delete_student.php?id=<?= $student['id'] ?>" class="action-btn delete-btn" title="Delete">
                                            <i class="material-icons">delete</i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Marks Tab -->
            <div id="marks" class="tab-content">
                <h2 class="section-title">Marks Administration</h2>
                
                <div class="form-container">
                    <h3>Enter Student Marks</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="studentSelect">Student</label>
                            <select id="studentSelect">
                                <option value="">Select a student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?= $student['id'] ?>">
                                        <?= htmlspecialchars($student['full_name']) ?> (<?= htmlspecialchars($student['matricule']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="courseSelect">Course</label>
                            <select id="courseSelect">
                                <option value="">Select a course</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['id'] ?>">
                                        <?= htmlspecialchars($course['course_code']) ?> - <?= htmlspecialchars($course['course_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="midterm">Midterm Score (0-100)</label>
                            <input type="number" id="midterm" min="0" max="100" step="0.01" placeholder="Enter midterm score">
                        </div>
                        <div class="form-group">
                            <label for="final">Final Score (0-100)</label>
                            <input type="number" id="final" min="0" max="100" step="0.01" placeholder="Enter final score">
                        </div>
                    </div>

                    <button class="btn btn-primary" id="saveMarksBtn">
                        <i class="material-icons">save</i>
                        Save Marks
                    </button>
                </div>

                <h3 class="section-title">Recent Grade Entries</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Midterm</th>
                            <th>Final</th>
                            <th>Total</th>
                            <th>Grade</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($grades)): ?>
                            <tr>
                                <td colspan="8" class="text-center">No grade entries found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($grades as $grade): ?>
                                <tr>
                                    <td><?= htmlspecialchars($grade['student_name']) ?></td>
                                    <td><?= htmlspecialchars($grade['course_code']) ?></td>
                                    <td><?= $grade['midterm_score'] ?></td>
                                    <td><?= $grade['final_score'] ?></td>
                                    <td><?= $grade['total_score'] ?></td>
                                    <td><strong><?= $grade['grade'] ?></strong></td>
                                    <td><?= date('M j, Y', strtotime($grade['created_at'])) ?></td>
                                    <td>
                                        <button class="action-btn edit-grade" data-grade-id="<?= $grade['id'] ?>" title="Edit">
                                            <i class="material-icons">edit</i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Reports Tab -->
            <div id="reports" class="tab-content">
                <h2 class="section-title">Reports & Analytics</h2>
                
                <div class="card-container">
                    <div class="card">
                        <h3 class="card-title">
                            <i class="material-icons">people</i>
                            Student Reports
                        </h3>
                        <p>Generate comprehensive student reports</p>
                        <button class="btn btn-primary mt-2">Generate Report</button>
                    </div>
                    <div class="card">
                        <h3 class="card-title">
                            <i class="material-icons">assessment</i>
                            Grade Analytics
                        </h3>
                        <p>Analyze grade distributions and trends</p>
                        <button class="btn btn-primary mt-2">View Analytics</button>
                    </div>
                    <div class="card">
                        <h3 class="card-title">
                            <i class="material-icons">school</i>
                            Program Statistics
                        </h3>
                        <p>View program-wise performance metrics</p>
                        <button class="btn btn-primary mt-2">View Statistics</button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Student Modal -->
    <div id="addStudentModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">Add New Student</h2>
            
            <div class="form-group">
                <label for="studentName">Full Name *</label>
                <input type="text" id="studentName" placeholder="Enter student's full name" required>
            </div>
            
            <div class="form-group">
                <label for="studentEmail">Email Address *</label>
                <input type="email" id="studentEmail" placeholder="Enter student's email address" required>
            </div>
            
            <div class="form-group">
                <label for="studentProgram">Program *</label>
                <select id="studentProgram" required>
                    <option value="">Select program</option>
                    <?php foreach ($programs as $program): ?>
                        <option value="<?= $program['code'] ?>" data-id="<?= $program['id'] ?>">
                            <?= htmlspecialchars($program['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Matricule Number</label>
                <div class="matricule-display" id="matriculePreview">
                    [Select program to generate]
                </div>
                <button type="button" class="btn btn-accent" id="generateMatricule">
                    <i class="material-icons">autorenew</i>
                    Generate Matricule
                </button>
            </div>
            
            <div class="modal-actions">
                <button type="button" class="btn" id="cancelAddStudent">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmAddStudent">
                    <i class="material-icons">person_add</i>
                    Add Student
                </button>
            </div>
        </div>
    </div>

    <!-- Show notification if exists -->
    <?php if ($notification): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.dashboard) {
                    dashboard.showNotification('<?= addslashes($notification) ?>', '<?= $notificationType ?>');
                }
            });
        </script>
    <?php endif; ?>

    <!-- Include JavaScript file -->
    <script src="../js/admin_dashboard_improved.js"></script>
</body>
</html>


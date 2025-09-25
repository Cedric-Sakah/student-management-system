<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/admin_auth.php';

if (!isAdminLoggedIn()) {
    header("Location: admin_login.php");
    exit();
}

$studentId = $_GET['id'] ?? null;
if (!$studentId) {
    $_SESSION['error'] = "Student ID is required";
    header("Location: admin_dashboard.php#students");
    exit();
}

// Get student data for confirmation
$stmt = $pdo->prepare("
    SELECT id, matricule, full_name, email
    FROM students 
    WHERE id = ?
");
$stmt->execute([$studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    $_SESSION['error'] = "Student not found";
    header("Location: admin_dashboard.php#students");
    exit();
}

// Handle deletion confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $pdo->beginTransaction();
        
        // Delete student (this will cascade to student_records and results due to foreign keys)
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$studentId]);
        
        $pdo->commit();
        
        // Log activity
        logAdminActivity($_SESSION['admin_id'], "Deleted student: {$student['full_name']} ({$student['matricule']})");
        
        $_SESSION['success'] = "Student deleted successfully!";
        header("Location: admin_dashboard.php#students");
        exit();
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error'] = "Error deleting student: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Student - Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin_style.css">
</head>
<body>
    <header>
        <div class="header-title">Delete Student</div>
        <button class="logout-btn" onclick="window.location.href='logout.php'">
            <i class="material-icons">exit_to_app</i>
            <span>Logout</span>
        </button>
    </header>

    <div class="container">
        <main style="width: 100%; max-width: 600px; margin: 0 auto;">
            <div class="form-container">
                <h2 class="section-title">
                    <i class="material-icons" style="color: #ff6b6b;">warning</i>
                    Confirm Student Deletion
                </h2>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="notification error show">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem;">
                    <h3 style="color: #856404; margin-bottom: 1rem;">
                        <i class="material-icons">warning</i>
                        Warning: This action cannot be undone!
                    </h3>
                    <p style="color: #856404; margin-bottom: 0;">
                        Deleting this student will permanently remove all associated records including grades, attendance, and academic history.
                    </p>
                </div>

                <div class="student-details" style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                    <h3>Student Information</h3>
                    <p><strong>Matricule:</strong> <?= htmlspecialchars($student['matricule']) ?></p>
                    <p><strong>Full Name:</strong> <?= htmlspecialchars($student['full_name']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($student['email']) ?></p>
                </div>

                <form method="POST">
                    <div style="background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; color: #721c24; font-weight: 500;">
                            <input type="checkbox" id="confirm_checkbox" required>
                            I understand that this action is permanent and cannot be undone
                        </label>
                    </div>

                    <div class="modal-actions">
                        <a href="admin_dashboard.php#students" class="btn">
                            <i class="material-icons">arrow_back</i>
                            Cancel
                        </a>
                        <button type="submit" name="confirm_delete" class="btn btn-danger" id="delete_btn" disabled>
                            <i class="material-icons">delete_forever</i>
                            Delete Student
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Enable delete button only when checkbox is checked
        document.getElementById('confirm_checkbox').addEventListener('change', function() {
            document.getElementById('delete_btn').disabled = !this.checked;
        });
    </script>
</body>
</html>


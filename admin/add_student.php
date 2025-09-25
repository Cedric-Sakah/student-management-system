<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/admin_auth.php';

require_admin_login();

$success_message = '';
$error_message = '';

// Get programs for dropdown
$programs_sql = "SELECT id, program_name FROM programs ORDER BY program_name";
$programs_result = $conn->query($programs_sql);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize_input($_POST['full_name']);
    $program_id = (int)$_POST['program_id'];

    if (empty($full_name) || empty($program_id)) {
        $error_message = 'Please provide the full name and select a program.';
    } else {
        // Generate student ID using program code
        $abbr_sql = "SELECT program_code FROM programs WHERE id = ?";
        $abbr_stmt = $conn->prepare($abbr_sql);
        $abbr_stmt->bind_param("i", $program_id);
        $abbr_stmt->execute();
        $abbr_result = $abbr_stmt->get_result()->fetch_assoc();

        $abbr = strtoupper($abbr_result['program_code'] ?? 'GEN');
        $student_id = $abbr . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

        // Insert into DB
        $insert_sql = "INSERT INTO pre_registered_students (student_id, full_name, program_id, created_at)
                       VALUES (?, ?, ?, NOW())";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("ssi", $student_id, $full_name, $program_id);

        if ($stmt->execute()) {
            $success_message = "Student pre-registered successfully!<br><strong>Student ID:</strong> $student_id";
            $_POST = [];
        } else {
            $error_message = 'Failed to pre-register student.';
        }
    }
}

$page_title = 'Pre-Register Student';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title . ' - ' . SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/admin_style.css">
</head>
<body>
<div class="admin-container">
    <header class="admin-header">
        <div class="header-content">
            <h1>Pre-Register Student</h1>
            <div class="admin-info">
                <a href="manage_students.php" class="btn btn-secondary">Back to Students</a>
                <a href="admin_dashboard.php" class="btn btn-secondary">Dashboard</a>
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
            <form method="POST" action="">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="program_id">Program *</label>
                    <select id="program_id" name="program_id" required>
                        <option value="">Select a program</option>
                        <?php 
                        $programs_result->data_seek(0);
                        while ($program = $programs_result->fetch_assoc()): ?>
                            <option value="<?php echo $program['id']; ?>"
                                <?php echo (($_POST['program_id'] ?? '') == $program['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($program['program_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Pre-Register Student</button>
                    <a href="manage_students.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>

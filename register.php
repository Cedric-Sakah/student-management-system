<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error_message = '';
$success_message = '';

// Get programs for dropdown
$programs_sql = "SELECT id, program_name FROM programs ORDER BY program_name";
$programs_result = $conn->query($programs_sql);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $required_fields = ['student_id', 'first_name', 'last_name', 'email', 'password', 'confirm_password', 'program_id'];
    $missing_fields = [];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $missing_fields[] = $field;
        }
    }

    if (!empty($missing_fields)) {
        $error_message = 'Please fill in all required fields.';
    } elseif ($_POST['password'] !== $_POST['confirm_password']) {
        $error_message = 'Passwords do not match.';
    } elseif (!validate_email($_POST['email'])) {
        $error_message = 'Please enter a valid email address.';
    } else {
        $student_id = sanitize_input($_POST['student_id']);
        $email = sanitize_input($_POST['email']);
        $first_name = sanitize_input($_POST['first_name']);
        $last_name = sanitize_input($_POST['last_name']);
        $phone = sanitize_input($_POST['phone']);
        $address = sanitize_input($_POST['address']);
        $program_id = (int)$_POST['program_id'];
        $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

        // Check if student_id exists in pre_registered_students and is unused
        $check_sql = "SELECT * FROM pre_registered_students WHERE student_id = ? AND used = false";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $error_message = 'Invalid or already used student ID.';
        } else {
            // Proceed with account creation
            $insert_sql = "INSERT INTO students (student_id, first_name, last_name, email, password, phone, address, program_id, created_at)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("sssssssi", $student_id, $first_name, $last_name, $email, $password_hash, $phone, $address, $program_id);

            if ($insert_stmt->execute()) {
                // Mark as used
                $update_sql = "UPDATE pre_registered_students SET used = true WHERE student_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("s", $student_id);
                $update_stmt->execute();

                // Auto-login
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['role'] = 'student';
                $_SESSION['email'] = $email;

                header('Location: dashboard.php');
                exit();
            } else {
                $error_message = 'Registration failed. Please try again.';
            }
        }
    }
}

$page_title = 'Register';
?>

<?php include 'includes/header.php'; ?>

<div class="auth-container">
    <div class="auth-form">
        <h2>Student Registration</h2>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name" required
                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name" required
                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="phone">Phone:</label>
                <input type="tel" id="phone" name="phone"
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="address">Address:</label>
                <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="program_id">Program:</label>
                <select id="program_id" name="program_id" required>
                    <option value="">Select a program</option>
                    <?php while ($program = $programs_result->fetch_assoc()): ?>
                        <option value="<?php echo $program['id']; ?>"
                            <?php echo (($_POST['program_id'] ?? '') == $program['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($program['program_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="student_id">Student ID:</label>
                <input type="text" id="student_id" name="student_id" required
                       value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Register</button>
        </form>

        <div class="auth-links">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

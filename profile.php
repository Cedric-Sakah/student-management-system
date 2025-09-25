<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

$student_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Get student information
$student_sql = "SELECT s.*, p.program_name FROM students s 
                LEFT JOIN programs p ON s.program_id = p.id 
                WHERE s.id = ?";
$stmt = $conn->prepare($student_sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get programs for dropdown
$programs_sql = "SELECT id, program_name FROM programs ORDER BY program_name";
$programs_result = $conn->query($programs_sql);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize_input($_POST['first_name']);
    $last_name = sanitize_input($_POST['last_name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $address = sanitize_input($_POST['address']);
    $program_id = (int)$_POST['program_id'];
    
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (!validate_email($email)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        // Check if email is already used by another student
        $check_sql = "SELECT id FROM students WHERE email = ? AND id != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("si", $email, $student_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $error_message = 'Email is already in use by another student.';
        } else {
            $update_sql = "UPDATE students SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, program_id = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssssii", $first_name, $last_name, $email, $phone, $address, $program_id, $student_id);
            
            if ($update_stmt->execute()) {
                $success_message = 'Profile updated successfully!';
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                $_SESSION['user_email'] = $email;
                
                // Refresh student data
                $stmt->execute();
                $student = $stmt->get_result()->fetch_assoc();
            } else {
                $error_message = 'Failed to update profile.';
            }
        }
    }
}

$page_title = 'Profile';
?>

<?php include 'includes/header.php'; ?>

<div class="profile-container">
    <div class="container">
        <h1>My Profile</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="profile-form">
            <form method="POST" action="">
                <div class="form-section">
                    <h3>Personal Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name:</label>
                            <input type="text" id="first_name" name="first_name" required 
                                   value="<?php echo htmlspecialchars($student['first_name']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Last Name:</label>
                            <input type="text" id="last_name" name="last_name" required 
                                   value="<?php echo htmlspecialchars($student['last_name']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo htmlspecialchars($student['email']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone:</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($student['phone']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($student['address']); ?></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Academic Information</h3>
                    
                    <div class="form-group">
                        <label for="student_id">Student ID:</label>
                        <input type="text" id="student_id" value="<?php echo htmlspecialchars($student['student_id']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="program_id">Program:</label>
                        <select id="program_id" name="program_id" required>
                            <option value="">Select a program</option>
                            <?php 
                            $programs_result->data_seek(0); // Reset result pointer
                            while ($program = $programs_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $program['id']; ?>" 
                                        <?php echo ($student['program_id'] == $program['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($program['program_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="enrollment_date">Enrollment Date:</label>
                        <input type="text" id="enrollment_date" value="<?php echo format_date($student['enrollment_date']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status:</label>
                        <input type="text" id="status" value="<?php echo ucfirst($student['status']); ?>" readonly>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
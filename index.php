<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Home';
?>

<?php include 'includes/header.php'; ?>

<div class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1>Welcome to Student Management System</h1>
            <p>Manage your academic journey with ease. Access your courses, grades, and academic records all in one place.</p>
            <?php if (!is_logged_in()): ?>
                <div class="hero-buttons">
                    <a href="register.php" class="btn btn-primary">Get Started</a>
                    <a href="login.php" class="btn btn-secondary">Login</a>
                </div>
            <?php else: ?>
                <div class="hero-buttons">
                    <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="features-section">
    <div class="container">
        <h2>Features</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h3>Course Management</h3>
                <p>Browse and enroll in available courses across different programs.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Grade Tracking</h3>
                <p>Monitor your academic performance and track your grades in real-time.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <h3>Transcript Generation</h3>
                <p>Generate official transcripts with all your academic records.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h3>Student Profile</h3>
                <p>Manage your personal information and academic details.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
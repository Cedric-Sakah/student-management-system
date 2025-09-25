<aside class="sidebar">
    <div class="profile-summary">
        <img src="https://via.placeholder.com/80" alt="Profile" class="profile-img">
        <h3><?php echo $student['full_name']; ?></h3>
        <p><?php echo $student['program_name']; ?></p>
    </div>
    <nav>
        <ul>
            <li><a href="dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-home"></i> Dashboard
            </a></li>
            <li><a href="profile.php" <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-user"></i> Profile
            </a></li>
            <li><a href="courses.php" <?php echo basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-book"></i> Courses
            </a></li>
            <li><a href="results.php" <?php echo basename($_SERVER['PHP_SELF']) == 'results.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-chart-bar"></i> Results
            </a></li>
            <li><a href="transcript.php" <?php echo basename($_SERVER['PHP_SELF']) == 'transcript.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-file-download"></i> Transcript
            </a></li>
            <li><a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a></li>
        </ul>
    </nav>
</aside>
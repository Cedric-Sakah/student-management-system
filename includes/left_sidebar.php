

    <aside class="sidebar">
        <div class="profile-summary">
            <img src="https://via.placeholder.com/80" alt="Profile" class="profile-img">
            <h3><?php echo htmlspecialchars($student['first_name'] ?? 'first_name'); ?></h3>
            <p><?php echo htmlspecialchars($student['program_name'] ?? 'Program Name'); ?></p>
        </div>
        
        <!-- Navigation Links -->
        <nav>
            <ul>
                <li><a href="dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>
                    <i class="fas fa-home"></i> Home
                </a></li>
                <li><a href="programs.php" <?php echo basename($_SERVER['PHP_SELF']) == 'programs.php' ? 'class="active"' : ''; ?>>
                    <i class="fas fa-graduation-cap"></i> Programs
                </a></li>
                <li><a href="login.php" <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'class="active"' : ''; ?>>
                    <i class="fas fa-sign-in-alt"></i> Login
                </a></li>
                <li><a href="register.php" <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'class="active"' : ''; ?>>
                    <i class="fas fa-user-plus"></i> Register
                </a></li>
                <li><a href="admin.php" <?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'class="active"' : ''; ?>>
                    <i class="fas fa-user-shield"></i> Admin
                </a></li>
            </ul>
        </nav>
        
      
    </aside>
    

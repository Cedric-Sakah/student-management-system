<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/sidebar.css"> <!-- Your separate sidebar CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php if (is_logged_in()): ?>
    <!-- Include left sidebar for logged-in users -->
    <?php include 'includes/left_sidebar.php'; ?>
    <?php endif; ?>

    <div class="main-wrapper <?php echo is_logged_in() ? 'with-sidebar' : 'without-sidebar'; ?>">
        <header class="main-header">
            <div class="container">
                <div class="header-content">
                    <div class="logo">
                        <h1><a href="index.php"><?php echo SITE_NAME; ?></a></h1>
                    </div>
                    <nav class="main-nav">
                        <ul>
                            <li><a href="index.php">Home</a></li>
                            <li><a href="programs.php">Programs</a></li>
                            <li><a href="courses.php">Courses</a></li>
                            <?php if (is_logged_in()): ?>
                                <li><a href="dashboard.php">Dashboard</a></li>
                                <li><a href="results.php">Results</a></li>
                                <li><a href="transcript.php">Transcript</a></li>
                                <li><a href="profile.php">Profile</a></li>
                                <li><a href="logout.php">Logout</a></li>
                            <?php else: ?>
                                <li><a href="login.php">Login</a></li>
                                <li><a href="register.php">Register</a></li>
                            <?php endif; ?>
                            <li><a href="admin/admin_login.php">Admin</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </header>
        <main class="main-content">
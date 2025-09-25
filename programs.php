<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get all programs
$programs_sql = "SELECT * FROM programs ORDER BY program_name";
$programs_result = $conn->query($programs_sql);

$page_title = 'Programs';
?>

<?php include 'includes/header.php'; ?>

<div class="programs-container">
    <div class="container">
        <h1>Academic Programs</h1>
        
        <?php if ($programs_result->num_rows > 0): ?>
            <div class="programs-grid">
                <?php while ($program = $programs_result->fetch_assoc()): ?>
                    <div class="program-card">
                        <div class="program-header">
                            <h3><?php echo htmlspecialchars($program['program_name']); ?></h3>
                            <span class="program-code"><?php echo htmlspecialchars($program['program_code']); ?></span>
                        </div>
                        <div class="program-content">
                            <p class="program-duration">
                                <strong>Duration:</strong> <?php echo $program['duration_years']; ?> years
                            </p>
                            <?php if (!empty($program['description'])): ?>
                                <p class="program-description">
                                    <?php echo htmlspecialchars($program['description']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-programs">
                <p>No programs available at the moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
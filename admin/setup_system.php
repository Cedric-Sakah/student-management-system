<?php
// System Setup Script
// This script initializes the database and creates sample data

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Student Management System Setup</h1>\n";
echo "<pre>\n";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'student_management';

try {
    // Connect to MySQL server (without database)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Connected to MySQL server\n";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '$dbname' created/verified\n";
    
    // Connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Connected to database '$dbname'\n";
    
    // Read and execute the database schema
    $schemaFile = 'database_schema.sql';
    if (file_exists($schemaFile)) {
        $schema = file_get_contents($schemaFile);
        
        // Split the schema into individual statements
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        echo "✓ Database schema created successfully\n";
    } else {
        echo "✗ Schema file not found: $schemaFile\n";
        exit(1);
    }
    
    // Create additional sample data
    echo "\n--- Creating Sample Data ---\n";
    
    // Add more sample programs
    $programs = [
        ['Computer Science', 'CS', 'Bachelor of Science in Computer Science'],
        ['Business Administration', 'BA', 'Bachelor of Business Administration'],
        ['Engineering', 'ENG', 'Bachelor of Engineering'],
        ['Medicine', 'MED', 'Bachelor of Medicine'],
        ['Mathematics', 'MATH', 'Bachelor of Science in Mathematics'],
        ['Physics', 'PHYS', 'Bachelor of Science in Physics']
    ];
    
    foreach ($programs as $program) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO programs (name, code, description) VALUES (?, ?, ?)");
        $stmt->execute($program);
    }
    echo "✓ Sample programs created\n";
    
    // Add sample semesters
    $semesters = [
        ['Fall 2023', '2023-09-01', '2023-12-15', 0],
        ['Spring 2024', '2024-01-15', '2024-05-15', 0],
        ['Fall 2024', '2024-09-01', '2024-12-15', 0],
        ['Spring 2025', '2025-01-15', '2025-05-15', 1],
        ['Summer 2025', '2025-06-01', '2025-08-15', 0]
    ];
    
    foreach ($semesters as $semester) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO semesters (name, start_date, end_date, is_active) VALUES (?, ?, ?, ?)");
        $stmt->execute($semester);
    }
    echo "✓ Sample semesters created\n";
    
    // Add sample courses
    $courses = [
        ['CS101', 'Introduction to Programming', 3, 1],
        ['CS102', 'Data Structures and Algorithms', 3, 1],
        ['CS201', 'Object-Oriented Programming', 3, 1],
        ['CS301', 'Database Systems', 3, 1],
        ['CS401', 'Software Engineering', 3, 1],
        ['BA101', 'Principles of Management', 3, 2],
        ['BA102', 'Financial Accounting', 3, 2],
        ['BA201', 'Marketing Fundamentals', 3, 2],
        ['ENG101', 'Engineering Mathematics I', 4, 3],
        ['ENG102', 'Engineering Physics', 4, 3],
        ['MATH101', 'Calculus I', 4, 5],
        ['MATH102', 'Linear Algebra', 3, 5],
        ['PHYS101', 'General Physics I', 4, 6],
        ['PHYS102', 'General Physics II', 4, 6]
    ];
    
    foreach ($courses as $course) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO courses (course_code, course_name, credits, program_id) VALUES (?, ?, ?, ?)");
        $stmt->execute($course);
    }
    echo "✓ Sample courses created\n";
    
    // Create default admin account
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO admins (username, email, password, full_name, role) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute(['admin', 'admin@school.edu', $adminPassword, 'System Administrator', 'super_admin']);
    echo "✓ Default admin account created (username: admin, password: admin123)\n";
    
    // Create sample students
    $sampleStudents = [
        ['John Doe', 'john.doe@student.edu', 1], // CS
        ['Jane Smith', 'jane.smith@student.edu', 2], // BA
        ['Mike Johnson', 'mike.johnson@student.edu', 3], // ENG
        ['Sarah Wilson', 'sarah.wilson@student.edu', 1], // CS
        ['David Brown', 'david.brown@student.edu', 5], // MATH
        ['Emily Davis', 'emily.davis@student.edu', 6], // PHYS
    ];
    
    foreach ($sampleStudents as $index => $studentData) {
        $fullName = $studentData[0];
        $email = $studentData[1];
        $programId = $studentData[2];
        
        // Get program code
        $stmt = $pdo->prepare("SELECT code FROM programs WHERE id = ?");
        $stmt->execute([$programId]);
        $programCode = $stmt->fetchColumn();
        
        // Generate matricule
        $year = 2024;
        $counter = $index + 1;
        $matricule = $programCode . '-' . $year . '-' . str_pad($counter, 3, '0', STR_PAD_LEFT);
        
        // Generate username
        $username = strtolower(str_replace(' ', '.', $fullName));
        $password = password_hash('student123', PASSWORD_DEFAULT);
        
        // Insert student
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO students (matricule, username, email, password, full_name, program_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$matricule, $username, $email, $password, $fullName, $programId]);
        
        $studentId = $pdo->lastInsertId();
        
        if ($studentId) {
            // Insert student record
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO student_records (matricule, full_name, program_id, admission_date)
                VALUES (?, ?, ?, '2024-09-01')
            ");
            $stmt->execute([$matricule, $fullName, $programId]);
            
            // Add some sample grades
            $courseIds = [1, 2, 3]; // First 3 courses
            foreach ($courseIds as $courseId) {
                $midterm = rand(60, 95);
                $final = rand(65, 98);
                $total = $midterm + $final;
                
                // Calculate grade
                if ($total >= 180) $grade = 'A+';
                elseif ($total >= 170) $grade = 'A';
                elseif ($total >= 160) $grade = 'A-';
                elseif ($total >= 150) $grade = 'B+';
                elseif ($total >= 140) $grade = 'B';
                elseif ($total >= 130) $grade = 'B-';
                elseif ($total >= 120) $grade = 'C+';
                elseif ($total >= 110) $grade = 'C';
                elseif ($total >= 100) $grade = 'C-';
                elseif ($total >= 90) $grade = 'D';
                else $grade = 'F';
                
                $gpaPoints = match($grade) {
                    'A+' => 4.0, 'A' => 3.7, 'A-' => 3.3,
                    'B+' => 3.0, 'B' => 2.7, 'B-' => 2.3,
                    'C+' => 2.0, 'C' => 1.7, 'C-' => 1.3,
                    'D' => 1.0, default => 0.0
                };
                
                $stmt = $pdo->prepare("
                    INSERT IGNORE INTO results (student_id, course_id, semester_id, midterm_score, final_score, grade, gpa_points)
                    VALUES (?, ?, 4, ?, ?, ?, ?)
                ");
                $stmt->execute([$studentId, $courseId, $midterm, $final, $grade, $gpaPoints]);
            }
        }
    }
    echo "✓ Sample students and grades created\n";
    
    echo "\n--- Setup Complete ---\n";
    echo "✓ Database setup completed successfully!\n";
    echo "✓ Default admin login: admin / admin123\n";
    echo "✓ Sample student login: john.doe / student123\n";
    echo "✓ You can now access the admin dashboard\n";
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "</pre>\n";
echo "<p><a href='admin_dashboard_improved.php'>Go to Admin Dashboard</a></p>\n";
?>


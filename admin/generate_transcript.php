<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/admin_auth.php';

if (!isAdminLoggedIn()) {
    header("Location: admin_login.php");
    exit();
}

$studentId = $_GET['student_id'] ?? null;
$format = $_GET['format'] ?? 'html'; // html or pdf

if (!$studentId) {
    $_SESSION['error'] = "Student ID is required";
    header("Location: admin_dashboard.php#students");
    exit();
}

// Get student information
$stmt = $pdo->prepare("
    SELECT 
        s.matricule, s.full_name, s.email, s.created_at,
        p.name as program_name, p.code as program_code,
        sr.admission_date, sr.status
    FROM students s
    JOIN programs p ON s.program_id = p.id
    LEFT JOIN student_records sr ON s.matricule = sr.matricule
    WHERE s.id = ?
");
$stmt->execute([$studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    $_SESSION['error'] = "Student not found";
    header("Location: admin_dashboard.php#students");
    exit();
}

// Get results grouped by semester
$stmt = $pdo->prepare("
    SELECT 
        r.midterm_score, r.final_score, r.total_score, 
        r.grade, r.gpa_points,
        c.course_code, c.course_name, c.credits,
        sem.name as semester_name, sem.start_date
    FROM results r
    JOIN courses c ON r.course_id = c.id
    LEFT JOIN semesters sem ON r.semester_id = sem.id
    WHERE r.student_id = ?
    ORDER BY sem.start_date, c.course_code
");
$stmt->execute([$studentId]);
$allResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group results by semester
$semesters = [];
$totalCredits = 0;
$totalGradePoints = 0;

foreach ($allResults as $result) {
    $semesterName = $result['semester_name'] ?? 'Unknown Semester';
    
    if (!isset($semesters[$semesterName])) {
        $semesters[$semesterName] = [
            'name' => $semesterName,
            'courses' => [],
            'semester_credits' => 0,
            'semester_grade_points' => 0
        ];
    }
    
    $semesters[$semesterName]['courses'][] = $result;
    $semesters[$semesterName]['semester_credits'] += $result['credits'];
    $semesters[$semesterName]['semester_grade_points'] += ($result['gpa_points'] * $result['credits']);
    
    $totalCredits += $result['credits'];
    $totalGradePoints += ($result['gpa_points'] * $result['credits']);
}

// Calculate semester GPAs
foreach ($semesters as &$semester) {
    $semester['semester_gpa'] = $semester['semester_credits'] > 0 
        ? round($semester['semester_grade_points'] / $semester['semester_credits'], 2)
        : 0;
}

// Calculate overall GPA
$overallGPA = $totalCredits > 0 ? round($totalGradePoints / $totalCredits, 2) : 0;

// Generate transcript content
$transcriptData = [
    'student' => $student,
    'semesters' => array_values($semesters),
    'summary' => [
        'total_credits' => $totalCredits,
        'overall_gpa' => $overallGPA,
        'total_courses' => count($allResults)
    ],
    'generated_at' => date('Y-m-d H:i:s'),
    'generated_by' => $_SESSION['admin_name'] ?? 'System Administrator'
];

if ($format === 'pdf') {
    generatePDFTranscript($transcriptData);
} else {
    displayHTMLTranscript($transcriptData);
}

function displayHTMLTranscript($data) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Official Transcript - <?= htmlspecialchars($data['student']['full_name']) ?></title>
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Roboto', sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
                background: white;
            }
            
            .transcript-header {
                text-align: center;
                border-bottom: 3px solid #667eea;
                padding-bottom: 20px;
                margin-bottom: 30px;
            }
            
            .institution-name {
                font-size: 24px;
                font-weight: 700;
                color: #667eea;
                margin-bottom: 5px;
            }
            
            .transcript-title {
                font-size: 20px;
                font-weight: 500;
                color: #333;
                margin-bottom: 10px;
            }
            
            .student-info {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 30px;
            }
            
            .student-info h3 {
                margin-top: 0;
                color: #667eea;
                font-size: 18px;
            }
            
            .info-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
                margin-top: 15px;
            }
            
            .info-item {
                display: flex;
                flex-direction: column;
            }
            
            .info-label {
                font-weight: 500;
                color: #666;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .info-value {
                font-weight: 400;
                color: #333;
                font-size: 14px;
            }
            
            .semester-section {
                margin-bottom: 30px;
                border: 1px solid #e1e5e9;
                border-radius: 8px;
                overflow: hidden;
            }
            
            .semester-header {
                background: #667eea;
                color: white;
                padding: 15px 20px;
                font-weight: 500;
                font-size: 16px;
            }
            
            .courses-table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .courses-table th {
                background: #f8f9fa;
                padding: 12px;
                text-align: left;
                font-weight: 500;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                border-bottom: 1px solid #e1e5e9;
            }
            
            .courses-table td {
                padding: 12px;
                border-bottom: 1px solid #f1f3f4;
                font-size: 14px;
            }
            
            .courses-table tr:last-child td {
                border-bottom: none;
            }
            
            .grade-cell {
                font-weight: 500;
                text-align: center;
            }
            
            .semester-summary {
                background: #f8f9fa;
                padding: 15px 20px;
                border-top: 1px solid #e1e5e9;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .transcript-summary {
                background: #667eea;
                color: white;
                padding: 20px;
                border-radius: 8px;
                margin-top: 30px;
            }
            
            .transcript-summary h4 {
                margin-top: 0;
                font-size: 18px;
                margin-bottom: 15px;
            }
            
            .summary-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 20px;
            }
            
            .summary-item {
                text-align: center;
            }
            
            .summary-value {
                font-size: 24px;
                font-weight: 700;
                margin-bottom: 5px;
            }
            
            .summary-label {
                font-size: 12px;
                opacity: 0.9;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .transcript-footer {
                margin-top: 40px;
                padding-top: 20px;
                border-top: 1px solid #e1e5e9;
                text-align: center;
                font-size: 12px;
                color: #666;
            }
            
            .actions {
                text-align: center;
                margin: 30px 0;
            }
            
            .btn {
                display: inline-block;
                padding: 10px 20px;
                margin: 0 10px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                font-weight: 500;
                border: none;
                cursor: pointer;
            }
            
            .btn:hover {
                background: #5a6fd8;
            }
            
            .btn-secondary {
                background: #6c757d;
            }
            
            .btn-secondary:hover {
                background: #5a6268;
            }
            
            @media print {
                .actions { display: none; }
                body { padding: 0; }
            }
        </style>
    </head>
    <body>
        <div class="actions">
            <a href="admin_dashboard.php#students" class="btn btn-secondary">Back to Dashboard</a>
            <a href="?student_id=<?= $_GET['student_id'] ?>&format=pdf" class="btn">Download PDF</a>
            <button onclick="window.print()" class="btn">Print</button>
        </div>
        
        <div class="transcript-header">
            <div class="institution-name">Student Management System</div>
            <div class="transcript-title">Official Academic Transcript</div>
            <div style="font-size: 14px; color: #666; margin-top: 10px;">
                Generated on <?= date('F j, Y') ?>
            </div>
        </div>

        <div class="student-info">
            <h3>Student Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Full Name</span>
                    <span class="info-value"><?= htmlspecialchars($data['student']['full_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Matricule Number</span>
                    <span class="info-value"><?= htmlspecialchars($data['student']['matricule']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Program</span>
                    <span class="info-value"><?= htmlspecialchars($data['student']['program_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?= htmlspecialchars($data['student']['email']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Admission Date</span>
                    <span class="info-value"><?= $data['student']['admission_date'] ? date('F j, Y', strtotime($data['student']['admission_date'])) : 'N/A' ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="info-value"><?= ucfirst($data['student']['status'] ?? 'Active') ?></span>
                </div>
            </div>
        </div>

        <?php if (empty($data['semesters'])): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <h3>No Academic Records Found</h3>
                <p>This student has no recorded grades or course completions.</p>
            </div>
        <?php else: ?>
            <?php foreach ($data['semesters'] as $semester): ?>
                <div class="semester-section">
                    <div class="semester-header">
                        <?= htmlspecialchars($semester['name']) ?>
                    </div>
                    
                    <table class="courses-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Credits</th>
                                <th>Midterm</th>
                                <th>Final</th>
                                <th>Total</th>
                                <th>Grade</th>
                                <th>GPA Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($semester['courses'] as $course): ?>
                                <tr>
                                    <td><?= htmlspecialchars($course['course_code']) ?></td>
                                    <td><?= htmlspecialchars($course['course_name']) ?></td>
                                    <td><?= $course['credits'] ?></td>
                                    <td><?= $course['midterm_score'] ?></td>
                                    <td><?= $course['final_score'] ?></td>
                                    <td><?= $course['total_score'] ?></td>
                                    <td class="grade-cell"><strong><?= $course['grade'] ?></strong></td>
                                    <td><?= $course['gpa_points'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="semester-summary">
                        <span><strong>Semester Credits:</strong> <?= $semester['semester_credits'] ?></span>
                        <span><strong>Semester GPA:</strong> <?= $semester['semester_gpa'] ?></span>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="transcript-summary">
                <h4>Academic Summary</h4>
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-value"><?= $data['summary']['total_credits'] ?></div>
                        <div class="summary-label">Total Credits</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value"><?= $data['summary']['overall_gpa'] ?></div>
                        <div class="summary-label">Overall GPA</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value"><?= $data['summary']['total_courses'] ?></div>
                        <div class="summary-label">Total Courses</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="transcript-footer">
            <p><strong>This is an official transcript generated by the Student Management System</strong></p>
            <p>Generated by: <?= htmlspecialchars($data['generated_by']) ?> on <?= date('F j, Y \a\t g:i A', strtotime($data['generated_at'])) ?></p>
            <p>For verification purposes, please contact the academic office.</p>
        </div>
    </body>
    </html>
    <?php
}

function generatePDFTranscript($data) {
    // Create HTML content for PDF
    ob_start();
    displayHTMLTranscript($data);
    $html = ob_get_clean();
    
    // Remove the actions div for PDF
    $html = preg_replace('/<div class="actions">.*?<\/div>/s', '', $html);
    
    // Create a temporary HTML file
    $tempFile = tempnam(sys_get_temp_dir(), 'transcript_') . '.html';
    file_put_contents($tempFile, $html);
    
    // Generate PDF filename
    $studentName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $data['student']['full_name']);
    $matricule = $data['student']['matricule'];
    $pdfFilename = "transcript_{$studentName}_{$matricule}_" . date('Y-m-d') . ".pdf";
    
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $pdfFilename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Use wkhtmltopdf or similar tool to convert HTML to PDF
    // For this example, we'll use a simple approach
    // In production, you might want to use libraries like TCPDF, FPDF, or wkhtmltopdf
    
    try {
        // Try to use wkhtmltopdf if available
        $pdfFile = tempnam(sys_get_temp_dir(), 'transcript_') . '.pdf';
        $command = "wkhtmltopdf --page-size A4 --margin-top 0.75in --margin-right 0.75in --margin-bottom 0.75in --margin-left 0.75in '$tempFile' '$pdfFile' 2>/dev/null";
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($pdfFile)) {
            readfile($pdfFile);
            unlink($pdfFile);
        } else {
            // Fallback: serve HTML with PDF-like styling
            header('Content-Type: text/html');
            header('Content-Disposition: inline');
            echo $html;
        }
    } catch (Exception $e) {
        // Fallback: serve HTML
        header('Content-Type: text/html');
        header('Content-Disposition: inline');
        echo $html;
    }
    
    // Clean up
    unlink($tempFile);
}
?>


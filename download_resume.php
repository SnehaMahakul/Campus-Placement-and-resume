<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$relativePath = null;
$downloadName = 'resume.pdf';

if (is_staff()) {
    $applicationId = (int) ($_GET['application_id'] ?? 0);
    $studentId = (int) ($_GET['student_id'] ?? 0);

    if ($applicationId > 0) {
        $stmt = $pdo->prepare(
            'SELECT a.resume_path, u.name FROM applications a JOIN users u ON u.id = a.student_id WHERE a.id = ?'
        );
        $stmt->execute([$applicationId]);
        $row = $stmt->fetch();
        if ($row) {
            $relativePath = $row['resume_path'];
            $downloadName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $row['name']) . '_resume.pdf';
        }
    } elseif ($studentId > 0) {
        $stmt = $pdo->prepare(
            'SELECT sr.resume_path, u.name FROM student_resumes sr JOIN users u ON u.id = sr.student_id WHERE sr.student_id = ?'
        );
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();
        if ($row) {
            $relativePath = $row['resume_path'];
            $downloadName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $row['name']) . '_resume.pdf';
        }
    }
} else {
    $stmt = $pdo->prepare('SELECT resume_path FROM student_resumes WHERE student_id = ?');
    $stmt->execute([(int) current_user()['id']]);
    $row = $stmt->fetch();
    if ($row) {
        $relativePath = $row['resume_path'];
        $downloadName = 'my_resume.pdf';
    }
}

if (!$relativePath) {
    http_response_code(404);
    exit('Resume not found.');
}

$uploadsRoot = realpath(__DIR__ . '/uploads/resumes');
$fullPath = realpath(__DIR__ . '/' . ltrim($relativePath, '/\\'));

if ($uploadsRoot === false || $fullPath === false || strpos($fullPath, $uploadsRoot) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    exit('Resume file not found on disk.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;

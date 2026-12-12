<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (current_user()['role'] !== 'student' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('drives.php');
}

require_csrf('drives.php');

$driveId = (int) ($_POST['drive_id'] ?? 0);
$studentId = (int) current_user()['id'];

$s = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$s->execute([$studentId]);
$student = $s->fetch();

$d = $pdo->prepare('SELECT * FROM drives WHERE id = ?');
$d->execute([$driveId]);
$drive = $d->fetch();

if (!$drive || strtotime($drive['application_deadline']) < time()) {
    flash('Drive not found or application deadline has passed.', 'error');
    redirect('drives.php');
}

if (!student_is_eligible($student, $drive)) {
    flash('You do not meet the eligibility criteria for this drive.', 'error');
    redirect('drives.php');
}

$r = $pdo->prepare('SELECT * FROM student_resumes WHERE student_id = ?');
$r->execute([$studentId]);
$resume = $r->fetch();

if (!$resume) {
    flash('Please upload your resume before applying.', 'error');
    redirect('resume_upload.php');
}

try {
    $ins = $pdo->prepare(
        'INSERT INTO applications (student_id, drive_id, resume_path, resume_text, parsed_keywords) VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $studentId,
        $driveId,
        $resume['resume_path'],
        $resume['resume_text'],
        $resume['parsed_keywords'],
    ]);
    flash('Application submitted successfully for ' . $drive['company'] . '!');
} catch (PDOException $e) {
    flash('You have already applied for this drive.', 'error');
}

redirect('my_applications.php');

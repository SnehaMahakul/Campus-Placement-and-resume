<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (current_user()['role'] !== 'student') {
    http_response_code(403);
    exit('Student access only.');
}

$studentId = (int) current_user()['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume'])) {
    require_csrf('resume_upload.php');
    $f = $_FILES['resume'];

    if ($f['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload failed. Please try again.';
    } elseif ($f['size'] > 5 * 1024 * 1024) {
        $error = 'Maximum PDF size is 5 MB.';
    } else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = '';

        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($f['tmp_name']);
        }

        if ($ext !== 'pdf' || ($mime !== '' && $mime !== 'application/pdf')) {
            $error = 'Only valid PDF files are allowed.';
        } else {
            $dir = __DIR__ . '/uploads/resumes/';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                $error = 'Could not create upload directory.';
            } else {
                $filename = 'student_' . $studentId . '_' . bin2hex(random_bytes(8)) . '.pdf';
                $relative = 'uploads/resumes/' . $filename;
                $destination = $dir . $filename;

                if (move_uploaded_file($f['tmp_name'], $destination)) {
                    $text = '';
                    $parseWarning = '';

                    $autoload = __DIR__ . '/vendor/autoload.php';
                    if (is_file($autoload)) {
                        try {
                            require_once $autoload;
                            $parser = new \Smalot\PdfParser\Parser();
                            $pdf = $parser->parseFile($destination);
                            $text = (string) $pdf->getText();
                        } catch (Throwable $ex) {
                            error_log('PDF parse error: ' . $ex->getMessage());
                        }
                    }

                    // Fallback to pure-PHP extraction if Composer pdfparser is absent or extracted empty text.
                    if (trim($text) === '') {
                        $text = extract_pdf_text_fallback($destination);
                    }

                    if (trim($text) === '') {
                        $parseWarning = ' (Could not extract text automatically; PDF may be scanned/image-only.)';
                    }

                    $keywords = parse_resume_keywords($text);

                    $existsStmt = $pdo->prepare('SELECT student_id FROM student_resumes WHERE student_id = ?');
                    $existsStmt->execute([$studentId]);
                    if ($existsStmt->fetchColumn()) {
                        $save = $pdo->prepare(
                            'UPDATE student_resumes
                             SET resume_path = ?, resume_text = ?, parsed_keywords = ?, updated_at = CURRENT_TIMESTAMP
                             WHERE student_id = ?'
                        );
                        $save->execute([$relative, $text, implode(', ', $keywords), $studentId]);
                    } else {
                        $save = $pdo->prepare(
                            'INSERT INTO student_resumes (student_id, resume_path, resume_text, parsed_keywords)
                             VALUES (?, ?, ?, ?)'
                        );
                        $save->execute([$studentId, $relative, $text, implode(', ', $keywords)]);
                    }

                    $kwMessage = count($keywords)
                        ? implode(', ', $keywords)
                        : 'No known ATS keywords detected.';

                    flash('Resume uploaded. Extracted keywords: ' . $kwMessage . $parseWarning);
                    redirect('resume_upload.php');
                } else {
                    $error = 'Could not save the uploaded file.';
                }
            }
        }
    }
}

$curStmt = $pdo->prepare('SELECT * FROM student_resumes WHERE student_id = ?');
$curStmt->execute([$studentId]);
$currentResume = $curStmt->fetch();
$currentKeywords = $currentResume && $currentResume['parsed_keywords'] !== ''
    ? array_filter(array_map('trim', explode(',', $currentResume['parsed_keywords'])))
    : [];

$pageTitle = 'Upload Resume';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Resume &amp; ATS Skills</h1>
        <p class="muted">Upload your PDF resume (max 5 MB). Text-based PDFs are parsed automatically for ATS matching.</p>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Upload New Resume PDF</h2>
        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label>Select Resume (PDF)</label>
            <input type="file" name="resume" accept="application/pdf,.pdf" required>
            <button type="submit">Upload &amp; Parse Resume</button>
        </form>
    </div>

    <div class="card">
        <h2>Current Resume Profile</h2>
        <?php if ($currentResume): ?>
            <p><b>Last updated:</b> <?= e($currentResume['updated_at']) ?></p>
            <p>
                <a class="btn secondary" href="download_resume.php" target="_blank">View / Download Current PDF</a>
            </p>
            <h3>Detected ATS Skills (<?= count($currentKeywords) ?>)</h3>
            <?php if ($currentKeywords): ?>
                <div class="chip-list">
                    <?php foreach ($currentKeywords as $kw): ?>
                        <span class="chip"><?= e($kw) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">No recognized skills detected in the uploaded PDF. Ensure your PDF contains selectable text rather than scanned images.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="muted">No resume uploaded yet. Upload your resume before applying to placement drives.</p>
        <?php endif; ?>
    </div>
</div>
<?php require 'includes/footer.php'; ?>

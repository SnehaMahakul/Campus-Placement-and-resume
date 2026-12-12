<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (current_user()['role'] !== 'student') {
    redirect('dashboard.php');
}

$studentId = (int) current_user()['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('profile.php');
    $name = trim($_POST['name'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    $cgpa = (float) ($_POST['cgpa'] ?? -1);
    $year = (int) ($_POST['graduation_year'] ?? 0);
    $newPassword = $_POST['new_password'] ?? '';

    if ($name === '' || $branch === '' || $cgpa < 0 || $cgpa > 10 || $year < 2000 || $year > 2100) {
        $error = 'Please enter a valid name, branch, CGPA (0-10), and graduation year.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } else {
        if ($newPassword !== '') {
            $stmt = $pdo->prepare(
                'UPDATE users SET name = ?, branch = ?, cgpa = ?, graduation_year = ?, password = ? WHERE id = ?'
            );
            $stmt->execute([
                $name,
                $branch,
                $cgpa,
                $year,
                password_hash($newPassword, PASSWORD_DEFAULT),
                $studentId,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users SET name = ?, branch = ?, cgpa = ?, graduation_year = ? WHERE id = ?'
            );
            $stmt->execute([$name, $branch, $cgpa, $year, $studentId]);
        }

        $_SESSION['user']['name'] = $name;
        flash('Profile updated successfully.');
        redirect('profile.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$studentId]);
$profile = $stmt->fetch();

$resStmt = $pdo->prepare('SELECT updated_at, parsed_keywords FROM student_resumes WHERE student_id = ?');
$resStmt->execute([$studentId]);
$resume = $resStmt->fetch();

$pageTitle = 'My Profile';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Student Profile</h1>
        <p class="muted">Keep your academic details up to date so placement drive eligibility is calculated accurately.</p>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h2>Academic &amp; Account Details</h2>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <label>Full Name</label>
            <input name="name" value="<?= e($profile['name']) ?>" required>
            <label>Email</label>
            <input type="email" value="<?= e($profile['email']) ?>" disabled>
            <div class="form-grid">
                <div>
                    <label>Branch</label>
                    <input name="branch" value="<?= e($profile['branch']) ?>" required>
                </div>
                <div>
                    <label>CGPA</label>
                    <input type="number" name="cgpa" min="0" max="10" step="0.01" value="<?= e($profile['cgpa']) ?>" required>
                </div>
                <div>
                    <label>Graduation Year</label>
                    <input type="number" name="graduation_year" min="2000" max="2100" value="<?= e($profile['graduation_year']) ?>" required>
                </div>
            </div>
            <label>New Password <span class="muted">(leave blank to keep current password)</span></label>
            <input type="password" name="new_password" minlength="8" autocomplete="new-password">
            <button type="submit">Save Profile</button>
        </form>
    </div>

    <div class="card">
        <h2>Resume Status</h2>
        <?php if ($resume): ?>
            <p><span class="pill pill-success">Uploaded</span></p>
            <p><b>Last Updated:</b> <?= e($resume['updated_at']) ?></p>
            <p><b>Parsed Keywords:</b> <?= e($resume['parsed_keywords'] ?: 'None detected') ?></p>
            <div class="btn-row">
                <a class="btn" href="resume_upload.php">Update Resume</a>
                <a class="btn secondary" href="download_resume.php" target="_blank">View PDF</a>
            </div>
        <?php else: ?>
            <p><span class="pill pill-warning">Missing</span></p>
            <p class="muted">Upload a PDF resume so you can apply to eligible drives and view ATS match scores.</p>
            <a class="btn" href="resume_upload.php">Upload Resume</a>
        <?php endif; ?>
    </div>
</div>
<?php require 'includes/footer.php'; ?>

<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_staff();

$error = '';
$company = '';
$role = '';
$branches = '';
$cgpa = '0';
$yearInput = '';
$driveDateInput = '';
$deadlineInput = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('drive_create.php');
    $company = trim($_POST['company'] ?? '');
    $role = trim($_POST['job_role'] ?? '');
    $branches = trim($_POST['eligible_branch'] ?? '');
    $cgpa = (float) ($_POST['min_cgpa'] ?? 0);
    $yearInput = trim($_POST['graduation_year'] ?? '');
    $year = $yearInput !== '' ? (int) $yearInput : null;
    $driveDateInput = $_POST['drive_date'] ?? '';
    $deadlineInput = $_POST['application_deadline'] ?? '';
    $driveTs = strtotime(str_replace('T', ' ', $driveDateInput));
    $deadlineTs = strtotime(str_replace('T', ' ', $deadlineInput));
    $description = trim($_POST['description'] ?? '');

    if (
        $company === ''
        || $role === ''
        || $cgpa < 0
        || $cgpa > 10
        || $driveTs === false
        || $deadlineTs === false
        || $deadlineTs > $driveTs
    ) {
        $error = 'Enter valid drive details. Application deadline must be before the drive date.';
    } else {
        $driveDate = date('Y-m-d H:i:s', $driveTs);
        $deadline = date('Y-m-d H:i:s', $deadlineTs);
        $stmt = $pdo->prepare(
            'INSERT INTO drives (company, job_role, description, eligible_branch, min_cgpa, graduation_year, drive_date, application_deadline, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $company,
            $role,
            $description,
            $branches !== '' ? $branches : null,
            $cgpa,
            $year,
            $driveDate,
            $deadline,
            (int) current_user()['id'],
        ]);
        flash('Recruitment drive created for ' . $company . '.');
        redirect('drives_manage.php');
    }
}

$pageTitle = 'Create Drive';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Schedule Recruitment Drive</h1>
        <p class="muted">Include required technical skills in the job description so ATS matching scores candidates automatically.</p>
    </div>
    <a class="btn secondary" href="drives_manage.php">Manage Drives</a>
</div>

<div class="card">
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label>Company Name</label>
                <input name="company" value="<?= e($company) ?>" required>
            </div>
            <div>
                <label>Job Role</label>
                <input name="job_role" value="<?= e($role) ?>" required>
            </div>
            <div>
                <label>Eligible Branches (comma separated; blank = all)</label>
                <input name="eligible_branch" value="<?= e($branches) ?>" placeholder="BCA, CSE, IT">
            </div>
            <div>
                <label>Minimum CGPA</label>
                <input type="number" name="min_cgpa" min="0" max="10" step=".01" value="<?= e($cgpa) ?>" required>
            </div>
            <div>
                <label>Graduation Year (blank = any)</label>
                <input type="number" name="graduation_year" min="2000" max="2100" value="<?= e($yearInput) ?>">
            </div>
            <div>
                <label>Drive Date &amp; Time</label>
                <input type="datetime-local" name="drive_date" value="<?= e($driveDateInput) ?>" required>
            </div>
            <div>
                <label>Application Deadline</label>
                <input type="datetime-local" name="application_deadline" value="<?= e($deadlineInput) ?>" required>
            </div>
        </div>
        <label>Job Description &amp; Required Skills</label>
        <textarea name="description" placeholder="Describe the role and required skills (e.g., PHP, MySQL, JavaScript, Python, Git)..."><?= e($description) ?></textarea>
        <button type="submit">Create Drive</button>
    </form>
</div>
<?php require 'includes/footer.php'; ?>

<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (current_user()['role'] !== 'student') {
    redirect('dashboard.php');
}

$studentId = (int) current_user()['id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$studentId]);
$profile = $stmt->fetch();

$resStmt = $pdo->prepare('SELECT resume_text, parsed_keywords FROM student_resumes WHERE student_id = ?');
$resStmt->execute([$studentId]);
$resume = $resStmt->fetch();
$resumeKeywords = $resume && $resume['parsed_keywords'] !== ''
    ? array_filter(array_map('trim', explode(',', $resume['parsed_keywords'])))
    : [];

$appStmt = $pdo->prepare('SELECT drive_id, id, status FROM applications WHERE student_id = ?');
$appStmt->execute([$studentId]);
$appliedMap = [];
foreach ($appStmt->fetchAll() as $row) {
    $appliedMap[(int) $row['drive_id']] = $row;
}

$q = trim($_GET['q'] ?? '');
$eligibleOnly = ($_GET['eligible_only'] ?? '') === '1';

$dStmt = $pdo->prepare('SELECT * FROM drives WHERE application_deadline >= ? ORDER BY drive_date ASC');
$dStmt->execute([date('Y-m-d H:i:s')]);
$drives = $dStmt->fetchAll();

$filtered = [];
foreach ($drives as $d) {
    if ($q !== '') {
        $haystack = strtolower($d['company'] . ' ' . $d['job_role'] . ' ' . $d['description'] . ' ' . $d['eligible_branch']);
        if (strpos($haystack, strtolower($q)) === false) {
            continue;
        }
    }
    $issues = student_eligibility_issues($profile, $d);
    $isEligible = count($issues) === 0;
    if ($eligibleOnly && !$isEligible) {
        continue;
    }
    $d['_issues'] = $issues;
    $d['_eligible'] = $isEligible;
    $d['_ats'] = $resume
        ? compute_ats_match($d['job_role'] . ' ' . $d['description'], $resumeKeywords, (string) $resume['resume_text'])
        : null;
    $filtered[] = $d;
}

$pageTitle = 'Placement Drives';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Available Placement Drives</h1>
        <p class="muted">Explore active campus drives, check eligibility, and see your ATS skill match before applying.</p>
    </div>
</div>

<?php if (!$resume): ?>
    <div class="alert warning">
        You have not uploaded a resume yet. <a href="resume_upload.php">Upload your PDF resume</a> to unlock ATS match scores and apply for drives.
    </div>
<?php endif; ?>

<form method="get" class="card filter-bar">
    <div class="filter-grow">
        <label>Search Drives</label>
        <input name="q" value="<?= e($q) ?>" placeholder="Company, role, skill, or branch...">
    </div>
    <div class="filter-check">
        <label class="checkbox-label">
            <input type="checkbox" name="eligible_only" value="1" <?= $eligibleOnly ? 'checked' : '' ?>>
            Eligible for me only
        </label>
    </div>
    <div class="filter-actions">
        <button type="submit">Filter</button>
        <?php if ($q !== '' || $eligibleOnly): ?>
            <a class="btn secondary" href="drives.php">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="grid">
<?php foreach ($filtered as $d):
    $driveId = (int) $d['id'];
    $applied = $appliedMap[$driveId] ?? null;
    $ats = $d['_ats'];
?>
    <div class="card drive-card">
        <div class="card-head">
            <div>
                <h2><?= e($d['company']) ?></h2>
                <h3><?= e($d['job_role']) ?></h3>
            </div>
            <?php if ($d['_eligible']): ?>
                <span class="pill pill-success">Eligible</span>
            <?php else: ?>
                <span class="pill pill-danger">Not Eligible</span>
            <?php endif; ?>
        </div>

        <p><?= nl2br(e($d['description'])) ?></p>

        <div class="meta-list">
            <span><b>Min CGPA:</b> <?= e($d['min_cgpa']) ?></span>
            <span><b>Branches:</b> <?= e($d['eligible_branch'] ?: 'All') ?></span>
            <span><b>Batch:</b> <?= e($d['graduation_year'] ?: 'Any') ?></span>
            <span><b>Drive Date:</b> <?= e(date('d M Y, h:i A', strtotime($d['drive_date']))) ?></span>
            <span><b>Deadline:</b> <?= e(date('d M Y, h:i A', strtotime($d['application_deadline']))) ?></span>
        </div>

        <?php if (!$d['_eligible']): ?>
            <p class="muted small-note">Reason: <?= e(implode(' · ', $d['_issues'])) ?></p>
        <?php endif; ?>

        <?php if ($ats !== null && $ats['score'] !== null): ?>
            <div class="ats-box">
                <div class="ats-row">
                    <span><b>ATS Skill Match</b></span>
                    <span><b><?= (int) $ats['score'] ?>%</b></span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= (int) $ats['score'] ?>%"></div>
                </div>
                <?php if ($ats['matched']): ?>
                    <div class="chip-list">
                        <?php foreach ($ats['matched'] as $m): ?>
                            <span class="chip chip-match"><?= e($m) ?></span>
                        <?php endforeach; ?>
                        <?php foreach ($ats['missing'] as $miss): ?>
                            <span class="chip chip-miss"><?= e($miss) ?> (missing)</span>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($ats['missing']): ?>
                    <div class="chip-list">
                        <?php foreach ($ats['missing'] as $miss): ?>
                            <span class="chip chip-miss"><?= e($miss) ?> (missing)</span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card-foot">
            <?php if ($applied): ?>
                <span class="pill <?= status_badge_class($applied['status']) ?>">Applied · <?= e($applied['status']) ?></span>
                <a class="btn secondary btn-sm" href="my_applications.php">Track Progress</a>
            <?php elseif ($d['_eligible']): ?>
                <?php if ($resume): ?>
                    <form method="post" action="apply.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="drive_id" value="<?= $driveId ?>">
                        <button type="submit">Apply Now</button>
                    </form>
                <?php else: ?>
                    <a class="btn" href="resume_upload.php">Upload Resume to Apply</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!$filtered): ?>
    <div class="card">No matching active drives are available right now.</div>
<?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>

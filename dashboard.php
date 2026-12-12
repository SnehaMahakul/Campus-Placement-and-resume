<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$pageTitle = 'Dashboard';
require 'includes/header.php';
$user = current_user();
?>
<div class="page-head">
    <div>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p class="muted">
            <?= $user['role'] === 'student'
                ? 'Track placement drives, ATS skill matches, interview rounds, and offers.'
                : 'Manage placement drives, review ATS-matched applicants, and track offers.' ?>
        </p>
    </div>
    <div class="btn-row">
        <?php if ($user['role'] === 'student'): ?>
            <a class="btn" href="drives.php">Browse Drives</a>
            <a class="btn secondary" href="resume_upload.php">Upload Resume</a>
        <?php else: ?>
            <a class="btn" href="drive_create.php">Create Drive</a>
            <a class="btn secondary" href="applications.php">Manage Applications</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($user['role'] === 'student'):
    $studentId = (int) $user['id'];
    $pStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $pStmt->execute([$studentId]);
    $profile = $pStmt->fetch();

    $now = date('Y-m-d H:i:s');
    $adStmt = $pdo->prepare('SELECT * FROM drives WHERE application_deadline >= ?');
    $adStmt->execute([$now]);
    $activeDrives = $adStmt->fetchAll();
    $eligibleCount = 0;
    foreach ($activeDrives as $ad) {
        if (student_is_eligible($profile, $ad)) {
            $eligibleCount++;
        }
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE student_id = ?');
    $stmt->execute([$studentId]);
    $appCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('Shortlisted','Selected','Offer Released')");
    $stmt->execute([$studentId]);
    $shortlistedCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM offers o JOIN applications a ON a.id = o.application_id WHERE a.student_id = ?');
    $stmt->execute([$studentId]);
    $offerCount = (int) $stmt->fetchColumn();

    $rStmt = $pdo->prepare('SELECT updated_at, parsed_keywords FROM student_resumes WHERE student_id = ?');
    $rStmt->execute([$studentId]);
    $resume = $rStmt->fetch();
?>
<div class="kpi-grid">
    <div class="card kpi-card">
        <span class="kpi-label">Eligible Active Drives</span>
        <strong class="kpi-value"><?= $eligibleCount ?></strong>
        <span class="muted">of <?= count($activeDrives) ?> open drives</span>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Applications Submitted</span>
        <strong class="kpi-value"><?= $appCount ?></strong>
        <span class="muted"><a href="my_applications.php">View pipeline</a></span>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Shortlisted / Selected</span>
        <strong class="kpi-value"><?= $shortlistedCount ?></strong>
        <span class="muted">Active interview progress</span>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Offers Tracked</span>
        <strong class="kpi-value"><?= $offerCount ?></strong>
        <span class="muted"><?= $resume ? 'Resume uploaded' : 'Resume missing' ?></span>
    </div>
</div>

<?php
    $stmt = $pdo->prepare(
        'SELECT a.id, a.status, a.applied_at, d.company, d.job_role,
                (SELECT COUNT(*) FROM application_rounds ar WHERE ar.application_id = a.id) AS round_count,
                o.status AS offer_status, o.package_lpa
         FROM applications a
         JOIN drives d ON d.id = a.drive_id
         LEFT JOIN offers o ON o.application_id = a.id
         WHERE a.student_id = ?
         ORDER BY a.applied_at DESC
         LIMIT 6'
    );
    $stmt->execute([$studentId]);
    $rows = $stmt->fetchAll();
?>
<div class="card">
    <div class="card-head">
        <h2>Recent Applications</h2>
        <a class="btn secondary btn-sm" href="my_applications.php">View All Details</a>
    </div>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Company</th>
                <th>Role</th>
                <th>Rounds</th>
                <th>Status</th>
                <th>Offer</th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= e($r['company']) ?></b></td>
                    <td><?= e($r['job_role']) ?></td>
                    <td><?= (int) $r['round_count'] ?> round(s)</td>
                    <td><span class="pill <?= status_badge_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
                    <td>
                        <?php if ($r['offer_status']): ?>
                            <span class="pill <?= status_badge_class($r['offer_status']) ?>">
                                <?= e($r['offer_status']) ?><?= $r['package_lpa'] ? ' · ' . e($r['package_lpa']) . ' LPA' : '' ?>
                            </span>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="5">No applications yet. <a href="drives.php">Browse available drives</a> to apply.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php else:
    $now = date('Y-m-d H:i:s');
    $totalDrives = (int) $pdo->query('SELECT COUNT(*) FROM drives')->fetchColumn();
    $adStmt = $pdo->prepare('SELECT COUNT(*) FROM drives WHERE application_deadline >= ?');
    $adStmt->execute([$now]);
    $activeDrives = (int) $adStmt->fetchColumn();
    $totalApps = (int) $pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn();
    $shortlistedApps = (int) $pdo->query("SELECT COUNT(*) FROM applications WHERE status IN ('Shortlisted','Selected','Offer Released')")->fetchColumn();
    $offersCount = (int) $pdo->query('SELECT COUNT(*) FROM offers')->fetchColumn();
?>
<div class="kpi-grid">
    <div class="card kpi-card">
        <span class="kpi-label">Active Drives</span>
        <strong class="kpi-value"><?= $activeDrives ?></strong>
        <span class="muted"><?= $totalDrives ?> total drives</span>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Total Applications</span>
        <strong class="kpi-value"><?= $totalApps ?></strong>
        <span class="muted"><a href="applications.php">Review candidates</a></span>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Shortlisted / Selected</span>
        <strong class="kpi-value"><?= $shortlistedApps ?></strong>
        <span class="muted">Candidates in pipeline</span>
    </div>
    <div class="card kpi-card">
        <span class="kpi-label">Offers Issued</span>
        <strong class="kpi-value"><?= $offersCount ?></strong>
        <span class="muted"><a href="drives_manage.php">Manage drives</a></span>
    </div>
</div>

<?php
    $recentApps = $pdo->query(
        'SELECT a.id, a.status, a.applied_at, u.name, u.branch, u.cgpa, d.company, d.job_role
         FROM applications a
         JOIN users u ON u.id = a.student_id
         JOIN drives d ON d.id = a.drive_id
         ORDER BY a.applied_at DESC
         LIMIT 6'
    )->fetchAll();
?>
<div class="card">
    <div class="card-head">
        <h2>Latest Candidate Applications</h2>
        <a class="btn secondary btn-sm" href="applications.php">Open Full Pipeline</a>
    </div>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Candidate</th>
                <th>Academic</th>
                <th>Drive</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($recentApps as $ra): ?>
                <tr>
                    <td><?= e($ra['name']) ?></td>
                    <td><?= e($ra['branch']) ?> · CGPA <?= e($ra['cgpa']) ?></td>
                    <td><b><?= e($ra['company']) ?></b> — <?= e($ra['job_role']) ?></td>
                    <td><span class="pill <?= status_badge_class($ra['status']) ?>"><?= e($ra['status']) ?></span></td>
                    <td>
                        <a class="btn secondary btn-sm" href="rounds.php?id=<?= (int) $ra['id'] ?>">Rounds</a>
                        <a class="btn secondary btn-sm" href="offer.php?id=<?= (int) $ra['id'] ?>">Offer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentApps): ?>
                <tr><td colspan="5">No student applications received yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>

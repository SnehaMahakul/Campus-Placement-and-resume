<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (current_user()['role'] !== 'student') {
    redirect('dashboard.php');
}

$studentId = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('my_applications.php');
    $appId = (int) ($_POST['application_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';

    if (in_array($decision, ['Accepted', 'Declined'], true) && $appId > 0) {
        $check = $pdo->prepare(
            "SELECT o.id FROM offers o
             JOIN applications a ON a.id = o.application_id
             WHERE o.application_id = ? AND a.student_id = ? AND o.status = 'Pending'"
        );
        $check->execute([$appId, $studentId]);
        $offerRow = $check->fetch();

        if ($offerRow) {
            $upd = $pdo->prepare('UPDATE offers SET status = ? WHERE id = ?');
            $upd->execute([$decision, (int) $offerRow['id']]);
            flash('Offer marked as ' . $decision . '.');
        } else {
            flash('Offer could not be updated.', 'error');
        }
    }
    redirect('my_applications.php');
}

$appsStmt = $pdo->prepare(
    'SELECT a.*, d.company, d.job_role, d.description, d.drive_date
     FROM applications a
     JOIN drives d ON d.id = a.drive_id
     WHERE a.student_id = ?
     ORDER BY a.applied_at DESC'
);
$appsStmt->execute([$studentId]);
$applications = $appsStmt->fetchAll();

$roundsByApp = [];
$offersByApp = [];

if ($applications) {
    $appIds = array_map(static fn($row) => (int) $row['id'], $applications);
    $placeholders = implode(',', array_fill(0, count($appIds), '?'));

    $rStmt = $pdo->prepare(
        "SELECT * FROM application_rounds WHERE application_id IN ($placeholders) ORDER BY round_number ASC"
    );
    $rStmt->execute($appIds);
    foreach ($rStmt->fetchAll() as $round) {
        $roundsByApp[(int) $round['application_id']][] = $round;
    }

    $oStmt = $pdo->prepare("SELECT * FROM offers WHERE application_id IN ($placeholders)");
    $oStmt->execute($appIds);
    foreach ($oStmt->fetchAll() as $offer) {
        $offersByApp[(int) $offer['application_id']] = $offer;
    }
}

$pageTitle = 'My Applications';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>My Applications &amp; Interview Pipeline</h1>
        <p class="muted">Track your interview rounds, ATS match, and placement offers in one place.</p>
    </div>
    <a class="btn" href="drives.php">Browse Drives</a>
</div>

<?php if (!$applications): ?>
    <div class="card">
        <p>You haven't applied to any placement drives yet.</p>
        <a class="btn" href="drives.php">Explore Active Drives</a>
    </div>
<?php endif; ?>

<?php foreach ($applications as $app):
    $appId = (int) $app['id'];
    $keywords = $app['parsed_keywords'] !== ''
        ? array_filter(array_map('trim', explode(',', $app['parsed_keywords'])))
        : [];
    $ats = compute_ats_match($app['job_role'] . ' ' . $app['description'], $keywords, (string) $app['resume_text']);
    $rounds = $roundsByApp[$appId] ?? [];
    $offer = $offersByApp[$appId] ?? null;
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2><?= e($app['company']) ?> — <?= e($app['job_role']) ?></h2>
            <p class="muted">
                Applied on <?= e(date('d M Y, h:i A', strtotime($app['applied_at']))) ?> ·
                Drive Date: <?= e(date('d M Y', strtotime($app['drive_date']))) ?>
                <?php if ($ats['score'] !== null): ?>
                    · ATS Match: <b><?= (int) $ats['score'] ?>%</b>
                <?php endif; ?>
            </p>
        </div>
        <span class="pill <?= status_badge_class($app['status']) ?>"><?= e($app['status']) ?></span>
    </div>

    <h3>Interview Rounds</h3>
    <?php if ($rounds): ?>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Round</th>
                    <th>Name</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
                <?php foreach ($rounds as $r): ?>
                    <tr>
                        <td>#<?= (int) $r['round_number'] ?></td>
                        <td><?= e($r['round_name']) ?></td>
                        <td><?= $r['round_date'] ? e(date('d M Y, h:i A', strtotime($r['round_date']))) : 'TBD' ?></td>
                        <td><span class="pill <?= status_badge_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
                        <td><?= e($r['remarks'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No interview rounds scheduled yet.</p>
    <?php endif; ?>

    <?php if ($offer): ?>
        <div class="offer-box">
            <div class="card-head">
                <h3>Offer Details</h3>
                <span class="pill <?= status_badge_class($offer['status']) ?>"><?= e($offer['status']) ?></span>
            </div>
            <div class="meta-list">
                <span><b>Package:</b> <?= $offer['package_lpa'] !== null ? e($offer['package_lpa']) . ' LPA' : 'TBD' ?></span>
                <span><b>Offer Date:</b> <?= e($offer['offer_date'] ?: 'TBD') ?></span>
                <span><b>Joining Date:</b> <?= e($offer['joining_date'] ?: 'TBD') ?></span>
            </div>
            <?php if (!empty($offer['notes'])): ?>
                <p><?= nl2br(e($offer['notes'])) ?></p>
            <?php endif; ?>
            <?php if ($offer['status'] === 'Pending'): ?>
                <form method="post" class="btn-row">
                    <?= csrf_field() ?>
                    <input type="hidden" name="application_id" value="<?= $appId ?>">
                    <button type="submit" name="decision" value="Accepted">Accept Offer</button>
                    <button type="submit" name="decision" value="Declined" class="btn danger">Decline Offer</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>

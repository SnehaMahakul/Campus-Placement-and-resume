<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_staff();

$id = (int) ($_GET['id'] ?? $_POST['application_id'] ?? 0);
$a = $pdo->prepare(
    'SELECT a.id, u.name, u.branch, u.cgpa, d.company, d.job_role
     FROM applications a
     JOIN users u ON u.id = a.student_id
     JOIN drives d ON d.id = a.drive_id
     WHERE a.id = ?'
);
$a->execute([$id]);
$app = $a->fetch();

if (!$app) {
    http_response_code(404);
    exit('Application not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('offer.php?id=' . $id);
    $package = ($_POST['package_lpa'] ?? '') !== '' ? (float) $_POST['package_lpa'] : null;
    $offerDate = $_POST['offer_date'] ?: null;
    $joining = $_POST['joining_date'] ?: null;
    $status = $_POST['status'] ?? 'Pending';
    $notes = trim($_POST['notes'] ?? '');

    if ($package !== null && $package < 0) {
        $package = null;
    }

    if ($offerDate && $joining && strtotime($joining) < strtotime($offerDate)) {
        $error = 'Joining date cannot be earlier than the offer date.';
    } elseif (in_array($status, ['Pending', 'Accepted', 'Declined', 'Withdrawn'], true)) {
        $existingOffer = $pdo->prepare('SELECT id FROM offers WHERE application_id = ?');
        $existingOffer->execute([$id]);
        $offerId = $existingOffer->fetchColumn();
        if ($offerId) {
            $q = $pdo->prepare(
                'UPDATE offers
                 SET package_lpa = ?, offer_date = ?, joining_date = ?, status = ?, notes = ?
                 WHERE id = ?'
            );
            $q->execute([$package, $offerDate, $joining, $status, $notes, (int) $offerId]);
        } else {
            $q = $pdo->prepare(
                'INSERT INTO offers (application_id, package_lpa, offer_date, joining_date, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $q->execute([$id, $package, $offerDate, $joining, $status, $notes]);
        }

        if ($status !== 'Withdrawn') {
            $u = $pdo->prepare("UPDATE applications SET status = 'Offer Released' WHERE id = ?");
            $u->execute([$id]);
        }

        flash('Offer tracking details saved.');
        redirect('offer.php?id=' . $id);
    } else {
        $error = 'Invalid offer status.';
    }
}

$q = $pdo->prepare('SELECT * FROM offers WHERE application_id = ?');
$q->execute([$id]);
$offer = $q->fetch() ?: [];

$pageTitle = 'Offer Tracking';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Offer Tracking</h1>
        <p class="muted">
            <b><?= e($app['name']) ?></b> (<?= e($app['branch']) ?> · CGPA <?= e($app['cgpa']) ?>) ·
            <?= e($app['company']) ?> — <?= e($app['job_role']) ?>
        </p>
    </div>
    <div class="btn-row">
        <a class="btn secondary" href="download_resume.php?application_id=<?= $id ?>" target="_blank">View Resume</a>
        <a class="btn secondary" href="applications.php">Back to Applications</a>
    </div>
</div>

<div class="card">
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="application_id" value="<?= $id ?>">
        <div class="form-grid">
            <div>
                <label>Package (LPA)</label>
                <input type="number" step=".01" min="0" name="package_lpa" value="<?= e($offer['package_lpa'] ?? '') ?>">
            </div>
            <div>
                <label>Offer Date</label>
                <input type="date" name="offer_date" value="<?= e($offer['offer_date'] ?? '') ?>">
            </div>
            <div>
                <label>Joining Date</label>
                <input type="date" name="joining_date" value="<?= e($offer['joining_date'] ?? '') ?>">
            </div>
            <div>
                <label>Offer Status</label>
                <select name="status">
                    <?php foreach (['Pending', 'Accepted', 'Declined', 'Withdrawn'] as $st): ?>
                        <option <?= ($offer['status'] ?? 'Pending') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label>Notes</label>
        <textarea name="notes" placeholder="Location, bond details, or joining instructions..."><?= e($offer['notes'] ?? '') ?></textarea>
        <button type="submit">Save Offer Details</button>
    </form>
</div>
<?php require 'includes/footer.php'; ?>

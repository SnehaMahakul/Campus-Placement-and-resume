<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_staff();

$id = (int) ($_GET['id'] ?? $_POST['application_id'] ?? 0);
$a = $pdo->prepare(
    'SELECT a.id, a.status, u.name, u.branch, u.cgpa, d.company, d.job_role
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('rounds.php?id=' . $id);
    $name = trim($_POST['round_name'] ?? '');
    $number = (int) ($_POST['round_number'] ?? 0);
    $dateInput = trim($_POST['round_date'] ?? '');
    $date = $dateInput !== '' && strtotime($dateInput) !== false ? date('Y-m-d H:i:s', strtotime($dateInput)) : null;
    $status = $_POST['status'] ?? 'Pending';
    $remarks = trim($_POST['remarks'] ?? '');

    if ($name !== '' && $number > 0 && in_array($status, ['Pending', 'Cleared', 'Rejected'], true)) {
        $existingRound = $pdo->prepare('SELECT id FROM application_rounds WHERE application_id = ? AND round_number = ?');
        $existingRound->execute([$id, $number]);
        $existingId = $existingRound->fetchColumn();
        if ($existingId) {
            $q = $pdo->prepare(
                'UPDATE application_rounds
                 SET round_name = ?, round_date = ?, status = ?, remarks = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?'
            );
            $q->execute([$name, $date, $status, $remarks, (int) $existingId]);
        } else {
            $q = $pdo->prepare(
                'INSERT INTO application_rounds (application_id, round_name, round_number, round_date, status, remarks)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $q->execute([$id, $name, $number, $date, $status, $remarks]);
        }
        flash('Round #' . $number . ' saved.');
    } else {
        flash('Enter a round name and a valid round number.', 'error');
    }
    redirect('rounds.php?id=' . $id);
}

$q = $pdo->prepare('SELECT * FROM application_rounds WHERE application_id = ? ORDER BY round_number');
$q->execute([$id]);
$rounds = $q->fetchAll();

$nextRoundNumber = 1;
foreach ($rounds as $r) {
    $nextRoundNumber = max($nextRoundNumber, (int) $r['round_number'] + 1);
}

$pageTitle = 'Shortlist Pipeline';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Shortlist Pipeline</h1>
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
    <h2>Add / Update Round</h2>
    <p class="muted small-note">Using an existing round number updates that round.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="application_id" value="<?= $id ?>">
        <div class="form-grid">
            <div>
                <label>Round Name</label>
                <input name="round_name" placeholder="Aptitude / Technical / HR" required>
            </div>
            <div>
                <label>Round Number</label>
                <input type="number" name="round_number" min="1" value="<?= $nextRoundNumber ?>" required>
            </div>
            <div>
                <label>Round Date</label>
                <input type="datetime-local" name="round_date">
            </div>
            <div>
                <label>Status</label>
                <select name="status">
                    <option>Pending</option>
                    <option>Cleared</option>
                    <option>Rejected</option>
                </select>
            </div>
        </div>
        <label>Remarks</label>
        <input name="remarks" placeholder="Feedback or score notes...">
        <button type="submit">Save Round</button>
    </form>
</div>

<div class="card">
    <h2>Round History</h2>
    <div class="table-wrap">
        <table>
            <tr>
                <th>#</th>
                <th>Round</th>
                <th>Date</th>
                <th>Status</th>
                <th>Remarks</th>
            </tr>
            <?php foreach ($rounds as $r): ?>
                <tr>
                    <td><?= e($r['round_number']) ?></td>
                    <td><?= e($r['round_name']) ?></td>
                    <td><?= $r['round_date'] ? e(date('d M Y, h:i A', strtotime($r['round_date']))) : 'TBD' ?></td>
                    <td><span class="pill <?= status_badge_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
                    <td><?= e($r['remarks'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rounds): ?>
                <tr><td colspan="5">No rounds added yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
<?php require 'includes/footer.php'; ?>

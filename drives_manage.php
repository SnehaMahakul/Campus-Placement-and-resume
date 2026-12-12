<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('drives_manage.php');
    $action = $_POST['action'] ?? '';
    $driveId = (int) ($_POST['drive_id'] ?? 0);

    if ($action === 'delete' && $driveId > 0) {
        $del = $pdo->prepare('DELETE FROM drives WHERE id = ?');
        $del->execute([$driveId]);
        flash('Drive deleted.');
        redirect('drives_manage.php');
    }

    if ($action === 'update' && $driveId > 0) {
        $company = trim($_POST['company'] ?? '');
        $role = trim($_POST['job_role'] ?? '');
        $branches = trim($_POST['eligible_branch'] ?? '');
        $cgpa = (float) ($_POST['min_cgpa'] ?? 0);
        $year = ($_POST['graduation_year'] ?? '') !== '' ? (int) $_POST['graduation_year'] : null;
        $driveTs = strtotime(str_replace('T', ' ', $_POST['drive_date'] ?? ''));
        $deadlineTs = strtotime(str_replace('T', ' ', $_POST['application_deadline'] ?? ''));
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
            flash('Invalid drive details. Deadline must be before drive date.', 'error');
        } else {
            $driveDate = date('Y-m-d H:i:s', $driveTs);
            $deadline = date('Y-m-d H:i:s', $deadlineTs);
            $upd = $pdo->prepare(
                'UPDATE drives
                 SET company = ?, job_role = ?, description = ?, eligible_branch = ?, min_cgpa = ?, graduation_year = ?, drive_date = ?, application_deadline = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $company,
                $role,
                $description,
                $branches !== '' ? $branches : null,
                $cgpa,
                $year,
                $driveDate,
                $deadline,
                $driveId,
            ]);
            flash('Drive updated successfully.');
        }
        redirect('drives_manage.php');
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editDrive = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM drives WHERE id = ?');
    $eStmt->execute([$editId]);
    $editDrive = $eStmt->fetch();
}

$drives = $pdo->query(
    'SELECT d.*,
            (SELECT COUNT(*) FROM applications a WHERE a.drive_id = d.id) AS applicant_count
     FROM drives d
     ORDER BY d.application_deadline DESC, d.drive_date ASC'
)->fetchAll();

$pageTitle = 'Manage Drives';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Manage Placement Drives</h1>
        <p class="muted">Edit deadlines, update eligibility criteria, or review applicant counts per drive.</p>
    </div>
    <a class="btn" href="drive_create.php">+ Create New Drive</a>
</div>

<?php if ($editDrive): ?>
<div class="card">
    <div class="card-head">
        <h2>Edit Drive: <?= e($editDrive['company']) ?> — <?= e($editDrive['job_role']) ?></h2>
        <a class="btn secondary btn-sm" href="drives_manage.php">Cancel</a>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="drive_id" value="<?= (int) $editDrive['id'] ?>">
        <div class="form-grid">
            <div>
                <label>Company Name</label>
                <input name="company" value="<?= e($editDrive['company']) ?>" required>
            </div>
            <div>
                <label>Job Role</label>
                <input name="job_role" value="<?= e($editDrive['job_role']) ?>" required>
            </div>
            <div>
                <label>Eligible Branches (blank = all)</label>
                <input name="eligible_branch" value="<?= e($editDrive['eligible_branch'] ?? '') ?>">
            </div>
            <div>
                <label>Minimum CGPA</label>
                <input type="number" name="min_cgpa" min="0" max="10" step=".01" value="<?= e($editDrive['min_cgpa']) ?>" required>
            </div>
            <div>
                <label>Graduation Year (blank = any)</label>
                <input type="number" name="graduation_year" min="2000" max="2100" value="<?= e($editDrive['graduation_year'] ?? '') ?>">
            </div>
            <div>
                <label>Drive Date &amp; Time</label>
                <input type="datetime-local" name="drive_date" value="<?= e(date('Y-m-d\TH:i', strtotime($editDrive['drive_date']))) ?>" required>
            </div>
            <div>
                <label>Application Deadline</label>
                <input type="datetime-local" name="application_deadline" value="<?= e(date('Y-m-d\TH:i', strtotime($editDrive['application_deadline']))) ?>" required>
            </div>
        </div>
        <label>Job Description</label>
        <textarea name="description"><?= e($editDrive['description']) ?></textarea>
        <button type="submit">Save Changes</button>
    </form>
</div>
<?php endif; ?>

<div class="card table-wrap">
    <table>
        <tr>
            <th>Company &amp; Role</th>
            <th>Eligibility</th>
            <th>Schedule</th>
            <th>Status</th>
            <th>Applicants</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($drives as $d):
            $isActive = strtotime($d['application_deadline']) >= time();
        ?>
            <tr>
                <td>
                    <b><?= e($d['company']) ?></b><br>
                    <?= e($d['job_role']) ?>
                </td>
                <td>
                    Branches: <?= e($d['eligible_branch'] ?: 'All') ?><br>
                    Min CGPA: <?= e($d['min_cgpa']) ?> · Batch: <?= e($d['graduation_year'] ?: 'Any') ?>
                </td>
                <td>
                    Deadline: <?= e(date('d M Y, h:i A', strtotime($d['application_deadline']))) ?><br>
                    Drive: <?= e(date('d M Y, h:i A', strtotime($d['drive_date']))) ?>
                </td>
                <td>
                    <span class="pill <?= $isActive ? 'pill-success' : 'pill-neutral' ?>">
                        <?= $isActive ? 'Active' : 'Closed' ?>
                    </span>
                </td>
                <td>
                    <a href="applications.php?drive_id=<?= (int) $d['id'] ?>">
                        <?= (int) $d['applicant_count'] ?> applicant(s)
                    </a>
                </td>
                <td>
                    <div class="btn-row">
                        <a class="btn secondary btn-sm" href="drives_manage.php?edit=<?= (int) $d['id'] ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this drive and its applications?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="drive_id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" class="btn danger btn-sm">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$drives): ?>
            <tr><td colspan="6">No placement drives created yet.</td></tr>
        <?php endif; ?>
    </table>
</div>
<?php require 'includes/footer.php'; ?>

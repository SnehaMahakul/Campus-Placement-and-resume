<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_staff();

$driveFilter = (int) ($_GET['drive_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');
$q = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

$allowedStatuses = ['Applied', 'Shortlisted', 'Rejected', 'Selected', 'Offer Released'];
if ($statusFilter !== '' && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$drivesList = $pdo->query('SELECT id, company, job_role FROM drives ORDER BY company ASC, drive_date DESC')->fetchAll();

$sql = 'SELECT a.*, u.name, u.email, u.branch, u.cgpa, d.company, d.job_role, d.description AS drive_description
        FROM applications a
        JOIN users u ON u.id = a.student_id
        JOIN drives d ON d.id = a.drive_id
        WHERE 1=1';
$params = [];

if ($driveFilter > 0) {
    $sql .= ' AND a.drive_id = ?';
    $params[] = $driveFilter;
}
if ($statusFilter !== '') {
    $sql .= ' AND a.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.branch LIKE ? OR a.parsed_keywords LIKE ? OR d.company LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
$sql .= ' ORDER BY a.applied_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

foreach ($rows as &$row) {
    $kw = $row['parsed_keywords'] !== ''
        ? array_filter(array_map('trim', explode(',', $row['parsed_keywords'])))
        : [];
    $row['_ats'] = compute_ats_match(
        $row['job_role'] . ' ' . $row['drive_description'],
        $kw,
        (string) $row['resume_text']
    );
}
unset($row);

if ($sort === 'ats_desc') {
    usort($rows, static fn($a, $b) => ($b['_ats']['score'] ?? -1) <=> ($a['_ats']['score'] ?? -1));
} elseif ($sort === 'cgpa_desc') {
    usort($rows, static fn($a, $b) => (float) $b['cgpa'] <=> (float) $a['cgpa']);
}

$pageTitle = 'Manage Applications';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Applications &amp; Shortlist Pipeline</h1>
        <p class="muted">Filter candidates, sort by ATS skill match or CGPA, inspect resumes, and manage rounds &amp; offers.</p>
    </div>
</div>

<form method="get" class="card filter-bar">
    <div>
        <label>Drive</label>
        <select name="drive_id">
            <option value="0">All Drives</option>
            <?php foreach ($drivesList as $dl): ?>
                <option value="<?= (int) $dl['id'] ?>" <?= $driveFilter === (int) $dl['id'] ? 'selected' : '' ?>>
                    <?= e($dl['company']) ?> — <?= e($dl['job_role']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Status</label>
        <select name="status">
            <option value="">All Statuses</option>
            <?php foreach ($allowedStatuses as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Sort By</label>
        <select name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
            <option value="ats_desc" <?= $sort === 'ats_desc' ? 'selected' : '' ?>>ATS Match % (High to Low)</option>
            <option value="cgpa_desc" <?= $sort === 'cgpa_desc' ? 'selected' : '' ?>>CGPA (High to Low)</option>
        </select>
    </div>
    <div class="filter-grow">
        <label>Search</label>
        <input name="q" value="<?= e($q) ?>" placeholder="Name, email, branch, skill...">
    </div>
    <div class="filter-actions">
        <button type="submit">Apply</button>
        <?php if ($driveFilter > 0 || $statusFilter !== '' || $q !== '' || $sort !== 'newest'): ?>
            <a class="btn secondary" href="applications.php">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card table-wrap">
    <table>
        <tr>
            <th>Student</th>
            <th>Company / Role</th>
            <th>Academic</th>
            <th>ATS Match &amp; Resume</th>
            <th>Status</th>
            <th>Pipeline &amp; Offer</th>
        </tr>
        <?php foreach ($rows as $a):
            $ats = $a['_ats'];
        ?>
            <tr>
                <td>
                    <b><?= e($a['name']) ?></b><br>
                    <small class="muted"><?= e($a['email']) ?></small>
                </td>
                <td>
                    <b><?= e($a['company']) ?></b><br>
                    <?= e($a['job_role']) ?>
                </td>
                <td>
                    <?= e($a['branch']) ?><br>
                    CGPA <?= e($a['cgpa']) ?>
                </td>
                <td>
                    <?php if ($ats['score'] !== null): ?>
                        <span class="pill <?= $ats['score'] >= 70 ? 'pill-success' : ($ats['score'] >= 40 ? 'pill-info' : 'pill-warning') ?>">
                            ATS <?= (int) $ats['score'] ?>%
                        </span>
                    <?php else: ?>
                        <span class="pill pill-neutral">N/A</span>
                    <?php endif; ?>
                    <div class="small-note">
                        <?= e($a['parsed_keywords'] ?: 'No keywords extracted') ?>
                    </div>
                    <a class="btn secondary btn-sm" href="download_resume.php?application_id=<?= (int) $a['id'] ?>" target="_blank">View Resume</a>
                </td>
                <td>
                    <span class="pill <?= status_badge_class($a['status']) ?>"><?= e($a['status']) ?></span>
                    <form method="post" action="application_update.php" class="status-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="application_id" value="<?= (int) $a['id'] ?>">
                        <select name="status">
                            <?php foreach ($allowedStatuses as $st): ?>
                                <option <?= $a['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-sm">Update</button>
                    </form>
                </td>
                <td>
                    <div class="btn-col">
                        <a class="btn secondary btn-sm" href="rounds.php?id=<?= (int) $a['id'] ?>">Manage Rounds</a>
                        <a class="btn secondary btn-sm" href="offer.php?id=<?= (int) $a['id'] ?>">Track Offer</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="6">No applications match the selected filters.</td></tr>
        <?php endif; ?>
    </table>
</div>
<?php require 'includes/footer.php'; ?>

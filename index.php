<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$now = date('Y-m-d H:i:s');
$activeStmt = $pdo->prepare('SELECT COUNT(*) FROM drives WHERE application_deadline >= ?');
$activeStmt->execute([$now]);
$activeDrivesCount = (int) $activeStmt->fetchColumn();
$studentsCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$applicationsCount = (int) $pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn();
$offersCount = (int) $pdo->query('SELECT COUNT(*) FROM offers')->fetchColumn();

$fdStmt = $pdo->prepare(
    'SELECT id, company, job_role, eligible_branch, min_cgpa, drive_date, application_deadline
     FROM drives
     WHERE application_deadline >= ?
     ORDER BY drive_date ASC
     LIMIT 4'
);
$fdStmt->execute([$now]);
$featuredDrives = $fdStmt->fetchAll();

$loggedIn = is_logged_in();
$staff = is_staff();

$pageTitle = 'Home — Campus Placement & Resume ATS Portal';
require 'includes/header.php';
?>

<section class="hero">
    <div class="hero-content">
        <span class="hero-eyebrow">Campus Placement &amp; Resume ATS Portal</span>
        <h1>Smart Campus Hiring, Resume Screening &amp; Offer Tracking</h1>
        <p class="hero-subtitle">
            One unified portal for students and placement cells—featuring automatic eligibility verification,
            PDF resume keyword parsing, ATS skill-match scoring, and transparent multi-round interview pipelines.
        </p>
        <div class="btn-row hero-actions">
            <?php if ($loggedIn): ?>
                <a class="btn btn-lg" href="dashboard.php">Go to Dashboard</a>
                <?php if ($staff): ?>
                    <a class="btn secondary btn-lg" href="applications.php">Review Applications</a>
                <?php else: ?>
                    <a class="btn secondary btn-lg" href="drives.php">Browse Active Drives</a>
                <?php endif; ?>
            <?php else: ?>
                <a class="btn btn-lg" href="register.php">Student Registration</a>
                <a class="btn hero-ghost btn-lg" href="login.php">Sign In to Portal</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-stats-card">
        <div class="hero-stats-head">
            <span class="dot-live"></span>
            <span>Live Portal Snapshot</span>
        </div>
        <div class="hero-stats-grid">
            <div class="hero-stat">
                <strong><?= $activeDrivesCount ?></strong>
                <span>Active Drives</span>
            </div>
            <div class="hero-stat">
                <strong><?= $studentsCount ?></strong>
                <span>Registered Students</span>
            </div>
            <div class="hero-stat">
                <strong><?= $applicationsCount ?></strong>
                <span>Applications</span>
            </div>
            <div class="hero-stat">
                <strong><?= $offersCount ?></strong>
                <span>Offers Tracked</span>
            </div>
        </div>
    </div>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <h2>Core ATS &amp; Placement Capabilities</h2>
            <p class="muted">Purpose-built tools to streamline campus recruitment from resume upload to final offer acceptance.</p>
        </div>
    </div>
    <div class="feature-grid">
        <div class="card feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <h3>PDF Resume ATS Parser</h3>
            <p class="muted">Extracts technical and soft skills automatically from uploaded PDF resumes for instant ATS indexing.</p>
        </div>
        <div class="card feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
            </div>
            <h3>Eligibility &amp; Match Scoring</h3>
            <p class="muted">Verifies branch, CGPA, and graduation batch rules while scoring skill alignment against job descriptions.</p>
        </div>
        <div class="card feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            </div>
            <h3>Shortlist Round Pipeline</h3>
            <p class="muted">Track Aptitude, Technical, and HR round schedules, status updates, and interviewer remarks in real time.</p>
        </div>
        <div class="card feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
            </div>
            <h3>Offer Management</h3>
            <p class="muted">Manage CTC packages (LPA), offer dates, and joining dates—allowing students to accept or decline online.</p>
        </div>
    </div>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <h2>Active Placement Drives</h2>
            <p class="muted">Currently open recruitment drives accepting eligible student applications.</p>
        </div>
        <a class="btn secondary btn-sm" href="<?= $loggedIn ? ($staff ? 'drives_manage.php' : 'drives.php') : 'login.php' ?>">
            <?= $loggedIn ? ($staff ? 'Manage All Drives' : 'View All Drives') : 'Sign In to Apply' ?>
        </a>
    </div>

    <?php if ($featuredDrives): ?>
        <div class="grid">
            <?php foreach ($featuredDrives as $fd): ?>
                <div class="card drive-preview">
                    <div class="card-head">
                        <div>
                            <h3><?= e($fd['company']) ?></h3>
                            <p class="drive-role"><?= e($fd['job_role']) ?></p>
                        </div>
                        <span class="pill pill-success">Open</span>
                    </div>
                    <div class="meta-list">
                        <span><b>Min CGPA:</b> <?= e($fd['min_cgpa']) ?></span>
                        <span><b>Branches:</b> <?= e($fd['eligible_branch'] ?: 'All') ?></span>
                        <span><b>Deadline:</b> <?= e(date('d M Y', strtotime($fd['application_deadline']))) ?></span>
                        <span><b>Drive Date:</b> <?= e(date('d M Y', strtotime($fd['drive_date']))) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card">No active drives scheduled right now. Check back soon!</div>
    <?php endif; ?>
</section>

<section class="home-section">
    <div class="grid">
        <div class="card workflow-card">
            <span class="pill pill-info">For Students</span>
            <h2>How It Works</h2>
            <ol class="step-list">
                <li><strong>Create Profile:</strong> Register with your branch, CGPA, and graduation year.</li>
                <li><strong>Upload PDF Resume:</strong> Automatically parse skills and check your ATS match score on open drives.</li>
                <li><strong>Apply &amp; Track:</strong> Apply in one click, monitor interview rounds, and respond to offers.</li>
            </ol>
        </div>
        <div class="card workflow-card">
            <span class="pill pill-success">For Placement Cell &amp; Recruiters</span>
            <h2>Streamlined Hiring</h2>
            <ol class="step-list">
                <li><strong>Publish Drives:</strong> Set eligible branches, minimum CGPA, deadlines, and required skills.</li>
                <li><strong>Screen by ATS Score:</strong> Filter candidates, sort by ATS match % or CGPA, and inspect resumes.</li>
                <li><strong>Manage Rounds &amp; Offers:</strong> Record round outcomes and release offer details cleanly.</li>
            </ol>
        </div>
    </div>
</section>

<section class="card cta-banner">
    <div>
        <h2><?= $loggedIn ? 'Ready to continue your placement workflow?' : 'Ready to get started with Campus Placement ATS?' ?></h2>
        <p class="muted">
            <?= $loggedIn
                ? 'Jump straight to your dashboard to check eligible drives, applications, or recruiter actions.'
                : 'Register as a student or sign in with your placement account to access your dashboard.' ?>
        </p>
    </div>
    <div class="btn-row">
        <?php if ($loggedIn): ?>
            <a class="btn" href="dashboard.php">Open Dashboard</a>
        <?php else: ?>
            <a class="btn" href="register.php">Create Student Account</a>
            <a class="btn secondary" href="login.php">Login</a>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>

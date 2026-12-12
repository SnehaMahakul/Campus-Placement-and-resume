<?php
require_once __DIR__ . '/functions.php';
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Campus Placement ATS') ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php">Campus Placement ATS</a>
  <nav>
    <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
    <?php if (is_logged_in()): ?>
      <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
      <?php if (current_user()['role'] === 'student'): ?>
        <a class="<?= $currentPage === 'drives.php' ? 'active' : '' ?>" href="drives.php">Drives</a>
        <a class="<?= $currentPage === 'my_applications.php' ? 'active' : '' ?>" href="my_applications.php">My Applications</a>
        <a class="<?= $currentPage === 'resume_upload.php' ? 'active' : '' ?>" href="resume_upload.php">Resume</a>
        <a class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="profile.php">Profile</a>
      <?php endif; ?>
      <?php if (is_staff()): ?>
        <a class="<?= $currentPage === 'drives_manage.php' ? 'active' : '' ?>" href="drives_manage.php">Manage Drives</a>
        <a class="<?= $currentPage === 'drive_create.php' ? 'active' : '' ?>" href="drive_create.php">Create Drive</a>
        <a class="<?= in_array($currentPage, ['applications.php', 'rounds.php', 'offer.php'], true) ? 'active' : '' ?>" href="applications.php">Applications</a>
      <?php endif; ?>
      <span class="nav-user"><?= e(current_user()['name']) ?> (<?= e(ucfirst(current_user()['role'])) ?>)</span>
      <a class="nav-logout" href="logout.php">Logout</a>
    <?php else: ?>
      <a class="<?= $currentPage === 'login.php' ? 'active' : '' ?>" href="login.php">Login</a>
      <a class="<?= $currentPage === 'register.php' ? 'active' : '' ?>" href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if ($flashMessage): ?>
  <div class="alert <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>

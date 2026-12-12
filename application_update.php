<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_staff();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('applications.php');
}

require_csrf('applications.php');

$id = (int) ($_POST['application_id'] ?? 0);
$status = $_POST['status'] ?? '';
$allowed = ['Applied', 'Shortlisted', 'Rejected', 'Selected', 'Offer Released'];

if ($id > 0 && in_array($status, $allowed, true)) {
    $s = $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?');
    $s->execute([$status, $id]);
    flash('Application status updated.');
} else {
    flash('Invalid status or application.', 'error');
}

redirect('applications.php');

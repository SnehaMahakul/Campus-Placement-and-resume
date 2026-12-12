<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$name = '';
$email = '';
$branch = '';
$cgpaInput = '';
$yearInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('register.php');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $branch = trim($_POST['branch'] ?? '');
    $cgpaInput = trim($_POST['cgpa'] ?? '');
    $yearInput = trim($_POST['graduation_year'] ?? '');
    $cgpa = (float) $cgpaInput;
    $year = (int) $yearInput;

    if (
        $name === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($password) < 8
        || $branch === ''
        || $cgpa < 0
        || $cgpa > 10
        || $year < 2000
        || $year > 2100
    ) {
        $error = 'Enter valid details. Password must be at least 8 characters and CGPA between 0 and 10.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password, branch, cgpa, graduation_year) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $branch,
                $cgpa,
                $year,
            ]);
            flash('Registration successful. Please log in.');
            redirect('login.php');
        } catch (PDOException $e) {
            $error = 'This email is already registered.';
        }
    }
}

$pageTitle = 'Student Registration';
require 'includes/header.php';
?>
<div class="card auth">
    <h1>Student Registration</h1>
    <p class="muted">Create your student profile to explore placement drives and upload your resume.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Full Name</label>
        <input name="name" value="<?= e($name) ?>" required>
        <label>Email</label>
        <input type="email" name="email" value="<?= e($email) ?>" required>
        <label>Password (minimum 8 characters)</label>
        <input type="password" name="password" minlength="8" required>
        <div class="form-grid">
            <div>
                <label>Branch</label>
                <input name="branch" placeholder="BCA, CSE, IT..." value="<?= e($branch) ?>" required>
            </div>
            <div>
                <label>CGPA (out of 10)</label>
                <input type="number" name="cgpa" min="0" max="10" step="0.01" value="<?= e($cgpaInput) ?>" required>
            </div>
            <div>
                <label>Graduation Year</label>
                <input type="number" name="graduation_year" min="2000" max="2100" value="<?= e($yearInput) ?>" required>
            </div>
        </div>
        <button type="submit">Register</button>
    </form>
    <p class="auth-foot">Already registered? <a href="login.php">Login</a></p>
</div>
<?php require 'includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    redirect(homeForRole($_SESSION['role']));
}

$step = 1;
$error = '';
$success = '';
$email = sanitize($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    $phone = sanitize($_POST['phone'] ?? '');
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND phone = ?');
    $stmt->execute([$email, $phone]);
    $user = $stmt->fetch();

    if ($user) {
        $step = 2;
        $_SESSION['reset_user_id'] = $user['id'];
    } else {
        $error = 'Those details do not match any account on file.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($_SESSION['reset_user_id'])) {
        $error = 'Session expired, please start again.';
    } elseif (strlen($password) < 6 || $password !== $confirm) {
        $step = 2;
        $error = 'Passwords must match and be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $_SESSION['reset_user_id']]);
        unset($_SESSION['reset_user_id']);
        setFlash('success', 'Password updated. You can now log in.');
        redirect('/auth/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password · <?= sanitize(SITE_NAME) ?></title>
<script>
    try {
        document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');
    } catch (e) {}
</script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="brand">
            <i class="fa-solid fa-key"></i>
            <h4 class="mt-2 mb-0">Reset Password</h4>
            <div class="text-muted small">Verify your identity to continue</div>
        </div>

        <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>

        <?php if ($step === 1): ?>
        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" name="email" class="form-control" required value="<?= $email ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Phone number on file</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <button type="submit" name="verify" value="1" class="btn btn-primary w-100">Verify Identity</button>
        </form>
        <?php else: ?>
        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label">New password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm new password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" name="reset" value="1" class="btn btn-primary w-100">Update Password</button>
        </form>
        <?php endif; ?>

        <div class="text-center mt-3 small">
            <a href="<?= BASE_URL ?>/auth/login.php">Back to login</a>
        </div>
    </div>
</div>
</body>
</html>

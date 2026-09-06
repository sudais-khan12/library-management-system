<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    redirect(homeForRole($_SESSION['role']));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $result = attemptLogin($pdo, $email, $password);

    if ($result['success']) {
        redirect(homeForRole($result['role']));
    }

    $error = $result['message'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · <?= sanitize(SITE_NAME) ?></title>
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
            <i class="fa-solid fa-book-open-reader"></i>
            <h4 class="mt-2 mb-0"><?= sanitize(SITE_NAME) ?></h4>
            <div class="text-muted small">Library Management System</div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" name="email" class="form-control" required autofocus value="<?= sanitize($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign In</button>
        </form>

        <div class="text-center mt-3 small">
            <a href="<?= BASE_URL ?>/auth/forgot-password.php">Forgot password?</a>
        </div>
        <hr>
        <div class="text-center small">
            New member? <a href="<?= BASE_URL ?>/auth/register.php">Create an account</a>
        </div>
    </div>
</div>
</body>
</html>

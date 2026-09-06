<?php
// Session / role guards. Requires config.php, database.php and functions.php to already be loaded.

function isLoggedIn()
{
    return !empty($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        redirect('/auth/login.php');
    }
}

function requireRole($roles)
{
    requireLogin();
    $roles = is_array($roles) ? $roles : [$roles];
    if (!in_array($_SESSION['role'], $roles, true)) {
        setFlash('danger', 'You do not have permission to access that page.');
        redirect('/index.php');
    }
}

function attemptLogin($pdo, $email, $password)
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    if ($user['status'] === 'pending') {
        return ['success' => false, 'message' => 'Your account is awaiting admin approval.'];
    }

    if ($user['status'] !== 'active') {
        return ['success' => false, 'message' => 'Your account is not active. Contact the library admin.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    logActivity($pdo, $user['id'], 'login', 'User logged in');
    sendDueReminders($pdo);

    return ['success' => true, 'role' => $user['role']];
}

function homeForRole($role)
{
    switch ($role) {
        case 'admin':
            return '/admin/dashboard.php';
        case 'librarian':
            return '/librarian/dashboard.php';
        case 'member':
            return '/member/dashboard.php';
        default:
            return '/auth/login.php';
    }
}

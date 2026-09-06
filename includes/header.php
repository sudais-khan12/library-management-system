<?php
// Expects $user (array) and optionally $pageTitle to be set by the including page.
$pageTitle = $pageTitle ?? 'Dashboard';
$notifCount = isset($user['id']) ? unreadNotificationCount($pdo, $user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($pageTitle) ?> · <?= sanitize(SITE_NAME) ?></title>
<script>
    try {
        document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');
    } catch (e) {}
</script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.13.11/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<script>window.BASE_URL = "<?= BASE_URL ?>";</script>
</head>
<body>
<nav class="navbar navbar-expand-lg topbar">
    <div class="container-fluid">
        <button class="btn btn-sm btn-light d-lg-none me-2" id="sidebarToggle" type="button">
            <i class="fa-solid fa-bars"></i>
        </button>
        <a class="navbar-brand fw-semibold" href="<?= BASE_URL ?>/<?= $_SESSION['role'] ?? '' ?>/dashboard.php">
            <i class="fa-solid fa-book-open-reader"></i> <?= sanitize(SITE_NAME) ?>
        </a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <button class="theme-toggle" id="themeToggle" type="button" title="Toggle dark mode">
                <i class="fa-solid fa-moon" id="themeIcon"></i>
            </button>
            <div class="dropdown">
                <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown">
                    <i class="fa-regular fa-bell"></i>
                    <?php if ($notifCount > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?= $notifCount ?>
                    </span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-dropdown p-2" id="notifList">
                    <div class="text-muted small px-2 py-3 text-center">Loading...</div>
                </div>
            </div>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fa-regular fa-user"></i> <?= sanitize($user['full_name'] ?? 'Account') ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/<?= $_SESSION['role'] ?? '' ?>/profile.php"><i class="fa-regular fa-id-card me-2"></i>My Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
<div class="app-wrapper">

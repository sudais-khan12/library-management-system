<?php
// Expects $_SESSION['role'] to be set. Highlights the current page by matching the request URI.
$role = $_SESSION['role'] ?? '';
$current = $_SERVER['REQUEST_URI'];

function navActive($current, $needle)
{
    return strpos($current, $needle) !== false ? 'active' : '';
}
?>
<aside class="sidebar" id="sidebar">
    <ul class="nav flex-column">
        <?php if ($role === 'admin'): ?>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/dashboard.php') ?>" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/books/') ?>" href="<?= BASE_URL ?>/admin/books/list.php"><i class="fa-solid fa-book"></i> Books</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/categories/') ?>" href="<?= BASE_URL ?>/admin/categories/list.php"><i class="fa-solid fa-tags"></i> Categories</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/members/') ?>" href="<?= BASE_URL ?>/admin/members/list.php"><i class="fa-solid fa-users"></i> Members</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/librarians/') ?>" href="<?= BASE_URL ?>/admin/librarians/list.php"><i class="fa-solid fa-user-tie"></i> Librarians</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/issue-return/') ?>" href="<?= BASE_URL ?>/admin/issue-return/issue.php"><i class="fa-solid fa-right-left"></i> Issue / Return</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/reservations/') ?>" href="<?= BASE_URL ?>/admin/reservations/list.php"><i class="fa-solid fa-bookmark"></i> Reservations</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/fines/') ?>" href="<?= BASE_URL ?>/admin/fines/list.php"><i class="fa-solid fa-coins"></i> Fines</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/reports/') ?>" href="<?= BASE_URL ?>/admin/reports/index.php"><i class="fa-solid fa-chart-column"></i> Reports</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/settings/') ?>" href="<?= BASE_URL ?>/admin/settings/index.php"><i class="fa-solid fa-gear"></i> Settings</a></li>
        <?php elseif ($role === 'librarian'): ?>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/librarian/dashboard.php') ?>" href="<?= BASE_URL ?>/librarian/dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/books/') ?>" href="<?= BASE_URL ?>/admin/books/list.php"><i class="fa-solid fa-book"></i> Books</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/admin/members/') ?>" href="<?= BASE_URL ?>/admin/members/list.php"><i class="fa-solid fa-users"></i> Members</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/issue-return/') ?>" href="<?= BASE_URL ?>/admin/issue-return/issue.php"><i class="fa-solid fa-right-left"></i> Issue / Return</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/reservations/') ?>" href="<?= BASE_URL ?>/admin/reservations/list.php"><i class="fa-solid fa-bookmark"></i> Reservations</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/fines/') ?>" href="<?= BASE_URL ?>/admin/fines/list.php"><i class="fa-solid fa-coins"></i> Fines</a></li>
        <?php elseif ($role === 'member'): ?>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/member/dashboard.php') ?>" href="<?= BASE_URL ?>/member/dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/member/catalog.php') ?>" href="<?= BASE_URL ?>/member/catalog.php"><i class="fa-solid fa-magnifying-glass"></i> Browse Catalog</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/member/my-books.php') ?>" href="<?= BASE_URL ?>/member/my-books.php"><i class="fa-solid fa-book-bookmark"></i> My Books</a></li>
            <li class="nav-item"><a class="nav-link <?= navActive($current, '/member/fines.php') ?>" href="<?= BASE_URL ?>/member/fines.php"><i class="fa-solid fa-coins"></i> My Fines</a></li>
        <?php endif; ?>
    </ul>
</aside>
<main class="main-content">
    <?php $flash = getFlash(); ?>
    <?php if ($flash): ?>
    <div class="alert alert-<?= sanitize($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= sanitize($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

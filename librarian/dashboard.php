<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['librarian']);

$user = currentUser($pdo);
$pageTitle = 'Dashboard';

$totalBooks = $pdo->query('SELECT COUNT(*) AS total FROM books')->fetch()['total'];
$issuedToday = $pdo->query("SELECT COUNT(*) AS total FROM issues WHERE issue_date = CURDATE()")->fetch()['total'];
$overdueCount = $pdo->query("SELECT COUNT(*) AS total FROM issues WHERE status = 'issued' AND due_date < CURDATE()")->fetch()['total'];
$pendingReservations = $pdo->query("SELECT COUNT(*) AS total FROM reservations WHERE status IN ('pending','ready')")->fetch()['total'];

$dueSoon = $pdo->query("
    SELECT i.*, b.title, u.full_name FROM issues i
    JOIN books b ON b.id = i.book_id
    JOIN users u ON u.id = i.member_id
    WHERE i.status = 'issued'
    ORDER BY i.due_date ASC LIMIT 8
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Welcome, <?= sanitize(explode(' ', $user['full_name'])[0]) ?></h4>
    <span class="text-muted small"><?= date('l, d F Y') ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-books">
            <div class="stat-value"><?= $totalBooks ?></div>
            <div class="stat-label"><i class="fa-solid fa-book"></i> Total Books</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-issued">
            <div class="stat-value"><?= $issuedToday ?></div>
            <div class="stat-label"><i class="fa-solid fa-right-left"></i> Issued Today</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-overdue">
            <div class="stat-value"><?= $overdueCount ?></div>
            <div class="stat-label"><i class="fa-solid fa-triangle-exclamation"></i> Overdue Books</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-members">
            <div class="stat-value"><?= $pendingReservations ?></div>
            <div class="stat-label"><i class="fa-solid fa-bookmark"></i> Reservations</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/issue-return/issue.php" class="btn btn-primary"><i class="fa-solid fa-right-left"></i> Issue a Book</a>
            <a href="<?= BASE_URL ?>/admin/issue-return/return.php" class="btn btn-outline-primary"><i class="fa-solid fa-rotate-left"></i> Return a Book</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Upcoming / Overdue Loans</div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead><tr><th>Book</th><th>Member</th><th>Due</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($dueSoon as $row):
                $isLate = strtotime($row['due_date']) < strtotime(date('Y-m-d'));
            ?>
                <tr class="<?= $isLate ? 'table-danger' : '' ?>">
                    <td><?= sanitize($row['title']) ?></td>
                    <td><?= sanitize($row['full_name']) ?></td>
                    <td><?= formatDate($row['due_date']) ?></td>
                    <td><?= $isLate ? statusBadge('overdue') : statusBadge('issued') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$dueSoon): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">No active loans</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

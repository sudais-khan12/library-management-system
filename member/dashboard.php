<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$pageTitle = 'Dashboard';

$activeStmt = $pdo->prepare("
    SELECT i.*, b.title, b.author FROM issues i JOIN books b ON b.id = i.book_id
    WHERE i.member_id = ? AND i.status IN ('issued','overdue') ORDER BY i.due_date ASC
");
$activeStmt->execute([$user['id']]);
$activeIssues = $activeStmt->fetchAll();

$finesStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) AS total FROM fines WHERE member_id = ? AND status = 'pending'");
$finesStmt->execute([$user['id']]);
$pendingFines = $finesStmt->fetch()['total'];

$reservationsStmt = $pdo->prepare("
    SELECT r.*, b.title FROM reservations r JOIN books b ON b.id = r.book_id
    WHERE r.member_id = ? AND r.status IN ('pending','ready') ORDER BY r.reserved_date DESC
");
$reservationsStmt->execute([$user['id']]);
$reservations = $reservationsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Hi, <?= sanitize(explode(' ', $user['full_name'])[0]) ?></h4>
    <span class="text-muted small"><?= date('l, d F Y') ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-4">
        <div class="stat-card bg-books">
            <div class="stat-value"><?= count($activeIssues) ?></div>
            <div class="stat-label"><i class="fa-solid fa-book-bookmark"></i> Books Borrowed</div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4">
        <div class="stat-card bg-overdue">
            <div class="stat-value"><?= formatMoney($pendingFines) ?></div>
            <div class="stat-label"><i class="fa-solid fa-coins"></i> Pending Fines</div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4">
        <div class="stat-card bg-members">
            <div class="stat-value"><?= count($reservations) ?></div>
            <div class="stat-label"><i class="fa-solid fa-bookmark"></i> Active Reservations</div>
        </div>
    </div>
</div>

<div class="mb-4">
    <a href="catalog.php" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Browse the Catalog</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Currently Borrowed</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Book</th><th>Due Date</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($activeIssues as $i):
                        $isLate = strtotime($i['due_date']) < strtotime(date('Y-m-d'));
                        $dueSoon = !$isLate && isDueSoon($i['due_date']);
                    ?>
                        <tr class="<?= $isLate ? 'table-danger' : ($dueSoon ? 'table-warning' : '') ?>">
                            <td><?= sanitize($i['title']) ?><div class="text-muted small"><?= sanitize($i['author']) ?></div></td>
                            <td><?= formatDate($i['due_date']) ?></td>
                            <td>
                                <?= $isLate ? statusBadge('overdue') : statusBadge('issued') ?>
                                <?php if ($dueSoon): ?><span class="badge bg-warning text-dark">Due Soon</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$activeIssues): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">You have no books on loan right now.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">My Reservations</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Book</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($reservations as $r): ?>
                        <tr><td><?= sanitize($r['title']) ?></td><td><?= statusBadge($r['status']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$reservations): ?>
                        <tr><td colspan="2" class="text-center text-muted py-3">No active reservations.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

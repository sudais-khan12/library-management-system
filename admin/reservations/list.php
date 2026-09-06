<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Reservations';

$reservations = $pdo->query("
    SELECT r.*, b.title, b.available_copies, u.full_name, u.email
    FROM reservations r
    JOIN books b ON b.id = r.book_id
    JOIN users u ON u.id = r.member_id
    WHERE r.status IN ('pending','ready')
    ORDER BY r.reserved_date ASC
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Reservations Queue</h4>
</div>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead><tr><th>Book</th><th>Member</th><th>Reserved On</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= sanitize($r['title']) ?></td>
                    <td><?= sanitize($r['full_name']) ?><div class="text-muted small"><?= sanitize($r['email']) ?></div></td>
                    <td><?= formatDate($r['reserved_date']) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td class="text-nowrap">
                        <?php if ($r['status'] === 'ready' && $r['available_copies'] > 0): ?>
                        <a href="fulfill.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-success confirm-action" data-confirm="Issue this book to the member now?"><i class="fa-solid fa-right-left"></i> Issue Now</a>
                        <?php endif; ?>
                        <a href="cancel.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm="Cancel this reservation?"><i class="fa-solid fa-xmark"></i> Cancel</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reservations): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No active reservations.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

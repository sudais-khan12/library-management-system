<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Fines';
$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT f.*, u.full_name, u.email, b.title
    FROM fines f
    JOIN users u ON u.id = f.member_id
    LEFT JOIN issues i ON i.id = f.issue_id
    LEFT JOIN books b ON b.id = i.book_id
    WHERE 1=1
";
$params = [];
if ($statusFilter !== '') {
    $sql .= ' AND f.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY f.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$fines = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Fines</h4>
    <a href="add.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Manual Fine</a>
</div>

<div class="mb-3">
    <a href="list.php" class="btn btn-sm <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
    <a href="list.php?status=pending" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>">Pending</a>
    <a href="list.php?status=paid" class="btn btn-sm <?= $statusFilter === 'paid' ? 'btn-primary' : 'btn-outline-primary' ?>">Paid</a>
    <a href="list.php?status=waived" class="btn btn-sm <?= $statusFilter === 'waived' ? 'btn-primary' : 'btn-outline-primary' ?>">Waived</a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead><tr><th>Member</th><th>Book</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($fines as $f): ?>
                <tr>
                    <td><?= sanitize($f['full_name']) ?><div class="text-muted small"><?= sanitize($f['email']) ?></div></td>
                    <td><?= sanitize($f['title'] ?? '—') ?></td>
                    <td><?= ucfirst($f['type']) ?></td>
                    <td><?= formatMoney($f['amount']) ?></td>
                    <td><?= statusBadge($f['status']) ?></td>
                    <td><?= formatDate($f['created_at']) ?></td>
                    <td class="text-nowrap">
                        <?php if ($f['status'] === 'pending'): ?>
                        <a href="pay.php?id=<?= $f['id'] ?>&action=paid" class="btn btn-sm btn-success confirm-action" data-confirm="Mark this fine as paid?"><i class="fa-solid fa-check"></i> Paid</a>
                        <a href="pay.php?id=<?= $f['id'] ?>&action=waived" class="btn btn-sm btn-outline-secondary confirm-action" data-confirm="Waive this fine?">Waive</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fines): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No fines recorded.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

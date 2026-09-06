<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$pageTitle = 'My Fines';

$stmt = $pdo->prepare('SELECT f.*, b.title FROM fines f LEFT JOIN issues i ON i.id = f.issue_id LEFT JOIN books b ON b.id = i.book_id WHERE f.member_id = ? ORDER BY f.created_at DESC');
$stmt->execute([$user['id']]);
$fines = $stmt->fetchAll();

$totalPending = 0;
foreach ($fines as $f) {
    if ($f['status'] === 'pending') {
        $totalPending += $f['amount'];
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">My Fines</h4>
</div>

<?php if ($totalPending > 0): ?>
<div class="alert alert-warning">
    <i class="fa-solid fa-triangle-exclamation"></i> You have <strong><?= formatMoney($totalPending) ?></strong> in pending fines. Pay online below or settle at the library desk.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <table class="table align-middle mb-0">
            <thead><tr><th>Book</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($fines as $f): ?>
                <tr>
                    <td><?= sanitize($f['title'] ?? '—') ?></td>
                    <td><?= ucfirst($f['type']) ?></td>
                    <td><?= formatMoney($f['amount']) ?></td>
                    <td><?= statusBadge($f['status']) ?></td>
                    <td><?= formatDate($f['created_at']) ?></td>
                    <td>
                        <?php if ($f['status'] === 'pending'): ?>
                        <a href="pay-fine.php?fine_id=<?= $f['id'] ?>" class="btn btn-sm btn-primary"><i class="fa-solid fa-credit-card"></i> Pay Now</a>
                        <?php elseif ($f['status'] === 'paid' && $f['payment_reference']): ?>
                        <a href="receipt.php?fine_id=<?= $f['id'] ?>" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="fa-solid fa-receipt"></i> Receipt</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fines): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No fines on your account. Keep it up!</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

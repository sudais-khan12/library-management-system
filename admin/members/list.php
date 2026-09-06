<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Members';
$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT * FROM users WHERE role = 'member'";
$params = [];
if ($statusFilter !== '') {
    $sql .= ' AND status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Members</h4>
    <?php if ($_SESSION['role'] === 'admin'): ?>
    <a href="add.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Member</a>
    <?php endif; ?>
</div>

<div class="mb-3">
    <a href="list.php" class="btn btn-sm <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
    <a href="list.php?status=pending" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>">Pending Approval</a>
    <a href="list.php?status=active" class="btn btn-sm <?= $statusFilter === 'active' ? 'btn-primary' : 'btn-outline-primary' ?>">Active</a>
    <a href="list.php?status=suspended" class="btn btn-sm <?= $statusFilter === 'suspended' ? 'btn-primary' : 'btn-outline-primary' ?>">Suspended</a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($members as $m): ?>
                <tr>
                    <td><?= sanitize($m['full_name']) ?></td>
                    <td><?= sanitize($m['email']) ?></td>
                    <td><?= sanitize($m['phone'] ?? '—') ?></td>
                    <td><?= statusBadge($m['status']) ?></td>
                    <td><?= formatDate($m['created_at']) ?></td>
                    <td class="text-nowrap">
                        <a href="view.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <?php if ($m['status'] === 'pending'): ?>
                            <a href="approve.php?id=<?= $m['id'] ?>&action=approve" class="btn btn-sm btn-outline-success" title="Approve"><i class="fa-solid fa-check"></i></a>
                            <a href="approve.php?id=<?= $m['id'] ?>&action=reject" class="btn btn-sm btn-outline-danger confirm-action" data-confirm="Reject and delete this registration?" title="Reject"><i class="fa-solid fa-xmark"></i></a>
                            <?php else: ?>
                            <a href="edit.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="delete.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm="Delete this member?" title="Delete"><i class="fa-solid fa-trash"></i></a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$members): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No members found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

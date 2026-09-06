<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Librarians';

$librarians = $pdo->query("SELECT * FROM users WHERE role = 'librarian' ORDER BY created_at DESC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Librarians</h4>
    <a href="add.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Librarian</a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($librarians as $l): ?>
                <tr>
                    <td><?= sanitize($l['full_name']) ?></td>
                    <td><?= sanitize($l['email']) ?></td>
                    <td><?= sanitize($l['phone'] ?? '—') ?></td>
                    <td><?= statusBadge($l['status']) ?></td>
                    <td><?= formatDate($l['created_at']) ?></td>
                    <td>
                        <a href="edit.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                        <a href="delete.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm="Delete this librarian?"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$librarians): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No librarians added yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

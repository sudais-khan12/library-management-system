<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Categories';

$categories = $pdo->query('
    SELECT c.*, COUNT(b.id) AS book_count FROM categories c
    LEFT JOIN books b ON b.category_id = c.id
    GROUP BY c.id ORDER BY c.name
')->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Categories</h4>
    <a href="add.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Category</a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead><tr><th>Name</th><th>Description</th><th>Books</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= sanitize($cat['name']) ?></td>
                    <td><?= sanitize($cat['description'] ?? '—') ?></td>
                    <td><span class="badge bg-secondary"><?= $cat['book_count'] ?></span></td>
                    <td>
                        <a href="edit.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                        <a href="delete.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm="Delete this category?"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$categories): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No categories yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

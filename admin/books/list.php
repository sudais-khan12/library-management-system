<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Books';

$books = $pdo->query('
    SELECT b.*, c.name AS category_name
    FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    ORDER BY b.created_at DESC
')->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Books</h4>
    <?php if ($_SESSION['role'] === 'admin'): ?>
    <div>
        <a href="import.php" class="btn btn-outline-primary"><i class="fa-solid fa-file-csv"></i> Bulk Import</a>
        <a href="add.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Book</a>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
        <table class="table data-table align-middle">
            <thead>
                <tr>
                    <th>Cover</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th>Copies (Avail/Total)</th>
                    <th>Price</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><img src="<?= coverUrl($book['cover_image']) ?>" class="book-cover" alt=""></td>
                    <td><?= sanitize($book['title']) ?></td>
                    <td><?= sanitize($book['author']) ?></td>
                    <td><?= sanitize($book['category_name'] ?? '—') ?></td>
                    <td><?= sanitize($book['isbn'] ?? '—') ?></td>
                    <td>
                        <span class="badge <?= $book['available_copies'] > 0 ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $book['available_copies'] ?> / <?= $book['total_copies'] ?>
                        </span>
                    </td>
                    <td><?= formatMoney($book['price']) ?></td>
                    <td class="text-nowrap">
                        <a href="view.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="edit.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <a href="delete.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm="Delete this book?" title="Delete"><i class="fa-solid fa-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$books): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No books in the catalog yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Book Details';

$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    verifyCsrf();
    requireRole(['admin']);
    $pdo->prepare('DELETE FROM book_reviews WHERE id = ? AND book_id = ?')->execute([(int) $_POST['review_id'], $id]);
    logActivity($pdo, $user['id'], 'review_removed', "Removed a review from book #$id");
    setFlash('success', 'Review removed.');
    redirect('/admin/books/view.php?id=' . $id);
}

$stmt = $pdo->prepare('
    SELECT b.*, c.name AS category_name FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    WHERE b.id = ?
');
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirect('/admin/books/list.php');
}

$copies = $pdo->prepare('SELECT * FROM book_copies WHERE book_id = ? ORDER BY accession_no');
$copies->execute([$id]);
$copies = $copies->fetchAll();

$history = $pdo->prepare('
    SELECT i.*, u.full_name FROM issues i
    JOIN users u ON u.id = i.member_id
    WHERE i.book_id = ?
    ORDER BY i.issue_date DESC LIMIT 20
');
$history->execute([$id]);
$history = $history->fetchAll();

$ratingStmt = $pdo->prepare('SELECT COALESCE(AVG(rating),0) AS avg_rating, COUNT(*) AS total FROM book_reviews WHERE book_id = ?');
$ratingStmt->execute([$id]);
$ratingSummary = $ratingStmt->fetch();

$reviewsStmt = $pdo->prepare('
    SELECT r.*, u.full_name FROM book_reviews r JOIN users u ON u.id = r.member_id
    WHERE r.book_id = ? ORDER BY r.created_at DESC
');
$reviewsStmt->execute([$id]);
$reviews = $reviewsStmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Book Details</h4>
    <div>
        <a href="print-labels.php?id=<?= $id ?>" class="btn btn-outline-secondary btn-sm" target="_blank"><i class="fa-solid fa-barcode"></i> Print Copy Labels</a>
        <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Books</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-3 text-center">
        <img src="<?= coverUrl($book['cover_image']) ?>" class="book-cover-lg" alt="">
    </div>
    <div class="col-md-9">
        <div class="card">
            <div class="card-body">
                <h5><?= sanitize($book['title']) ?></h5>
                <p class="text-muted mb-2">by <?= sanitize($book['author']) ?></p>
                <div class="mb-2"><?= starRatingHtml($ratingSummary['avg_rating'], $ratingSummary['total']) ?></div>
                <div class="row small">
                    <div class="col-md-4 mb-2"><strong>ISBN:</strong> <?= sanitize($book['isbn'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Category:</strong> <?= sanitize($book['category_name'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Publisher:</strong> <?= sanitize($book['publisher'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Year:</strong> <?= sanitize($book['publication_year'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Edition:</strong> <?= sanitize($book['edition'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Shelf:</strong> <?= sanitize($book['shelf_location'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Price:</strong> <?= formatMoney($book['price']) ?></div>
                    <div class="col-md-4 mb-2"><strong>Copies:</strong> <?= $book['available_copies'] ?> available / <?= $book['total_copies'] ?> total</div>
                </div>
                <?php if ($book['description']): ?>
                <p class="mt-2"><?= nl2br(sanitize($book['description'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">Copies</div>
            <div class="card-body p-0">
                <table class="table mb-0 align-middle">
                    <thead><tr><th>Accession No.</th><th>Barcode</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($copies as $c): ?>
                        <tr>
                            <td><?= sanitize($c['accession_no']) ?></td>
                            <td><svg class="copy-barcode" data-code="<?= sanitize($c['accession_no']) ?>"></svg></td>
                            <td><?= statusBadge($c['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$copies): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No copies on record</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Borrow History</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Member</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= sanitize($h['full_name']) ?></td>
                            <td><?= formatDate($h['issue_date']) ?></td>
                            <td><?= formatDate($h['due_date']) ?></td>
                            <td><?= formatDate($h['return_date']) ?></td>
                            <td><?= statusBadge($h['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$history): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No borrow history yet</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Member Reviews (<?= $ratingSummary['total'] ?>)</div>
    <div class="card-body">
        <?php foreach ($reviews as $r): ?>
        <div class="d-flex justify-content-between align-items-start mb-3 pb-3 border-bottom">
            <div>
                <strong><?= sanitize($r['full_name']) ?></strong>
                <span class="text-muted small ms-2"><?= formatDate($r['created_at']) ?></span>
                <div><?= starRatingHtml($r['rating']) ?></div>
                <?php if ($r['review']): ?><p class="mb-0 mt-1 small"><?= nl2br(sanitize($r['review'])) ?></p><?php endif; ?>
            </div>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <form method="POST" onsubmit="return confirm('Remove this review?');">
                <?= csrfField() ?>
                <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                <button type="submit" name="delete_review" value="1" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
            </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if (!$reviews): ?>
            <p class="text-muted small mb-0">No reviews yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>'
    . '<script>document.querySelectorAll(".copy-barcode").forEach(function (el) {
        JsBarcode(el, el.dataset.code, {format: "CODE128", height: 32, fontSize: 12, margin: 0});
    });</script>';
require_once __DIR__ . '/../../includes/footer.php';
?>

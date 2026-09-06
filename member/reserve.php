<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$pageTitle = 'Book Details';
$bookId = (int) ($_GET['book_id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT b.*, c.name AS category_name FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    WHERE b.id = ?
');
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirect('/member/catalog.php');
}

$existingStmt = $pdo->prepare("SELECT * FROM reservations WHERE book_id = ? AND member_id = ? AND status IN ('pending','ready')");
$existingStmt->execute([$bookId, $user['id']]);
$existingReservation = $existingStmt->fetch();

$borrowedStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM issues WHERE book_id = ? AND member_id = ?');
$borrowedStmt->execute([$bookId, $user['id']]);
$hasBorrowed = $borrowedStmt->fetch()['total'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    verifyCsrf();

    if (!$hasBorrowed) {
        setFlash('danger', 'You can only review books you have borrowed.');
    } else {
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 0)));
        $review = sanitize($_POST['review'] ?? '');
        $pdo->prepare('
            INSERT INTO book_reviews (book_id, member_id, rating, review) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), review = VALUES(review), updated_at = NOW()
        ')->execute([$bookId, $user['id'], $rating, $review]);
        setFlash('success', 'Thanks — your review has been saved.');
    }

    redirect('/member/reserve.php?book_id=' . $bookId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserve'])) {
    verifyCsrf();

    if ($book['available_copies'] > 0) {
        setFlash('danger', 'This book is currently available — no reservation needed, just visit the library.');
    } elseif ($existingReservation) {
        setFlash('danger', 'You already have an active reservation for this book.');
    } else {
        $pdo->prepare("INSERT INTO reservations (book_id, member_id, reserved_date, status) VALUES (?, ?, NOW(), 'pending')")
            ->execute([$bookId, $user['id']]);
        logActivity($pdo, $user['id'], 'reservation_created', "Reserved \"{$book['title']}\"");
        setFlash('success', 'Reservation placed. You will be notified when a copy becomes available.');
    }

    redirect('/member/reserve.php?book_id=' . $bookId);
}

$ratingStmt = $pdo->prepare('SELECT COALESCE(AVG(rating),0) AS avg_rating, COUNT(*) AS total FROM book_reviews WHERE book_id = ?');
$ratingStmt->execute([$bookId]);
$ratingSummary = $ratingStmt->fetch();

$reviewsStmt = $pdo->prepare('
    SELECT r.*, u.full_name FROM book_reviews r JOIN users u ON u.id = r.member_id
    WHERE r.book_id = ? ORDER BY r.created_at DESC
');
$reviewsStmt->execute([$bookId]);
$reviews = $reviewsStmt->fetchAll();

$myReviewStmt = $pdo->prepare('SELECT * FROM book_reviews WHERE book_id = ? AND member_id = ?');
$myReviewStmt->execute([$bookId, $user['id']]);
$myReview = $myReviewStmt->fetch();

$relatedStmt = $pdo->prepare('
    SELECT * FROM books WHERE category_id = ? AND id != ? ORDER BY title ASC LIMIT 4
');
$relatedStmt->execute([$book['category_id'], $bookId]);
$related = $book['category_id'] ? $relatedStmt->fetchAll() : [];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Book Details</h4>
    <a href="catalog.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Catalog</a>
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
                <div class="mb-3"><?= starRatingHtml($ratingSummary['avg_rating'], $ratingSummary['total']) ?></div>
                <div class="row small mb-3">
                    <div class="col-md-4 mb-2"><strong>Category:</strong> <?= sanitize($book['category_name'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Publisher:</strong> <?= sanitize($book['publisher'] ?? '—') ?></div>
                    <div class="col-md-4 mb-2"><strong>Year:</strong> <?= sanitize($book['publication_year'] ?? '—') ?></div>
                </div>
                <?php if ($book['description']): ?>
                <p><?= nl2br(sanitize($book['description'])) ?></p>
                <?php endif; ?>

                <?php if ($book['available_copies'] > 0): ?>
                    <div class="alert alert-success mb-0">
                        <i class="fa-solid fa-circle-check"></i> This book is currently available (<?= $book['available_copies'] ?> cop<?= $book['available_copies'] === 1 ? 'y' : 'ies' ?> in the library). Visit the front desk to borrow it.
                    </div>
                <?php elseif ($existingReservation): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fa-solid fa-bookmark"></i> You already have a reservation for this book: <?= statusBadge($existingReservation['status']) ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fa-solid fa-triangle-exclamation"></i> All copies are currently checked out. Reserve this book and we'll notify you when it's returned.
                    </div>
                    <form method="POST">
                        <?= csrfField() ?>
                        <button type="submit" name="reserve" value="1" class="btn btn-primary"><i class="fa-solid fa-bookmark"></i> Reserve This Book</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($related): ?>
<h6 class="text-muted text-uppercase small mt-4 mb-2">More in <?= sanitize($book['category_name']) ?></h6>
<div class="row g-3 mb-2">
    <?php foreach ($related as $r): ?>
    <div class="col-sm-6 col-lg-3">
        <div class="card catalog-card">
            <div class="card-body text-center">
                <img src="<?= coverUrl($r['cover_image']) ?>" class="book-cover mb-2" style="height:100px;width:75px" alt="">
                <h6 class="mb-1" style="font-size:0.9rem"><?= sanitize($r['title']) ?></h6>
                <div class="text-muted small mb-2"><?= sanitize($r['author']) ?></div>
                <a href="reserve.php?book_id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary w-100">View</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3 mt-1">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Reviews (<?= $ratingSummary['total'] ?>)</div>
            <div class="card-body">
                <?php foreach ($reviews as $r): ?>
                <div class="mb-3 pb-3 border-bottom">
                    <div class="d-flex justify-content-between">
                        <strong><?= sanitize($r['full_name']) ?></strong>
                        <span class="text-muted small"><?= formatDate($r['created_at']) ?></span>
                    </div>
                    <?= starRatingHtml($r['rating']) ?>
                    <?php if ($r['review']): ?><p class="mb-0 mt-1 small"><?= nl2br(sanitize($r['review'])) ?></p><?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if (!$reviews): ?>
                    <p class="text-muted small mb-0">No reviews yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><?= $myReview ? 'Edit Your Review' : 'Write a Review' ?></div>
            <div class="card-body">
                <?php if (!$hasBorrowed): ?>
                    <p class="text-muted small mb-0">Borrow this book to leave a rating and review.</p>
                <?php else: ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label">Your Rating</label>
                            <select name="rating" class="form-select" required>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>" <?= ($myReview['rating'] ?? 5) == $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Your Review (optional)</label>
                            <textarea name="review" class="form-control" rows="3"><?= sanitize($myReview['review'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="submit_review" value="1" class="btn btn-primary"><i class="fa-solid fa-star"></i> <?= $myReview ? 'Update Review' : 'Submit Review' ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

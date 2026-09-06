<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$pageTitle = 'Browse Catalog';
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$q = trim($_GET['q'] ?? '');
$categoryId = $_GET['category_id'] ?? '';
$availability = $_GET['availability'] ?? '';
$yearFrom = $_GET['year_from'] ?? '';
$yearTo = $_GET['year_to'] ?? '';

$sql = '
    SELECT b.*, COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.id) AS review_count
    FROM books b LEFT JOIN book_reviews r ON r.book_id = b.id WHERE 1=1
';
$params = [];
if ($q !== '') {
    $sql .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.description LIKE ?)';
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
}
if ($categoryId !== '') {
    $sql .= ' AND b.category_id = ?';
    $params[] = $categoryId;
}
if ($availability === 'available') {
    $sql .= ' AND b.available_copies > 0';
} elseif ($availability === 'unavailable') {
    $sql .= ' AND b.available_copies = 0';
}
if ($yearFrom !== '') {
    $sql .= ' AND b.publication_year >= ?';
    $params[] = (int) $yearFrom;
}
if ($yearTo !== '') {
    $sql .= ' AND b.publication_year <= ?';
    $params[] = (int) $yearTo;
}
$sql .= ' GROUP BY b.id ORDER BY b.title ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$isFiltered = $q !== '' || $categoryId !== '' || $availability !== '' || $yearFrom !== '' || $yearTo !== '';

$popular = [];
if (!$isFiltered) {
    $popular = $pdo->query("
        SELECT b.*, COUNT(i.id) AS borrow_count
        FROM books b JOIN issues i ON i.book_id = b.id
        WHERE i.issue_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY b.id ORDER BY borrow_count DESC LIMIT 4
    ")->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Browse Catalog</h4>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" id="catalogSearch" class="form-control" placeholder="Title, author, ISBN or description..." value="<?= sanitize($q) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= (string) $categoryId === (string) $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Availability</label>
                <select name="availability" class="form-select">
                    <option value="">All</option>
                    <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available now</option>
                    <option value="unavailable" <?= $availability === 'unavailable' ? 'selected' : '' ?>>Checked out</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Year from</label>
                <input type="number" name="year_from" class="form-control" value="<?= sanitize($yearFrom) ?>" placeholder="e.g. 2015">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Year to</label>
                <input type="number" name="year_to" class="form-control" value="<?= sanitize($yearTo) ?>" placeholder="e.g. 2024">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply Filters</button>
                <a href="catalog.php" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($popular): ?>
<h6 class="text-muted text-uppercase small mb-2">Popular This Month</h6>
<div class="row g-3 mb-4">
    <?php foreach ($popular as $book): ?>
    <div class="col-sm-6 col-lg-3">
        <div class="card catalog-card border-warning-subtle">
            <div class="card-body text-center">
                <img src="<?= coverUrl($book['cover_image']) ?>" class="book-cover mb-2" style="height:120px;width:90px" alt="">
                <h6 class="mb-1"><?= sanitize($book['title']) ?></h6>
                <div class="text-muted small mb-2"><?= sanitize($book['author']) ?></div>
                <span class="badge bg-warning text-dark"><i class="fa-solid fa-fire"></i> <?= $book['borrow_count'] ?> borrows</span>
                <div class="mt-2">
                    <a href="reserve.php?book_id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-primary w-100">View / Reserve</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<h6 class="text-muted text-uppercase small mb-2">All Books</h6>
<?php endif; ?>

<div class="row g-3" id="catalogGrid">
    <?php foreach ($books as $book): ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
        <div class="card catalog-card">
            <div class="card-body text-center">
                <img src="<?= coverUrl($book['cover_image']) ?>" class="book-cover mb-2" style="height:120px;width:90px" alt="">
                <h6 class="mb-1"><?= sanitize($book['title']) ?></h6>
                <div class="text-muted small mb-2"><?= sanitize($book['author']) ?></div>
                <div class="mb-2"><?= starRatingHtml($book['avg_rating'], $book['review_count']) ?></div>
                <?php if ($book['available_copies'] > 0): ?>
                    <span class="badge bg-success">Available</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Checked out</span>
                <?php endif; ?>
                <div class="mt-2">
                    <a href="reserve.php?book_id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-primary w-100">View / Reserve</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$books): ?>
    <div class="col-12 text-center text-muted py-5">No books matched your filters.</div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

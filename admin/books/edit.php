<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Edit Book';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirect('/admin/books/list.php');
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title = sanitize($_POST['title'] ?? '');
    $author = sanitize($_POST['author'] ?? '');
    $isbn = sanitize($_POST['isbn'] ?? '');
    $categoryId = $_POST['category_id'] ?: null;
    $publisher = sanitize($_POST['publisher'] ?? '');
    $year = $_POST['publication_year'] ?: null;
    $edition = sanitize($_POST['edition'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $shelf = sanitize($_POST['shelf_location'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $additionalCopies = max(0, (int) ($_POST['additional_copies'] ?? 0));

    if ($title === '' || $author === '') {
        $errors[] = 'Title and author are required.';
    }

    if (!$errors) {
        $coverFilename = uploadCover($_FILES['cover_image'] ?? null) ?: $book['cover_image'];

        $stmt = $pdo->prepare('
            UPDATE books SET title=?, author=?, isbn=?, category_id=?, publisher=?, publication_year=?, edition=?, description=?, cover_image=?, shelf_location=?, price=?
            WHERE id = ?
        ');
        $stmt->execute([$title, $author, $isbn ?: null, $categoryId, $publisher, $year, $edition, $description, $coverFilename, $shelf, $price, $id]);

        if ($additionalCopies > 0) {
            $copyStmt = $pdo->prepare('INSERT INTO book_copies (book_id, accession_no, status) VALUES (?, ?, \'available\')');
            for ($i = 0; $i < $additionalCopies; $i++) {
                $copyStmt->execute([$id, generateAccessionNo($pdo)]);
            }
            $pdo->prepare('UPDATE books SET total_copies = total_copies + ?, available_copies = available_copies + ? WHERE id = ?')
                ->execute([$additionalCopies, $additionalCopies, $id]);
        }

        logActivity($pdo, $user['id'], 'book_updated', "Updated book: $title");
        setFlash('success', 'Book updated.');
        redirect('/admin/books/list.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Edit Book</h4>
    <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Books</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="row g-3">
                <div class="col-md-2 text-center">
                    <img src="<?= coverUrl($book['cover_image']) ?>" class="book-cover-lg mb-2" alt="">
                </div>
                <div class="col-md-10">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" required value="<?= sanitize($book['title']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Author *</label>
                            <input type="text" name="author" class="form-control" required value="<?= sanitize($book['author']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control" value="<?= sanitize($book['isbn']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">— Select —</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $book['category_id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publisher</label>
                            <input type="text" name="publisher" class="form-control" value="<?= sanitize($book['publisher']) ?>">
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Publication Year</label>
                    <input type="number" name="publication_year" class="form-control" value="<?= sanitize($book['publication_year']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Edition</label>
                    <input type="text" name="edition" class="form-control" value="<?= sanitize($book['edition']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Shelf Location</label>
                    <input type="text" name="shelf_location" class="form-control" value="<?= sanitize($book['shelf_location']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Price (AUD)</label>
                    <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= sanitize($book['price']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Replace Cover Image</label>
                    <input type="file" name="cover_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Add More Copies</label>
                    <input type="number" name="additional_copies" min="0" class="form-control" value="0">
                    <div class="form-text">Currently <?= $book['total_copies'] ?> total / <?= $book['available_copies'] ?> available. This only adds copies.</div>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= sanitize($book['description']) ?></textarea>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

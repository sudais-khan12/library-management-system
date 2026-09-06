<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Bulk Import Books';
$results = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if (empty($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Please choose a CSV file to upload.');
        redirect('/admin/books/import.php');
    }

    $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
    if (!$handle) {
        setFlash('danger', 'Could not read the uploaded file.');
        redirect('/admin/books/import.php');
    }

    $header = fgetcsv($handle);
    $expected = ['title', 'author', 'isbn', 'category', 'publisher', 'publication_year', 'edition', 'description', 'shelf_location', 'total_copies', 'price'];
    $header = array_map(fn ($h) => strtolower(trim($h)), $header ?: []);

    $categoryCache = [];
    $catStmt = $pdo->query('SELECT id, name FROM categories');
    foreach ($catStmt->fetchAll() as $c) {
        $categoryCache[strtolower($c['name'])] = $c['id'];
    }

    $imported = 0;
    $skipped = [];
    $rowNum = 1;

    while (($row = fgetcsv($handle)) !== false) {
        $rowNum++;
        if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
            continue; // skip blank lines
        }

        $data = [];
        foreach ($header as $i => $col) {
            if (in_array($col, $expected, true)) {
                $data[$col] = trim($row[$i] ?? '');
            }
        }

        $title = $data['title'] ?? '';
        $author = $data['author'] ?? '';
        $copies = max(1, (int) ($data['total_copies'] ?? 1));

        if ($title === '' || $author === '') {
            $skipped[] = "Row $rowNum: missing title or author.";
            continue;
        }

        $isbn = $data['isbn'] ?? '';
        if ($isbn !== '') {
            $check = $pdo->prepare('SELECT id FROM books WHERE isbn = ?');
            $check->execute([$isbn]);
            if ($check->fetch()) {
                $skipped[] = "Row $rowNum: ISBN $isbn already exists, skipped.";
                continue;
            }
        }

        $categoryName = trim($data['category'] ?? '');
        $categoryId = null;
        if ($categoryName !== '') {
            $key = strtolower($categoryName);
            if (!isset($categoryCache[$key])) {
                $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$categoryName]);
                $categoryCache[$key] = $pdo->lastInsertId();
            }
            $categoryId = $categoryCache[$key];
        }

        $stmt = $pdo->prepare('
            INSERT INTO books (title, author, isbn, category_id, publisher, publication_year, edition, description, shelf_location, total_copies, available_copies, price)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $title, $author, $isbn ?: null, $categoryId,
            $data['publisher'] ?? '', $data['publication_year'] ?: null, $data['edition'] ?? '',
            $data['description'] ?? '', $data['shelf_location'] ?? '', $copies, $copies,
            (float) ($data['price'] ?? 0),
        ]);
        $bookId = $pdo->lastInsertId();

        $copyStmt = $pdo->prepare('INSERT INTO book_copies (book_id, accession_no, status) VALUES (?, ?, \'available\')');
        for ($i = 0; $i < $copies; $i++) {
            $copyStmt->execute([$bookId, generateAccessionNo($pdo)]);
        }

        $imported++;
    }

    fclose($handle);
    logActivity($pdo, $user['id'], 'books_imported', "Bulk-imported $imported book(s) via CSV" . ($skipped ? ', ' . count($skipped) . ' skipped' : ''));

    $results = ['imported' => $imported, 'skipped' => $skipped];
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Bulk Import Books</h4>
    <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Books</a>
</div>

<?php if ($results): ?>
<div class="alert <?= $results['imported'] > 0 ? 'alert-success' : 'alert-warning' ?>">
    Imported <strong><?= $results['imported'] ?></strong> book(s).
    <?php if ($results['skipped']): ?><br>Skipped <?= count($results['skipped']) ?> row(s):<?php endif; ?>
</div>
<?php if ($results['skipped']): ?>
<div class="alert alert-secondary">
    <ul class="mb-0 small">
        <?php foreach ($results['skipped'] as $s): ?><li><?= sanitize($s) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Upload CSV</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">CSV File</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Import Books</button>
                    <a href="<?= BASE_URL ?>/database/sample_books_import.csv" class="btn btn-outline-secondary" download>
                        <i class="fa-solid fa-file-arrow-down"></i> Download Sample CSV
                    </a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Expected Columns</div>
            <div class="card-body">
                <p class="small text-muted">First row must be a header row with these column names (case-insensitive, any order). Only <code>title</code> and <code>author</code> are required.</p>
                <ul class="small mb-0">
                    <li><code>title</code>, <code>author</code></li>
                    <li><code>isbn</code>, <code>category</code> (created automatically if new)</li>
                    <li><code>publisher</code>, <code>publication_year</code>, <code>edition</code></li>
                    <li><code>description</code>, <code>shelf_location</code></li>
                    <li><code>total_copies</code> (default 1), <code>price</code></li>
                </ul>
                <p class="small text-muted mt-2 mb-0">A copy record with a unique accession number is generated automatically for each imported book.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

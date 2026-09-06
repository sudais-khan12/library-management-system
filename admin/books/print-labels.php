<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirect('/admin/books/list.php');
}

$copies = $pdo->prepare('SELECT * FROM book_copies WHERE book_id = ? ORDER BY accession_no');
$copies->execute([$id]);
$copies = $copies->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Copy Labels — <?= sanitize($book['title']) ?></title>
<style>
    body { font-family: Arial, sans-serif; padding: 20px; color: #222; }
    h1 { font-size: 16px; margin: 0 0 4px; }
    .sub { color: #666; font-size: 12px; margin-bottom: 16px; }
    .print-btn { margin-bottom: 16px; }
    .labels { display: flex; flex-wrap: wrap; gap: 10px; }
    .label { border: 1px solid #ccc; border-radius: 6px; padding: 10px 14px; width: 220px; text-align: center; }
    .label .title { font-size: 12px; font-weight: bold; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .label .accession { font-size: 11px; color: #555; margin-top: 4px; }
    @media print { .print-btn { display: none; } .label { break-inside: avoid; } }
</style>
</head>
<body>
<button class="print-btn" onclick="window.print()">Print Labels</button>
<h1><?= sanitize($book['title']) ?></h1>
<div class="sub">by <?= sanitize($book['author']) ?> — <?= count($copies) ?> cop<?= count($copies) === 1 ? 'y' : 'ies' ?></div>

<div class="labels">
    <?php foreach ($copies as $c): ?>
    <div class="label">
        <div class="title"><?= sanitize($book['title']) ?></div>
        <svg class="barcode" data-code="<?= sanitize($c['accession_no']) ?>"></svg>
        <div class="accession"><?= sanitize($c['accession_no']) ?></div>
    </div>
    <?php endforeach; ?>
    <?php if (!$copies): ?>
    <p class="text-muted">No copies on record for this title.</p>
    <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<script>
document.querySelectorAll('.barcode').forEach(function (el) {
    JsBarcode(el, el.dataset.code, { format: 'CODE128', height: 36, fontSize: 12, margin: 4 });
});
</script>
</body>
</html>

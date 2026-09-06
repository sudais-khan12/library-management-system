<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$id = (int) ($_GET['id'] ?? 0);

$check = $pdo->prepare('SELECT COUNT(*) AS total FROM books WHERE category_id = ?');
$check->execute([$id]);

if ($check->fetch()['total'] > 0) {
    setFlash('danger', 'This category has books assigned to it and cannot be deleted.');
} else {
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    setFlash('success', 'Category deleted.');
}

redirect('/admin/categories/list.php');

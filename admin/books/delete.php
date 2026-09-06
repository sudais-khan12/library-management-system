<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirect('/admin/books/list.php');
}

$activeIssues = $pdo->prepare("SELECT COUNT(*) AS total FROM issues WHERE book_id = ? AND status = 'issued'");
$activeIssues->execute([$id]);

if ($activeIssues->fetch()['total'] > 0) {
    setFlash('danger', 'This book has copies currently on loan and cannot be deleted.');
    redirect('/admin/books/list.php');
}

$pdo->prepare('DELETE FROM books WHERE id = ?')->execute([$id]);
logActivity($pdo, $user['id'], 'book_deleted', "Deleted book: {$book['title']}");
setFlash('success', 'Book removed from the catalog.');
redirect('/admin/books/list.php');

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$id = (int) ($_GET['id'] ?? 0);

if ($id === (int) $_SESSION['user_id']) {
    setFlash('danger', 'You cannot delete your own account.');
    redirect('/admin/librarians/list.php');
}

$pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'librarian'")->execute([$id]);
setFlash('success', 'Librarian removed.');
redirect('/admin/librarians/list.php');

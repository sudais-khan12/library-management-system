<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$id = (int) ($_GET['id'] ?? 0);

$activeIssues = $pdo->prepare("SELECT COUNT(*) AS total FROM issues WHERE member_id = ? AND status = 'issued'");
$activeIssues->execute([$id]);

if ($activeIssues->fetch()['total'] > 0) {
    setFlash('danger', 'This member has books currently on loan and cannot be deleted.');
} else {
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'member'")->execute([$id]);
    setFlash('success', 'Member deleted.');
}

redirect('/admin/members/list.php');

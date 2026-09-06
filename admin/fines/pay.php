<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$id = (int) ($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM fines WHERE id = ? AND status = 'pending'");
$stmt->execute([$id]);
$fine = $stmt->fetch();

if (!$fine) {
    setFlash('danger', 'Fine not found or already resolved.');
    redirect('/admin/fines/list.php');
}

if ($action === 'paid') {
    $pdo->prepare("UPDATE fines SET status = 'paid', paid_date = CURDATE() WHERE id = ?")->execute([$id]);
    pushNotification($pdo, $fine['member_id'], 'Your fine of ' . formatMoney($fine['amount']) . ' has been marked as paid.');
    logActivity($pdo, $user['id'], 'fine_paid', "Fine #$id marked paid");
    setFlash('success', 'Fine marked as paid.');
} elseif ($action === 'waived') {
    $pdo->prepare("UPDATE fines SET status = 'waived' WHERE id = ?")->execute([$id]);
    pushNotification($pdo, $fine['member_id'], 'Your fine of ' . formatMoney($fine['amount']) . ' has been waived.');
    logActivity($pdo, $user['id'], 'fine_waived', "Fine #$id waived");
    setFlash('success', 'Fine waived.');
}

redirect('/admin/fines/list.php');

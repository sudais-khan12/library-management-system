<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$id = (int) ($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'member' AND status = 'pending'");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    setFlash('danger', 'No pending registration found.');
    redirect('/admin/members/list.php');
}

if ($action === 'approve') {
    $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$id]);
    pushNotification($pdo, $id, 'Your membership has been approved. You can now log in and borrow books.');
    logActivity($pdo, $user['id'], 'member_approved', "Approved member: {$member['full_name']}");
    setFlash('success', 'Member approved.');
} elseif ($action === 'reject') {
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    logActivity($pdo, $user['id'], 'member_rejected', "Rejected registration: {$member['full_name']}");
    setFlash('success', 'Registration rejected and removed.');
}

redirect('/admin/members/list.php?status=pending');

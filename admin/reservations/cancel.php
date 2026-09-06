<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ? AND status IN ('pending','ready')");
$stmt->execute([$id]);
$reservation = $stmt->fetch();

if ($reservation) {
    $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([$id]);
    pushNotification($pdo, $reservation['member_id'], 'Your reservation was cancelled by library staff.');
    logActivity($pdo, $user['id'], 'reservation_cancelled', "Cancelled reservation #$id");
    setFlash('success', 'Reservation cancelled.');
} else {
    setFlash('danger', 'Reservation not found.');
}

redirect('/admin/reservations/list.php');

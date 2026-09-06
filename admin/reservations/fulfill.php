<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT r.*, b.title FROM reservations r JOIN books b ON b.id = r.book_id
    WHERE r.id = ? AND r.status = 'ready'
");
$stmt->execute([$id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    setFlash('danger', 'Reservation not found or not ready.');
    redirect('/admin/reservations/list.php');
}

$copyStmt = $pdo->prepare("SELECT id FROM book_copies WHERE book_id = ? AND status = 'available' LIMIT 1");
$copyStmt->execute([$reservation['book_id']]);
$copy = $copyStmt->fetch();

if (!$copy) {
    setFlash('danger', 'No available copy to issue right now.');
    redirect('/admin/reservations/list.php');
}

$loanDays = (int) getSetting($pdo, 'loan_period_days');
$issueDate = date('Y-m-d');
$dueDate = date('Y-m-d', strtotime("+$loanDays days"));

$pdo->prepare("INSERT INTO issues (copy_id, book_id, member_id, issued_by, issue_date, due_date, status) VALUES (?, ?, ?, ?, ?, ?, 'issued')")
    ->execute([$copy['id'], $reservation['book_id'], $reservation['member_id'], $user['id'], $issueDate, $dueDate]);
$pdo->prepare("UPDATE book_copies SET status = 'issued' WHERE id = ?")->execute([$copy['id']]);
$pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ?')->execute([$reservation['book_id']]);
$pdo->prepare("UPDATE reservations SET status = 'fulfilled' WHERE id = ?")->execute([$id]);

pushNotification($pdo, $reservation['member_id'], "\"{$reservation['title']}\" has been issued to you from your reservation. Due back on " . formatDate($dueDate) . '.');
logActivity($pdo, $user['id'], 'reservation_fulfilled', "Fulfilled reservation for \"{$reservation['title']}\"");

setFlash('success', 'Book issued from reservation.');
redirect('/admin/reservations/list.php');

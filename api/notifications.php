<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 15');
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();

foreach ($rows as &$row) {
    $row['created_at'] = formatDate($row['created_at']);
}

// Mark as read once fetched
$pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$_SESSION['user_id']]);

echo json_encode($rows);

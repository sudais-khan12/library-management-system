<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'librarian']);

header('Content-Type: application/json');

// Monthly issues for the last 6 months
$months = [];
$monthlyCounts = [];
for ($i = 5; $i >= 0; $i--) {
    $label = date('M Y', strtotime("-$i months"));
    $monthStart = date('Y-m-01', strtotime("-$i months"));
    $monthEnd = date('Y-m-t', strtotime("-$i months"));
    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM issues WHERE issue_date BETWEEN ? AND ?');
    $stmt->execute([$monthStart, $monthEnd]);
    $months[] = $label;
    $monthlyCounts[] = (int) $stmt->fetch()['total'];
}

// Books by category
$categoryRows = $pdo->query('
    SELECT c.name, COUNT(b.id) AS total
    FROM categories c
    LEFT JOIN books b ON b.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY total DESC
')->fetchAll();

// Top 5 borrowed books
$topBooks = $pdo->query('
    SELECT b.title, COUNT(i.id) AS total
    FROM issues i
    JOIN books b ON b.id = i.book_id
    GROUP BY b.id, b.title
    ORDER BY total DESC
    LIMIT 5
')->fetchAll();

echo json_encode([
    'monthly' => ['labels' => $months, 'data' => $monthlyCounts],
    'categories' => [
        'labels' => array_column($categoryRows, 'name'),
        'data' => array_map('intval', array_column($categoryRows, 'total')),
    ],
    'topBooks' => [
        'labels' => array_column($topBooks, 'title'),
        'data' => array_map('intval', array_column($topBooks, 'total')),
    ],
]);

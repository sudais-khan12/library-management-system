<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$type = $_GET['type'] ?? 'issued';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$rows = fetchReportRows($pdo, $type, $from, $to);
$columns = reportColumns($type);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '-report-' . date('Ymd') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, array_values($columns));

foreach ($rows as $row) {
    $line = [];
    foreach (array_keys($columns) as $key) {
        $line[] = $row[$key] ?? '';
    }
    fputcsv($out, $line);
}

fclose($out);

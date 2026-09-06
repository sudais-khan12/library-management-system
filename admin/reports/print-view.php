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
$titles = ['issued' => 'Issued Books Report', 'overdue' => 'Overdue Books Report', 'fines' => 'Fines Report', 'members' => 'Members Report'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $titles[$type] ?? 'Report' ?></title>
<style>
    body { font-family: Arial, sans-serif; padding: 30px; color: #222; }
    h1 { font-size: 20px; margin-bottom: 0; }
    .meta { color: #666; font-size: 13px; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 6px 10px; font-size: 13px; text-align: left; }
    th { background: #f0f0f0; }
    .print-btn { margin-bottom: 20px; }
    @media print { .print-btn { display: none; } }
</style>
</head>
<body>
<button class="print-btn" onclick="window.print()">Print this report</button>
<h1><?= $titles[$type] ?? 'Report' ?> — <?= sanitize(SITE_NAME) ?></h1>
<div class="meta">Generated on <?= date('d M Y, H:i') ?><?php if (in_array($type, ['issued', 'fines'], true)): ?> · Period: <?= formatDate($from) ?> to <?= formatDate($to) ?><?php endif; ?></div>
<table>
    <thead><tr><?php foreach ($columns as $label): ?><th><?= $label ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr>
        <?php foreach (array_keys($columns) as $key):
            $val = $row[$key] ?? '—';
            if (in_array($key, ['issue_date', 'due_date', 'return_date', 'created_at'], true)) {
                $val = formatDate($val);
            } elseif ($key === 'amount') {
                $val = formatMoney($val);
            } elseif ($key === 'days_overdue') {
                $val = (int) $val . ' days';
            }
        ?>
            <td><?= sanitize($val) ?></td>
        <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
        <tr><td colspan="<?= count($columns) ?>">No data for the selected filters.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</body>
</html>

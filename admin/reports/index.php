<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Reports';

$type = $_GET['type'] ?? 'issued';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$rows = fetchReportRows($pdo, $type, $from, $to);
$columns = reportColumns($type);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Reports</h4>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Report Type</label>
                <select name="type" class="form-select">
                    <option value="issued" <?= $type === 'issued' ? 'selected' : '' ?>>Issued Books</option>
                    <option value="overdue" <?= $type === 'overdue' ? 'selected' : '' ?>>Overdue Books</option>
                    <option value="fines" <?= $type === 'fines' ? 'selected' : '' ?>>Fines</option>
                    <option value="members" <?= $type === 'members' ? 'selected' : '' ?>>Members</option>
                </select>
            </div>
            <?php if (in_array($type, ['issued', 'fines'], true)): ?>
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" class="form-control" value="<?= sanitize($from) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" class="form-control" value="<?= sanitize($to) ?>">
            </div>
            <?php endif; ?>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i> Apply</button>
            </div>
        </form>
        <div class="mt-3">
            <a class="btn btn-outline-success btn-sm" href="export-csv.php?<?= http_build_query(['type' => $type, 'from' => $from, 'to' => $to]) ?>"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
            <a class="btn btn-outline-secondary btn-sm" href="print-view.php?<?= http_build_query(['type' => $type, 'from' => $from, 'to' => $to]) ?>" target="_blank"><i class="fa-solid fa-print"></i> Print / PDF View</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead>
                <tr><?php foreach ($columns as $label): ?><th><?= $label ?></th><?php endforeach; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                <?php foreach (array_keys($columns) as $key): ?>
                    <td>
                    <?php
                        $val = $row[$key] ?? '—';
                        if (in_array($key, ['issue_date', 'due_date', 'return_date', 'created_at'], true)) {
                            echo formatDate($val);
                        } elseif ($key === 'amount') {
                            echo formatMoney($val);
                        } elseif ($key === 'status') {
                            echo statusBadge($val);
                        } elseif ($key === 'days_overdue') {
                            echo '<span class="badge bg-danger">' . (int) $val . ' days</span>';
                        } else {
                            echo sanitize($val);
                        }
                    ?>
                    </td>
                <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= count($columns) ?>" class="text-center text-muted py-4">No data for the selected filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

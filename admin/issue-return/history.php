<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Transaction History';

$history = $pdo->query("
    SELECT i.*, b.title, u.full_name, s.full_name AS issued_by_name
    FROM issues i
    JOIN books b ON b.id = i.book_id
    JOIN users u ON u.id = i.member_id
    JOIN users s ON s.id = i.issued_by
    ORDER BY i.created_at DESC
    LIMIT 200
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Issue / Return</h4>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="issue.php">Issue Book</a></li>
    <li class="nav-item"><a class="nav-link" href="return.php">Return Book</a></li>
    <li class="nav-item"><a class="nav-link active" href="history.php">Transaction History</a></li>
</ul>

<div class="card">
    <div class="card-body">
        <table class="table data-table align-middle">
            <thead><tr><th>Book</th><th>Member</th><th>Issued By</th><th>Issue Date</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h):
                $status = $h['status'];
                if ($status === 'issued' && strtotime($h['due_date']) < strtotime(date('Y-m-d'))) {
                    $status = 'overdue';
                }
            ?>
                <tr>
                    <td><?= sanitize($h['title']) ?></td>
                    <td><?= sanitize($h['full_name']) ?></td>
                    <td><?= sanitize($h['issued_by_name']) ?></td>
                    <td><?= formatDate($h['issue_date']) ?></td>
                    <td><?= formatDate($h['due_date']) ?></td>
                    <td><?= formatDate($h['return_date']) ?></td>
                    <td><?= statusBadge($status) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$history): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No transactions recorded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

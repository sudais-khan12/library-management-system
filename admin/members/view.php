<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Member Details';
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'member'");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    setFlash('danger', 'Member not found.');
    redirect('/admin/members/list.php');
}

$issues = $pdo->prepare('
    SELECT i.*, b.title FROM issues i JOIN books b ON b.id = i.book_id
    WHERE i.member_id = ? ORDER BY i.issue_date DESC
');
$issues->execute([$id]);
$issues = $issues->fetchAll();

$fines = $pdo->prepare('SELECT * FROM fines WHERE member_id = ? ORDER BY created_at DESC');
$fines->execute([$id]);
$fines = $fines->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Member Details</h4>
    <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h5><?= sanitize($member['full_name']) ?> <?= statusBadge($member['status']) ?></h5>
        <div class="row small text-muted mt-2">
            <div class="col-md-4">Email: <?= sanitize($member['email']) ?></div>
            <div class="col-md-4">Phone: <?= sanitize($member['phone'] ?? '—') ?></div>
            <div class="col-md-4">Joined: <?= formatDate($member['created_at']) ?></div>
            <div class="col-md-12 mt-1">Address: <?= sanitize($member['address'] ?? '—') ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Borrowing History</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Book</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($issues as $i): ?>
                        <tr>
                            <td><?= sanitize($i['title']) ?></td>
                            <td><?= formatDate($i['issue_date']) ?></td>
                            <td><?= formatDate($i['due_date']) ?></td>
                            <td><?= formatDate($i['return_date']) ?></td>
                            <td><?= statusBadge($i['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$issues): ?><tr><td colspan="5" class="text-center text-muted py-3">No history yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Fines</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Type</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($fines as $f): ?>
                        <tr><td><?= ucfirst($f['type']) ?></td><td><?= formatMoney($f['amount']) ?></td><td><?= statusBadge($f['status']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$fines): ?><tr><td colspan="3" class="text-center text-muted py-3">No fines on record</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

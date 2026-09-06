<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$pageTitle = 'My Books';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['renew'])) {
    verifyCsrf();
    $result = renewIssue($pdo, (int) $_POST['issue_id'], $user['id']);
    setFlash($result['success'] ? 'success' : 'danger', $result['message']);
    if ($result['success']) {
        logActivity($pdo, $user['id'], 'book_renewed', $result['message']);
    }
    redirect('/member/my-books.php');
}

$maxRenewals = (int) getSetting($pdo, 'max_renewals');

$stmt = $pdo->prepare("
    SELECT i.*, b.title, b.author FROM issues i JOIN books b ON b.id = i.book_id
    WHERE i.member_id = ? ORDER BY i.issue_date DESC
");
$stmt->execute([$user['id']]);
$issues = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">My Books</h4>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table data-table align-middle mb-0">
            <thead><tr><th>Book</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($issues as $i):
                $status = $i['status'];
                $isOverdue = $status === 'issued' && strtotime($i['due_date']) < strtotime(date('Y-m-d'));
                $isDueSoon = $status === 'issued' && !$isOverdue && isDueSoon($i['due_date']);
                if ($isOverdue) {
                    $status = 'overdue';
                }
            ?>
                <tr>
                    <td><?= sanitize($i['title']) ?><div class="text-muted small"><?= sanitize($i['author']) ?></div></td>
                    <td><?= formatDate($i['issue_date']) ?></td>
                    <td><?= formatDate($i['due_date']) ?></td>
                    <td><?= formatDate($i['return_date']) ?></td>
                    <td>
                        <?= statusBadge($status) ?>
                        <?php if ($isDueSoon): ?><span class="badge bg-warning text-dark">Due Soon</span><?php endif; ?>
                        <?php if ($i['renewal_count'] > 0): ?><div class="text-muted small mt-1">Renewed <?= $i['renewal_count'] ?>x</div><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($i['status'] === 'issued' && !$isOverdue && $i['renewal_count'] < $maxRenewals): ?>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="issue_id" value="<?= $i['id'] ?>">
                            <button type="submit" name="renew" value="1" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-rotate-right"></i> Renew</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$issues): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">You haven't borrowed any books yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

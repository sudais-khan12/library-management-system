<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Return Book';
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['renew'])) {
    verifyCsrf();
    $result = renewIssue($pdo, (int) ($_POST['issue_id'] ?? 0));
    if ($result['success']) {
        logActivity($pdo, $user['id'], 'book_renewed', $result['message'] . ' (staff-assisted)');
    }
    setFlash($result['success'] ? 'success' : 'danger', $result['message']);
    redirect('/admin/issue-return/return.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['scan_return'])) {
    verifyCsrf();
    $accessionNo = trim($_POST['accession_no'] ?? '');
    $copyStmt = $pdo->prepare('SELECT id FROM book_copies WHERE accession_no = ?');
    $copyStmt->execute([$accessionNo]);
    $copy = $copyStmt->fetch();

    if (!$copy) {
        setFlash('danger', "No copy found with accession number \"$accessionNo\".");
        redirect('/admin/issue-return/return.php');
    }

    $issueStmt = $pdo->prepare("SELECT id FROM issues WHERE copy_id = ? AND status IN ('issued','overdue')");
    $issueStmt->execute([$copy['id']]);
    $issue = $issueStmt->fetch();

    if (!$issue) {
        setFlash('danger', "Accession \"$accessionNo\" is not currently checked out.");
        redirect('/admin/issue-return/return.php');
    }

    $result = processReturn($pdo, $issue['id'], $user['id']);
    setFlash($result['success'] ? 'success' : 'danger', $result['message']);
    redirect('/admin/issue-return/return.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $result = processReturn($pdo, (int) ($_POST['issue_id'] ?? 0), $user['id']);
    setFlash($result['success'] ? 'success' : 'danger', $result['message']);
    redirect('/admin/issue-return/return.php');
}

$sql = "
    SELECT i.*, b.title, b.author, u.full_name, u.email
    FROM issues i
    JOIN books b ON b.id = i.book_id
    JOIN users u ON u.id = i.member_id
    WHERE i.status IN ('issued','overdue')
";
$params = [];
if ($search !== '') {
    $sql .= ' AND (b.title LIKE ? OR u.full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY i.due_date ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$activeIssues = $stmt->fetchAll();
$maxRenewals = (int) getSetting($pdo, 'max_renewals');

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Issue / Return</h4>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="issue.php">Issue Book</a></li>
    <li class="nav-item"><a class="nav-link active" href="return.php">Return Book</a></li>
    <li class="nav-item"><a class="nav-link" href="history.php">Transaction History</a></li>
</ul>

<div class="card mb-3 border-primary-subtle">
    <div class="card-body">
        <form method="POST" class="row g-2 align-items-end">
            <?= csrfField() ?>
            <div class="col-md-8">
                <label class="form-label small mb-1"><i class="fa-solid fa-barcode"></i> Scan or Type Accession Number to Return</label>
                <input type="text" name="accession_no" class="form-control" placeholder="e.g. LIB-000012" autofocus>
            </div>
            <div class="col-md-3">
                <button type="submit" name="scan_return" value="1" class="btn btn-success w-100"><i class="fa-solid fa-check"></i> Return</button>
            </div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-8">
                <input type="text" name="q" class="form-control" placeholder="Search by book title or member name" value="<?= sanitize($search) ?>">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table align-middle">
            <thead><tr><th>Book</th><th>Member</th><th>Issued</th><th>Due</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($activeIssues as $i):
                $isLate = strtotime($i['due_date']) < strtotime(date('Y-m-d'));
                $dueSoon = !$isLate && isDueSoon($i['due_date']);
                $canRenew = !$isLate && $i['renewal_count'] < $maxRenewals;
            ?>
                <tr class="<?= $isLate ? 'table-danger' : ($dueSoon ? 'table-warning' : '') ?>">
                    <td><?= sanitize($i['title']) ?><div class="text-muted small"><?= sanitize($i['author']) ?></div></td>
                    <td><?= sanitize($i['full_name']) ?><div class="text-muted small"><?= sanitize($i['email']) ?></div></td>
                    <td><?= formatDate($i['issue_date']) ?></td>
                    <td><?= formatDate($i['due_date']) ?></td>
                    <td>
                        <?= $isLate ? '<span class="badge bg-danger">Overdue</span>' : '<span class="badge bg-primary">On Loan</span>' ?>
                        <?php if ($dueSoon): ?><span class="badge bg-warning text-dark">Due Soon</span><?php endif; ?>
                        <?php if ($i['renewal_count'] > 0): ?><div class="text-muted small mt-1">Renewed <?= $i['renewal_count'] ?>x</div><?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="issue_id" value="<?= $i['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Mark Returned</button>
                        </form>
                        <?php if ($canRenew): ?>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="issue_id" value="<?= $i['id'] ?>">
                            <button type="submit" name="renew" value="1" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-rotate-right"></i> Renew</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$activeIssues): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No books currently on loan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

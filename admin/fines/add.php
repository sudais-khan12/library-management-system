<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Add Manual Fine';
$errors = [];

$members = $pdo->query("SELECT id, full_name, email FROM users WHERE role='member' ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $memberId = (int) ($_POST['member_id'] ?? 0);
    $type = $_POST['type'] ?? 'lost';
    $amount = (float) ($_POST['amount'] ?? 0);
    $remarks = sanitize($_POST['remarks'] ?? '');

    if ($memberId <= 0 || $amount <= 0 || !in_array($type, ['overdue', 'lost', 'damage'], true)) {
        $errors[] = 'Please select a member and enter a valid amount.';
    }

    if (!$errors) {
        $pdo->prepare("INSERT INTO fines (member_id, type, amount, status, remarks) VALUES (?, ?, ?, 'pending', ?)")
            ->execute([$memberId, $type, $amount, $remarks]);
        pushNotification($pdo, $memberId, 'A new fine of ' . formatMoney($amount) . " ($type) has been added to your account.");
        logActivity($pdo, $user['id'], 'fine_added', "Manual $type fine of $amount added");
        setFlash('success', 'Fine added.');
        redirect('/admin/fines/list.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Add Manual Fine</h4>
    <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" class="row g-3">
            <?= csrfField() ?>
            <div class="col-md-6">
                <label class="form-label">Member *</label>
                <select name="member_id" class="form-select" required>
                    <option value="">— Select —</option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= sanitize($m['full_name']) ?> (<?= sanitize($m['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Type *</label>
                <select name="type" class="form-select">
                    <option value="lost">Lost Book</option>
                    <option value="damage">Damaged Book</option>
                    <option value="overdue">Overdue (manual)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Amount (AUD) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Remarks</label>
                <input type="text" name="remarks" class="form-control">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Add Fine</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

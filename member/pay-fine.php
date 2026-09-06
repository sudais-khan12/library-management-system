<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$pageTitle = 'Pay Fine';
$fineId = (int) ($_GET['fine_id'] ?? $_POST['fine_id'] ?? 0);
$errors = [];

$stmt = $pdo->prepare("SELECT f.*, b.title FROM fines f LEFT JOIN issues i ON i.id = f.issue_id LEFT JOIN books b ON b.id = i.book_id WHERE f.id = ? AND f.member_id = ?");
$stmt->execute([$fineId, $user['id']]);
$fine = $stmt->fetch();

if (!$fine) {
    setFlash('danger', 'Fine not found.');
    redirect('/member/fines.php');
}

if ($fine['status'] !== 'pending') {
    setFlash('danger', 'This fine has already been resolved.');
    redirect('/member/fines.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $cardName = sanitize($_POST['card_name'] ?? '');
    $cardNumber = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');

    if ($cardName === '') {
        $errors[] = 'Enter the name on the card.';
    }
    if (!preg_match('/^\d{13,19}$/', $cardNumber)) {
        $errors[] = 'Card number should be 13-19 digits.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
        $errors[] = 'Expiry must be in MM/YY format.';
    }
    if (!preg_match('/^\d{3,4}$/', $cvv)) {
        $errors[] = 'CVV should be 3 or 4 digits.';
    }

    if (!$errors) {
        $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(4)));
        $pdo->prepare("UPDATE fines SET status = 'paid', paid_date = CURDATE(), payment_reference = ? WHERE id = ?")
            ->execute([$reference, $fineId]);
        logActivity($pdo, $user['id'], 'fine_paid_online', "Paid fine #$fineId (" . formatMoney($fine['amount']) . ") via demo payment $reference");
        setFlash('success', 'Payment successful — thank you!');
        redirect('/member/receipt.php?fine_id=' . $fineId);
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Pay Fine</h4>
    <a href="fines.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Fines</a>
</div>

<div class="alert alert-info">
    <i class="fa-solid fa-circle-info"></i> <strong>Demo payment</strong> — this is a simulated checkout for the library system. No real card is charged and no payment data is stored; any values pass validation.
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">Fine Summary</div>
            <div class="card-body">
                <p class="mb-1"><strong>Book:</strong> <?= sanitize($fine['title'] ?? '—') ?></p>
                <p class="mb-1"><strong>Type:</strong> <?= ucfirst($fine['type']) ?></p>
                <p class="mb-1"><strong>Reason:</strong> <?= sanitize($fine['remarks'] ?? '—') ?></p>
                <hr>
                <p class="h4 mb-0">Total: <?= formatMoney($fine['amount']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-credit-card"></i> Card Details</div>
            <div class="card-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="fine_id" value="<?= $fineId ?>">
                    <div class="mb-3">
                        <label class="form-label">Name on Card</label>
                        <input type="text" name="card_name" class="form-control" required value="<?= sanitize($_POST['card_name'] ?? $user['full_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Card Number</label>
                        <input type="text" name="card_number" class="form-control" placeholder="4111 1111 1111 1111" required maxlength="23">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Expiry (MM/YY)</label>
                            <input type="text" name="expiry" class="form-control" placeholder="12/28" required maxlength="5">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">CVV</label>
                            <input type="text" name="cvv" class="form-control" placeholder="123" required maxlength="4">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-lock"></i> Pay <?= formatMoney($fine['amount']) ?></button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

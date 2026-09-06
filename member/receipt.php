<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['member']);

$user = currentUser($pdo);
$fineId = (int) ($_GET['fine_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT f.*, b.title FROM fines f
    LEFT JOIN issues i ON i.id = f.issue_id
    LEFT JOIN books b ON b.id = i.book_id
    WHERE f.id = ? AND f.member_id = ? AND f.status = 'paid' AND f.payment_reference IS NOT NULL
");
$stmt->execute([$fineId, $user['id']]);
$fine = $stmt->fetch();

if (!$fine) {
    setFlash('danger', 'Receipt not available for this fine.');
    redirect('/member/fines.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Receipt — <?= sanitize($fine['payment_reference']) ?></title>
<style>
    body { font-family: Arial, sans-serif; padding: 30px; color: #222; }
    .receipt { max-width: 480px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; padding: 24px; }
    h1 { font-size: 18px; margin: 0 0 4px; text-align: center; }
    .sub { text-align: center; color: #666; font-size: 12px; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    td { padding: 6px 0; font-size: 13px; }
    td.label { color: #666; }
    td.value { text-align: right; font-weight: bold; }
    .total-row td { border-top: 1px solid #ddd; padding-top: 10px; font-size: 16px; }
    .print-btn { display: block; margin: 0 auto 16px; }
    @media print { .print-btn { display: none; } }
</style>
</head>
<body>
<button class="print-btn" onclick="window.print()">Print Receipt</button>
<div class="receipt">
    <h1><i class="fa-solid fa-check-circle"></i> Payment Successful</h1>
    <div class="sub"><?= sanitize(SITE_NAME) ?> — Demo Payment Receipt</div>
    <table>
        <tr><td class="label">Reference</td><td class="value"><?= sanitize($fine['payment_reference']) ?></td></tr>
        <tr><td class="label">Paid By</td><td class="value"><?= sanitize($user['full_name']) ?></td></tr>
        <tr><td class="label">Date</td><td class="value"><?= formatDate($fine['paid_date']) ?></td></tr>
        <tr><td class="label">Book</td><td class="value"><?= sanitize($fine['title'] ?? '—') ?></td></tr>
        <tr><td class="label">Fine Type</td><td class="value"><?= ucfirst($fine['type']) ?></td></tr>
        <tr class="total-row"><td class="label">Amount Paid</td><td class="value"><?= formatMoney($fine['amount']) ?></td></tr>
    </table>
</div>
</body>
</html>

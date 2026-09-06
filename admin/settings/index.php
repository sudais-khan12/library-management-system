<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Settings';
$settings = $pdo->query('SELECT * FROM settings LIMIT 1')->fetch();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $libraryName = sanitize($_POST['library_name'] ?? '');
    $finePerDay = (float) ($_POST['fine_per_day'] ?? 0);
    $loanPeriod = (int) ($_POST['loan_period_days'] ?? 14);
    $maxBooks = (int) ($_POST['max_books_per_member'] ?? 5);
    $maxRenewals = (int) ($_POST['max_renewals'] ?? 2);

    if ($libraryName === '' || $finePerDay < 0 || $loanPeriod < 1 || $maxBooks < 1 || $maxRenewals < 0) {
        $errors[] = 'Please enter valid values for all fields.';
    }

    if (!$errors) {
        $pdo->prepare('UPDATE settings SET library_name=?, fine_per_day=?, loan_period_days=?, max_books_per_member=?, max_renewals=? WHERE id=?')
            ->execute([$libraryName, $finePerDay, $loanPeriod, $maxBooks, $maxRenewals, $settings['id']]);
        logActivity($pdo, $user['id'], 'settings_updated', 'Updated system settings');
        setFlash('success', 'Settings updated.');
        redirect('/admin/settings/index.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">System Settings</h4>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card" style="max-width:600px">
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="mb-3">
                <label class="form-label">Library Name</label>
                <input type="text" name="library_name" class="form-control" value="<?= sanitize($settings['library_name']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Fine Per Day (AUD)</label>
                <input type="number" step="0.01" min="0" name="fine_per_day" class="form-control" value="<?= sanitize($settings['fine_per_day']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Loan Period (days)</label>
                <input type="number" min="1" name="loan_period_days" class="form-control" value="<?= sanitize($settings['loan_period_days']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Max Books Per Member</label>
                <input type="number" min="1" name="max_books_per_member" class="form-control" value="<?= sanitize($settings['max_books_per_member']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Max Renewals Per Loan</label>
                <input type="number" min="0" name="max_renewals" class="form-control" value="<?= sanitize($settings['max_renewals']) ?>">
                <div class="form-text">How many times a member can renew the same borrowed book before returning it.</div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Settings</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

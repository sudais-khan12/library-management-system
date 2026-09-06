<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['admin', 'librarian']);

$user = currentUser($pdo);
$pageTitle = 'Issue Book';
$errors = [];

$members = $pdo->query("SELECT id, full_name, email FROM users WHERE role='member' AND status='active' ORDER BY full_name")->fetchAll();
$books = $pdo->query("SELECT id, title, author, available_copies FROM books WHERE available_copies > 0 ORDER BY title")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $memberId = (int) ($_POST['member_id'] ?? 0);
    $bookId = (int) ($_POST['book_id'] ?? 0);
    $accessionNo = trim($_POST['accession_no'] ?? '');
    $copy = null;

    $memberStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role='member' AND status='active'");
    $memberStmt->execute([$memberId]);
    $member = $memberStmt->fetch();

    if ($accessionNo !== '') {
        $copyStmt = $pdo->prepare('SELECT * FROM book_copies WHERE accession_no = ?');
        $copyStmt->execute([$accessionNo]);
        $copy = $copyStmt->fetch();

        if (!$copy) {
            $errors[] = "No copy found with accession number \"$accessionNo\".";
        } elseif ($copy['status'] !== 'available') {
            $errors[] = "Copy \"$accessionNo\" is not currently available ({$copy['status']}).";
        } else {
            $bookId = (int) $copy['book_id'];
        }
    }

    $book = null;
    if (!$errors || $bookId) {
        $bookStmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
        $bookStmt->execute([$bookId]);
        $book = $bookStmt->fetch();
    }

    if (!$member || !$book) {
        $errors[] = 'Please select a valid member, and either a book or a scanned accession number.';
    }

    if (!$errors && $book['available_copies'] < 1) {
        $errors[] = 'No available copies of this book right now.';
    }

    if (!$errors) {
        $maxBooks = (int) getSetting($pdo, 'max_books_per_member');
        $activeCount = $pdo->prepare("SELECT COUNT(*) AS total FROM issues WHERE member_id = ? AND status IN ('issued','overdue')");
        $activeCount->execute([$memberId]);
        if ($activeCount->fetch()['total'] >= $maxBooks) {
            $errors[] = "{$member['full_name']} has already reached the limit of $maxBooks books on loan.";
        }
    }

    if (!$errors) {
        if (!$copy) {
            $copyStmt = $pdo->prepare("SELECT id FROM book_copies WHERE book_id = ? AND status = 'available' LIMIT 1");
            $copyStmt->execute([$bookId]);
            $copy = $copyStmt->fetch();
        }

        if (!$copy) {
            $errors[] = 'No available copy found for this title.';
        } else {
            $loanDays = (int) getSetting($pdo, 'loan_period_days');
            $issueDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime("+$loanDays days"));

            $pdo->prepare("INSERT INTO issues (copy_id, book_id, member_id, issued_by, issue_date, due_date, status) VALUES (?, ?, ?, ?, ?, ?, 'issued')")
                ->execute([$copy['id'], $bookId, $memberId, $user['id'], $issueDate, $dueDate]);
            $pdo->prepare("UPDATE book_copies SET status = 'issued' WHERE id = ?")->execute([$copy['id']]);
            $pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ?')->execute([$bookId]);

            pushNotification($pdo, $memberId, "\"{$book['title']}\" has been issued to you. Due back on " . formatDate($dueDate) . '.');
            logActivity($pdo, $user['id'], 'book_issued', "Issued \"{$book['title']}\" to {$member['full_name']}");

            setFlash('success', "\"{$book['title']}\" issued to {$member['full_name']}. Due " . formatDate($dueDate) . '.');
            redirect('/admin/issue-return/issue.php');
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Issue / Return</h4>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" href="issue.php">Issue Book</a></li>
    <li class="nav-item"><a class="nav-link" href="return.php">Return Book</a></li>
    <li class="nav-item"><a class="nav-link" href="history.php">Transaction History</a></li>
</ul>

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
                    <option value="">— Select member —</option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= sanitize($m['full_name']) ?> (<?= sanitize($m['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Book</label>
                <select name="book_id" class="form-select">
                    <option value="">— Select book —</option>
                    <?php foreach ($books as $b): ?>
                    <option value="<?= $b['id'] ?>"><?= sanitize($b['title']) ?> — <?= sanitize($b['author']) ?> (<?= $b['available_copies'] ?> available)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label"><i class="fa-solid fa-barcode"></i> Or Scan/Type an Accession Number</label>
                <input type="text" name="accession_no" class="form-control" placeholder="e.g. LIB-000004">
                <div class="form-text">Overrides the book selection above and issues that exact copy.</div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-right-left"></i> Issue Book</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

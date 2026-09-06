<?php
// Shared helper functions used across the whole app

function sanitize($value)
{
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf()
{
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        setFlash('danger', 'Your session expired. Please try again.');
        redirect('/index.php');
    }
}

function getSetting($pdo, $key = null)
{
    static $settings = null;
    if ($settings === null) {
        $stmt = $pdo->query('SELECT * FROM settings LIMIT 1');
        $settings = $stmt->fetch() ?: [];
    }
    if ($key === null) {
        return $settings;
    }
    return $settings[$key] ?? null;
}

function logActivity($pdo, $userId, $action, $description = '')
{
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, $action, $description, $_SERVER['REMOTE_ADDR'] ?? '']);
}

function pushNotification($pdo, $userId, $message, $link = null)
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, message, link, is_read, created_at) VALUES (?, ?, ?, 0, NOW())');
    $stmt->execute([$userId, $message, $link]);
}

function generateAccessionNo($pdo)
{
    $stmt = $pdo->query('SELECT COUNT(*) AS total FROM book_copies');
    $count = (int) $stmt->fetch()['total'] + 1;
    return 'LIB-' . str_pad($count, 6, '0', STR_PAD_LEFT);
}

function uploadCover($file)
{
    if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return null;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return null;
    }

    $filename = 'cover_' . uniqid() . '.' . $ext;

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
        return $filename;
    }

    return null;
}

function coverUrl($filename)
{
    if (empty($filename) || !file_exists(UPLOAD_PATH . $filename)) {
        return DEFAULT_COVER;
    }
    return UPLOAD_URL . $filename;
}

function daysBetween($from, $to)
{
    $start = new DateTime($from);
    $end = new DateTime($to);
    return (int) $start->diff($end)->format('%r%a');
}

function formatDate($date)
{
    if (empty($date)) {
        return '-';
    }
    return date('d M Y', strtotime($date));
}

function formatMoney($amount)
{
    return '$' . number_format((float) $amount, 2);
}

function statusBadge($status)
{
    $map = [
        'active' => 'success',
        'pending' => 'warning',
        'inactive' => 'secondary',
        'suspended' => 'danger',
        'available' => 'success',
        'issued' => 'primary',
        'lost' => 'dark',
        'damaged' => 'danger',
        'returned' => 'success',
        'overdue' => 'danger',
        'paid' => 'success',
        'waived' => 'secondary',
        'ready' => 'info',
        'fulfilled' => 'success',
        'cancelled' => 'secondary',
    ];
    $color = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $color . '">' . ucfirst($status) . '</span>';
}

function currentUser($pdo)
{
    static $user = null;
    if ($user === null && !empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

function unreadNotificationCount($pdo, $userId)
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetch()['total'];
}

function starRatingHtml($avgRating, $reviewCount = null)
{
    $avgRating = (float) $avgRating;
    $full = (int) round($avgRating);
    $html = '<span class="star-rating" title="' . number_format($avgRating, 1) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fa-' . ($i <= $full ? 'solid' : 'regular') . ' fa-star"></i>';
    }
    $html .= '</span>';
    if ($reviewCount !== null) {
        $html .= ' <span class="text-muted small">(' . (int) $reviewCount . ')</span>';
    }
    return $html;
}

function isDueSoon($dueDate, $withinDays = 2)
{
    $daysLeft = daysBetween(date('Y-m-d'), $dueDate);
    return $daysLeft >= 0 && $daysLeft <= $withinDays;
}

/**
 * Renews a loan (extends its due date) if all policy checks pass.
 * Pass $memberId to restrict a member to renewing only their own loan;
 * leave it null for staff-assisted renewals from Issue/Return.
 */
function renewIssue($pdo, $issueId, $memberId = null)
{
    $stmt = $pdo->prepare("SELECT i.*, b.title FROM issues i JOIN books b ON b.id = i.book_id WHERE i.id = ? AND i.status = 'issued'");
    $stmt->execute([$issueId]);
    $issue = $stmt->fetch();

    if (!$issue) {
        return ['success' => false, 'message' => 'Loan record not found.'];
    }

    if ($memberId !== null && (int) $issue['member_id'] !== (int) $memberId) {
        return ['success' => false, 'message' => 'That loan does not belong to your account.'];
    }

    if (strtotime($issue['due_date']) < strtotime(date('Y-m-d'))) {
        return ['success' => false, 'message' => 'Overdue books cannot be renewed — please return or pay any fine first.'];
    }

    $maxRenewals = (int) getSetting($pdo, 'max_renewals');
    if ($issue['renewal_count'] >= $maxRenewals) {
        return ['success' => false, 'message' => "This loan has already been renewed the maximum of $maxRenewals time(s)."];
    }

    $waitingStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM reservations WHERE book_id = ? AND status IN ('pending','ready')");
    $waitingStmt->execute([$issue['book_id']]);
    if ($waitingStmt->fetch()['total'] > 0) {
        return ['success' => false, 'message' => 'This title cannot be renewed because another member is waiting for it.'];
    }

    $loanDays = (int) getSetting($pdo, 'loan_period_days');
    $newDueDate = date('Y-m-d', strtotime($issue['due_date'] . " +$loanDays days"));

    $pdo->prepare('UPDATE issues SET due_date = ?, renewal_count = renewal_count + 1, due_reminder_sent = 0 WHERE id = ?')
        ->execute([$newDueDate, $issueId]);

    return ['success' => true, 'message' => "\"{$issue['title']}\" renewed. New due date: " . formatDate($newDueDate) . '.', 'due_date' => $newDueDate, 'title' => $issue['title'], 'member_id' => $issue['member_id']];
}

/**
 * Processes the return of a loan: closes the issue, frees the copy, applies
 * an overdue fine if late, and promotes the oldest pending reservation (if
 * any) for that title. Shared by the "Mark Returned" button and the
 * scan-accession-number quick-return box.
 */
function processReturn($pdo, $issueId, $staffUserId)
{
    $stmt = $pdo->prepare("SELECT i.*, b.title FROM issues i JOIN books b ON b.id = i.book_id WHERE i.id = ? AND i.status IN ('issued','overdue')");
    $stmt->execute([$issueId]);
    $issue = $stmt->fetch();

    if (!$issue) {
        return ['success' => false, 'message' => 'That loan record could not be found or was already returned.'];
    }

    $returnDate = date('Y-m-d');
    $lateDays = max(0, daysBetween($issue['due_date'], $returnDate));

    $pdo->prepare("UPDATE issues SET return_date = ?, status = 'returned' WHERE id = ?")->execute([$returnDate, $issueId]);
    $pdo->prepare("UPDATE book_copies SET status = 'available' WHERE id = ?")->execute([$issue['copy_id']]);
    $pdo->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE id = ?')->execute([$issue['book_id']]);

    $message = "\"{$issue['title']}\" returned.";

    if ($lateDays > 0) {
        $finePerDay = (float) getSetting($pdo, 'fine_per_day');
        $fineAmount = round($lateDays * $finePerDay, 2);
        $pdo->prepare("INSERT INTO fines (issue_id, member_id, type, amount, status, remarks) VALUES (?, ?, 'overdue', ?, 'pending', ?)")
            ->execute([$issueId, $issue['member_id'], $fineAmount, "$lateDays day(s) overdue"]);
        pushNotification($pdo, $issue['member_id'], "A fine of " . formatMoney($fineAmount) . " was applied for returning \"{$issue['title']}\" $lateDays day(s) late.");
        $message .= ' Fine of ' . formatMoney($fineAmount) . " applied ($lateDays days late).";
    }

    $resStmt = $pdo->prepare("SELECT * FROM reservations WHERE book_id = ? AND status = 'pending' ORDER BY reserved_date ASC LIMIT 1");
    $resStmt->execute([$issue['book_id']]);
    $reservation = $resStmt->fetch();

    if ($reservation) {
        $pdo->prepare("UPDATE reservations SET status = 'ready' WHERE id = ?")->execute([$reservation['id']]);
        pushNotification($pdo, $reservation['member_id'], "\"{$issue['title']}\" is now available for you to collect (reservation).");
        $message .= ' A waiting reservation was marked ready for pickup.';
    }

    logActivity($pdo, $staffUserId, 'book_returned', "Returned \"{$issue['title']}\"" . ($lateDays > 0 ? " ($lateDays days late)" : ''));

    return ['success' => true, 'message' => $message];
}

/**
 * Pushes a one-time "due soon" notification for any active loan due within
 * the next 2 days that hasn't already been reminded about. Safe to call
 * often (e.g. on every login) — each loan is only ever reminded once.
 */
function sendDueReminders($pdo)
{
    $stmt = $pdo->query("
        SELECT i.*, b.title FROM issues i
        JOIN books b ON b.id = i.book_id
        WHERE i.status = 'issued' AND i.due_reminder_sent = 0
        AND i.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)
    ");
    $issues = $stmt->fetchAll();

    foreach ($issues as $issue) {
        $daysLeft = daysBetween(date('Y-m-d'), $issue['due_date']);
        $when = $daysLeft <= 0 ? 'today' : ($daysLeft === 1 ? 'tomorrow' : "in $daysLeft days");
        pushNotification($pdo, $issue['member_id'], "\"{$issue['title']}\" is due $when (" . formatDate($issue['due_date']) . '). Renew it from My Books if you need more time.');
        $pdo->prepare('UPDATE issues SET due_reminder_sent = 1 WHERE id = ?')->execute([$issue['id']]);
    }

    return count($issues);
}

function reportColumns($type)
{
    $columns = [
        'issued' => ['title' => 'Book', 'full_name' => 'Member', 'issue_date' => 'Issued', 'due_date' => 'Due', 'return_date' => 'Returned', 'status' => 'Status'],
        'overdue' => ['title' => 'Book', 'full_name' => 'Member', 'email' => 'Email', 'due_date' => 'Due Date', 'days_overdue' => 'Days Overdue'],
        'fines' => ['full_name' => 'Member', 'email' => 'Email', 'type' => 'Type', 'amount' => 'Amount', 'status' => 'Status', 'created_at' => 'Date'],
        'members' => ['full_name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'status' => 'Status', 'created_at' => 'Joined'],
    ];
    return $columns[$type] ?? $columns['issued'];
}

function fetchReportRows($pdo, $type, $from, $to)
{
    switch ($type) {
        case 'overdue':
            $stmt = $pdo->prepare("
                SELECT b.title, u.full_name, u.email, i.due_date, DATEDIFF(CURDATE(), i.due_date) AS days_overdue
                FROM issues i JOIN books b ON b.id = i.book_id JOIN users u ON u.id = i.member_id
                WHERE i.status = 'issued' AND i.due_date < CURDATE()
                ORDER BY days_overdue DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll();
        case 'fines':
            $stmt = $pdo->prepare("
                SELECT u.full_name, u.email, f.type, f.amount, f.status, f.created_at
                FROM fines f JOIN users u ON u.id = f.member_id
                WHERE f.created_at BETWEEN ? AND ?
                ORDER BY f.created_at DESC
            ");
            $stmt->execute(["$from 00:00:00", "$to 23:59:59"]);
            return $stmt->fetchAll();
        case 'members':
            $stmt = $pdo->prepare("SELECT full_name, email, phone, status, created_at FROM users WHERE role = 'member' ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        case 'issued':
        default:
            $stmt = $pdo->prepare("
                SELECT b.title, u.full_name, u.email, i.issue_date, i.due_date, i.return_date, i.status
                FROM issues i JOIN books b ON b.id = i.book_id JOIN users u ON u.id = i.member_id
                WHERE i.issue_date BETWEEN ? AND ?
                ORDER BY i.issue_date DESC
            ");
            $stmt->execute([$from, $to]);
            return $stmt->fetchAll();
    }
}

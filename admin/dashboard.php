<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$user = currentUser($pdo);
$pageTitle = 'Dashboard';

$totalBooks = $pdo->query('SELECT COUNT(*) AS total FROM books')->fetch()['total'];
$totalMembers = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE role = 'member' AND status = 'active'")->fetch()['total'];
$issuedToday = $pdo->query("SELECT COUNT(*) AS total FROM issues WHERE issue_date = CURDATE()")->fetch()['total'];
$overdueCount = $pdo->query("SELECT COUNT(*) AS total FROM issues WHERE status = 'issued' AND due_date < CURDATE()")->fetch()['total'];
$pendingFines = $pdo->query("SELECT COALESCE(SUM(amount),0) AS total FROM fines WHERE status = 'pending'")->fetch()['total'];
$pendingMembers = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE role='member' AND status='pending'")->fetch()['total'];
$pendingReservations = $pdo->query("SELECT COUNT(*) AS total FROM reservations WHERE status='pending'")->fetch()['total'];
$dueSoonCount = $pdo->query("SELECT COUNT(*) AS total FROM issues WHERE status = 'issued' AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)")->fetch()['total'];

$recentIssues = $pdo->query("
    SELECT i.*, b.title, u.full_name FROM issues i
    JOIN books b ON b.id = i.book_id
    JOIN users u ON u.id = i.member_id
    ORDER BY i.created_at DESC LIMIT 6
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Welcome back, <?= sanitize(explode(' ', $user['full_name'])[0]) ?></h4>
    <span class="text-muted small"><?= date('l, d F Y') ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-books">
            <div class="stat-value"><?= $totalBooks ?></div>
            <div class="stat-label"><i class="fa-solid fa-book"></i> Total Books</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-members">
            <div class="stat-value"><?= $totalMembers ?></div>
            <div class="stat-label"><i class="fa-solid fa-users"></i> Active Members</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-issued">
            <div class="stat-value"><?= $issuedToday ?></div>
            <div class="stat-label"><i class="fa-solid fa-right-left"></i> Issued Today</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card bg-overdue">
            <div class="stat-value"><?= $overdueCount ?></div>
            <div class="stat-label"><i class="fa-solid fa-triangle-exclamation"></i> Overdue Books</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Pending Fines</div>
                    <div class="h5 mb-0"><?= formatMoney($pendingFines) ?></div>
                </div>
                <a href="<?= BASE_URL ?>/admin/fines/list.php" class="btn btn-sm btn-outline-primary">View</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Members Awaiting Approval</div>
                    <div class="h5 mb-0"><?= $pendingMembers ?></div>
                </div>
                <a href="<?= BASE_URL ?>/admin/members/list.php?status=pending" class="btn btn-sm btn-outline-primary">Review</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Pending Reservations</div>
                    <div class="h5 mb-0"><?= $pendingReservations ?></div>
                </div>
                <a href="<?= BASE_URL ?>/admin/reservations/list.php" class="btn btn-sm btn-outline-primary">View</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Due Within 2 Days</div>
                    <div class="h5 mb-0"><?= $dueSoonCount ?></div>
                </div>
                <a href="<?= BASE_URL ?>/admin/issue-return/return.php" class="btn btn-sm btn-outline-primary">View</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Monthly Issues (last 6 months)</div>
            <div class="card-body"><canvas id="monthlyChart" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Books by Category</div>
            <div class="card-body"><canvas id="categoryChart" height="110"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Top 5 Most Borrowed Books</div>
            <div class="card-body"><canvas id="topBooksChart" height="140"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Recent Issues</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Book</th><th>Member</th><th>Due</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentIssues as $row): ?>
                        <tr>
                            <td><?= sanitize($row['title']) ?></td>
                            <td><?= sanitize($row['full_name']) ?></td>
                            <td><?= formatDate($row['due_date']) ?></td>
                            <td><?= statusBadge($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentIssues): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No transactions yet</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>'
    . '<script src="' . BASE_URL . '/assets/js/dashboard-charts.js"></script>';
require_once __DIR__ . '/../includes/footer.php';
?>

<?php
/**
 * Demo data seeder.
 *
 * Wipes existing catalog/member/transaction data and repopulates the database
 * with a realistic set of categories, books (with generated cover art),
 * members, librarians, borrowing history, fines, reservations, notifications
 * and activity logs — so the app has something to look at out of the box.
 *
 * Run from the command line:
 *   php database/seed_demo_data.php
 */

require_once __DIR__ . '/../config/database.php';

$coverDir = __DIR__ . '/../uploads/covers/';
if (!is_dir($coverDir)) {
    mkdir($coverDir, 0755, true);
}

$knownHash = [
    'admin' => '$2y$10$PIOICnIt7lwKzzrOARd3buvGNpZnepuBtO9I/V7oHwMjLNESN5Wlq',      // Admin@123
    'librarian' => '$2y$10$88RbyIWP8AW3ig3EwhzYveFUVy5k9bawvJghnTKA66ao.JonnBugC', // Librarian@123
    'member' => '$2y$10$gmb8z2X.WlrMumMgqIdfmubsMO64LDmcfZcNjXm2R66V4BhnrrvGG',    // Member@123
];

echo "Clearing existing data...\n";
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['notifications', 'activity_logs', 'fines', 'book_reviews', 'issues', 'reservations', 'book_copies', 'books', 'categories', 'users'] as $table) {
    $pdo->exec("TRUNCATE TABLE $table");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
$pdo->exec("UPDATE settings SET library_name='City Central Library', fine_per_day=0.50, loan_period_days=14, max_books_per_member=5");

// --------------------------------------------------------------------------
// Cover art generation (GD) — a colour palette + simple motif per category,
// so every book gets a distinct, decent-looking placeholder cover.
// --------------------------------------------------------------------------
$categoryStyle = [
    'Fiction' => ['top' => [44, 95, 111], 'bottom' => [20, 46, 54], 'motif' => 'wave'],
    'Science & Technology' => ['top' => [31, 78, 121], 'bottom' => [15, 38, 61], 'motif' => 'circuit'],
    'History' => ['top' => [107, 68, 35], 'bottom' => [56, 36, 18], 'motif' => 'column'],
    'Business' => ['top' => [31, 111, 74], 'bottom' => [15, 56, 38], 'motif' => 'bars'],
    'Children' => ['top' => [232, 147, 12], 'bottom' => [170, 108, 9], 'motif' => 'star'],
    'Biography' => ['top' => [91, 58, 142], 'bottom' => [44, 28, 70], 'motif' => 'bust'],
    'Mystery & Thriller' => ['top' => [122, 33, 41], 'bottom' => [58, 16, 20], 'motif' => 'glass'],
    'Science Fiction & Fantasy' => ['top' => [58, 47, 122], 'bottom' => [26, 20, 56], 'motif' => 'planet'],
];

$fontRegular = 'C:/Windows/Fonts/arial.ttf';
$fontBold = 'C:/Windows/Fonts/arialbd.ttf';

function wrapTitle($font, $size, $text, $maxWidth)
{
    $words = explode(' ', $text);
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $test = trim($line . ' ' . $word);
        $box = imagettfbbox($size, 0, $font, $test);
        $width = $box[2] - $box[0];
        if ($width > $maxWidth && $line !== '') {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $test;
        }
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    return $lines;
}

function drawCentered($img, $font, $size, $color, $text, $centerX, $y)
{
    $box = imagettfbbox($size, 0, $font, $text);
    $width = $box[2] - $box[0];
    imagettftext($img, $size, 0, (int) ($centerX - $width / 2), $y, $color, $font, $text);
}

function generateCover($path, $title, $author, $style, $fontRegular, $fontBold)
{
    $w = 240;
    $h = 340;
    $img = imagecreatetruecolor($w, $h);

    [$tr, $tg, $tb] = $style['top'];
    [$br, $bg, $bb] = $style['bottom'];

    for ($y = 0; $y < $h; $y++) {
        $ratio = $y / $h;
        $r = (int) ($tr + ($br - $tr) * $ratio);
        $g = (int) ($tg + ($bg - $tg) * $ratio);
        $b = (int) ($tb + ($bb - $tb) * $ratio);
        $color = imagecolorallocate($img, $r, $g, $b);
        imageline($img, 0, $y, $w, $y, $color);
    }

    $white = imagecolorallocatealpha($img, 255, 255, 255, 20);
    $whiteFaint = imagecolorallocatealpha($img, 255, 255, 255, 90);
    $border = imagecolorallocatealpha($img, 255, 255, 255, 60);

    // Motif per category, drawn faintly in the upper portion of the cover
    switch ($style['motif']) {
        case 'wave':
            for ($i = 0; $i < 3; $i++) {
                $yy = 60 + $i * 18;
                for ($x = 0; $x < $w; $x += 4) {
                    $yOff = (int) (6 * sin($x / 20 + $i));
                    imagesetpixel($img, $x, $yy + $yOff, $whiteFaint);
                }
            }
            break;
        case 'circuit':
            imageline($img, 30, 70, 210, 70, $whiteFaint);
            imageline($img, 60, 70, 60, 100, $whiteFaint);
            imageline($img, 150, 70, 150, 40, $whiteFaint);
            imagefilledellipse($img, 60, 100, 8, 8, $whiteFaint);
            imagefilledellipse($img, 150, 40, 8, 8, $whiteFaint);
            imagefilledellipse($img, 30, 70, 6, 6, $whiteFaint);
            break;
        case 'column':
            for ($i = 0; $i < 4; $i++) {
                $x = 40 + $i * 45;
                imagefilledrectangle($img, $x, 50, $x + 18, 110, $whiteFaint);
            }
            imagefilledrectangle($img, 30, 110, 210, 118, $whiteFaint);
            break;
        case 'bars':
            $heights = [30, 50, 40, 65, 25];
            $x = 40;
            foreach ($heights as $bh) {
                imagefilledrectangle($img, $x, 120 - $bh, $x + 22, 120, $whiteFaint);
                $x += 32;
            }
            break;
        case 'star':
            $points = [];
            $cx = 120; $cy = 85; $rOuter = 30; $rInner = 12;
            for ($i = 0; $i < 10; $i++) {
                $angle = M_PI / 5 * $i - M_PI / 2;
                $r = $i % 2 === 0 ? $rOuter : $rInner;
                $points[] = $cx + $r * cos($angle);
                $points[] = $cy + $r * sin($angle);
            }
            imagefilledpolygon($img, $points, $whiteFaint);
            break;
        case 'bust':
            imagefilledellipse($img, 120, 65, 40, 40, $whiteFaint);
            imagefilledarc($img, 120, 120, 70, 60, 180, 360, $whiteFaint, IMG_ARC_PIE);
            break;
        case 'glass':
            imagearc($img, 110, 75, 50, 50, 0, 360, $whiteFaint);
            imagearc($img, 110, 75, 44, 44, 0, 360, $whiteFaint);
            imageline($img, 140, 100, 165, 125, $whiteFaint);
            imageline($img, 143, 97, 168, 122, $whiteFaint);
            break;
        case 'planet':
            imagefilledellipse($img, 120, 80, 46, 46, $whiteFaint);
            imagefilledarc($img, 120, 80, 90, 26, 0, 360, $whiteFaint, IMG_ARC_NOFILL);
            break;
    }

    // Border + spine
    imagerectangle($img, 4, 4, $w - 5, $h - 5, $border);
    imagefilledrectangle($img, 0, 0, 6, $h, imagecolorallocatealpha($img, 0, 0, 0, 40));

    // Title block
    $titleLines = wrapTitle($fontBold, 15, $title, $w - 40);
    $titleLines = array_slice($titleLines, 0, 4);
    $startY = 195;
    foreach ($titleLines as $i => $line) {
        drawCentered($img, $fontBold, 15, $white, $line, $w / 2, $startY + $i * 22);
    }

    // Divider
    $lineY = $startY + count($titleLines) * 22 + 14;
    imageline($img, 50, $lineY, $w - 50, $lineY, $whiteFaint);

    // Author
    drawCentered($img, $fontRegular, 12, $whiteFaint, $author, $w / 2, $lineY + 24);

    imagepng($img, $path);
    imagedestroy($img);
}

// --------------------------------------------------------------------------
// Categories
// --------------------------------------------------------------------------
$categories = [
    'Fiction' => 'Novels and imaginative storytelling',
    'Science & Technology' => 'Computing, engineering and applied sciences',
    'History' => 'Historical accounts and biographies',
    'Business' => 'Management, finance and entrepreneurship',
    'Children' => 'Books for younger readers',
    'Biography' => 'Life stories and memoirs',
    'Mystery & Thriller' => 'Crime, suspense and detective fiction',
    'Science Fiction & Fantasy' => 'Speculative and imaginative worlds',
];

$categoryIds = [];
$catStmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
foreach ($categories as $name => $desc) {
    $catStmt->execute([$name, $desc]);
    $categoryIds[$name] = $pdo->lastInsertId();
}
echo "Inserted " . count($categories) . " categories.\n";

// --------------------------------------------------------------------------
// Books
// --------------------------------------------------------------------------
$books = [
    ['The Silent Ocean', 'Laura Bennett', 'Fiction', 'Harbor Press', 2019, 3, 24.99, 'A sweeping story of loss and discovery set along the Australian coast.'],
    ['Autumn in Prague', 'Helena Novak', 'Fiction', 'Riverline Books', 2021, 3, 22.50, 'A quiet, character-driven novel following one family across three decades.'],
    ["The Last Lighthouse", 'Thomas Reid', 'Fiction', 'Harbor Press', 2017, 2, 19.99, 'A retired keeper confronts his past when a storm strands a stranger on his island.'],
    ['Clean Code Practices', 'Robert Hansen', 'Science & Technology', 'TechPrint Books', 2021, 4, 45.00, 'Practical guidance for writing maintainable software.'],
    ['Database Systems Explained', 'Daniel Kim', 'Science & Technology', 'TechPrint Books', 2023, 3, 52.00, 'A modern introduction to relational and NoSQL databases.'],
    ['Machine Learning Foundations', 'Aisha Rahman', 'Science & Technology', 'Northbridge Press', 2022, 2, 58.00, 'Core concepts behind supervised and unsupervised learning, explained simply.'],
    ['Empires of the Pacific', 'Michael Owusu', 'History', 'Meridian Publishing', 2018, 2, 32.50, 'A detailed history of Pacific trade empires.'],
    ['The Fall of Constantinople', 'Elena Petrova', 'History', 'Meridian Publishing', 2016, 3, 29.00, 'The final days of the Byzantine Empire, told through primary sources.'],
    ['Voices of the Silk Road', 'Amir Hassan', 'History', 'Meridian Publishing', 2020, 2, 27.75, 'Stories of merchants, monks and explorers along history\'s great trade route.'],
    ['Startup Foundations', 'Priya Nair', 'Business', 'Ventures Press', 2022, 3, 29.95, "A founder's guide to building a company from zero."],
    ['The Lean Ledger', 'Grace Whitfield', 'Business', 'Ventures Press', 2021, 3, 34.00, 'Financial discipline for early-stage companies.'],
    ['Negotiation Mastery', 'Daniel Cho', 'Business', 'Ventures Press', 2019, 2, 31.20, 'Field-tested tactics for high-stakes business negotiations.'],
    ['The Curious Fox', 'Emily Turner', 'Children', 'Bright Owl Books', 2020, 4, 15.00, 'An illustrated adventure for young readers.'],
    ['Bella and the Rainbow Kite', 'Sophie Marsh', 'Children', 'Bright Owl Books', 2021, 4, 14.50, 'A picture book about friendship and letting go.'],
    ['The Brave Little Robot', 'Oliver Grant', 'Children', 'Bright Owl Books', 2019, 3, 13.99, 'A small robot learns big lessons about courage.'],
    ['A Life in Verse: Selected Memoirs', 'Margaret Lowe', 'Biography', 'Cedarwood House', 2018, 2, 26.00, 'A poet reflects on eight decades of change.'],
    ['Beneath the Southern Cross', 'Jack Donnelly', 'Biography', 'Cedarwood House', 2020, 2, 28.50, 'The memoir of a bush pilot who mapped remote Australia.'],
    ['Fields of Resilience', 'Nadia Farouk', 'Biography', 'Cedarwood House', 2022, 2, 27.00, 'One farmer\'s account of drought, recovery and community.'],
    ["The Cartographer's Secret", 'Victoria Hale', 'Mystery & Thriller', 'Blackwood Press', 2021, 2, 23.50, 'A map restorer uncovers a decades-old conspiracy.'],
    ['Midnight in Marrakesh', 'Samuel Ortiz', 'Mystery & Thriller', 'Blackwood Press', 2019, 3, 22.00, 'A journalist is pulled into a smuggling ring in the old medina.'],
    ['The Glasshouse Killings', 'Rebecca Stone', 'Mystery & Thriller', 'Blackwood Press', 2023, 3, 24.99, 'A detective mystery set among the greenhouses of a coastal town.'],
    ['Echoes of Andromeda', 'Kenji Watanabe', 'Science Fiction & Fantasy', 'Starfall Books', 2022, 3, 27.99, 'A generation ship crew wakes to find their mission was a lie.'],
    ['The Shattered Crown', 'Isla Fraser', 'Science Fiction & Fantasy', 'Starfall Books', 2020, 3, 26.50, 'Three heirs contest a fractured kingdom bound by old magic.'],
    ['Beyond the Ninth Horizon', 'Marcus Reilly', 'Science Fiction & Fantasy', 'Starfall Books', 2021, 2, 25.00, 'A stranded explorer maps a planet that seems to be alive.'],
];

$bookIds = [];
$bookByTitle = [];
$bookStmt = $pdo->prepare('
    INSERT INTO books (title, author, isbn, category_id, publisher, publication_year, edition, description, cover_image, shelf_location, total_copies, available_copies, price)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');
$copyStmt = $pdo->prepare('INSERT INTO book_copies (book_id, accession_no, status) VALUES (?, ?, \'available\')');

$accessionCounter = 1;
$isbnCounter = 1112223;

foreach ($books as $i => $b) {
    [$title, $author, $catName, $publisher, $year, $copies, $price, $desc] = $b;
    $isbn = '978' . str_pad($isbnCounter++, 10, '0', STR_PAD_LEFT);
    $shelf = substr($catName, 0, 1) . ($i + 1) . '-0' . random_int(1, 9);

    $coverFile = 'cover_demo_' . ($i + 1) . '.png';
    generateCover($coverDir . $coverFile, $title, $author, $categoryStyle[$catName], $fontRegular, $fontBold);

    $bookStmt->execute([$title, $author, $isbn, $categoryIds[$catName], $publisher, $year, '1st', $desc, $coverFile, $shelf, $copies, $copies, $price]);
    $bookId = $pdo->lastInsertId();
    $bookIds[] = $bookId;
    $bookByTitle[$title] = $bookId;

    for ($c = 0; $c < $copies; $c++) {
        $copyStmt->execute([$bookId, 'LIB-' . str_pad($accessionCounter++, 6, '0', STR_PAD_LEFT)]);
    }
}
echo "Inserted " . count($books) . " books with generated cover art.\n";

// --------------------------------------------------------------------------
// Users: admin, librarians, members
// --------------------------------------------------------------------------
$userStmt = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, status, address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

function daysAgo($n)
{
    return date('Y-m-d H:i:s', strtotime("-$n days"));
}

$userStmt->execute(['System Administrator', 'admin@library.com', '0400000001', $knownHash['admin'], 'admin', 'active', 'Head Office, Sydney NSW', daysAgo(400)]);
$adminId = $pdo->lastInsertId();

$librarianIds = [];
foreach ([
    ['Sarah Mitchell', 'librarian@library.com', '0400000002', daysAgo(300)],
    ['Marcus Chen', 'marcus.chen@library.com', '0400000010', daysAgo(180)],
] as $l) {
    $userStmt->execute([$l[0], $l[1], $l[2], $knownHash['librarian'], 'librarian', 'active', 'City Central Library Staff Office', $l[3]]);
    $librarianIds[] = $pdo->lastInsertId();
}

$members = [
    ['James Carter', 'member@library.com', '0400000003', 'active', 210, '14 Wattle St, Parramatta NSW'],
    ['Olivia Bennett', 'olivia.bennett@mailbox.com', '0411000001', 'active', 190, '22 Banksia Ave, Chatswood NSW'],
    ['Liam Walker', 'liam.walker@mailbox.com', '0411000002', 'active', 175, '5 Grevillea Rd, Bondi NSW'],
    ['Mia Thompson', 'mia.thompson@mailbox.com', '0411000003', 'active', 160, '31 Acacia Cres, Newtown NSW'],
    ['Noah Richardson', 'noah.richardson@mailbox.com', '0411000004', 'active', 140, '9 Melaleuca St, Manly NSW'],
    ['Ava Mitchell', 'ava.mitchell@mailbox.com', '0411000005', 'active', 120, '76 Hakea Dr, Ryde NSW'],
    ['Ethan Brooks', 'ethan.brooks@mailbox.com', '0411000006', 'active', 100, '18 Boronia St, Marrickville NSW'],
    ['Charlotte Evans', 'charlotte.evans@mailbox.com', '0411000007', 'active', 85, '4 Correa Ct, Hornsby NSW'],
    ['Lucas Turner', 'lucas.turner@mailbox.com', '0411000008', 'active', 60, '63 Waratah Rd, Penrith NSW'],
    ['Grace Kellerman', 'grace.kellerman@mailbox.com', '0411000009', 'active', 45, '11 Bottlebrush Ln, Liverpool NSW'],
    ['Ryan Ahmed', 'ryan.ahmed@mailbox.com', '0411000010', 'pending', 2, '27 Tea Tree Way, Blacktown NSW'],
    ['Sophia Nguyen', 'sophia.nguyen@mailbox.com', '0411000011', 'pending', 1, '8 Casuarina Pl, Campbelltown NSW'],
    ['Daniel Foster', 'daniel.foster@mailbox.com', '0411000012', 'suspended', 220, '55 Eucalypt St, Fairfield NSW'],
    ['Chloe Martinez', 'chloe.martinez@mailbox.com', '0411000013', 'inactive', 250, '2 Wollemi Ave, Auburn NSW'],
];

$memberIds = [];
$activeMemberIds = [];
foreach ($members as $m) {
    [$name, $email, $phone, $status, $joinedDaysAgo, $address] = $m;
    $userStmt->execute([$name, $email, $phone, $knownHash['member'], 'member', $status, $address, daysAgo($joinedDaysAgo)]);
    $id = $pdo->lastInsertId();
    $memberIds[$name] = $id;
    if ($status === 'active') {
        $activeMemberIds[] = $id;
    }
}
echo "Inserted 1 admin, " . count($librarianIds) . " librarians, " . count($members) . " members.\n";

// --------------------------------------------------------------------------
// Helper for issuing/returning a book copy for historical simulation
// --------------------------------------------------------------------------
function findAvailableCopy($pdo, $bookId)
{
    $stmt = $pdo->prepare("SELECT id FROM book_copies WHERE book_id = ? AND status = 'available' LIMIT 1");
    $stmt->execute([$bookId]);
    return $stmt->fetch();
}

function issueCopy($pdo, $bookId, $memberId, $issuedBy, $issueDate, $dueDate)
{
    $copy = findAvailableCopy($pdo, $bookId);
    if (!$copy) {
        return null;
    }
    $pdo->prepare("UPDATE book_copies SET status = 'issued' WHERE id = ?")->execute([$copy['id']]);
    $pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id = ?')->execute([$bookId]);
    $stmt = $pdo->prepare("INSERT INTO issues (copy_id, book_id, member_id, issued_by, issue_date, due_date, status) VALUES (?, ?, ?, ?, ?, ?, 'issued')");
    $stmt->execute([$copy['id'], $bookId, $memberId, $issuedBy, $issueDate, $dueDate]);
    return ['issue_id' => $pdo->lastInsertId(), 'copy_id' => $copy['id']];
}

function returnCopy($pdo, $issueId, $copyId, $bookId, $returnDate)
{
    $pdo->prepare("UPDATE issues SET return_date = ?, status = 'returned' WHERE id = ?")->execute([$returnDate, $issueId]);
    $pdo->prepare("UPDATE book_copies SET status = 'available' WHERE id = ?")->execute([$copyId]);
    $pdo->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE id = ?')->execute([$bookId]);
}

function addFine($pdo, $issueId, $memberId, $type, $amount, $status, $remarks, $createdAt, $paidDate = null)
{
    $stmt = $pdo->prepare('INSERT INTO fines (issue_id, member_id, type, amount, status, paid_date, remarks, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$issueId, $memberId, $type, $amount, $status, $paidDate, $remarks, $createdAt]);
}

function notify($pdo, $userId, $message, $link, $isRead, $createdAt)
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, message, link, is_read, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $message, $link, $isRead ? 1 : 0, $createdAt]);
}

function logAction($pdo, $userId, $action, $description, $createdAt)
{
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?, ?, ?, \'127.0.0.1\', ?)');
    $stmt->execute([$userId, $action, $description, $createdAt]);
}

$finePerDay = 0.50;
$loanDays = 14;
$today = new DateTime();
$issuedByPool = array_merge([$adminId], $librarianIds);
$activeNameById = [];
foreach ($members as $m) {
    if ($m[3] === 'active') {
        $activeNameById[$memberIds[$m[0]]] = $m[0];
    }
}

function offsetDate($daysAgo)
{
    return date('Y-m-d', strtotime("-$daysAgo days"));
}

// --------------------------------------------------------------------------
// Historical transactions: returned on time / returned late (with fines)
// --------------------------------------------------------------------------
$historicalEvents = [
    // [title, member name, days ago issued, outcome: 'ontime' | 'late', late days if any]
    ['The Silent Ocean', 'Olivia Bennett', 60, 'ontime', 0],
    ['The Silent Ocean', 'Liam Walker', 45, 'ontime', 0],
    ['Clean Code Practices', 'James Carter', 70, 'ontime', 0],
    ['Clean Code Practices', 'Mia Thompson', 50, 'late', 4],
    ['Database Systems Explained', 'Noah Richardson', 55, 'ontime', 0],
    ['Empires of the Pacific', 'Ava Mitchell', 40, 'late', 6],
    ['The Fall of Constantinople', 'Ethan Brooks', 65, 'ontime', 0],
    ['Voices of the Silk Road', 'Charlotte Evans', 35, 'ontime', 0],
    ['Startup Foundations', 'Lucas Turner', 48, 'late', 2],
    ['The Lean Ledger', 'Grace Kellerman', 52, 'ontime', 0],
    ['Negotiation Mastery', 'James Carter', 38, 'ontime', 0],
    ['The Curious Fox', 'Olivia Bennett', 30, 'ontime', 0],
    ['Bella and the Rainbow Kite', 'Mia Thompson', 42, 'late', 5],
    ['The Brave Little Robot', 'Liam Walker', 33, 'ontime', 0],
    ['A Life in Verse: Selected Memoirs', 'Ava Mitchell', 58, 'ontime', 0],
    ['Beneath the Southern Cross', 'Noah Richardson', 44, 'late', 3],
    ['Fields of Resilience', 'Ethan Brooks', 28, 'ontime', 0],
    ['Midnight in Marrakesh', 'Charlotte Evans', 36, 'ontime', 0],
    ['The Glasshouse Killings', 'Lucas Turner', 25, 'late', 7],
    ['Echoes of Andromeda', 'Grace Kellerman', 47, 'ontime', 0],
    ['Beyond the Ninth Horizon', 'James Carter', 20, 'ontime', 0],
    ['Autumn in Prague', 'Olivia Bennett', 22, 'ontime', 0],
    ["The Last Lighthouse", 'Liam Walker', 18, 'ontime', 0],
];

$finesGenerated = 0;
foreach ($historicalEvents as $ev) {
    [$title, $memberName, $daysAgoIssued, $outcome, $lateDays] = $ev;
    $bookId = $bookByTitle[$title];
    $memberId = $memberIds[$memberName];
    $issuedBy = $issuedByPool[array_rand($issuedByPool)];
    $issueDate = offsetDate($daysAgoIssued);
    $dueDate = date('Y-m-d', strtotime($issueDate . " +$loanDays days"));

    $result = issueCopy($pdo, $bookId, $memberId, $issuedBy, $issueDate, $dueDate);
    if (!$result) {
        continue;
    }

    if ($outcome === 'ontime') {
        $returnDate = date('Y-m-d', strtotime($dueDate . ' -' . random_int(1, 4) . ' days'));
    } else {
        $returnDate = date('Y-m-d', strtotime($dueDate . " +$lateDays days"));
    }

    returnCopy($pdo, $result['issue_id'], $result['copy_id'], $bookId, $returnDate);

    notify($pdo, $memberId, "\"$title\" has been issued to you. Due back on " . date('d M Y', strtotime($dueDate)) . '.', null, true, $issueDate);
    notify($pdo, $memberId, "\"$title\" returned. Thank you!", null, true, $returnDate);
    logAction($pdo, $issuedBy, 'book_issued', "Issued \"$title\" to $memberName", $issueDate);
    logAction($pdo, $issuedBy, 'book_returned', "Returned \"$title\"" . ($outcome === 'late' ? " ($lateDays days late)" : ''), $returnDate);

    if ($outcome === 'late') {
        $fineAmount = round($lateDays * $finePerDay, 2);
        $fineStatus = $finesGenerated % 3 === 0 ? 'paid' : ($finesGenerated % 5 === 0 ? 'waived' : 'pending');
        $paidDate = $fineStatus === 'paid' ? date('Y-m-d', strtotime($returnDate . ' +2 days')) : null;
        addFine($pdo, $result['issue_id'], $memberId, 'overdue', $fineAmount, $fineStatus, "$lateDays day(s) overdue", $returnDate, $paidDate);
        notify($pdo, $memberId, "A fine of \$" . number_format($fineAmount, 2) . " was applied for returning \"$title\" $lateDays day(s) late.", null, $fineStatus !== 'pending', $returnDate);
        $finesGenerated++;
    }
}
echo "Simulated " . count($historicalEvents) . " historical loan transactions.\n";

// --------------------------------------------------------------------------
// Currently active loans: some on time, some overdue, deliberately exhausting
// a few titles so reservations make sense
// --------------------------------------------------------------------------
$activeLoans = [
    // [title, member name, days ago issued] -- due date = issue + 14 days
    ['Machine Learning Foundations', 'James Carter', 5],      // not overdue, consumes copy 1/2
    ['Machine Learning Foundations', 'Olivia Bennett', 20],   // overdue, consumes copy 2/2 -> 0 left
    ["The Cartographer's Secret", 'Liam Walker', 3],          // not overdue, copy 1/2
    ["The Cartographer's Secret", 'Mia Thompson', 25],        // overdue, copy 2/2 -> 0 left
    ['The Shattered Crown', 'Noah Richardson', 6],            // not overdue, copy 1/3
    ['The Shattered Crown', 'Ava Mitchell', 9],               // not overdue, copy 2/3 -> 1 left
    ['The Silent Ocean', 'Ethan Brooks', 4],                  // not overdue
    ['Startup Foundations', 'Charlotte Evans', 19],           // overdue
    ['The Curious Fox', 'Lucas Turner', 2],                   // not overdue
];

foreach ($activeLoans as $loan) {
    [$title, $memberName, $daysAgoIssued] = $loan;
    $bookId = $bookByTitle[$title];
    $memberId = $memberIds[$memberName];
    $issuedBy = $issuedByPool[array_rand($issuedByPool)];
    $issueDate = offsetDate($daysAgoIssued);
    $dueDate = date('Y-m-d', strtotime($issueDate . " +$loanDays days"));

    $result = issueCopy($pdo, $bookId, $memberId, $issuedBy, $issueDate, $dueDate);
    if (!$result) {
        continue;
    }

    notify($pdo, $memberId, "\"$title\" has been issued to you. Due back on " . date('d M Y', strtotime($dueDate)) . '.', null, random_int(0, 1) === 1, $issueDate);
    logAction($pdo, $issuedBy, 'book_issued', "Issued \"$title\" to $memberName", $issueDate);
}
echo "Created " . count($activeLoans) . " currently active loans (some overdue).\n";

// --------------------------------------------------------------------------
// Reservations
// --------------------------------------------------------------------------
$reservationRows = [
    ['Machine Learning Foundations', 'Charlotte Evans', 'pending', 4],
    ["The Cartographer's Secret", 'Lucas Turner', 'pending', 3],
    ['The Shattered Crown', 'Grace Kellerman', 'ready', 1],
    ['Clean Code Practices', 'James Carter', 'fulfilled', 55],
    ['Voices of the Silk Road', 'Mia Thompson', 'cancelled', 30],
];

foreach ($reservationRows as $r) {
    [$title, $memberName, $status, $daysAgo] = $r;
    $bookId = $bookByTitle[$title];
    $memberId = $memberIds[$memberName];
    $reservedDate = daysAgo($daysAgo);
    $pdo->prepare('INSERT INTO reservations (book_id, member_id, reserved_date, status) VALUES (?, ?, ?, ?)')
        ->execute([$bookId, $memberId, $reservedDate, $status]);

    if ($status === 'ready') {
        notify($pdo, $memberId, "\"$title\" is now available for you to collect (reservation).", null, false, daysAgo(0));
    } elseif ($status === 'pending') {
        logAction($pdo, $memberId, 'reservation_created', "Reserved \"$title\"", $reservedDate);
    }
}
echo "Added " . count($reservationRows) . " reservations across various states.\n";

// --------------------------------------------------------------------------
// A couple of manual fines (lost/damage) for variety
// --------------------------------------------------------------------------
addFine($pdo, null, $memberIds['Daniel Foster'], 'lost', 45.00, 'pending', 'Reported lost: Empires of the Pacific', daysAgo(15));
addFine($pdo, null, $memberIds['Ethan Brooks'], 'damage', 12.00, 'paid', 'Water-damaged cover', daysAgo(33), daysAgo(30));
notify($pdo, $memberIds['Daniel Foster'], 'A new fine of $45.00 (lost) has been added to your account.', null, false, daysAgo(15));
echo "Added 2 manual fines (lost/damage).\n";

// --------------------------------------------------------------------------
// Sample reviews & ratings (only from members who actually borrowed the title)
// --------------------------------------------------------------------------
$reviewRows = [
    ['The Silent Ocean', 'Olivia Bennett', 5, 'Beautifully written — the ending stayed with me for days.', 55],
    ['The Silent Ocean', 'Liam Walker', 4, 'Slow start but the last third really pays off.', 40],
    ['Clean Code Practices', 'James Carter', 5, 'Changed how I structure my own projects. Recommended for any junior dev.', 65],
    ['Clean Code Practices', 'Mia Thompson', 4, 'Solid practical advice, a few chapters felt repetitive.', 45],
    ['Empires of the Pacific', 'Ava Mitchell', 4, 'Dense but rewarding — great primary source references.', 35],
    ['The Curious Fox', 'Olivia Bennett', 5, 'My daughter asked for this one every night. Lovely illustrations.', 25],
    ['Startup Foundations', 'Lucas Turner', 3, 'Good overview but a bit generic if you have read similar books before.', 43],
    ['Echoes of Andromeda', 'Grace Kellerman', 5, 'Could not put it down. The twist in the final chapters is excellent.', 42],
    ['Beyond the Ninth Horizon', 'James Carter', 4, 'Atmospheric world-building, pacing drags a little mid-book.', 15],
    ['The Fall of Constantinople', 'Ethan Brooks', 5, 'One of the best popular-history books I have read this year.', 60],
];

foreach ($reviewRows as $rv) {
    [$title, $memberName, $rating, $reviewText, $daysAgoCreated] = $rv;
    $pdo->prepare('INSERT INTO book_reviews (book_id, member_id, rating, review, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$bookByTitle[$title], $memberIds[$memberName], $rating, $reviewText, daysAgo($daysAgoCreated)]);
}
echo 'Added ' . count($reviewRows) . " sample reviews.\n";

// --------------------------------------------------------------------------
// Approval + login activity for realism
// --------------------------------------------------------------------------
foreach ($activeNameById as $id => $name) {
    logAction($pdo, $id, 'login', 'User logged in', daysAgo(random_int(1, 10)));
}
logAction($pdo, $adminId, 'login', 'User logged in', daysAgo(0));
foreach ($librarianIds as $lid) {
    logAction($pdo, $lid, 'login', 'User logged in', daysAgo(random_int(0, 3)));
}
foreach (['Ryan Ahmed', 'Sophia Nguyen'] as $pendingName) {
    logAction($pdo, $adminId, 'member_registered', "New self-registration: $pendingName (awaiting approval)", daysAgo($pendingName === 'Ryan Ahmed' ? 2 : 1));
}

echo "\nDone. Demo data summary:\n";
echo '  Categories: ' . $pdo->query('SELECT COUNT(*) c FROM categories')->fetch()['c'] . "\n";
echo '  Books: ' . $pdo->query('SELECT COUNT(*) c FROM books')->fetch()['c'] . "\n";
echo '  Book copies: ' . $pdo->query('SELECT COUNT(*) c FROM book_copies')->fetch()['c'] . "\n";
echo '  Users: ' . $pdo->query('SELECT COUNT(*) c FROM users')->fetch()['c'] . "\n";
echo '  Issues: ' . $pdo->query('SELECT COUNT(*) c FROM issues')->fetch()['c'] . "\n";
echo '  Fines: ' . $pdo->query('SELECT COUNT(*) c FROM fines')->fetch()['c'] . "\n";
echo '  Reservations: ' . $pdo->query('SELECT COUNT(*) c FROM reservations')->fetch()['c'] . "\n";
echo '  Notifications: ' . $pdo->query('SELECT COUNT(*) c FROM notifications')->fetch()['c'] . "\n";
echo '  Activity logs: ' . $pdo->query('SELECT COUNT(*) c FROM activity_logs')->fetch()['c'] . "\n";

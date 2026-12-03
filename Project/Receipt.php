<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno   = (int)$_SESSION['accno'];
$isadmin = (isset($_SESSION['isadmin']) && $_SESSION['isadmin'] == 1);

$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
$connectionOptions = ["Database" => "DLSU", "Uid" => "", "PWD" => ""];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false)
    die(print_r(sqlsrv_errors(), true));

// doubles single quotes so typed text can't break the SQL string
function clean($text) {
    return str_replace("'", "''", $text);
}

function hourLabel($h) {
    $s = ($h % 12 == 0) ? 12 : $h % 12;
    return $s . ':00' . ($h < 12 ? 'AM' : 'PM');
}

// ---------- the booking lines under this receipt number ----------
$no  = clean($_GET['no'] ?? '');
$sql = "SELECT accno, court_id, start_time, players, court_type, rate, discount, amount, booked_at, guests
        FROM BOOKINGS WHERE receipt_no = '$no' ORDER BY start_time";
$res = sqlsrv_query($conn, $sql);
if ($res === false) die(print_r(sqlsrv_errors(), true));

$rows = [];
while ($r = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) $rows[] = $r;

// only the owner (or the admin) can open a receipt
if (!$rows || (!$isadmin && (int)$rows[0]['accno'] !== $accno)) {
    header("Location: Profile.php");
    exit();
}

// ---------- court and player ----------
$courtId = (int)$rows[0]['court_id'];
$res   = sqlsrv_query($conn, "SELECT name, city, location FROM COURTS WHERE court_id = $courtId");
$court = ($res !== false) ? sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC) : null;

$ownerId = (int)$rows[0]['accno'];
$res = sqlsrv_query($conn, "SELECT firstname, lastname, username FROM ACCOUNTS WHERE accno = $ownerId");
$who = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

// ---------- totals ----------
$subtotal = 0;
$total    = 0;
foreach ($rows as $r) {
    $subtotal += $r['rate'] * $r['players'];
    $total    += $r['amount'];
}
$off      = $subtotal - $total;
$discount = (float)$rows[0]['discount'];
$bookedAt = ($rows[0]['booked_at'] instanceof DateTime) ? $rows[0]['booked_at']->format('M j, Y g:i A') : '';
$receiptNo = $_GET['no'] ?? '';
$backLink  = $isadmin ? 'Admin.php' : 'Profile.php';

// ---------- barcode drawn from the receipt number ----------
$barcode = '';
$black   = true;
for ($i = 0; $i < strlen($receiptNo); $i++) {
    $n = ord($receiptNo[$i]);
    for ($k = 0; $k < 4; $k++) {
        $w = (($n >> ($k * 2)) % 3) + 1;
        $barcode .= '<i style="width:' . ($w * 2) . 'px;background:' . ($black ? '#111' : '#fff') . '"></i>';
        $black = !$black;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Support.css">
    <link rel="stylesheet" href="Receipt.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $isadmin ? 'Admin.php' : 'Main.php?accno=' . $accno; ?>">Pick-Le A Yard</a>
            <ul class="navbar-nav ms-auto flex-row gap-3">
                <?php if (!$isadmin): ?>
                    <li class="nav-item"><a class="nav-link" href="Courts.php?accno=<?php echo $accno; ?>">Courts</a></li>
                    <li class="nav-item"><a class="nav-link" href="Profile.php">Profile</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
            </ul>
        </div>
    </nav>

    <main class="rc-wrap">
        <div class="rc-paper">
            <div class="rc-title">RECEIPT</div>

            <div class="rc-venue"><?php echo htmlspecialchars($court['name'] ?? 'Court ' . $courtId); ?></div>
            <?php if ($court): ?>
                <div class="rc-addr"><?php echo htmlspecialchars($court['location']); ?></div>
            <?php endif; ?>
            <div class="rc-strong"><?php echo $rows[0]['start_time']->format('l, F j, Y'); ?></div>
            <div class="rc-strong"><?php echo count($rows); ?> hour(s) booked</div>

            <hr class="rc-dots">

            <div class="rc-center">
                Booked by <?php echo htmlspecialchars($who['firstname'] . ' ' . $who['lastname']); ?><br>
                (@<?php echo htmlspecialchars($who['username']); ?>)<br>
                <?php echo ($rows[0]['court_type'] == 'closed') ? 'Closed court' : 'Open court'; ?>
                · <?php echo $rows[0]['players']; ?> player(s)
                <?php echo ($rows[0]['court_type'] == 'closed') ? 'Closed court' : 'Open court'; ?>
                · <?php echo $rows[0]['players']; ?> player(s)

                <?php if (!empty($rows[0]['guests'])): ?>
                    <br>With: <?php echo htmlspecialchars($rows[0]['guests']); ?>
                <?php endif; ?>
                </div>
            </div>

            <hr class="rc-dots">

            <?php foreach ($rows as $r):
                $h = (int)$r['start_time']->format('G'); ?>
                <div class="rc-line">
                    <span><?php echo hourLabel($h); ?> - <?php echo hourLabel(($h + 1) % 24); ?> (P<?php echo $r['rate']; ?> x <?php echo $r['players']; ?>)</span>
                    <span><?php echo number_format($r['rate'] * $r['players'], 2); ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($discount > 0): ?>
                <div class="rc-line">
                    <span>Member discount (<?php echo round($discount * 100); ?>%)</span>
                    <span>-<?php echo number_format($off, 2); ?></span>
                </div>
            <?php endif; ?>

            <div class="rc-short"></div>
            <div class="rc-total">
                <span>Total:</span>
                <b>P<?php echo number_format($total, 2); ?></b>
            </div>

            <div class="rc-info">
                Receipt no. <?php echo htmlspecialchars($receiptNo); ?><br>
                <?php if ($bookedAt) echo 'Booked on ' . $bookedAt; ?>
            </div>

            <div class="rc-thanks">Please show this receipt at the venue.</div>
            <div class="rc-barcode"><?php echo $barcode; ?></div>
        </div>

        <div class="rc-actions no-print">
            <button type="button" class="rc-print" onclick="window.print()">Print / Save as PDF</button>
            <a href="<?php echo $backLink; ?>">Back</a>
        </div>
    </main>
</body>
</html>
<?php
session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno = (int)$_SESSION['accno'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: Courts.php");
    exit();
}

$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
$connectionOptions = ["Database" => "DLSU", "Uid" => "", "PWD" => ""];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

// doubles single quotes so typed text can't break the SQL string
function clean($text) {
    return str_replace("'", "''", $text);
}

function hourLabel($h) {
    $s = ($h % 12 == 0) ? 12 : $h % 12;
    return $s . ':00' . ($h < 12 ? 'AM' : 'PM');
}

// same courts as Scheduling.php
$courts = [
    1 => ['rate' => 100, 'from' => 7,  'to' => 23],
    2 => ['rate' => 200, 'from' => 6,  'to' => 23],
    3 => ['rate' => 200, 'from' => 0,  'to' => 23],
    4 => ['rate' => 110, 'from' => 6,  'to' => 23],
    5 => ['rate' => 300, 'from' => 7,  'to' => 23],
    6 => ['rate' => 500, 'from' => 12, 'to' => 21],
];

$courtId = (int)($_POST['court'] ?? 0);
$date    = $_POST['date'] ?? '';
$hours   = array_values(array_unique(array_map('intval', $_POST['hour'] ?? [])));
$players = (int)($_POST['players'] ?? 1);
$type    = (($_POST['type'] ?? 'open') == 'closed') ? 'closed' : 'open';

if (!isset($courts[$courtId])) {
    header("Location: Courts.php");
    exit();
}
$court = $courts[$courtId];

$daysAhead = 30;                                  // same number as Scheduling.php
$today = date('Y-m-d');
$last  = date('Y-m-d', strtotime($today . ' +' . ($daysAhead - 1) . ' days'));
$back  = "Scheduling.php?court=" . $courtId;

// sends the player back to the schedule
function fail($msg, $back) {
    $_SESSION['booking_error'] = $msg;
    header("Location: " . $back);
    exit();
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today || $date > $last) {
    fail("Please pick a date within the next $daysAhead days.", $back);
}
$back .= "&date=" . $date;

if (!$hours)                       fail("Please pick at least one hour.", $back);
if ($players < 1 || $players > 4)  fail("Players must be 1 to 4.", $back);
// names of the other players
$guests = [];
if (isset($_POST['guest'])) {
    foreach ($_POST['guest'] as $g) {
        $g = trim(str_replace(',', ' ', $g));
        if ($g != "") {
            $guests[] = clean(substr($g, 0, 30));
        }
    }
}
if (count($guests) != $players - 1) {
    fail("Please type the name of every other player.", $back);
}
$guestText = implode(', ', $guests);

$nowHour = (int)date('G');
foreach ($hours as $h) {
    if ($h < $court['from'] || $h > $court['to'])  fail("That hour is outside this court's hours.", $back);
    if ($date == $today && $h <= $nowHour)         fail("You can't book a time that has already started.", $back);
}

// member discount
$r = sqlsrv_query($conn, "SELECT ismember FROM ACCOUNTS WHERE accno = $accno");
$row = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC);
$discount = ($row && $row['ismember'] == 1) ? 0.20 : 0.00;

// make sure every hour is still free
foreach ($hours as $h) {
    $start = $date . 'T' . sprintf('%02d', $h) . ':00:00';
    $sql = "SELECT COALESCE(SUM(players), 0) AS p, COUNT(*) AS n,
                   MAX(CASE WHEN court_type = 'closed' THEN 1 ELSE 0 END) AS closed,
                   MAX(CASE WHEN accno = $accno THEN 1 ELSE 0 END) AS mine
            FROM BOOKINGS WHERE court_id = $courtId AND start_time = '$start'";
    $r = sqlsrv_query($conn, $sql);
    if ($r === false) die(print_r(sqlsrv_errors(), true));
    $s = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC);

    $label = hourLabel($h);
    if ($s['mine'] == 1)                    fail("You already booked $label on that day.", $back);
    if ($s['closed'] == 1)                  fail("$label was just taken as a closed court.", $back);
    if ($type == 'closed' && $s['n'] > 0)   fail("$label already has players, so it can't be a closed court.", $back);
    if ($s['p'] + $players > 4)             fail("$label only has " . max(0, 4 - $s['p']) . " spot(s) left.", $back);
}

// save every hour under one receipt number
$receipt = 'PY' . date('ymdHis') . $accno;
$rate    = $court['rate'];
$amount  = round($rate * $players * (1 - $discount), 2);

sqlsrv_begin_transaction($conn);
foreach ($hours as $h) {
    $start = $date . 'T' . sprintf('%02d', $h) . ':00:00';
    $end   = date('Y-m-d\TH:i:s', strtotime($start . ' +1 hour'));

    $sql = "INSERT INTO BOOKINGS (accno, court_id, start_time, end_time, players, court_type, rate, discount, amount, receipt_no, guests)
            VALUES ($accno, $courtId, '$start', '$end', $players, '$type', $rate, $discount, $amount, '$receipt', '$guestText')";
    $ok = sqlsrv_query($conn, $sql);
    if ($ok === false) {
        sqlsrv_rollback($conn);
        die(print_r(sqlsrv_errors(), true));
    }
}
sqlsrv_commit($conn);

header("Location: Receipt.php?no=" . urlencode($receipt));
exit();
?>
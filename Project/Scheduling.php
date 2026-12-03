<?php
session_start();
date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');

if (isset($_SESSION['accno'])) {
    $accno = $_SESSION['accno'];
} elseif (isset($_GET['accno'])) {
    $accno = $_GET['accno'];
} else {
    header("Location: Login.html");
    exit();
}

$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

$court = (int)($_GET['court'] ?? 0);

$sql = "SELECT * FROM COURTS WHERE court_id = ?";
$courtQuery = sqlsrv_query($conn, $sql, [$court]);

if ($courtQuery === false) {
    die(print_r(sqlsrv_errors(), true));
}

$courtData = sqlsrv_fetch_array($courtQuery, SQLSRV_FETCH_ASSOC);

if (!$courtData) {
    die("Court not found.");
}

$rate = (int)$courtData['rate'];
$rate = (int)$courtData['rate'];
$courtName = $courtData['court_name'];

$hours = strtoupper(trim($courtData['hours']));

if (strpos($hours, '24 HOURS') !== false) {

    $from = 0;
    $to = 23;

} elseif (preg_match('/(\d{1,2}\s*(?:AM|PM))\s*-\s*(\d{1,2}\s*(?:AM|PM))/i', $hours, $matches)) {

    $convertToHour = function($time) {
        preg_match('/(\d{1,2})\s*(AM|PM)/i', $time, $m);

        $hour = (int)$m[1];
        $period = strtoupper($m[2]);

        if ($period == 'AM') {
            return $hour == 12 ? 0 : $hour;
        } else {
            return $hour == 12 ? 12 : $hour + 12;
        }
    };

    $from = $convertToHour($matches[1]);
    $end = $convertToHour($matches[2]);

    // 12 AM means midnight, so the last available slot is 11 PM.
    $to = ($end == 0) ? 23 : $end - 1;

} else {
    die("Invalid court operating hours: " . htmlspecialchars($hours));
}

$courtName = $courtData['court_name'];

$daysAhead = 30;                                           // change to 30 for a month
$lastDay = date('Y-m-d', strtotime($today . " +" . ($daysAhead - 1) . " days"));

$date = $_GET['date'] ?? $today;
if ($date < $today || $date > $lastDay) { $date = $today; }

$courtNames = [
    1 => 'Pickleyard (Dasmariñas)',
    2 => 'Picklezone (Dasmariñas)',
    3 => 'Pickleplanet (Imus)',
    4 => 'Pickledrive (Imus)',
    5 => 'Pickleyard SOMO (Bacoor)',
    6 => 'Oasis Pickleball Court (Bacoor)',
];
$courtName = $courtNames[$court] ?? 'Court ' . $court;
$dateLabel = date('l, M j', strtotime($date));

$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

// is this user a member? (20% off)
$sql = "SELECT ismember FROM ACCOUNTS WHERE accno = '$accno'";
$result = sqlsrv_query($conn, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}
$row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
$discount = ($row && $row['ismember'] == 1) ? 0.20 : 0;

$sql = "SELECT DATEPART(hour, b.start_time) AS h, b.players, b.court_type, b.accno, b.guests,
               a.firstname, a.lastname, a.username
        FROM BOOKINGS b
        LEFT JOIN ACCOUNTS a ON b.accno = a.accno
        WHERE b.court_id = '$court' AND CONVERT(date, b.start_time) = '$date'";
$result = sqlsrv_query($conn, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}

$taken  = [];
$info   = [];
$roster = [];
$counts = [];
$types  = [];

while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
    $h = $row['h'];
    $counts[$h] = ($counts[$h] ?? 0) + $row['players'];
    if ($row['court_type'] == 'closed') {
        $types[$h] = 'closed';
    } elseif (!isset($types[$h])) {
        $types[$h] = $row['court_type'];
    }

    $fullName = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
    $who = $fullName ?: ($row['username'] ?: 'Player #' . $row['accno']);
    $roster[$h][] = $who . ' (' . $row['players'] . ')' .
    (!empty($row['guests']) ? ' with ' . $row['guests'] : '');
}

foreach ($counts as $h => $p) {
    if (($types[$h] ?? '') == 'closed') {
        $taken[] = $h;
        $info[$h] = ['Closed', 'closed'];
    } elseif ($p >= 4) {
        $taken[] = $h;
        $info[$h] = ['Full', 'closed'];
    } else {
        $info[$h] = [$p . '/4 players', 'partial'];
    }
}

// today: block hours that already started
if ($date == $today) {
    $nowHour = (int)date('G');
    for ($h = 0; $h <= $nowHour; $h++) {
        if (!in_array($h, $taken)) $taken[] = $h;
        $info[$h] = ['Passed', 'closed'];
    }
}

function hourLabel($h) {
    $s = ($h % 12 == 0) ? 12 : $h % 12;
    return $s . ':00' . ($h < 12 ? 'AM' : 'PM');
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PLAY TOGETHER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Project.css">
    <link rel="stylesheet" href="Scheduling.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</head>
<body>
    <!-- Nav bar -->
    <nav class="navbar navbar-expand-lg bg-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="Main.php?accno=<?php echo $accno; ?>">Pick-Le A Yard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="Courts.php?accno=<?php echo $accno; ?>">Courts</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Profile</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="Profile.php">My Profile</a></li>
                            <li><a class="dropdown-item" href="Communities.php?accno=<?php echo $accno; ?>">Communities</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="Login.html">Log out</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="Support.php">Support</a>
                    </li>
                </ul>
            </div>
        </div>

        <form class="d-flex ms-auto" action="Search.php" method="GET">
            <input class="form-control me-2" type="search" name="q" placeholder="Search courts, support, profile" aria-label="Search" required>
            <button class="btn btn-sport-search" type="submit">Search</button>
        </form>
    </nav>

    <main class="container sched-wrap">
        <h2 class="page-title">Pick Your Time</h2>

        <!--Day picker-->
        <div class="days">
            <?php for ($i = 0; $i < $daysAhead; $i++):
                $day = date('Y-m-d', strtotime($today . " +" . $i . " days"));
            ?>
                <a href="Scheduling.php?court=<?php echo $court; ?>&accno=<?php echo $accno; ?>&date=<?php echo $day; ?>"
                   class="btn <?php echo ($day == $date) ? 'btn-warning' : 'btn-outline-warning'; ?>">
                    <?php echo date('D', strtotime($day)); ?><br><?php echo date('M j', strtotime($day)); ?>
                </a>
            <?php endfor; ?>
        </div>

        <form action="Booking.php" method="POST">
            <input type="hidden" name="court" value="<?php echo $court; ?>">
            <input type="hidden" name="date" value="<?php echo $date; ?>">

            <!--Time slots-->
            <?php
            $lastGroup = '';
            for ($h = $from; $h <= $to; $h++):
                $g = ($h < 6) ? 'Late Night' : (($h < 12) ? 'Morning' : (($h < 18) ? 'Afternoon' : 'Evening'));
                if ($g != $lastGroup) {
                    if ($lastGroup != '') echo '</div>';
                    echo '<h4 class="group">' . $g . '</h4><div class="slots">';
                    $lastGroup = $g;
                }
                $isTaken     = in_array($h, $taken);
                $text        = isset($info[$h]) ? $info[$h][0] : 'Available';
                $state       = isset($info[$h]) ? $info[$h][1] : 'free';
                $playersList = $roster[$h] ?? [];
            ?>
                <label class="slot <?php echo $state; ?>">
                    <input type="checkbox" name="hour[]" value="<?php echo $h; ?>" <?php if ($isTaken) echo 'disabled'; ?>>
                    <span class="time"><?php echo hourLabel($h); ?></span>
                    <span class="until">to <?php echo hourLabel(($h + 1) % 24); ?></span>
                    <span class="status"><?php echo htmlspecialchars($text); ?></span>
                    <?php if (!empty($playersList)): ?>
                        <ul class="roster">
                            <?php foreach ($playersList as $person): ?>
                                <li><?php echo htmlspecialchars($person); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </label>
            <?php endfor; ?>
            </div>

            <!--Names of the other players-->
            <div id="guestBox" class="guest-box"></div>
            <!--Summary bar-->
            <div class="summary">
                <div class="stepper">
                    <span>Players</span>
                    <button type="button" onclick="changePlayers(-1)">-</button>
                    <input type="text" name="players" id="players" value="1" size="1" readonly>
                    <button type="button" onclick="changePlayers(1)">+</button>
                </div>

                <div class="types">
                    <label class="pill"><input type="radio" name="type" value="open" checked> Open Court</label>
                    <label class="pill"><input type="radio" name="type" value="closed"> Closed Court</label>
                </div>

                <div class="total">
                    Total: P<span id="total">0</span>
                    <?php if ($discount > 0): ?><small class="off">Member 20% off</small><?php endif; ?>
                </div>

                <input type="submit" value="Book Now" class="book">
            </div>
        </form>
    </main>

    <script>
    var dateLabel = <?php echo json_encode($dateLabel); ?>;
    var courtName = <?php echo json_encode($courtName); ?>;
    var rate = <?php echo $rate; ?>;
    var discount = <?php echo $discount; ?>;

    // ask before booking
    document.querySelector('form[action="Booking.php"]').addEventListener('submit', function (e) {
        var checked = document.querySelectorAll('input[name="hour[]"]:checked');

        if (checked.length === 0) {
            alert('Please pick at least one hour.');
            e.preventDefault();
            return;
        }

        var times = [];
        for (var i = 0; i < checked.length; i++) {
            times.push(checked[i].parentNode.querySelector('.time').textContent);
        }

        var type = document.querySelector('input[name="type"]:checked').value;
        var players = document.getElementById('players').value;
        var total = document.getElementById('total').textContent;

        var names = [];
        var guestBoxes = document.querySelectorAll('input[name="guest[]"]');
        for (var i = 0; i < guestBoxes.length; i++) {
            names.push(guestBoxes[i].value);
        }

        var message = 'Confirm your booking?\n\n' +
            'Court: ' + courtName + '\n' +
            'Date: ' + dateLabel + '\n' +
            'Time: ' + times.join(', ') + '\n' +
            'Players: ' + players + '\n' +
            (names.length > 0 ? 'With: ' + names.join(', ') + '\n' : '') +
            'Type: ' + (type === 'open' ? 'Open court' : 'Closed court') + '\n' +
            'Total: P' + total;

        if (!confirm(message)) {
            e.preventDefault(); // they pressed Cancel, so nothing is booked
        }
    });

    function updateTotal() {
        var hours = document.querySelectorAll('input[type=checkbox]:checked').length;
        var players = parseInt(document.getElementById('players').value, 10);
        var total = hours * rate * players * (1 - discount);
        document.getElementById('total').textContent = Math.round(total * 100) / 100;
    }

        // shows one name box for every extra player
    function showGuestFields() {
        var players = parseInt(document.getElementById('players').value, 10);
        var box = document.getElementById('guestBox');

        // keep names that were already typed
        var old = box.querySelectorAll('input');
        var saved = [];
        for (var i = 0; i < old.length; i++) {
            saved.push(old[i].value);
        }

        box.innerHTML = '';
        if (players < 2) {
            return;
        }

        box.innerHTML = '<p class="guest-title">Who are you playing with? Type the names of the other ' + (players - 1) + ' player(s).</p>';

        for (var i = 0; i < players - 1; i++) {
            var input = document.createElement('input');
            input.type = 'text';
            input.name = 'guest[]';
            input.maxLength = 30;
            input.required = true;
            input.placeholder = 'Player ' + (i + 2) + ' name';
            input.value = saved[i] || '';
            box.appendChild(input);
        }
    }

    function changePlayers(n) {
        var p = document.getElementById('players');
        var v = parseInt(p.value, 10) + n;
        if (v >= 1 && v <= 4) {
            p.value = v;
            updateTotal();
            showGuestFields();
        }
    }

    var boxes = document.querySelectorAll('input[type=checkbox]');
    for (var i = 0; i < boxes.length; i++) {
        boxes[i].addEventListener('change', updateTotal);
    }
    </script>
</body>
</html>
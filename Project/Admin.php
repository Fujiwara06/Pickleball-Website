<?php
session_start();

// only admins allowed
if (!isset($_SESSION['isadmin']) || $_SESSION['isadmin'] != 1) {
    header("Location: Login.html");
    exit();
}

date_default_timezone_set('Asia/Manila');
$now = date('Y-m-d\TH:i:s');

$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = ["Database" => "DLSU", "Uid" => "", "PWD" => ""];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false)
    die(print_r(sqlsrv_errors(), true));

$courtNames = [
    1 => 'Pickleyard (Dasmariñas)',
    2 => 'Picklezone (Dasmariñas)',
    3 => 'Pickleplanet (Imus)',
    4 => 'Pickledrive (Imus)',
    5 => 'Pickleyard SOMO (Bacoor)',
    6 => 'Oasis Pickleball Court (Bacoor)',
];


// ---------- actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] == 'remove_booking') {
        $id = (int)$_POST['id'];
        sqlsrv_query($conn, "DELETE FROM BOOKINGS WHERE booking_id = '$id'");
    }

    if ($_POST['action'] == 'save_result') {
        $id     = (int)$_POST['id'];
        $result = $_POST['result'] ?? '';
        $score  = str_replace(' ', '', trim($_POST['score'] ?? ''));
        $error  = '';

        if (!in_array($result, ['', 'win', 'loss', 'draw'])) {
            $error = "Invalid result.";
        } elseif ($score !== '' && !preg_match('/^(\d{1,2})-(\d{1,2})$/', $score, $m)) {
            $error = "Score must look like 11-7.";
        } elseif ($score !== '' && $result === '') {
            $error = "Pick Win, Loss or Draw for that score.";
        } elseif ($score !== '') {
            if ($result == 'win' && !($m[1] > $m[2])) $error = "A win needs the first number to be higher (like 11-7).";
            if ($result == 'loss' && !($m[1] < $m[2])) $error = "A loss needs the first number to be lower (like 7-11).";
            if ($result == 'draw' && !($m[1] == $m[2])) $error = "A draw needs both numbers equal (like 10-10).";
        }

        if ($error == '') {
            $resSql = ($result === '') ? "NULL" : "'$result'";
            $scrSql = ($score === '') ? "NULL" : "'$score'";

            sqlsrv_query($conn,
                "UPDATE BOOKINGS SET result = $resSql, score = $scrSql WHERE booking_id = '$id' AND start_time < '$now'");
        } else {
            $_SESSION['flash'] = $error;
        }
    }

    if ($_POST['action'] == 'remove_members' && !empty($_POST['ids'])) {
        foreach ($_POST['ids'] as $id) {
            $id = (int)$id;
            sqlsrv_query($conn, "UPDATE ACCOUNTS SET ismember = 0 WHERE accno = '$id' AND isadmin = 0");
        }
    }

    if ($_POST['action'] == 'remove_users' && !empty($_POST['uids'])) {
        foreach ($_POST['uids'] as $id) {
            $id = (int)$id;

            $check = sqlsrv_query($conn, "SELECT accno FROM ACCOUNTS WHERE accno = '$id' AND isadmin = 0");
            if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) continue;

            sqlsrv_query($conn, "DELETE FROM BOOKINGS WHERE accno = '$id'");
            sqlsrv_query($conn, "DELETE FROM SUPPORT WHERE accno = '$id'");
            sqlsrv_query($conn, "DELETE FROM UPLOADS WHERE accno = '$id'");
            sqlsrv_query($conn, "DELETE FROM ACCOUNTS WHERE accno = '$id' AND isadmin = 0");
        }
    }

    if ($_POST['action'] == 'clear_inquiries' && !empty($_POST['qids'])) {
        foreach ($_POST['qids'] as $id) {
            $id = (int)$id;
            sqlsrv_query($conn, "DELETE FROM INQUIRY WHERE inquiryid = '$id'");
        }
    }

    // Add Court
    if ($_POST['action'] == 'add_court') {
        $cname    = str_replace("'", "''", trim($_POST['court_name']));
        $city     = str_replace("'", "''", trim($_POST['city']));
        $location = str_replace("'", "''", trim($_POST['location']));
        $rate     = (int)$_POST['rate'];
        $hours    = str_replace("'", "''", trim($_POST['hours']));
        $status   = str_replace("'", "''", trim($_POST['status']));
        $imgPath  = 'images/Project/Dasmarinas1.jpeg';

        if (isset($_FILES['court_image']) && $_FILES['court_image']['error'] == 0) {
            $dest = "images/Project/";
            if (!is_dir($dest)) mkdir($dest, 0777, true);

            $fname = time() . "_" . basename($_FILES['court_image']['name']);
            $target = $dest . $fname;
            $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));

            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                if (move_uploaded_file($_FILES['court_image']['tmp_name'], $target)) {
                    $imgPath = $target;
                }
            }
        }

        sqlsrv_query($conn,
            "INSERT INTO COURTS (court_name, city, location, rate, hours, status, image)
             VALUES ('$cname', '$city', '$location', '$rate', '$hours', '$status', '$imgPath')");
    }

    // Remove Court
    if ($_POST['action'] == 'remove_court') {
        $cid = (int)$_POST['court_id'];
        sqlsrv_query($conn, "DELETE FROM COURTS WHERE court_id = '$cid'");
    }

    header("Location: Admin.php");
    exit();
}


// ---------- data ----------
$r = sqlsrv_query($conn, "SELECT COUNT(*) AS n FROM ACCOUNTS WHERE isadmin = 0");
$users = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC)['n'];

$r = sqlsrv_query($conn, "SELECT COUNT(*) AS n FROM ACCOUNTS WHERE ismember = 1 AND isadmin = 0");
$memberCount = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC)['n'];

// All courts
$allCourts = sqlsrv_query($conn, "SELECT * FROM COURTS ORDER BY court_id");

if ($allCourts === false) {
    die(print_r(sqlsrv_errors(), true));
}

// upcoming bookings
$sql = "SELECT B.booking_id, B.court_id, B.start_time, B.court_type, B.players, A.username
        FROM BOOKINGS B
        LEFT JOIN ACCOUNTS A ON B.accno = A.accno
        WHERE B.start_time >= '$now'
        ORDER BY B.start_time";
$bookings = sqlsrv_query($conn,$sql);
if ($bookings === false) die(print_r(sqlsrv_errors(), true));

// past games: one row per player booking, latest 50
$sql = "SELECT TOP 50 B.booking_id, B.court_id, B.start_time, B.court_type, B.result, B.score, A.username
        FROM BOOKINGS B
        LEFT JOIN ACCOUNTS A ON B.accno = A.accno
        WHERE B.start_time < '$now' AND B.start_time >= '20000101'
        ORDER BY B.start_time DESC, B.court_id";
$past = sqlsrv_query($conn,$sql);
if ($past === false) die(print_r(sqlsrv_errors(), true));

$members = sqlsrv_query($conn, "SELECT accno, username, firstname, lastname, city, profilepic
                                FROM ACCOUNTS WHERE ismember = 1 AND isadmin = 0 ORDER BY username");

$allUsers = sqlsrv_query($conn, "SELECT accno, username, firstname, lastname, city, profilepic, ismember
                                 FROM ACCOUNTS WHERE isadmin = 0 ORDER BY username");

$messages = sqlsrv_query($conn, "SELECT S.subject, S.message, S.creationtime, A.username
                                 FROM SUPPORT S JOIN ACCOUNTS A ON S.accno = A.accno
                                 ORDER BY S.creationtime DESC");

$inquiries = sqlsrv_query($conn, "SELECT inquiryid, name, email, contact_no, inquiry
                                  FROM INQUIRY ORDER BY inquiryid DESC");
if ($inquiries === false) die(print_r(sqlsrv_errors(), true));

$flash =$_SESSION['flash'] ?? '';
unset($_SESSION['flash']);


?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Admin.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="Admin.php">Pick-Le A Yard</a>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="Project.html">Log out</a></li>
            </ul>
        </div>
    </nav>

    <header>
        <h1>Admin</h1>
    </header>

    <main class="admin-wrap">
        <?php if ($flash): ?>
            <fieldset class="flash-box"><p><b><?php echo htmlspecialchars($flash); ?></b></p></fieldset>
        <?php endif; ?>

        <div class="admin-grid">
            <!-- Left column: Overview + Upcoming Bookings + Members -->
            <div class="admin-col">
                <fieldset>
                    <legend>1.) Overview</legend>
                    <div class="wire-row"><span>Users</span><b><?php echo $users; ?></b></div>
                    <div class="wire-row"><span>Members</span><b><?php echo $memberCount; ?></b></div>
                </fieldset>

                <fieldset>
                    <legend>2.) Upcoming Bookings</legend>
                    <?php $any = false; while ($b = sqlsrv_fetch_array($bookings, SQLSRV_FETCH_ASSOC)):$any = true; ?>
                        <form method="POST" class="row-item" onsubmit="return confirm('Remove this player from the play?');">
                            <span>
                                <b>@<?php echo htmlspecialchars($b['username'] ?? 'unknown'); ?></b><br>
                                <small>
                                    <?php echo $courtNames[$b['court_id']] ?? 'Court ' .$b['court_id']; ?> ·
                                    <?php echo ($b['start_time'] instanceof DateTime) ? $b['start_time']->format('D, M j g:i A') :$b['start_time']; ?> ·
                                    <?php echo htmlspecialchars($b['court_type'] ?? 'open'); ?> ·
                                    <?php echo $b['players'] ?? 1; ?>p
                                </small>
                            </span>
                            <input type="hidden" name="action" value="remove_booking">
                            <input type="hidden" name="id" value="<?php echo $b['booking_id']; ?>">
                            <button type="submit" class="small-btn danger">Remove</button>
                        </form>
                    <?php endwhile; ?>
                    <?php if (!$any) echo "<p class='empty-msg'>No upcoming bookings.</p>"; ?>
                </fieldset>

                <form method="POST" onsubmit="return confirm('Remove the selected memberships?');">
                    <input type="hidden" name="action" value="remove_members">
                    <fieldset>
                        <legend>4.) Members</legend>

                        <?php $any = false; while ($m = sqlsrv_fetch_array($members, SQLSRV_FETCH_ASSOC)):$any = true; ?>
                            <label class="member-row">
                                <input type="checkbox" name="ids[]" value="<?php echo $m['accno']; ?>">
                                <img src="<?php echo htmlspecialchars($m['profilepic'] ?? ''); ?>" onerror="this.src='images/default-avatar.png'" alt="">
                                <span class="who">
                                    <b>@<?php echo htmlspecialchars($m['username']); ?></b>
                                    <small><?php echo htmlspecialchars($m['firstname'] . ' ' . $m['lastname']); ?> · <?php echo htmlspecialchars($m['city']); ?></small>
                                </span>
                            </label>
                        <?php endwhile; ?>

                        <?php if (!$any): ?>
                            <p class="empty-msg">No members yet.</p>
                        <?php else: ?>
                            <div class="member-actions">
                                <label class="select-all"><input type="checkbox" onclick="toggleAll(this, 'ids[]')"> Select all</label>
                                <button type="submit" class="small-btn danger">Remove</button>
                            </div>
                        <?php endif; ?>
                    </fieldset>
                </form>
            </div>

            <!-- Right column: Past Games -->
            <div class="admin-col">
                <fieldset>
                    <legend>3.) Past Games</legend>
                    <p class="sub-note">Pick Win, Loss or Draw for each player, then press Save.</p>

                    <div class="scroll-list">
                        <?php $any = false; while ($g = sqlsrv_fetch_array($past, SQLSRV_FETCH_ASSOC)):$any = true; ?>
                            <div class="row-item">
                                <span class="match-info">
                                    <b>@<?php echo htmlspecialchars($g['username'] ?? 'unknown'); ?></b> —
                                    <?php echo $courtNames[$g['court_id']] ?? 'Court ' .$g['court_id']; ?><br>
                                    <small>
                                        <?php echo ($g['start_time'] instanceof DateTime) ? $g['start_time']->format('D, M j, Y · g:i A') : $g['start_time']; ?>
                                        · <?php echo htmlspecialchars($g['court_type'] ?? 'open'); ?> court
                                    </small>
                                </span>
                                <form method="POST" class="score-form">
                                    <input type="hidden" name="action" value="save_result">
                                    <input type="hidden" name="id" value="<?php echo $g['booking_id']; ?>">
                                    <select name="result">
                                        <option value="">No result</option>
                                        <option value="win"  <?php if ($g['result'] == 'win')  echo 'selected'; ?>>Win</option>
                                        <option value="loss" <?php if ($g['result'] == 'loss') echo 'selected'; ?>>Loss</option>
                                        <option value="draw" <?php if ($g['result'] == 'draw') echo 'selected'; ?>>Draw</option>
                                    </select>
                                    <input type="text" name="score" maxlength="5" placeholder="0-0" value="<?php echo htmlspecialchars($g['score'] ?? ''); ?>">
                                    <button type="submit" class="small-btn">Save</button>
                                </form>
                            </div>
                        <?php endwhile; ?>
                        <?php if (!$any) echo "<p class='empty-msg'>No past games yet.</p>"; ?>
                    </div>
                </fieldset>
            </div>

            <!-- Full width: Users -->
            <div class="span-2">
                <form method="POST" onsubmit="return confirm('Delete the selected accounts? This also deletes their bookings and support messages and cannot be undone.');">
                    <input type="hidden" name="action" value="remove_users">
                    <fieldset>
                        <legend>5.) Users</legend>

                        <div class="users-list">
                            <?php $any = false; while ($u = sqlsrv_fetch_array($allUsers, SQLSRV_FETCH_ASSOC)):$any = true; ?>
                                <label class="member-row">
                                    <input type="checkbox" name="uids[]" value="<?php echo $u['accno']; ?>">
                                    <img src="<?php echo htmlspecialchars($u['profilepic'] ?? ''); ?>" onerror="this.src='images/default-avatar.png'" alt="">
                                    <span class="who">
                                        <b>@<?php echo htmlspecialchars($u['username']); ?><?php if ($u['ismember'] == 1) echo ' ★'; ?></b>
                                        <small><?php echo htmlspecialchars($u['firstname'] . ' ' . $u['lastname']); ?> · <?php echo htmlspecialchars($u['city']); ?></small>
                                    </span>
                                </label>
                            <?php endwhile; ?>
                        </div>

                        <?php if (!$any): ?>
                            <p class="empty-msg">No users yet.</p>
                        <?php else: ?>
                            <div class="member-actions">
                                <label class="select-all"><input type="checkbox" onclick="toggleAll(this, 'uids[]')"> Select all</label>
                                <button type="submit" class="small-btn danger">Delete accounts</button>
                            </div>
                        <?php endif; ?>
                    </fieldset>
                </form>
            </div>
        </div>

        <!-- Bottom two-column row: Support + Inquiries -->
        <div class="admin-bottom">
            <fieldset>
                <legend>6.) Support</legend>
                <?php $any = false; while ($m = sqlsrv_fetch_array($messages, SQLSRV_FETCH_ASSOC)):$any = true; ?>
                    <div class="wire-row msg-row">
                        <div>
                            <b><?php echo htmlspecialchars($m['subject']); ?></b>
                            <small>from @<?php echo htmlspecialchars($m['username']); ?> · <?php echo ($m['creationtime'] instanceof DateTime) ? $m['creationtime']->format('M j, g:i A') :$m['creationtime']; ?></small><br>
                            <span><?php echo htmlspecialchars($m['message']); ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php if (!$any) echo "<p class='empty-msg'>No messages.</p>"; ?>
            </fieldset>

            <form method="POST" onsubmit="return confirm('Clear the selected inquiries?');">
                <input type="hidden" name="action" value="clear_inquiries">
                <fieldset>
                    <legend>7.) Inquiries</legend>

                    <?php $any = false; while ($q = sqlsrv_fetch_array($inquiries, SQLSRV_FETCH_ASSOC)):$any = true; ?>
                        <label class="member-row">
                            <input type="checkbox" name="qids[]" value="<?php echo $q['inquiryid']; ?>">
                            <span class="who">
                                <b><?php echo htmlspecialchars($q['name']); ?></b>
                                <small><?php echo htmlspecialchars($q['email']); ?> · <?php echo htmlspecialchars($q['contact_no']); ?></small>
                                <span><?php echo htmlspecialchars($q['inquiry']); ?></span>
                            </span>
                        </label>
                    <?php endwhile; ?>

                    <?php if (!$any): ?>
                        <p class="empty-msg">No inquiries.</p>
                    <?php else: ?>
                        <div class="member-actions">
                            <label class="select-all"><input type="checkbox" onclick="toggleAll(this, 'qids[]')"> Select all</label>
                            <button type="submit" class="small-btn danger">Clear selected</button>
                        </div>
                    <?php endif; ?>
                </fieldset>
            </form>
        </div>
    </main>

    <script>
    function toggleAll(box, name) {
        var boxes = document.getElementsByName(name);
        for (var i = 0; i < boxes.length; i++) {
            boxes[i].checked = box.checked;
        }
    }
    </script>
    <fieldset>
    <legend>8.) Manage Courts</legend>

    <form method="POST" enctype="multipart/form-data" class="mb-3">
        <input type="hidden" name="action" value="add_court">
        <div class="row g-2">
            <div class="col-md-4"><input type="text" name="court_name" placeholder="Court Name (e.g. PICKLEYARD)" required></div>
            <div class="col-md-4"><input type="text" name="city" placeholder="City (e.g. Bacoor)" required></div>
            <div class="col-md-4"><input type="number" name="rate" placeholder="Rate (e.g. 200)" required></div>
            <div class="col-md-6"><input type="text" name="location" placeholder="Full Address / Location" required></div>
            <div class="col-md-3"><input type="text" name="hours" placeholder="Hours (e.g. 7AM - 12AM)" required></div>
            <div class="col-md-3"><input type="text" name="status" value="Open" placeholder="Status" required></div>
            <div class="col-md-8"><input type="file" name="court_image" accept="image/*"></div>
            <div class="col-md-4 text-end"><button type="submit" class="small-btn">Add Court</button></div>
        </div>
    </form>

    <?php while ($c = sqlsrv_fetch_array($allCourts, SQLSRV_FETCH_ASSOC)): ?>
        <form method="POST" class="row-item" onsubmit="return confirm('Remove this court?');">
            <span>
                <b><?php echo htmlspecialchars($c['court_name']); ?></b> (<?php echo htmlspecialchars($c['city']); ?>) — P<?php echo (int)$c['rate']; ?><br>
                <small><?php echo htmlspecialchars($c['location']); ?> · <?php echo htmlspecialchars($c['hours']); ?> · <?php echo htmlspecialchars($c['status']); ?></small>
            </span>
            <input type="hidden" name="action" value="remove_court">
            <input type="hidden" name="court_id" value="<?php echo $c['court_id']; ?>">
            <button type="submit" class="small-btn danger">Remove</button>
        </form>
    <?php endwhile; ?>
</fieldset>
</body>
</html>
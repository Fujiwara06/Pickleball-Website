<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once 'rating.php';

$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn == false)
    die(print_r(sqlsrv_errors(), true));

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno = $_SESSION['accno'];

// Handle File Upload
if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $destination = "images/Project/Profile/";
    if (!is_dir($destination)) {
        mkdir($destination, 0777, true);
    }
    $filename = basename($_FILES['photo']['name']);
    $targetfilepath = $destination . $filename;
    $allowfile = array('jpg', 'jpeg', 'png', 'gif', 'webp');
    $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

    if (in_array(strtolower($filetype), $allowfile)) {
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetfilepath)) {
            $sql = "UPDATE ACCOUNTS SET profilepic = '$targetfilepath' WHERE accno = '$accno'";
            $answer = sqlsrv_query($conn, $sql);

            if ($answer) {
                header("Location: Profile.php");
                exit();
            } else {
                die(print_r(sqlsrv_errors(), true));
            }
        }
    }
}

// ---------- Account details ----------
$sql  = "SELECT username, email, firstname, lastname, mobilenumber,
                birthdate, country, city, shortbio, profilepic, sports
         FROM ACCOUNTS WHERE accno = '$accno'";
$res  = sqlsrv_query($conn, $sql);
if ($res === false) die(print_r(sqlsrv_errors(), true));
$user = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if (!$user) {
    header("Location: Login.html");
    exit();
}

// ---------- Rating ----------
$rd         = ratingsFor($conn, $accno)[$accno] ?? null;
$rating     = $rd['rating'] ?? null;
$ratedGames = $rd['games'] ?? 0;

// ---------- Game history (my bookings whose hour already started) ----------
$courtNames = [
    1 => 'Pickleyard (Dasmariñas)',
    2 => 'Picklezone (Dasmariñas)',
    3 => 'Pickleplanet (Imus)',
    4 => 'Pickledrive (Imus)',
    5 => 'Pickleyard SOMO (Bacoor)',
    6 => 'Oasis Pickleball Court (Bacoor)',
];

$now = date('Y-m-d\TH:i:s');
$sql = "SELECT court_id, start_time, court_type, players, result, score
        FROM BOOKINGS
        WHERE accno = '$accno' AND start_time < '$now' AND start_time >= '20000101'
        ORDER BY start_time DESC";
$res = sqlsrv_query($conn, $sql);
if ($res === false) die(print_r(sqlsrv_errors(), true));

$games  = [];
$wins   = 0;
$losses = 0;
$draws  = 0;
while ($g = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) {
    $games[] = $g;
    if ($g['result'] == 'win')  $wins++;
    if ($g['result'] == 'loss') $losses++;
    if ($g['result'] == 'draw') $draws++;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Profile.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
    <style>
        .profile-pic {
            width: 160px; height: 160px;
            object-fit: cover; border-radius: 50%;
            border: 3px solid #dee2e6;
        }
    </style>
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
                            <li><a class="dropdown-item" href="Project.php">Log out</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="Support.php">Support</a>
                    </li>
                </ul>
                <form class="d-flex ms-auto" action="Search.php" method="GET">
                    <input class="form-control me-2" type="search" name="q" placeholder="Search courts, support, profile" aria-label="Search" required>
                    <button class="btn btn-sport-search" type="submit">Search</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <div class="row g-4">

            <!-- Left: photo + upload -->
            <div class="col-md-4 text-center">
                <img src="<?php echo htmlspecialchars($user['profilepic'] ?? ''); ?>" onerror="this.src='images/default-avatar.png'" class="profile-pic mb-3" alt="Profile photo">
                <h4>@<?php echo htmlspecialchars($user['username']); ?></h4>
                <p class="text-muted"><?php echo htmlspecialchars($user['shortbio'] ?? ''); ?></p>

                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="photo" accept="image/*" class="form-control mb-2" required>
                    <button type="submit" class="btn btn-primary btn-sm">Upload Photo</button>
                </form>
                <a href="EditProfile.php" class="btn btn-outline-secondary btn-sm mt-3">Edit Profile</a>
            </div>

            <!-- Right: details + rating + history -->
            <div class="col-md-8">
                <h3>My Profile</h3>
                <table class="table">
                    <tr><th style="width:35%">Name</th>
                        <td><?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?></td></tr>
                    <tr><th>Email</th>
                        <td><?php echo htmlspecialchars($user['email']); ?></td></tr>
                    <tr><th>Mobile Number</th>
                        <td><?php echo htmlspecialchars($user['mobilenumber']); ?></td></tr>
                    <tr><th>Birthdate</th>
                        <td><?php echo htmlspecialchars(($user['birthdate'] instanceof DateTime) ? $user['birthdate']->format('Y-m-d') : ($user['birthdate'] ?? '')); ?></td></tr>
                    <tr><th>Location</th>
                        <td><?php echo htmlspecialchars($user['city'] . ', ' . $user['country']); ?></td></tr>
                    <tr><th>Preferred Sports</th>
                        <td><?php echo htmlspecialchars($user['sports'] ?? ''); ?></td></tr>
                    <tr><th>Skill Level</th>
                        <td><?php echo ($rating === null) ? 'No rating' : tierName($rating) . ' (' . number_format($rating, 1) . ')'; ?></td></tr>
                </table>

                <h3 class="history-title">Skill Rating</h3>
                <div class="rating-box">
                    <?php if ($rating === null): ?>
                        <div class="rating-top">
                            <span class="rating-num none">No rating</span>
                        </div>
                        <p class="history-note">You get your first rating after a game with a score. Everyone starts at <?php echo number_format(START_RATING, 1); ?>.</p>
                    <?php else: ?>
                        <div class="rating-top">
                            <span class="rating-num"><?php echo number_format($rating, 1); ?></span>
                            <span class="tier-badge"><?php echo tierName($rating); ?></span>
                        </div>
                        <div class="rating-bar"><span style="width: <?php echo ($rating - MIN_RATING) / (MAX_RATING - MIN_RATING) * 100; ?>%"></span></div>
                        <div class="rating-scale">
                            <small>1 Beginner</small>
                            <small>2 Novice</small>
                            <small>3 Experienced</small>
                            <small>4 Veteran</small>
                            <small>5 Master</small>
                        </div>
                        <p class="history-note">Based on <?php echo $ratedGames; ?> scored game(s).</p>
                    <?php endif; ?>
                    <p class="history-note">Each point you score adds <?php echo POINT_GAIN; ?>; each point your opponent scores removes <?php echo POINT_LOSS; ?>.</p>
                </div>

                <h3 class="history-title">Game History</h3>
                <div class="history-box">
                    <div class="history-summary">
                        <span>Played <b><?php echo count($games); ?></b></span>
                        <span>Wins <b class="w"><?php echo $wins; ?></b></span>
                        <span>Losses <b class="l"><?php echo $losses; ?></b></span>
                        <span>Draws <b class="d"><?php echo $draws; ?></b></span>
                    </div>

                    <div class="history-list">
                        <?php if (!$games): ?>
                            <p class="history-empty">No past games yet. Book a court and your games will show up here once they are played.</p>
                        <?php endif; ?>

                        <?php foreach ($games as $g): ?>
                            <div class="history-item">
                                <div>
                                    <b><?php echo $courtNames[$g['court_id']] ?? 'Court ' . $g['court_id']; ?></b><br>
                                    <small>
                                        <?php echo ($g['start_time'] instanceof DateTime) ? $g['start_time']->format('D, M j, Y · g:i A') : $g['start_time']; ?>
                                        · <?php echo htmlspecialchars($g['court_type'] ?? 'open'); ?> court
                                        · <?php echo $g['players'] ?? 1; ?> player(s)
                                    </small>
                                </div>
                                <div class="result-box">
                                    <?php if (!empty($g['score'])): ?>
                                        <span class="score-text"><?php echo htmlspecialchars($g['score']); ?></span>
                                    <?php endif; ?>

                                    <?php if ($g['result'] == 'win'): ?>
                                        <span class="result-badge win">Win</span>
                                    <?php elseif ($g['result'] == 'loss'): ?>
                                        <span class="result-badge loss">Loss</span>
                                    <?php elseif ($g['result'] == 'draw'): ?>
                                        <span class="result-badge draw">Draw</span>
                                    <?php else: ?>
                                        <span class="result-badge none">No result yet</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <p class="history-note">Results and scores are entered by the admin after each game.</p>
                </div>
            </div>

        </div>
    </main>
</body>
</html>
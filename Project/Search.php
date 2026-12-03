<?php
session_start();

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno = $_SESSION['accno'];

$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
$connectionOptions = ["Database" => "DLSU", "Uid" => "", "PWD" => ""];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false)
    die(print_r(sqlsrv_errors(), true));

$q = trim($_GET['q'] ?? '');

// pages people can search for (title, link, words that match it)
$pages = [
    ['Courts',        "Courts.php?accno=$accno",       'courts book booking reserve play schedule'],
    ['My Profile',    'Profile.php',                   'profile account photo picture details'],
    ['Edit Profile',  'EditProfile.php',               'edit profile username email mobile city bio password change'],
    ['Communities',   "Communities.php?accno=$accno",  'communities players people members community'],
    ['Support',       'Support.php',                   'support help faq contact message problem'],
    ['Membership',    'Membership.php',                'membership member discount join 20 off'],
];

// courts (same as the Courts page)
$courts = [
    [1, 'Pickleyard',               'Dasmariñas', "AON Warehouse, Governor's Drive, Sampaloc Uno, Dasmariñas", 100, '7AM - 12AM'],
    [2, 'Picklezone',               'Dasmariñas', 'The Picklezone Leisure Hub, Unit 24 Aguinaldo Commercial Complex, Dasmariñas', 200, '6AM - 12AM'],
    [3, 'Pickleplanet',             'Imus',       'Anabu II-E Aguinaldo Highway, Imus Cavite', 200, '24 hours'],
    [4, 'Pickledrive',              'Imus',       'Total Gas Station Buhay na Tubig, Imus', 110, '6AM - 12AM'],
    [5, 'Pickleyard SOMO',          'Bacoor',     'The Pickle Yard SOMO, 2nd Floor, BPO Vista Mall, Daang Hari Road, Bacoor', 300, '7AM - 12AM'],
    [6, 'Oasis Pickleball Court',   'Bacoor',     '1 Subdivision, Blk 8 Lot 12 Guava Drive San Miguel, Molino - Paliparan Rd, Bacoor, Cavite', 500, '12NN - 9PM'],
];

// accents don't matter: Dasmariñas matches "dasmarinas"
function plain($s) {
    return strtolower(str_replace(['ñ', 'Ñ'], 'n', $s));
}

$foundPages = [];
$foundCourts = [];
$foundPlayers = [];

if ($q != '') {
    $needle = plain($q);

    foreach ($pages as $p) {
        if (strpos(plain($p[0] . ' ' . $p[2]), $needle) !== false) $foundPages[] = $p;
    }

    foreach ($courts as $c) {
        if (strpos(plain($c[1] . ' ' . $c[2] . ' ' . $c[3]), $needle) !== false) $foundCourts[] = $c;
    }

    $sql = "SELECT username, city, shortbio, profilepic FROM ACCOUNTS
            WHERE accno <> ? AND isadmin = 0 AND username LIKE ? ORDER BY username";
    $res = sqlsrv_query($conn, $sql, [$accno, '%' . $q . '%']);
    if ($res === false) die(print_r(sqlsrv_errors(), true));
    while ($row = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) $foundPlayers[] = $row;
}

$total = count($foundPages) + count($foundCourts) + count($foundPlayers);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Support.css">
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
                            <li><a class="dropdown-item" href="logout.php">Log out</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="Support.php">Support</a>
                    </li>
                </ul>
                <form class="d-flex ms-auto" action="Search.php" method="GET">
                    <input class="form-control me-2" type="search" name="q" placeholder="Search courts, support, profile" aria-label="Search" value="<?php echo htmlspecialchars($q); ?>" required>
                    <button class="btn btn-sport-search" type="submit">Search</button>
                </form>
            </div>
        </div>
    </nav>

    <header>
        <h1>Search</h1>
    </header>

    <main>
        <?php if ($q == ''): ?>
            <fieldset>
                <p>Type something in the search box, like a court name, a city, "support" or a player's username.</p>
            </fieldset>

        <?php elseif ($total == 0): ?>
            <fieldset>
                <p>No results for <b><?php echo htmlspecialchars($q); ?></b>. Try a court name, a city, or "support".</p>
            </fieldset>

        <?php else: ?>
            <p class="result-count"><?php echo $total; ?> result(s) for <b><?php echo htmlspecialchars($q); ?></b></p>

            <?php if ($foundCourts): ?>
                <fieldset>
                    <legend>Courts</legend>
                    <?php foreach ($foundCourts as $c): ?>
                        <div class="row-item">
                            <span>
                                <b><?php echo htmlspecialchars($c[1]); ?></b> (<?php echo htmlspecialchars($c[2]); ?>)<br>
                                <small><?php echo htmlspecialchars($c[3]); ?></small><br>
                                <small>P<?php echo $c[4]; ?> per hour · <?php echo $c[5]; ?></small>
                            </span>
                            <a href="Scheduling.php?court=<?php echo $c[0]; ?>&accno=<?php echo $accno; ?>" class="small-btn">Book</a>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>

            <?php if ($foundPages): ?>
                <fieldset>
                    <legend>Pages</legend>
                    <?php foreach ($foundPages as $p): ?>
                        <div class="row-item">
                            <span><b><?php echo $p[0]; ?></b></span>
                            <a href="<?php echo $p[1]; ?>" class="small-btn">Open</a>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>

            <?php if ($foundPlayers): ?>
                <fieldset>
                    <legend>Players</legend>
                    <?php foreach ($foundPlayers as $pl):
                        $pic = !empty($pl['profilepic']) ? $pl['profilepic'] : "images/default-avatar.png"; ?>
                        <div class="member-row">
                            <img src="<?php echo htmlspecialchars($pic); ?>" alt="">
                            <span class="who">
                                <b>@<?php echo htmlspecialchars($pl['username']); ?></b>
                                <small><?php echo htmlspecialchars($pl['city']); ?><?php if (!empty($pl['shortbio'])) echo ' · ' . htmlspecialchars($pl['shortbio']); ?></small>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
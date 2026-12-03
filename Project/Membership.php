<?php
session_start();
$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false)
    die(print_r(sqlsrv_errors(), true));

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno   = $_SESSION['accno'];
$isadmin = (isset($_SESSION['isadmin']) && $_SESSION['isadmin'] == 1);

// pressed Join (regular users)
if (isset($_POST['join']) && !$isadmin) {
    $sql = "UPDATE ACCOUNTS SET ismember = 1 WHERE accno = '$accno'";
    $result = sqlsrv_query($conn, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));

    header("Location: Main.php?accno=" . $accno);
    exit();
}

// pressed Remove (admin only)
if (isset($_POST['remove']) && $isadmin) {
    $id = $_POST['id'] ?? '';
    $sql = "UPDATE ACCOUNTS SET ismember = 0 WHERE accno = '$id'";
    $result = sqlsrv_query($conn, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));

    header("Location: Membership.php");
    exit();
}

if ($isadmin) {
    // admin: list of all members
    $sql = "SELECT accno, username, firstname, lastname, city
            FROM ACCOUNTS WHERE ismember = 1 AND isadmin = 0 ORDER BY username";
    $members = sqlsrv_query($conn, $sql);
    if ($members === false)
        die(print_r(sqlsrv_errors(), true));
} else {
    // regular user: own status
    $sql = "SELECT ismember FROM ACCOUNTS WHERE accno = '$accno'";
    $result = sqlsrv_query($conn, $sql);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));
    $row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    $ismember = $row['ismember'] ?? 0;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Support.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</head>
<body>
    <!-- Nav bar -->
    <nav class="navbar navbar-expand-lg bg-light">
        <div class="container-fluid">
            <?php if ($isadmin): ?>
                <a class="navbar-brand" href="Admin.php">Pick-Le A Yard</a>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="Admin.php">Admin</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Log out</a></li>
                </ul>
            <?php else: ?>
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
                                <li><a class="dropdown-item" href="Main.php">Log out</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="Support.php">Support</a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    <form class="d-flex ms-auto" action="Search.php" method="GET">
        <input class="form-control me-2" type="search" name="q" placeholder="Search courts, support, profile" aria-label="Search" required>
        <button class="btn btn-sport-search" type="submit">Search</button>
    </form>
    </nav>

    <header>
        <h1>Membership</h1>
    </header>

    <main>
        <?php if ($isadmin): ?>

            <fieldset>
                <legend>Members</legend>
                <?php $any = false; while ($m = sqlsrv_fetch_array($members, SQLSRV_FETCH_ASSOC)): $any = true; ?>
                    <form method="POST" class="row-item" onsubmit="return confirm('Remove this membership?');">
                        <span>
                            <b>@<?php echo htmlspecialchars($m['username']); ?></b>
                            - <?php echo htmlspecialchars($m['firstname'] . ' ' . $m['lastname']); ?>
                            (<?php echo htmlspecialchars($m['city']); ?>)
                        </span>
                        <input type="hidden" name="id" value="<?php echo $m['accno']; ?>">
                        <button type="submit" name="remove" class="small-btn danger">Remove</button>
                    </form>
                <?php endwhile; ?>
                <?php if (!$any) echo "<p>No members yet.</p>"; ?>
            </fieldset>

        <?php else: ?>

            <fieldset>
                <legend>1.) Perks</legend>
                <p><b>20% OFF</b> every court booking.</p>
                <p>The discount shows in your total when you book.</p>
            </fieldset>

            <form method="POST">
                <fieldset>
                    <legend>2.) Your Status</legend>
                    <?php if ($ismember == 1): ?>
                        <p><b>You are a member!</b> Enjoy 20% off.</p>
                    <?php else: ?>
                        <p>You are not a member yet.</p>
                    <?php endif; ?>
                </fieldset>

                <?php if ($ismember != 1): ?>
                    <button type="submit" name="join">Join Now</button>
                <?php endif; ?>
            </form>

        <?php endif; ?>
    </main>
</body>
</html>
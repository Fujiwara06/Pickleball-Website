<?php
session_start();
require_once 'rating.php';
$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) die(print_r(sqlsrv_errors(), true));

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno = $_SESSION['accno'];

$sql = "SELECT accno, username, city, shortbio, profilepic, sports FROM ACCOUNTS WHERE accno <> ? AND isadmin = 0 ORDER BY username";
$res = sqlsrv_query($conn, $sql, [$accno]);
if ($res === false) die(print_r(sqlsrv_errors(), true));

$ratings = ratingsFor($conn);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communities</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Communities.css">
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

    <main class="container py-4">
        <h3>Communities</h3>

        <div class="row g-3">
        <?php while ($p = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)):
            $pic = !empty($p['profilepic']) ? $p['profilepic'] : "images/default-avatar.png";
        ?>
            <div class="col-md-4">
                <div class="card p-3 text-center">
                    <img src="<?php echo htmlspecialchars($pic); ?>" width="80" height="80"
                         style="object-fit: cover; border-radius: 50%;" class="mx-auto mb-2" alt="">
                    <h5>@<?php echo htmlspecialchars($p['username']); ?></h5>
                    <small class="text-muted"><?php echo htmlspecialchars($p['city']); ?></small>
                    <?php $rt = $ratings[$p['accno']]['rating'] ?? null; ?>
                    <span class="rating-tag"><?php echo ($rt === null) ? 'Unrated' : number_format($rt, 1) . ' · ' . tierName($rt); ?></span>
                    <?php if (!empty($p['sports'])): ?>
                        <small class="sports-line"><?php echo htmlspecialchars(str_replace(',', ' · ', $p['sports'])); ?></small>
                    <?php endif; ?>
                    <p class="small mb-0"><?php echo htmlspecialchars($p['shortbio'] ?? ''); ?></p>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    </main>
</body>
</html>
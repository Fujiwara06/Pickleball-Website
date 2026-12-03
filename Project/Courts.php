<?php 
session_start();

if (isset($_SESSION['accno'])) {
    $accno = $_SESSION['accno'];
} elseif (isset($_GET['accno'])) {
    $accno = $_GET['accno'];
} else {
    header("Location: Login.html");
    exit();
}

$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = ["Database" => "DLSU", "Uid" => "", "PWD" => ""];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) die(print_r(sqlsrv_errors(), true));

$courts = sqlsrv_query($conn, "SELECT * FROM COURTS ORDER BY court_id");
if ($courts === false) die(print_r(sqlsrv_errors(), true));
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>PLAY TOGETHER</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
        <link rel="stylesheet" href="Courts.css">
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

    <!-- Cards -->
    <div class="container py-4">
        <div class="row row-cols-1 row-cols-md-3 g-4">
            <?php while ($c = sqlsrv_fetch_array($courts, SQLSRV_FETCH_ASSOC)): ?>
                <div class="col">
                    <div class="card h-100">
                        <img src="<?php echo htmlspecialchars($c['image'] ?: 'images/Project/Dasmarinas1.jpeg'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($c['court_name']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($c['court_name']); ?></h5>
                            <p class="card-text">
                                Location: <?php echo htmlspecialchars($c['location']); ?><br>
                                Rate: P<?php echo (int)$c['rate']; ?><br>
                                Operation Hours: <?php echo htmlspecialchars($c['hours']); ?><br>
                                Status: <?php echo htmlspecialchars($c['status']); ?>
                            </p>
                            <a href="Scheduling.php?court=<?php echo $c['court_id']; ?>&accno=<?php echo $accno; ?>" class="btn btn-warning">Book Now</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
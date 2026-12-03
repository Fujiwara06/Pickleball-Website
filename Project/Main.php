<?php
session_start();
$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn == false)
    die(print_r(sqlsrv_errors(), true));

if (!isset($_GET['accno']) || $_GET['accno'] == "") {
    header("Location: Login.html");
    exit();
}

$accno = $_GET['accno'];

$sql = "SELECT city FROM ACCOUNTS WHERE accno = '$accno'";
$result = sqlsrv_query($conn, $sql);
if ($result === false)
    die(print_r(sqlsrv_errors(), true));
$cityarray = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
$city = $cityarray['city'];

// replaces Ñ ñ in case user sql has ñ on Dasmarinas city, also lowercases all to easily match
$check = strtolower(trim($city));
$check = str_replace(["ñ", "Ñ"], "n", $check);
$check = preg_replace('/\s+city$/', '', $check);

// pick the city name and photos once
$cityname = "";
$img1 = "";
$img2 = "";
if ($check == "dasmarinas") {
    $cityname = "Dasmariñas";
    $img1 = "Dasmarinas1.jpeg";
    $img2 = "Dasmarinas2.jpg";
} elseif ($check == "imus") {
    $cityname = "Imus";
    $img1 = "Imus1.jpeg";
    $img2 = "Imus2.jpg";
} elseif ($check == "bacoor") {
    $cityname = "Bacoor";
    $img1 = "Bacoor1.jpeg";
    $img2 = "Baccor2.jpg";    
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pick-Le A Yard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Main.css">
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

    <header class="hero">
        <h2>More Dinks. Less Hassle.</h2>
        <h3>Simplifying every part of your pickleball experience.</h3>
        <div class="hero-buttons">
            <a href="Courts.php?accno=<?php echo $accno; ?>" class="btn-sport">Book a Court</a>
            <a href="Membership.php" class="btn-sport btn-light">Membership Trial</a>
        </div>
    </header>

    <section class="nearby">
        <div class="container">
            <div class="row align-items-center g-5">

                <?php if ($cityname != ""): ?>
                    <div class="col-md-6 main-image">
                        <div id="carouselExampleControls" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                <div class="carousel-item active">
                                    <img src="images/Project/<?php echo $img1; ?>" class="d-block w-100" alt="Photo 1">
                                </div>
                                <div class="carousel-item">
                                    <img src="images/Project/<?php echo $img2; ?>" class="d-block w-100" alt="Photo 2">
                                </div>
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleControls" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleControls" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6 text-center">
                        <p class="near-label">Near you</p>
                        <h3 class="city-title">Courts in <?php echo $cityname; ?></h3>
                        <a href="Courts.php?accno=<?php echo $accno; ?>" class="btn-sport">See All Courts</a>
                    </div>

                <?php else: ?>
                    <div class="col-12 text-center">
                        <h3 class="city-title">No nearby courts</h3>
                        <a href="Courts.php?accno=<?php echo $accno; ?>" class="btn-sport">See All Courts</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </section>
</body>
</html>
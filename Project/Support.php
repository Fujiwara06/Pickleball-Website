<?php
session_start();
$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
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
$accno = $_SESSION['accno'];

$message_sent = "";

if (isset($_POST['subject'])) {
    $subject = $_POST['subject'];
    $message = $_POST['message'];

    $sql = "INSERT INTO SUPPORT (accno, subject, message, creationtime) VALUES (?, ?, ?, GETDATE())";
    $result = sqlsrv_query($conn, $sql, [$accno, $subject, $message]);
    if ($result === false)
        die(print_r(sqlsrv_errors(), true));

    $message_sent = "Message sent. We'll get back to you soon.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support</title>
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


    <header>
        <h1>Support</h1>
    </header>

    <main>
        <fieldset>
            <legend>1.) FAQ</legend>

            <p><b>How do I book a court?</b><br>
            Go to Courts, pick a court and time, then confirm.</p>

            <p><b>Can I cancel or reschedule?</b><br>
            Yes, contact us at least 24 hours before your booking.</p>

            <p><b>What is the membership trial?</b><br>
            A short trial so you can try the courts before becoming a member.</p>
        </fieldset>

        <fieldset>
            <legend>2.) Contact Us</legend>
            <p>Email: support@pickleayard.com</p>
            <p>Hours: Mon to Sat, 8am to 8pm</p>
        </fieldset>

        <form method="POST">
            <fieldset>
                <legend>3.) Send a Message</legend>

                <p><?php echo $message_sent; ?></p>

                <label>Subject*</label>
                <input id="subject" name="subject" type="text" maxlength="100" required>
                <label>Message*</label>
                <textarea id="message" name="message" rows="4" cols="30" required></textarea>
            </fieldset>
            <button type="submit">Send</button>
        </form>
    </main>
</body>
</html>
<?php
session_start();
$serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
$connectionOptions = ["Database" => "DLSU", "Uid" => "", "PWD" => ""];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) die(print_r(sqlsrv_errors(), true));

if (!isset($_SESSION['accno'])) {
    header("Location: Login.html");
    exit();
}
$accno = $_SESSION['accno'];

function getUser($conn, $accno) {
    $sql = "SELECT username, email, firstname, lastname, mobilenumber,
                   birthdate, country, city, shortbio, sports
            FROM ACCOUNTS WHERE accno = '$accno'";
    $res = sqlsrv_query($conn, $sql);
    if ($res === false) die(print_r(sqlsrv_errors(), true));
    return sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);
}

$user = getUser($conn, $accno);
if (!$user) {
    header("Location: Login.html");
    exit();
}

$cities = ["Dasmarinas City", "Imus City", "Bacoor City"];
$allSports = ['Badminton', 'Pickleball', 'Tennis'];
if (!in_array($user['city'], $cities)) $cities[] = $user['city'];   // keep their current value valid

$errors = [];
$success = "";
$pwErrors = [];
$pwSuccess = "";

// form values (start from the database, replaced by what was typed if there's an error)
$v = [
    'username' => $user['username'],
    'email'    => $user['email'],
    'mobile'   => $user['mobilenumber'],
    'city'     => $user['city'],
    'bio'      => $user['shortbio'] ?? '',
    'sports'   => array_filter(explode(',', $user['sports'] ?? '')),
];

// ---------- Save profile details ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $v['username'] = trim($_POST['username']);
    $v['email']    = trim($_POST['email']);
    $v['mobile']   = trim($_POST['mobilenumber']);
    $v['city']     = $_POST['city'];
    $v['bio']      = trim($_POST['shortbio']);
    $postedSports = isset($_POST['sports']) ? $_POST['sports'] : array();
    $v['sports'] = array_values(array_intersect($postedSports, $allSports));
    $currentpw     = $_POST['current_password'];

    if ($v['username'] === '' || strlen($v['username']) < 3 || strlen($v['username']) > 30)
        $errors[] = "Username must be 3 to 30 characters.";
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL))
        $errors[] = "Please enter a valid email.";
    if (!preg_match('/^\+?[0-9]{10,13}$/', $v['mobile']))
        $errors[] = "Mobile number must be 10 to 13 digits.";
    if (!in_array($v['city'], $cities))
        $errors[] = "Please choose a valid city.";
    if (strlen($v['bio']) > 150)
        $errors[] = "Bio can be at most 150 characters.";

    if (!$errors) {
        // username already used by someone else?
        $res = sqlsrv_query($conn, "SELECT accno FROM ACCOUNTS WHERE username = '{$v['username']}' AND accno <> '$accno'");
        if (sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) $errors[] = "That username is already taken.";

        // email already used by someone else?
        $res = sqlsrv_query($conn, "SELECT accno FROM ACCOUNTS WHERE email = '{$v['email']}' AND accno <> '$accno'");
        if (sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) $errors[] = "That email is already registered.";
    }

    // changing email requires the current password
    if (!$errors && strtolower($v['email']) !== strtolower($user['email'])) {
        $res = sqlsrv_query($conn, "SELECT accno FROM ACCOUNTS WHERE accno = '$accno' AND password = '$currentpw'");
        if (!sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC))
            $errors[] = "Enter your current password to change your email.";
    }

    if (!$errors) {
        $sportsStr = implode(',', $v['sports']);
        $sql = "UPDATE ACCOUNTS
                SET username = '{$v['username']}', email = '{$v['email']}', mobilenumber = '{$v['mobile']}', city = '{$v['city']}', shortbio = '{$v['bio']}', sports = '$sportsStr'
                WHERE accno = '$accno'";
        $ok = sqlsrv_query($conn, $sql);
        if ($ok === false) die(print_r(sqlsrv_errors(), true));

        $_SESSION['username'] = $v['username'];
        $user = getUser($conn, $accno);
        $success = "Profile updated.";
    }
}

// ---------- Change password ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old     = $_POST['old_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $res = sqlsrv_query($conn, "SELECT accno FROM ACCOUNTS WHERE accno = '$accno' AND password = '$old'");
    if (!sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) $pwErrors[] = "Current password is incorrect.";
    if (strlen($new) < 6)                              $pwErrors[] = "New password must be at least 6 characters.";
    if ($new !== $confirm)                             $pwErrors[] = "New passwords do not match.";

    if (!$pwErrors) {
        $ok = sqlsrv_query($conn, "UPDATE ACCOUNTS SET password = '$new' WHERE accno = '$accno'");
        if ($ok === false) die(print_r(sqlsrv_errors(), true));
        $pwSuccess = "Password changed.";
    }
}

$birthdate = ($user['birthdate'] instanceof DateTime)
    ? $user['birthdate']->format('F j, Y')
    : $user['birthdate'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" href="Profile.css">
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

    <main class="container py-4" style="max-width: 720px;">
        <h3>Edit Profile</h3>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php foreach ($errors as $e): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>

        <form method="POST" class="mb-5">
            <!-- Locked fields -->
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" class="form-control" disabled
                       value="<?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname']); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Birthdate</label>
                <input type="text" class="form-control" disabled value="<?php echo htmlspecialchars($birthdate); ?>">
            </div>

            <!-- Editable fields -->
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required maxlength="30"
                       value="<?php echo htmlspecialchars($v['username']); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" required
                       value="<?php echo htmlspecialchars($v['email']); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="current_password">Current password <small class="text-muted">(only needed if you change your email)</small></label>
                <input type="password" id="current_password" name="current_password" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label" for="mobilenumber">Mobile Number</label>
                <input type="text" id="mobilenumber" name="mobilenumber" class="form-control" required
                       value="<?php echo htmlspecialchars($v['mobile']); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="city">City</label>
                <select id="city" name="city" class="form-select">
                    <?php foreach ($cities as $c): ?>
                        <option value="<?php echo htmlspecialchars($c); ?>" <?php echo ($c === $v['city']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Preferred sports</label>
                <div class="sport-pick">
                    <?php foreach ($allSports as $s): ?>
                        <label class="sport-chip">
                            <input type="checkbox" name="sports[]" value="<?php echo $s; ?>" <?php if (in_array($s, $v['sports'])) echo 'checked'; ?>>
                            <span><?php echo $s; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="shortbio">Short Bio</label>
                <textarea id="shortbio" name="shortbio" class="form-control" rows="3" maxlength="150"><?php echo htmlspecialchars($v['bio']); ?></textarea>
            </div>

            <button type="submit" name="save_profile" class="btn btn-primary">Save Changes</button>
            <a href="Profile.php" class="btn btn-outline-secondary">Back to Profile</a>
        </form>

        <!-- Change password -->
        <h4>Change Password</h4>
        <?php if ($pwSuccess): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($pwSuccess); ?></div>
        <?php endif; ?>
        <?php foreach ($pwErrors as $e): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label" for="old_password">Current password</label>
                <input type="password" id="old_password" name="old_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
            </div>
            <div class="mb-3">
                <label class="form-label" for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
        </form>
    </main>
</body>
</html>
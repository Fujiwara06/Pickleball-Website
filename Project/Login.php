<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serverName = "LAPTOP-PGUVAHM5\SQLEXPRESS";
    $connectionOptions = [
        "Database" => "DLSU",
        "Uid" => "",
        "PWD" => ""
    ];

    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if ($conn == false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $login    = $_POST['login'];
    $password = $_POST['password'];

    $sql   = "SELECT accno, username, isadmin FROM ACCOUNTS
              WHERE (email = '$login' OR username = '$login')
                AND password = '$password'";
                
    $query = sqlsrv_query($conn, $sql);
    if ($query === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC);

    if ($row) {
        $_SESSION['accno']    = $row['accno'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['isadmin']  = $row['isadmin'];

        if ($row['isadmin'] == 1) {
            header("Location: Admin.php");
        } else {
            header("Location: Main.php?accno=" . $row['accno']);
        }
        exit();
    } else {
        echo "<script>
                alert('Wrong email/username or password.');
                window.location.href = 'Login.html';
              </script>";
        exit();
    }
}
?>

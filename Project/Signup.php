<?php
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

$email = $_POST['email'];
$password = $_POST['password'];
$username = $_POST['username'];
$firstname = $_POST['firstname'];
$lastname = $_POST['lastname'];
$mobilenumber = $_POST['mobilenumber'];
$birthdate = $_POST['birthdate'];
$country = $_POST['country'];
$city = $_POST['city'];
$shortbio = $_POST['shortbio'];

// 1. CHECK FIRST: does email, username, or mobile number already exist?
$checkSql = "SELECT 1 FROM ACCOUNTS
             WHERE email = '$email'
                OR username = '$username'
                OR (mobilenumber = '$mobilenumber' AND mobilenumber <> '')";
$checkResult = sqlsrv_query($conn, $checkSql, array(), array("Scrollable" => SQLSRV_CURSOR_KEYSET));

if ($checkResult === false) {
    die(print_r(sqlsrv_errors(), true));
}

if (sqlsrv_has_rows($checkResult)) {
    echo "<script>
            alert('Email, username, or mobile number already exists!');
            window.location.href = 'Signup.html';
          </script>";
    exit();
}

// 2. ONLY INSERT if nothing matched
$sql = "INSERT INTO ACCOUNTS
        (email, password, username, firstname, lastname, mobilenumber, birthdate, country, city, shortbio)
        VALUES ('$email', '$password', '$username', '$firstname', '$lastname', '$mobilenumber', '$birthdate', '$country', '$city', '$shortbio')";

$result = sqlsrv_query($conn, $sql);

if ($result) {
    header("Location: Login.html");
    exit();
} else {
    die(print_r(sqlsrv_errors(), true));
}
?>
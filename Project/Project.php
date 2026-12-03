<?php

$serverName = "LAPTOP-PGUVAHM5\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn == false)
    die(print_r(sqlsrv_errors(), true));

$email= $_POST['email'];
$name = $_POST['name'];
$contact_no  = $_POST['contact_no'];
$inquiry = $_POST['inquiry'];

$sql = "INSERT INTO INQUIRY (email, name, contact_no, inquiry) VALUES ('$email','$name','$contact_no','$inquiry')";
$result = sqlsrv_query($conn, $sql);


if ($result === false) {
    die("INSERT FAILED: <pre>" . print_r(sqlsrv_errors(), true) . "</pre>");
} else{
    header("Location:Project.html");
}



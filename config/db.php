<?php

$host = "hayabusa.proxy.rlwy.net";
$user = "root";
$password = "WRTmKBmXZvRUvfmRbgIomRiHMHwsKrjl";
$database = "railway";
$port = 51197;

$conn = mysqli_connect($host, $user, $password, $database, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
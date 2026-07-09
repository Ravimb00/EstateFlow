<?php
// config/db.php

// 1. Get the PUBLIC connection details from your Railway Dashboard (Variables tab)
$host     = "YOUR_RAILWAY_MYSQL_PUBLIC_HOST"; // DO NOT use .internal here! Use the public domain provided by Railway.
$user     = "root"; 
$password = "WRtmKBmXZvRUvfmRbgIomRiHMHwsKrjl"; 
$database = "railway"; // Check your exact MYSQLDATABASE name in Railway
$port     = "YOUR_RAILWAY_MYSQL_PORT"; // Usually a 5-digit number for public access, e.g., 12345

$conn = mysqli_connect($host, $user, $password, $database, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
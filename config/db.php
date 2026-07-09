<?php
// config/db.php

// 1. Nimma Railway public dashboard credentials illi strict replace madi:
$host     = "mysql.railway.internal"; // Railway dynamic public domain URL placeholder copy madi paste madi
$user     = "root"; 
$password = "WRTmKBmXZvRUvfmRbgIomRiHMHwsKrjl"; 
$database = "railway"; // Database name structural exact duplicate correct check madi 
$port     = 3306;     // IMPORTANT: Quotation symbols tegedu actual 5-digit number variable directly integer type madi! (e.g., 14852)

$conn = mysqli_connect($host, $user, $password, $database, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
<?php
// Temporary debug file — delete after checking!
include 'config/db.php';

echo "<h3>jv_lands columns:</h3><pre>";
$r = mysqli_query($conn, "SHOW COLUMNS FROM jv_lands");
while($row = mysqli_fetch_assoc($r)) echo $row['Field']." (".$row['Type'].")\n";
echo "</pre>";

echo "<h3>outrate_lands columns:</h3><pre>";
$r = mysqli_query($conn, "SHOW COLUMNS FROM outrate_lands");
while($row = mysqli_fetch_assoc($r)) echo $row['Field']." (".$row['Type'].")\n";
echo "</pre>";

echo "<h3>Sample jv_lands row:</h3><pre>";
$r = mysqli_query($conn, "SELECT * FROM jv_lands LIMIT 1");
$row = mysqli_fetch_assoc($r);
print_r($row);
echo "</pre>";

echo "<h3>Sample outrate_lands row:</h3><pre>";
$r = mysqli_query($conn, "SELECT * FROM outrate_lands LIMIT 1");
$row = mysqli_fetch_assoc($r);
print_r($row);
echo "</pre>";
?>
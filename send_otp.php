<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

session_start();

include 'config/db.php';
include 'mail_config.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    echo json_encode(['ok'=>false,'msg'=>'Invalid Request']);
    exit();
}

/* ── Accept email OR admin_id ── */
$email   = trim($_POST['email']    ?? '');
$adminId = intval($_POST['admin_id'] ?? 0);

/* Lookup by email if no admin_id */
if(!$adminId && $email){
    $safe = mysqli_real_escape_string($conn, $email);
    $r    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM admin WHERE email='$safe' LIMIT 1"));
    if($r) $adminId = intval($r['id']);
}

if(!$adminId){
    echo json_encode(['ok'=>false,'msg'=>'Admin not found']);
    exit();
}

/* Fetch admin row */
$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM admin WHERE id='$adminId' LIMIT 1"));

if(!$row){
    echo json_encode(['ok'=>false,'msg'=>'Admin not found']);
    exit();
}

/* AUTO CREATE admin_otp TABLE */
mysqli_query($conn,"
    CREATE TABLE IF NOT EXISTS admin_otp (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        admin_id   INT NOT NULL,
        otp_code   VARCHAR(10) NOT NULL,
        otp_type   VARCHAR(30) NOT NULL DEFAULT 'login',
        expires_at DATETIME NOT NULL,
        used       TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

/* GENERATE OTP */
$otp     = str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
$expires = date("Y-m-d H:i:s", strtotime("+5 minutes"));

/* INVALIDATE OLD OTPs */
mysqli_query($conn, "UPDATE admin_otp SET used=1 WHERE admin_id='$adminId' AND otp_type='login' AND used=0");

/* SAVE OTP */
$ins = mysqli_query($conn,
    "INSERT INTO admin_otp (admin_id, otp_code, otp_type, expires_at, used)
     VALUES ('$adminId', '$otp', 'login', '$expires', 0)"
);

if(!$ins){
    echo json_encode(['ok'=>false,'msg'=>'DB Error: '.mysqli_error($conn)]);
    exit();
}

$adminName = htmlspecialchars($row['name'] ?? 'Admin');

$body = "
<p>Hello <b>$adminName</b>,</p>
<p>Your EstateFlow Admin Login OTP is:</p>
<h1 style='
    font-size:42px;
    font-weight:800;
    color:#14b8a6;
    letter-spacing:10px;
    margin:20px 0;
    font-family:Arial,sans-serif;
'>$otp</h1>
<p>This OTP expires in <b>5 minutes</b>.</p>
<p style='color:#94a3b8; font-size:13px;'>
If you did not request this, please ignore this email.
</p>
";

$sent = sendMail($row['email'], "EstateFlow Admin Login OTP", $body);

if($sent){
    echo json_encode([
        'ok'       => true,
        'msg'      => 'OTP sent to '.$row['email'],
        'admin_id' => $adminId
    ]);
} else {
    echo json_encode([
        'ok'  => false,
        'msg' => 'Mail sending failed.'
    ]);
}
?>
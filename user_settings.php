<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'config/db.php';
include 'send_mail.php';

if (!isset($_SESSION['user_email'])) {
    header("Location:user_login.php");
    exit();
}

date_default_timezone_set('Asia/Kolkata');

/* ── Load current user ────────────────────────────────── */
$userEmail = $_SESSION['user_email'];
$safeEmail = mysqli_real_escape_string($conn, $userEmail);
$user      = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM users WHERE email='$safeEmail' LIMIT 1"
));

if (!$user) {
    session_destroy();
    header("Location:user_login.php");
    exit();
}

$userId   = $user['id'];
$userName = $user['name'] ?: trim($user['first_name'] . ' ' . $user['last_name']);

/* ── Ensure uploads folder exists ─────────────────────── */
$uploadDir = 'uploads/avatars/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

/* ─────────────────────────────────────────────────────────
   MESSAGES
───────────────────────────────────────────────────────── */
$success = '';
$error   = '';

/* ─────────────────────────────────────────────────────────
   ACTION 1 — UPDATE PROFILE (name + phone + photo)
───────────────────────────────────────────────────────── */
if (isset($_POST['update_profile'])) {

    $newName  = trim(mysqli_real_escape_string($conn, $_POST['full_name'] ?? ''));
    $newPhone = trim(mysqli_real_escape_string($conn, $_POST['phone']     ?? ''));

    // Split name → first/last
    $parts     = explode(' ', $newName, 2);
    $firstName = mysqli_real_escape_string($conn, $parts[0] ?? $newName);
    $lastName  = mysqli_real_escape_string($conn, $parts[1] ?? '');

    // Photo upload
    $photoSql = '';
    if (!empty($_FILES['avatar']['name'])) {
        $allowed = ['jpg','jpeg','png','webp','gif'];
        $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $error = "Invalid image type. Use JPG, PNG or WEBP.";
        } elseif ($_FILES['avatar']['size'] > 3 * 1024 * 1024) {
            $error = "Image too large. Max 3MB allowed.";
        } else {
            $fileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $destPath)) {
                // Delete old photo
                if (!empty($user['photo']) && file_exists($user['photo'])) {
                    @unlink($user['photo']);
                }
                $safePhoto = mysqli_real_escape_string($conn, $destPath);
                $photoSql  = ", photo='$safePhoto'";
                $user['photo'] = $destPath; // update local reference
            } else {
                $error = "Photo upload failed. Check folder permissions.";
            }
        }
    }

    if (!$error) {
        mysqli_query($conn,
            "UPDATE users SET
                name='$newName',
                first_name='$firstName',
                last_name='$lastName',
                phone='$newPhone'
                $photoSql
             WHERE id='$userId'"
        );
        $_SESSION['user_name'] = $newName;
        $userName = $newName;
        // Refresh user
        $user = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE id='$userId' LIMIT 1"
        ));
        $success = "✅ Profile updated successfully!";
    }
}

/* ─────────────────────────────────────────────────────────
   ACTION 2 — CHANGE EMAIL (send OTP first)
───────────────────────────────────────────────────────── */
if (isset($_POST['send_email_otp'])) {

    $newEmail = trim(mysqli_real_escape_string($conn, $_POST['new_email'] ?? ''));

    // Validate
    $allowedDomains = ['gmail.com','yahoo.com','outlook.com','hotmail.com','icloud.com','rediffmail.com','protonmail.com'];
    $domain = strtolower(substr(strrchr($newEmail, '@'), 1));

    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || !in_array($domain, $allowedDomains)) {
        $error = "Please use a valid email (Gmail, Yahoo, Outlook, etc.)";
    } else {
        // Check if email already taken
        $emailCheck = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM users WHERE email='$newEmail' AND id != '$userId' LIMIT 1"
        ));
        if ($emailCheck) {
            $error = "This email is already in use by another account.";
        } else {
            $otp    = rand(100000, 999999);
            $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            // Store OTP in session
            $_SESSION['email_change_otp']      = $otp;
            $_SESSION['email_change_new']       = $newEmail;
            $_SESSION['email_change_expiry']    = $expiry;

            $body = "
                <div style='font-family:Sora,sans-serif;text-align:center;padding:30px;'>
                    <h2 style='color:#14b8a6'>EstateFlow</h2>
                    <p>Your email change OTP:</p>
                    <h1 style='font-size:48px;letter-spacing:12px;color:#3b82f6;'>$otp</h1>
                    <p style='color:#64748b'>Expires in 10 minutes.</p>
                </div>
            ";
            $sent = sendCustomMail($newEmail, "EstateFlow - Email Change OTP", $body);
            $success = $sent
                ? "📧 OTP sent to <b>$newEmail</b>. Check your inbox."
                : "❌ Could not send OTP. Check mail config.";
        }
    }
}

/* ─────────────────────────────────────────────────────────
   ACTION 3 — VERIFY EMAIL OTP & CHANGE EMAIL
───────────────────────────────────────────────────────── */
if (isset($_POST['verify_email_otp'])) {

    $enteredOtp = trim($_POST['email_otp'] ?? '');
    $newEmail   = $_SESSION['email_change_new']    ?? '';
    $savedOtp   = $_SESSION['email_change_otp']    ?? '';
    $expiry     = $_SESSION['email_change_expiry'] ?? '';

    if (!$newEmail || !$savedOtp) {
        $error = "Session expired. Please request a new OTP.";
    } elseif (date("Y-m-d H:i:s") > $expiry) {
        $error = "OTP expired. Please request a new one.";
        unset($_SESSION['email_change_otp'], $_SESSION['email_change_new'], $_SESSION['email_change_expiry']);
    } elseif ($enteredOtp != $savedOtp) {
        $error = "Invalid OTP. Please try again.";
    } else {
        $safeNew = mysqli_real_escape_string($conn, $newEmail);
        mysqli_query($conn, "UPDATE users SET email='$safeNew' WHERE id='$userId'");
        $_SESSION['user_email'] = $newEmail;
        $userEmail = $newEmail;
        unset($_SESSION['email_change_otp'], $_SESSION['email_change_new'], $_SESSION['email_change_expiry']);
        // Refresh user
        $user = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE id='$userId' LIMIT 1"
        ));
        $success = "✅ Email changed to <b>$newEmail</b> successfully!";
    }
}

/* ─────────────────────────────────────────────────────────
   ACTION 4 — CHANGE PASSWORD
───────────────────────────────────────────────────────── */
if (isset($_POST['change_password'])) {

    $currentPass = trim($_POST['current_password'] ?? '');
    $newPass     = trim($_POST['new_password']      ?? '');
    $confirmPass = trim($_POST['confirm_password']  ?? '');

    // Verify current password — supports bcrypt AND plain-text legacy passwords
    $storedPass     = $user['password'];
    echo "<pre>";
echo "Current Entered: ".$currentPass."<br>";
echo "Stored DB: ".$storedPass."<br>";
echo "Verify: ".(password_verify($currentPass,$storedPass) ? 'YES' : 'NO');
echo "</pre>";
    $isBcrypt       = (strlen($storedPass) >= 60 && strpos($storedPass,'$2') === 0);
    $isCurrentValid = $isBcrypt
                    ? password_verify($currentPass, $storedPass)
                    : ($currentPass === $storedPass);

    if (!$isCurrentValid) {
        $error = "Current password is incorrect.";
    } elseif ($newPass !== $confirmPass) {
        $error = "New passwords do not match.";
    } elseif (strlen($newPass) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $safeHash = mysqli_real_escape_string($conn, $hash);
        mysqli_query($conn, "UPDATE users SET password='$safeHash' WHERE id='$userId'");

        // Notify via email
        $body = "
            <div style='font-family:Sora,sans-serif;padding:30px;'>
                <h2 style='color:#14b8a6'>EstateFlow</h2>
                <p>Hi <b>" . htmlspecialchars($userName) . "</b>,</p>
                <p>Your EstateFlow password was changed successfully.</p>
                <p style='color:#ef4444'>If you did not do this, contact support immediately.</p>
            </div>
        ";
        sendCustomMail($userEmail, "EstateFlow - Password Changed", $body);

        $success = "✅ Password changed successfully!";
    }
}

/* ─────────────────────────────────────────────────────────
   ACTION 5 — DELETE PHOTO
───────────────────────────────────────────────────────── */
if (isset($_POST['remove_photo'])) {
    if (!empty($user['photo']) && file_exists($user['photo'])) {
        @unlink($user['photo']);
    }
    mysqli_query($conn, "UPDATE users SET photo=NULL WHERE id='$userId'");
    $user['photo'] = null;
    $success = "✅ Profile photo removed.";
}

/* ── Stats for sidebar ────────────────────────────────── */
$jvCount      = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM jv_lands WHERE user_id='$userId'"));
$outrateCount = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM outrate_lands WHERE user_id='$userId'"));
$builderCount = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM builders WHERE user_id='$userId'"));

$photoSrc = (!empty($user['photo']) && file_exists($user['photo']))
    ? $user['photo']
    : null;

$emailOtpPending = isset($_SESSION['email_change_new']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings – EstateFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Sora',sans-serif;}

:root{
  --bg:#020617;
  --surface:rgba(255,255,255,0.04);
  --surface2:rgba(255,255,255,0.07);
  --border:rgba(255,255,255,0.08);
  --border2:rgba(255,255,255,0.13);
  --gold:#f8d66d;
  --gold2:#fb923c;
  --blue:#3b82f6;
  --teal:#14b8a6;
  --red:#ef4444;
  --green:#22c55e;
  --text:rgba(255,255,255,0.92);
  --muted:rgba(255,255,255,0.45);
  --input-bg:rgba(255,255,255,0.06);
}

body{background:var(--bg);color:var(--text);min-height:100vh;overflow-x:hidden;}

/* ── BG GLOW ── */
.bg-glow{position:fixed;inset:0;z-index:0;pointer-events:none;}
.glow1{position:absolute;width:500px;height:500px;background:radial-gradient(circle,rgba(59,130,246,0.10),transparent 70%);top:-100px;left:-100px;}
.glow2{position:absolute;width:400px;height:400px;background:radial-gradient(circle,rgba(20,184,166,0.10),transparent 70%);bottom:0;right:0;}

/* ── NAVBAR ── */
.navbar{
  position:sticky;top:0;z-index:100;
  padding:16px 40px;
  display:flex;justify-content:space-between;align-items:center;
  background:rgba(2,6,23,0.80);
  backdrop-filter:blur(18px);
  border-bottom:1px solid var(--border);
}
.logo{
  font-size:28px;font-weight:800;
  background:linear-gradient(135deg,var(--gold),var(--gold2));
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;
}
.nav-right{display:flex;gap:12px;align-items:center;}
.nav-btn{
  padding:9px 18px;border-radius:12px;text-decoration:none;
  font-size:13px;font-weight:700;transition:.25s;
}
.nav-btn.dashboard{background:rgba(59,130,246,0.18);border:1px solid rgba(59,130,246,0.3);color:#93c5fd;}
.nav-btn.logout{background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.25);color:#fca5a5;}
.nav-btn:hover{transform:translateY(-2px);}

/* ── LAYOUT ── */
.page{position:relative;z-index:1;max-width:1200px;margin:0 auto;padding:40px 24px 80px;}

.page-header{margin-bottom:36px;}
.page-title{font-size:36px;font-weight:800;letter-spacing:-1px;margin-bottom:6px;}
.page-title span{background:linear-gradient(135deg,var(--gold),var(--gold2));-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.page-sub{font-size:14px;color:var(--muted);}

.layout{display:grid;grid-template-columns:280px 1fr;gap:28px;align-items:start;}

/* ── SIDEBAR ── */
.sidebar{display:flex;flex-direction:column;gap:16px;}

.profile-card{
  background:var(--surface);border:1px solid var(--border);
  border-radius:24px;padding:28px;text-align:center;
}
.avatar-wrap{position:relative;display:inline-block;margin-bottom:16px;}
.avatar-img{
  width:100px;height:100px;border-radius:50%;
  object-fit:cover;
  border:3px solid rgba(248,214,109,0.4);
  box-shadow:0 0 24px rgba(248,214,109,0.15);
}
.avatar-initials{
  width:100px;height:100px;border-radius:50%;
  background:linear-gradient(135deg,var(--blue),var(--teal));
  display:flex;align-items:center;justify-content:center;
  font-size:36px;font-weight:800;
  border:3px solid rgba(59,130,246,0.4);
  box-shadow:0 0 24px rgba(59,130,246,0.20);
}
.online-dot{
  position:absolute;bottom:4px;right:4px;
  width:16px;height:16px;border-radius:50%;
  background:var(--green);border:2px solid var(--bg);
}
.profile-name{font-size:18px;font-weight:700;margin-bottom:4px;}
.profile-email{font-size:12px;color:var(--muted);margin-bottom:16px;word-break:break-all;}
.profile-role{
  display:inline-block;padding:4px 14px;border-radius:999px;
  background:rgba(59,130,246,0.15);border:1px solid rgba(59,130,246,0.25);
  font-size:11px;font-weight:700;color:#93c5fd;text-transform:uppercase;letter-spacing:.06em;
}

.stats-mini{
  background:var(--surface);border:1px solid var(--border);
  border-radius:20px;padding:20px;
  display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;
}
.stat-mini{text-align:center;padding:12px 8px;border-radius:14px;background:var(--surface2);}
.stat-mini-num{font-size:22px;font-weight:800;color:var(--gold);}
.stat-mini-label{font-size:10px;color:var(--muted);margin-top:2px;font-weight:600;text-transform:uppercase;}

.nav-links{
  background:var(--surface);border:1px solid var(--border);
  border-radius:20px;padding:12px;
  display:flex;flex-direction:column;gap:4px;
}
.nav-link{
  display:flex;align-items:center;gap:12px;
  padding:12px 16px;border-radius:14px;
  text-decoration:none;color:var(--muted);
  font-size:14px;font-weight:600;
  transition:.2s;cursor:pointer;border:none;background:none;width:100%;text-align:left;
}
.nav-link:hover,.nav-link.active{background:var(--surface2);color:var(--text);}
.nav-link.active{background:linear-gradient(135deg,rgba(59,130,246,0.15),rgba(20,184,166,0.10));color:#93c5fd;border-left:3px solid var(--blue);}
.nav-link-icon{font-size:18px;width:24px;text-align:center;}

/* ── MAIN CONTENT ── */
.main{display:flex;flex-direction:column;gap:24px;}

/* ── SECTION CARD ── */
.section-card{
  background:var(--surface);border:1px solid var(--border);
  border-radius:24px;padding:32px;
  display:none;
}
.section-card.active{display:block;}

.section-title{
  font-size:20px;font-weight:800;margin-bottom:4px;
}
.section-sub{font-size:13px;color:var(--muted);margin-bottom:28px;}

/* ── ALERTS ── */
.alert{
  padding:14px 18px;border-radius:14px;
  font-size:14px;margin-bottom:22px;
  animation:slideIn .3s ease;
}
.alert.success{background:rgba(34,197,94,0.12);border:1px solid rgba(34,197,94,0.25);color:#86efac;}
.alert.error{background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.25);color:#fca5a5;}
@keyframes slideIn{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}

/* ── FORM ELEMENTS ── */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.form-grid.single{grid-template-columns:1fr;}
.field{display:flex;flex-direction:column;gap:8px;}
.field label{font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;}
.field input,.field select{
  padding:14px 18px;border-radius:14px;
  background:var(--input-bg);border:1px solid var(--border2);
  color:var(--text);font-size:14px;outline:none;
  transition:.2s;font-family:'Sora',sans-serif;
}
.field input:focus,.field select:focus{border-color:var(--blue);background:rgba(59,130,246,0.08);}
.field input::placeholder{color:rgba(255,255,255,0.22);}
.field .hint{font-size:11px;color:var(--muted);}

/* ── AVATAR UPLOAD ── */
.avatar-upload-zone{
  border:2px dashed var(--border2);border-radius:18px;
  padding:28px;text-align:center;cursor:pointer;
  transition:.2s;position:relative;overflow:hidden;
  background:var(--input-bg);
}
.avatar-upload-zone:hover{border-color:var(--blue);background:rgba(59,130,246,0.06);}
.avatar-upload-zone input[type=file]{
  position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;
}
.upload-preview{
  width:80px;height:80px;border-radius:50%;object-fit:cover;
  border:2px solid var(--border2);margin:0 auto 12px;display:block;
}
.upload-initials-prev{
  width:80px;height:80px;border-radius:50%;
  background:linear-gradient(135deg,var(--blue),var(--teal));
  display:flex;align-items:center;justify-content:center;
  font-size:28px;font-weight:800;margin:0 auto 12px;
}
.upload-label{font-size:14px;font-weight:600;color:#93c5fd;margin-bottom:4px;}
.upload-sub{font-size:12px;color:var(--muted);}

/* ── BUTTONS ── */
.btn{
  padding:13px 24px;border:none;border-radius:14px;
  font-size:14px;font-weight:700;cursor:pointer;
  transition:.25s;font-family:'Sora',sans-serif;
  display:inline-flex;align-items:center;gap:8px;
}
.btn:hover{transform:translateY(-2px);}
.btn-primary{background:linear-gradient(135deg,var(--blue),var(--teal));color:white;box-shadow:0 4px 18px rgba(59,130,246,0.25);}
.btn-danger{background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;}
.btn-ghost{background:var(--surface2);border:1px solid var(--border);color:var(--text);}
.btn-full{width:100%;justify-content:center;margin-top:8px;}

/* ── PASSWORD STRENGTH ── */
.pw-wrap{position:relative;}
.pw-wrap input{padding-right:48px;}
.pw-eye{
  position:absolute;right:14px;top:50%;transform:translateY(-50%);
  background:none;border:none;cursor:pointer;color:var(--muted);font-size:18px;
  padding:0;transition:.2s;
}
.pw-eye:hover{color:var(--text);}

.strength-bar{height:4px;border-radius:4px;background:rgba(255,255,255,0.08);margin-top:8px;overflow:hidden;}
.strength-fill{height:100%;border-radius:4px;transition:.3s;width:0;}
.strength-text{font-size:11px;margin-top:4px;font-weight:600;}

/* ── OTP BOX ── */
.otp-section{
  background:rgba(59,130,246,0.08);border:1px solid rgba(59,130,246,0.2);
  border-radius:18px;padding:20px;margin-top:16px;
}
.otp-title{font-size:14px;font-weight:700;color:#93c5fd;margin-bottom:12px;}

/* ── INFO ROW ── */
.info-row{
  display:flex;align-items:center;justify-content:space-between;
  padding:16px 0;border-bottom:1px solid var(--border);
}
.info-row:last-child{border-bottom:none;}
.info-label{font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;}
.info-value{font-size:14px;font-weight:600;}

/* ── DANGER ZONE ── */
.danger-zone{
  background:rgba(239,68,68,0.05);border:1px solid rgba(239,68,68,0.15);
  border-radius:20px;padding:24px;
}
.danger-title{color:#fca5a5;font-size:16px;font-weight:800;margin-bottom:6px;}
.danger-sub{font-size:13px;color:var(--muted);margin-bottom:18px;}

/* ── DIVIDER ── */
.divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:var(--muted);font-size:12px;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border);}

/* ── RESPONSIVE ── */
@media(max-width:900px){
  .layout{grid-template-columns:1fr;}
  .sidebar{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
  .profile-card{grid-column:1/3;}
  .form-grid{grid-template-columns:1fr;}
}
@media(max-width:600px){
  .navbar{padding:14px 20px;}
  .page{padding:24px 16px 60px;}
  .page-title{font-size:26px;}
  .sidebar{grid-template-columns:1fr;}
  .profile-card{grid-column:auto;}
  .section-card{padding:22px 18px;}
}
</style>
</head>
<body>

<div class="bg-glow"><div class="glow1"></div><div class="glow2"></div></div>

<!-- NAVBAR -->
<div class="navbar">
  <div class="logo">EstateFlow</div>
  <div class="nav-right">
    <a href="user_dashboard.php" class="nav-btn dashboard">← Dashboard</a>
    <a href="user_logout.php"    class="nav-btn logout">Logout</a>
  </div>
</div>

<!-- PAGE -->
<div class="page">

  <div class="page-header">
    <div class="page-title">Account <span>Settings</span></div>
    <div class="page-sub">Manage your profile, security and preferences</div>
  </div>

  <?php if ($success): ?>
  <div class="alert success"><?= $success ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert error"><?= $error ?></div>
  <?php endif; ?>

  <div class="layout">

    <!-- ── SIDEBAR ── -->
    <div class="sidebar">

      <!-- Profile Card -->
      <div class="profile-card">
        <div class="avatar-wrap">
          <?php if ($photoSrc): ?>
            <img src="<?= htmlspecialchars($photoSrc) ?>" class="avatar-img" alt="avatar">
          <?php else: ?>
            <div class="avatar-initials"><?= strtoupper(substr($userName, 0, 1)) ?></div>
          <?php endif; ?>
          <div class="online-dot"></div>
        </div>
        <div class="profile-name"><?= htmlspecialchars($userName) ?></div>
        <div class="profile-email"><?= htmlspecialchars($userEmail) ?></div>
        <div class="profile-role">Member</div>
      </div>

      <!-- Stats -->
      <div class="stats-mini">
        <div class="stat-mini">
          <div class="stat-mini-num"><?= $jvCount ?></div>
          <div class="stat-mini-label">JV Deals</div>
        </div>
        <div class="stat-mini">
          <div class="stat-mini-num"><?= $outrateCount ?></div>
          <div class="stat-mini-label">Outrate</div>
        </div>
        <div class="stat-mini">
          <div class="stat-mini-num"><?= $builderCount ?></div>
          <div class="stat-mini-label">Builders</div>
        </div>
      </div>

      <!-- Nav Links -->
      <div class="nav-links">
        <button class="nav-link active" onclick="showSection('profile',this)">
          <span class="nav-link-icon">👤</span> Profile Info
        </button>
        <button class="nav-link" onclick="showSection('email',this)">
          <span class="nav-link-icon">📧</span> Change Email
        </button>
        <button class="nav-link" onclick="showSection('password',this)">
          <span class="nav-link-icon">🔐</span> Change Password
        </button>
        <button class="nav-link" onclick="showSection('account',this)">
          <span class="nav-link-icon">⚙️</span> Account Info
        </button>
        <button class="nav-link" onclick="showSection('danger',this)">
          <span class="nav-link-icon">🗑️</span> Danger Zone
        </button>
      </div>

    </div>

    <!-- ── MAIN ── -->
    <div class="main">

      <!-- ════════════════════════════════
           SECTION 1 — Profile Info
      ════════════════════════════════ -->
      <div class="section-card active" id="sec-profile">
        <div class="section-title">👤 Profile Information</div>
        <div class="section-sub">Update your name, phone and profile photo</div>

        <form method="POST" enctype="multipart/form-data">

          <!-- Avatar Upload -->
          <div class="avatar-upload-zone" onclick="document.getElementById('avatarInput').click()" id="uploadZone">
            <input type="file" name="avatar" id="avatarInput" accept="image/*" onchange="previewAvatar(event)">
            <?php if ($photoSrc): ?>
              <img src="<?= htmlspecialchars($photoSrc) ?>" class="upload-preview" id="avatarPreview">
            <?php else: ?>
              <div class="upload-initials-prev" id="avatarInitials">
                <?= strtoupper(substr($userName, 0, 1)) ?>
              </div>
            <?php endif; ?>
            <div class="upload-label">📷 Click to upload photo</div>
            <div class="upload-sub">JPG, PNG, WEBP — Max 3MB</div>
          </div>

          <?php if ($photoSrc): ?>
          <form method="POST" style="margin-top:10px;display:inline;">
            <button type="submit" name="remove_photo" class="btn btn-danger" style="font-size:12px;padding:8px 16px;">
              🗑 Remove Photo
            </button>
          </form>
          <?php endif; ?>

          <div style="height:24px;"></div>

          <div class="form-grid">
            <div class="field">
              <label>Full Name</label>
              <input type="text" name="full_name"
                value="<?= htmlspecialchars($userName) ?>"
                placeholder="Your full name" required>
            </div>
            <div class="field">
              <label>Phone Number</label>
              <input type="text" name="phone"
                value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                placeholder="+91 98765 43210">
            </div>
          </div>

          <div style="height:20px;"></div>
          <button type="submit" name="update_profile" class="btn btn-primary btn-full">
            💾 Save Profile
          </button>
        </form>
      </div>

      <!-- ════════════════════════════════
           SECTION 2 — Change Email
      ════════════════════════════════ -->
      <div class="section-card" id="sec-email">
        <div class="section-title">📧 Change Email</div>
        <div class="section-sub">An OTP will be sent to your new email for verification</div>

        <div class="info-row">
          <div>
            <div class="info-label">Current Email</div>
            <div class="info-value"><?= htmlspecialchars($userEmail) ?></div>
          </div>
          <span style="font-size:20px;">✉️</span>
        </div>

        <div style="height:20px;"></div>

        <!-- Step 1: Enter new email -->
        <?php if (!$emailOtpPending): ?>
        <form method="POST">
          <div class="field">
            <label>New Email Address</label>
            <input type="email" name="new_email"
              placeholder="Enter new email (Gmail, Yahoo, etc.)" required>
            <span class="hint">Supported: Gmail, Yahoo, Outlook, Hotmail, iCloud, Rediffmail, Protonmail</span>
          </div>
          <button type="submit" name="send_email_otp" class="btn btn-primary btn-full" style="margin-top:16px;">
            📨 Send OTP to New Email
          </button>
        </form>

        <?php else: ?>
        <!-- Step 2: Enter OTP -->
        <div class="otp-section">
          <div class="otp-title">📬 OTP sent to: <b><?= htmlspecialchars($_SESSION['email_change_new']) ?></b></div>
          <form method="POST">
            <div class="field">
              <label>Enter OTP</label>
              <input type="text" name="email_otp" placeholder="6-digit OTP" maxlength="6" required autofocus>
            </div>
            <div style="display:flex;gap:12px;margin-top:14px;">
              <button type="submit" name="verify_email_otp" class="btn btn-primary" style="flex:1;justify-content:center;">
                ✅ Verify & Change Email
              </button>
              <a href="user_settings.php" class="btn btn-ghost">Cancel</a>
            </div>
          </form>
        </div>
        <?php endif; ?>
      </div>

      <!-- ════════════════════════════════
           SECTION 3 — Change Password
      ════════════════════════════════ -->
      <div class="section-card" id="sec-password">
        <div class="section-title">🔐 Change Password</div>
        <div class="section-sub">Use a strong password with uppercase, number and special character</div>

        <form method="POST">
          <div class="form-grid single">

            <div class="field">
              <label>Current Password</label>
              <div class="pw-wrap">
                <input type="password" name="current_password" id="pw0" placeholder="Enter current password" required>
                <button type="button" class="pw-eye" onclick="togglePw('pw0',this)">👁</button>
              </div>
            </div>

            <div class="field">
              <label>New Password</label>
              <div class="pw-wrap">
                <input type="password" name="new_password" id="pw1"
                  placeholder="Min 8 chars, 1 uppercase, 1 number, 1 special"
                  required oninput="checkStrength(this.value)">
                <button type="button" class="pw-eye" onclick="togglePw('pw1',this)">👁</button>
              </div>
              <div class="strength-bar"><div class="strength-fill" id="strengthBar"></div></div>
              <div class="strength-text" id="strengthText"></div>
            </div>

            <div class="field">
              <label>Confirm New Password</label>
              <div class="pw-wrap">
                <input type="password" name="confirm_password" id="pw2"
                  placeholder="Re-enter new password" required
                  oninput="checkMatch()">
                <button type="button" class="pw-eye" onclick="togglePw('pw2',this)">👁</button>
              </div>
              <div class="strength-text" id="matchText"></div>
            </div>

          </div>

          <button type="submit" name="change_password" class="btn btn-primary btn-full" style="margin-top:8px;">
            🔑 Update Password
          </button>
        </form>
      </div>

      <!-- ════════════════════════════════
           SECTION 4 — Account Info
      ════════════════════════════════ -->
      <div class="section-card" id="sec-account">
        <div class="section-title">⚙️ Account Information</div>
        <div class="section-sub">Your account details and activity summary</div>

        <div class="info-row">
          <div><div class="info-label">User ID</div><div class="info-value">#<?= $userId ?></div></div>
          <span style="font-size:20px;">🆔</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Full Name</div><div class="info-value"><?= htmlspecialchars($userName) ?></div></div>
          <span style="font-size:20px;">👤</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Email</div><div class="info-value"><?= htmlspecialchars($userEmail) ?></div></div>
          <span style="font-size:20px;">📧</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Phone</div><div class="info-value"><?= htmlspecialchars($user['phone'] ?? '—') ?></div></div>
          <span style="font-size:20px;">📞</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Account Status</div>
            <div class="info-value" style="color:#4ade80;">✅ Verified</div></div>
          <span style="font-size:20px;">🛡️</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Role</div><div class="info-value">Member</div></div>
          <span style="font-size:20px;">🏷️</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Joined</div>
            <div class="info-value"><?= date('d M Y', strtotime($user['created_at'])) ?></div></div>
          <span style="font-size:20px;">📅</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">JV Deals Submitted</div><div class="info-value"><?= $jvCount ?></div></div>
          <span style="font-size:20px;">🤝</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Outrate Deals Submitted</div><div class="info-value"><?= $outrateCount ?></div></div>
          <span style="font-size:20px;">🏗️</span>
        </div>
        <div class="info-row">
          <div><div class="info-label">Builders Registered</div><div class="info-value"><?= $builderCount ?></div></div>
          <span style="font-size:20px;">👷</span>
        </div>
      </div>

      <!-- ════════════════════════════════
           SECTION 5 — Danger Zone
      ════════════════════════════════ -->
      <div class="section-card" id="sec-danger">
        <div class="section-title" style="color:#fca5a5;">⚠️ Danger Zone</div>
        <div class="section-sub">These actions are irreversible. Please be careful.</div>

        <div class="danger-zone">
          <div class="danger-title">🗑️ Remove Profile Photo</div>
          <div class="danger-sub">This will permanently remove your profile photo.</div>
          <form method="POST">
            <button type="submit" name="remove_photo" class="btn btn-danger"
              onclick="return confirm('Remove your profile photo?')">
              Remove Photo
            </button>
          </form>
        </div>

        <div style="height:16px;"></div>

        <div class="danger-zone">
          <div class="danger-title">🚪 Log Out</div>
          <div class="danger-sub">End your current session and return to the login page.</div>
          <a href="user_logout.php" class="btn btn-danger">Logout Now</a>
        </div>

      </div>

    </div><!-- /main -->
  </div><!-- /layout -->
</div><!-- /page -->

<script>
// ── Tab switching ──────────────────────────────────────────────
function showSection(name, btn) {
  document.querySelectorAll('.section-card').forEach(el => el.classList.remove('active'));
  document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
  document.getElementById('sec-' + name).classList.add('active');
  btn.classList.add('active');
  window.scrollTo({top: 0, behavior: 'smooth'});
}

// ── Password toggle ────────────────────────────────────────────
function togglePw(id, btn) {
  var inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.textContent = inp.type === 'password' ? '👁' : '🙈';
}

// ── Password strength ──────────────────────────────────────────
function checkStrength(val) {
  var bar  = document.getElementById('strengthBar');
  var text = document.getElementById('strengthText');
  var score = 0;
  if (val.length >= 8)            score++;
  if (/[A-Z]/.test(val))         score++;
  if (/[0-9]/.test(val))         score++;
  if (/[^A-Za-z0-9]/.test(val))  score++;

  var colors = ['#ef4444','#f97316','#eab308','#22c55e'];
  var labels = ['Weak','Fair','Good','Strong'];
  var widths = ['25%','50%','75%','100%'];

  if (val.length === 0) { bar.style.width='0'; text.textContent=''; return; }

  var i = score - 1;
  bar.style.width   = widths[i];
  bar.style.background = colors[i];
  text.textContent  = labels[i];
  text.style.color  = colors[i];
}

// ── Password match ─────────────────────────────────────────────
function checkMatch() {
  var pw1  = document.getElementById('pw1').value;
  var pw2  = document.getElementById('pw2').value;
  var text = document.getElementById('matchText');
  if (!pw2) { text.textContent = ''; return; }
  if (pw1 === pw2) {
    text.textContent = '✅ Passwords match';
    text.style.color = '#4ade80';
  } else {
    text.textContent = '❌ Passwords do not match';
    text.style.color = '#f87171';
  }
}

// ── Avatar preview ─────────────────────────────────────────────
function previewAvatar(event) {
  var file = event.target.files[0];
  if (!file) return;

  var reader = new FileReader();
  reader.onload = function(e) {
    var zone = document.getElementById('uploadZone');

    // Remove initials div if present
    var initials = document.getElementById('avatarInitials');
    if (initials) initials.remove();

    // Update or create preview img
    var prev = document.getElementById('avatarPreview');
    if (!prev) {
      prev = document.createElement('img');
      prev.id = 'avatarPreview';
      prev.className = 'upload-preview';
      zone.insertBefore(prev, zone.querySelector('.upload-label'));
    }
    prev.src = e.target.result;

    // Update sidebar avatar too
    var sideAvatar = document.querySelector('.avatar-img');
    var sideInitials = document.querySelector('.avatar-initials');
    if (sideAvatar) sideAvatar.src = e.target.result;
    if (sideInitials) {
      sideInitials.style.backgroundImage = 'url(' + e.target.result + ')';
    }
  };
  reader.readAsDataURL(file);
}

// ── Auto-show section from URL hash ────────────────────────────
window.addEventListener('load', function() {
  var hash = window.location.hash.replace('#','');
  var map  = {profile:'profile', email:'email', password:'password', account:'account', danger:'danger'};
  if (map[hash]) {
    var btn = document.querySelector('.nav-link[onclick*="' + map[hash] + '"]');
    if (btn) showSection(map[hash], btn);
  }

  <?php if($success || $error): ?>
  // Auto-scroll to alert on form submit
  setTimeout(function(){
    var alert = document.querySelector('.alert');
    if (alert) alert.scrollIntoView({behavior:'smooth', block:'center'});
  }, 100);
  <?php endif; ?>
});
</script>

</body>
</html>
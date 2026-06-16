<?php

error_reporting(E_ALL);
ini_set('display_errors',1);

session_start();

include 'config/db.php';
include 'mail_config.php';

$message = "";



if(isset($_POST['signup'])){

/* FIRST NAME */

$first_name = mysqli_real_escape_string(
$conn,
trim($_POST['first_name'])
);

/* LAST NAME */

$last_name = mysqli_real_escape_string(
$conn,
trim($_POST['last_name'])
);

/* EMAIL */

$email = mysqli_real_escape_string(
$conn,
trim($_POST['email'])
);

/* PASSWORD HASH */

$password = password_hash(
trim($_POST['password']),
PASSWORD_DEFAULT
);

/* EMAIL VALIDATION — no fake domains */
$emailDomain = strtolower(substr(strrchr($email, "@"), 1));
$allowedDomains = ['gmail.com','yahoo.com','outlook.com','hotmail.com','icloud.com','rediffmail.com','protonmail.com','ymail.com'];
if(!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($emailDomain, $allowedDomains)){
    $message = "Please enter a valid email (e.g. @gmail.com, @yahoo.com)";
} else {

/* PASSWORD VALIDATION */
$rawPassword = trim($_POST['password']);
if(strlen($rawPassword) < 8){
    $message = "Password must be at least 8 characters.";
} elseif(!preg_match('/[A-Z]/', $rawPassword)){
    $message = "Password must include at least one uppercase letter.";
} elseif(!preg_match('/[0-9]/', $rawPassword)){
    $message = "Password must include at least one number.";
} elseif(!preg_match('/[^A-Za-z0-9]/', $rawPassword)){
    $message = "Password must include at least one special character (!@#\$%^&*).";
} else {

/* CHECK USER */
$check = mysqli_query(
$conn,
"SELECT * FROM users
WHERE email='$email'"
);

/* IF ALREADY EXISTS */

if(mysqli_num_rows($check)>0){

echo "

<script>

alert(
'Account already exists. Please login.'
);

window.location =
'user_login.php';

</script>

";

exit();

}else{

/* OTP */

$otp = rand(100000,999999);

/* STORE SESSION */

$_SESSION['signup_first_name']
= $first_name;

$_SESSION['signup_last_name']
= $last_name;

$_SESSION['signup_email']
= $email;

$_SESSION['signup_password']
= $password;

$_SESSION['signup_otp']
= $otp;

/* SEND OTP */

$body = "<p>Dear User,</p><p>Your EstateFlow signup OTP is:</p><h1 style='color:#14b8a6;letter-spacing:8px;font-family:Arial;'>$otp</h1><p>Expires in 5 minutes.</p>";
$mailStatus = sendMail($email, "EstateFlow - Email Verification OTP", $body);

if($mailStatus){

header(
"Location: verify_otp.php"
);

exit();

}else{

$message = "Mail sending failed. Please try again.";

}

}

} // password check
} // email check

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>EstateFlow Signup</title>

<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&display=swap"
rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Sora',sans-serif;
}

body{
height:100vh;
display:flex;
justify-content:center;
align-items:center;
overflow:hidden;

background:
linear-gradient(
135deg,
#07152d,
#0f172a,
#111827
);

position:relative;
}

/* BIG BLUR BUBBLES */

body::before{
content:'';
position:absolute;
width:320px;
height:320px;
background:#14b8a6;
border-radius:50%;
top:120px;
left:220px;
filter:blur(90px);
opacity:.7;
animation:float1 6s ease-in-out infinite;
}

body::after{
content:'';
position:absolute;
width:350px;
height:350px;
background:#3b82f6;
border-radius:50%;
bottom:100px;
right:220px;
filter:blur(90px);
opacity:.7;
animation:float2 8s ease-in-out infinite;
}

/* SMALL BUBBLES */

.bubble1{
position:absolute;
width:180px;
height:180px;
border-radius:50%;

background:linear-gradient(
135deg,
#5eead4,
#14b8a6
);

top:140px;
right:300px;

opacity:.9;
}

.bubble2{
position:absolute;
width:120px;
height:120px;
border-radius:50%;

background:linear-gradient(
135deg,
#60a5fa,
#2563eb
);

bottom:130px;
left:280px;

opacity:.9;
}

/* CARD */

.card{
width:430px;
padding:55px;

border-radius:40px;

background:rgba(255,255,255,.08);

border:1px solid rgba(255,255,255,.12);

backdrop-filter:blur(22px);

box-shadow:
0 0 40px rgba(0,0,0,.35);

position:relative;
z-index:5;

animation:popup .6s ease;
}

/* LOGO */

.logo{
font-size:54px;
font-weight:800;
text-align:center;
color:white;
margin-bottom:12px;
}

/* SUB */

.sub{
text-align:center;
font-size:15px;
color:#cbd5e1;
margin-bottom:35px;
}

/* ERROR */

.msg{
background:rgba(239,68,68,.15);

border:1px solid rgba(239,68,68,.2);

padding:14px;

border-radius:14px;

margin-bottom:20px;

color:white;

text-align:center;

font-size:14px;
}

/* INPUTS */

input{
width:100%;

padding:18px;

margin-bottom:20px;

border:none;
outline:none;

border-radius:18px;

background:rgba(255,255,255,.08);

color:white;

font-size:15px;

backdrop-filter:blur(12px);

border:1px solid rgba(255,255,255,.08);

transition:.3s;
}

input::placeholder{
color:#cbd5e1;
}

input:focus{

border-color:#3b82f6;

box-shadow:
0 0 0 4px rgba(59,130,246,.15);
}

/* BUTTON */

button{
width:100%;

padding:18px;

border:none;

border-radius:18px;

background:linear-gradient(
135deg,
#3b82f6,
#14b8a6
);

color:white;

font-size:16px;

font-weight:700;

cursor:pointer;

transition:.35s;

box-shadow:
0 0 30px rgba(59,130,246,.25);
}

button:hover{
transform:translateY(-3px);
}

/* LOGIN */

.register{
margin-top:24px;
text-align:center;
font-size:14px;
color:#cbd5e1;
}

.register a{
color:#5eead4;
font-weight:700;
text-decoration:none;
}

/* ANIMATION */

@keyframes popup{

from{
opacity:0;
transform:scale(.8);
}

to{
opacity:1;
transform:scale(1);
}

}

@keyframes float1{

0%{
transform:translateY(0px);
}

50%{
transform:translateY(-25px);
}

100%{
transform:translateY(0px);
}

}

@keyframes float2{

0%{
transform:translateY(0px);
}

50%{
transform:translateY(25px);
}

100%{
transform:translateY(0px);
}

}

/* MOBILE */

@media(max-width:600px){

.card{
width:92%;
padding:35px 25px;
}

.logo{
font-size:42px;
}

}

</style>

</head>

<body>

<div class="bubble1"></div>
<div class="bubble2"></div>

<div class="card">

<div class="logo">
EstateFlow
</div>

<div class="sub">
User Email Verification Signup
</div>

<?php if($message!=""){ ?>

<div class="msg">

<?php echo $message; ?>

</div>

<?php } ?>

<form method="POST">

<input
type="text"
name="first_name"
placeholder="Enter first name"
required>

<input
type="text"
name="last_name"
placeholder="Enter last name"
required>

<input
type="email"
name="email"
placeholder="Enter your email"
required>

<input
type="password"
name="password"
placeholder="Create password"
required>

<button
type="submit"
name="signup">

Send OTP

</button>

</form>

<div class="register">

Already have account?

<a href="user_login.php">
Login
</a>

</div>

</div>


<script>
document.querySelector('form').addEventListener('submit', function(e){
    var email    = document.querySelector('input[name=email]').value.trim();
    var password = document.querySelector('input[name=password]').value;

    /* Email domain check */
    var allowed = ['gmail.com','yahoo.com','outlook.com','hotmail.com','icloud.com','rediffmail.com','protonmail.com','ymail.com'];
    var domain  = email.split('@')[1] ? email.split('@')[1].toLowerCase() : '';
    if(!allowed.includes(domain)){
        e.preventDefault();
        alert('Please use a valid email like @gmail.com, @yahoo.com etc.');
        return;
    }

    /* Password check */
    if(password.length < 8){
        e.preventDefault(); alert('Password must be at least 8 characters.'); return;
    }
    if(!/[A-Z]/.test(password)){
        e.preventDefault(); alert('Password must include at least one uppercase letter.'); return;
    }
    if(!/[0-9]/.test(password)){
        e.preventDefault(); alert('Password must include at least one number.'); return;
    }
    if(!/[^A-Za-z0-9]/.test(password)){
        e.preventDefault(); alert('Password must include at least one special character (!@#$%^&*).'); return;
    }
});
</script>
</body>
</html>
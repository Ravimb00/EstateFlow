<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
session_start();
include 'config/db.php';
include 'mail_config.php';

if(!isset($_SESSION['admin'])){ header("Location:admin_login.php"); exit(); }

function getUser($conn,$row){
    $userId=$row['user_id']??0; $submittedBy=$row['submitted_by']??'';
    if($userId) return mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id='$userId'"));
    if($submittedBy && is_numeric($submittedBy)) return mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id='$submittedBy'"));
    if($submittedBy){ $s=mysqli_real_escape_string($conn,$submittedBy); return mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE email='$s'")); }
    return null;
}

if(isset($_GET['available'])){
    $id=mysqli_real_escape_string($conn,$_GET['available']);
    $row=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM builders WHERE id='$id'"));
    mysqli_query($conn,"UPDATE builders SET status='available' WHERE id='$id'");
    $user=getUser($conn,$row);
    if($user){ $uEmail=$user['email']; $uName=$user['name']??'Customer'; $bn=$row['builder_name']; $loc=$row['location']; $dt=$row['purpose_type']??'-';
        $body="<h2 style='color:#10b981'>Greetings from EstateFlow 🎉</h2><p>Dear <b>$uName</b>,</p><p>Your Builder request has been marked as <b>Available</b>.</p><p><b>Builder:</b> $bn<br><b>Location:</b> $loc<br><b>Deal Type:</b> $dt<br><b>Status:</b> Available ✅</p><p>Please visit our office with required documents.</p><p>Warm Regards,<br><b>EstateFlow Management Team</b></p>";
        sendMail($uEmail,"EstateFlow Builder Availability Approved",$body); }
    header("Location:manage_builders.php"); exit();
}

if(isset($_GET['unavailable'])){
    $id=mysqli_real_escape_string($conn,$_GET['unavailable']);
    $row=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM builders WHERE id='$id'"));
    mysqli_query($conn,"UPDATE builders SET status='unavailable' WHERE id='$id'");
    $user=getUser($conn,$row);
    if($user){ $uEmail=$user['email']; $uName=$user['name']??'Customer'; $bn=$row['builder_name']; $loc=$row['location']; $dt=$row['purpose_type']??'-';
        $body="<h2 style='color:#ef4444'>Greetings from EstateFlow</h2><p>Dear <b>$uName</b>,</p><p>Your Builder request has been marked as <b>Unavailable</b>.</p><p><b>Builder:</b> $bn<br><b>Location:</b> $loc<br><b>Status:</b> Unavailable ❌</p><p>You may reconnect with us for future opportunities.</p><p>Warm Regards,<br><b>EstateFlow Support Team</b></p>";
        sendMail($uEmail,"EstateFlow Builder Status Update",$body); }
    header("Location:manage_builders.php"); exit();
}

if(isset($_GET['delete'])){ $id=mysqli_real_escape_string($conn,$_GET['delete']); mysqli_query($conn,"DELETE FROM builders WHERE id='$id'"); header("Location:manage_builders.php"); exit(); }

$getData   = mysqli_query($conn,"SELECT * FROM builders ORDER BY id DESC");
$total     = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM builders"));
$available = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM builders WHERE status='available'"));
$unavail   = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM builders WHERE status='unavailable'"));
$pending   = $total - $available - $unavail;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage Builders – EstateFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Sora',sans-serif;}
body{background:#020617;min-height:100vh;color:white;overflow-x:hidden;}
.slide-bg{position:fixed;inset:0;z-index:0;}
.slide{position:absolute;inset:0;background-size:cover;background-position:center;opacity:0;transition:opacity 2.4s ease;animation:kb 16s ease-in-out infinite alternate;}
.slide.active{opacity:1;}
@keyframes kb{0%{transform:scale(1)}100%{transform:scale(1.08)}}
.slide:nth-child(1){background-image:url('https://images.unsplash.com/photo-1460317442991-0ec209397118?w=1920&q=95');}
.slide:nth-child(2){background-image:url('https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=1920&q=95');}
.slide-overlay{position:fixed;inset:0;z-index:1;background:rgba(2,6,23,0.75);}
.topbar{position:sticky;top:0;z-index:100;display:flex;justify-content:space-between;align-items:center;padding:16px 36px;background:rgba(2,6,23,0.65);backdrop-filter:blur(22px);border-bottom:1px solid rgba(255,255,255,0.07);}
.logo{font-size:24px;font-weight:900;background:linear-gradient(135deg,#f8d66d,#d78655);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.back-btn{text-decoration:none;padding:10px 22px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#6366f1);color:white;font-size:13px;font-weight:700;transition:.2s;}
.back-btn:hover{transform:translateY(-2px);}
.page-wrap{position:relative;z-index:10;padding:30px 36px 50px;}
.page-head{margin-bottom:24px;}
.page-head h1{font-size:36px;font-weight:900;letter-spacing:-1.5px;margin-bottom:5px;}
.page-head h1 span{background:linear-gradient(135deg,#f59e0b,#fb923c);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.page-head p{font-size:13px;color:rgba(255,255,255,0.45);}
.stats-row{display:flex;gap:12px;margin-bottom:22px;flex-wrap:wrap;}
.stat-pill{padding:11px 20px;border-radius:13px;background:rgba(4,10,30,0.60);border:1px solid rgba(255,255,255,0.08);backdrop-filter:blur(10px);font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;}
.sp-num{font-size:20px;font-weight:900;}
/* SEARCH */
.search-bar{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;}
.search-input-wrap{position:relative;flex:1;min-width:220px;}
.search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;color:rgba(255,255,255,0.35);pointer-events:none;}
.search-input{width:100%;padding:12px 14px 12px 42px;background:rgba(4,10,30,0.60);border:1px solid rgba(255,255,255,0.10);border-radius:13px;color:white;font-family:'Sora',sans-serif;font-size:13.5px;outline:none;transition:.2s;}
.search-input:focus{border-color:rgba(245,158,11,0.60);box-shadow:0 0 0 3px rgba(245,158,11,0.10);}
.search-input::placeholder{color:rgba(255,255,255,0.28);}
.filter-select{padding:12px 16px;background:rgba(4,10,30,0.60);border:1px solid rgba(255,255,255,0.10);border-radius:13px;color:white;font-family:'Sora',sans-serif;font-size:13px;outline:none;cursor:pointer;min-width:160px;}
.filter-select option{background:#0d1424;}
.search-count{font-size:12.5px;color:rgba(255,255,255,0.38);font-weight:600;white-space:nowrap;}
.clear-btn{padding:11px 16px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.10);border-radius:12px;color:rgba(255,255,255,0.55);font-family:'Sora',sans-serif;font-size:12.5px;font-weight:700;cursor:pointer;transition:.2s;}
.clear-btn:hover{background:rgba(255,255,255,0.10);color:white;}
/* TABLE */
.table-box{background:rgba(4,10,30,0.52);border:1px solid rgba(255,255,255,0.08);backdrop-filter:blur(14px);border-radius:22px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:1000px;}
thead tr{background:rgba(255,255,255,0.04);}
th{text-align:left;padding:15px 18px;font-size:11px;font-weight:700;color:rgba(255,255,255,0.38);text-transform:uppercase;letter-spacing:0.8px;border-bottom:1px solid rgba(255,255,255,0.07);}
td{padding:15px 18px;font-size:13.5px;border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:middle;}
tr.data-row:last-child td{border-bottom:none;}
tr.data-row:hover td{background:rgba(255,255,255,0.025);}
tr.data-row.hidden-row{display:none;}
.badge-available  {background:rgba(16,185,129,0.18);color:#34d399;border:1px solid rgba(16,185,129,0.28);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;}
.badge-unavailable{background:rgba(100,116,139,0.20);color:#94a3b8;border:1px solid rgba(100,116,139,0.28);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;}
.badge-pending    {background:rgba(245,158,11,0.18);color:#fbbf24;border:1px solid rgba(245,158,11,0.28);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;}
.act{display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:9px;font-size:11.5px;font-weight:700;text-decoration:none;transition:.2s;margin-right:4px;margin-bottom:4px;border:none;cursor:pointer;}
.act:hover{transform:translateY(-1px);}
.act-avail  {background:linear-gradient(135deg,#10b981,#059669);color:white;}
.act-unavail{background:linear-gradient(135deg,#f59e0b,#d97706);color:white;}
.act-delete {background:linear-gradient(135deg,#ef4444,#dc2626);color:white;}
.no-results{text-align:center;padding:50px 20px;color:rgba(255,255,255,0.28);display:none;}
.no-results .nr-icon{font-size:44px;margin-bottom:12px;}
.highlight{background:rgba(245,158,11,0.28);border-radius:4px;padding:1px 3px;color:#fbbf24;}
@media(max-width:900px){.page-wrap{padding:20px;}.topbar{padding:14px 18px;}.search-bar{flex-direction:column;}.search-input-wrap,.filter-select{width:100%;min-width:unset;}}
</style>
</head>
<body>
<div class="slide-bg"><div class="slide active"></div><div class="slide"></div></div>
<div class="slide-overlay"></div>
<div class="topbar">
    <div class="logo">EstateFlow</div>
    <a href="admin_dashboard.php" class="back-btn">🏠 Dashboard</a>
</div>
<div class="page-wrap">
    <div class="page-head">
        <h1>Manage <span>Builders</span></h1>
        <p>Review and manage all builder registrations</p>
    </div>
    <div class="stats-row">
        <div class="stat-pill"><span>👷</span><span class="sp-num"><?= $total ?></span> Total</div>
        <div class="stat-pill" style="border-color:rgba(245,158,11,0.25)"><span>⏳</span><span class="sp-num" style="color:#fbbf24"><?= $pending ?></span> Pending</div>
        <div class="stat-pill" style="border-color:rgba(16,185,129,0.25)"><span>✅</span><span class="sp-num" style="color:#34d399"><?= $available ?></span> Available</div>
        <div class="stat-pill" style="border-color:rgba(100,116,139,0.25)"><span>⚫</span><span class="sp-num" style="color:#94a3b8"><?= $unavail ?></span> Unavailable</div>
    </div>
    <!-- SEARCH -->
    <div class="search-bar">
        <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="searchInput" placeholder="Search by builder name, location, contact, email...">
        </div>
        <select class="filter-select" id="statusFilter">
            <option value="all">All Status</option>
            <option value="pending">⏳ Pending</option>
            <option value="available">✅ Available</option>
            <option value="unavailable">⚫ Unavailable</option>
        </select>
        <span class="search-count" id="searchCount"></span>
        <button class="clear-btn" onclick="clearSearch()">✕ Clear</button>
    </div>
    <div class="table-box">
        <div class="table-scroll">
        <table>
            <thead><tr><th>#</th><th>Builder</th><th>Location</th><th>Contact</th><th>Email</th><th>Deal Type</th><th>JV Type</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="tableBody">
            <?php $i=1; while($row=mysqli_fetch_assoc($getData)):
                $s=strtolower($row['status']??'pending');
                $s = ($s===''||$s===null) ? 'pending' : $s;
            ?>
            <tr class="data-row"
                data-name="<?= strtolower(htmlspecialchars($row['builder_name'])) ?>"
                data-location="<?= strtolower(htmlspecialchars($row['location'])) ?>"
                data-contact="<?= strtolower(htmlspecialchars($row['contact_number']??'')) ?>"
                data-email="<?= strtolower(htmlspecialchars($row['email']??'')) ?>"
                data-status="<?= $s ?>">
                <td style="color:rgba(255,255,255,0.30);font-size:12px;"><?= $i++ ?></td>
                <td style="font-weight:700;" class="cell-name"><?= htmlspecialchars($row['builder_name']) ?></td>
                <td class="cell-location" style="color:rgba(255,255,255,0.62);">📍 <?= htmlspecialchars($row['location']) ?></td>
                <td class="cell-contact" style="font-size:13px;"><?= htmlspecialchars($row['contact_number']??'—') ?></td>
                <td class="cell-email" style="font-size:12.5px;color:rgba(255,255,255,0.55);"><?= htmlspecialchars($row['email']??'—') ?></td>
                <td style="font-size:13px;"><?= htmlspecialchars($row['purpose_type']??'—') ?></td>
                <td style="font-size:13px;"><?= htmlspecialchars($row['jv_type']??'—') ?></td>
                <td>
                    <?php if($s==='available')   echo "<span class='badge-available'>✅ Available</span>";
                    elseif($s==='unavailable')    echo "<span class='badge-unavailable'>⚫ Unavailable</span>";
                    else                          echo "<span class='badge-pending'>⏳ Pending</span>"; ?>
                </td>
                <td>
                    <a href="?available=<?= $row['id'] ?>" class="act act-avail" onclick="return confirm('Mark Available?')">✅ Available</a>
                    <a href="?unavailable=<?= $row['id'] ?>" class="act act-unavail" onclick="return confirm('Mark Unavailable?')">⚫ Unavailable</a>
                    <a href="?delete=<?= $row['id'] ?>" class="act act-delete" onclick="return confirm('Delete permanently?')">🗑 Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <div class="no-results" id="noResults"><div class="nr-icon">🔍</div><p>No results found.</p></div>
        </div>
    </div>
</div>
<script>
(function(){ var s=document.querySelectorAll('.slide'),c=0; setInterval(function(){ s[c].classList.remove('active'); c=(c+1)%s.length; s[c].classList.add('active'); },7000); })();
var searchInput=document.getElementById('searchInput'), statusFilter=document.getElementById('statusFilter'), searchCount=document.getElementById('searchCount'), noResults=document.getElementById('noResults');
function filterTable(){
    var q=searchInput.value.toLowerCase().trim(), status=statusFilter.value, rows=document.querySelectorAll('.data-row'), shown=0;
    rows.forEach(function(row){
        var matchSearch=!q||row.getAttribute('data-name').includes(q)||row.getAttribute('data-location').includes(q)||row.getAttribute('data-contact').includes(q)||row.getAttribute('data-email').includes(q);
        var matchStatus=status==='all'||row.getAttribute('data-status')===status;
        if(matchSearch&&matchStatus){ row.classList.remove('hidden-row'); shown++; } else { row.classList.add('hidden-row'); }
    });
    searchCount.textContent=shown+' result'+(shown!==1?'s':'')+' shown';
    noResults.style.display=shown===0?'block':'none';
}
function clearSearch(){ searchInput.value=''; statusFilter.value='all'; document.querySelectorAll('.data-row').forEach(function(r){r.classList.remove('hidden-row');}); searchCount.textContent=''; noResults.style.display='none'; }
searchInput.addEventListener('input',filterTable);
statusFilter.addEventListener('change',filterTable);
searchInput.addEventListener('keydown',function(e){if(e.key==='Escape')clearSearch();});
</script>
</body>
</html>
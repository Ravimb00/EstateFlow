<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
session_start();
include 'config/db.php';
include 'mail_config.php';

if(!isset($_SESSION['admin'])){ header("Location:admin_login.php"); exit(); }

/* APPROVE */
if(isset($_GET['approve'])){
    $id = intval($_GET['approve']);
    $getLand = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM jv_lands WHERE id='$id'"));
    mysqli_query($conn,"UPDATE jv_lands SET status='approved' WHERE id='$id'");
    $submittedBy = $getLand['submitted_by'];
    if(is_numeric($submittedBy)) $getUser = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id='$submittedBy'"));
    else { $s=mysqli_real_escape_string($conn,$submittedBy); $getUser=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE email='$s'")); }
    if($getUser){
        $userEmail=$getUser['email']; $userName=$getUser['name']??'Customer';
        $subject="EstateFlow Proposal Approval";
        $body="<h2 style='color:#10b981'>Greetings from EstateFlow 🎉</h2><p>Dear <b>$userName</b>,</p><p>Your <b>JV Land</b> proposal has been <b style='color:green'>Approved</b>.</p><p><b>Land:</b> {$getLand['land_name']}<br><b>Location:</b> {$getLand['location']}<br><b>Status:</b> Approved ✅</p><p>Please visit our office with original documents.</p><p>Warm Regards,<br><b>EstateFlow Management Team</b></p>";
        sendMail($userEmail,$subject,$body);
    }
    header("Location:manage_jv.php"); exit();
}

/* REJECT */
if(isset($_GET['reject'])){
    $id = intval($_GET['reject']);
    $getLand = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM jv_lands WHERE id='$id'"));
    mysqli_query($conn,"UPDATE jv_lands SET status='Rejected' WHERE id='$id'");
    $submittedBy = $getLand['submitted_by'];
    if(is_numeric($submittedBy)) $getUser = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id='$submittedBy'"));
    else { $s=mysqli_real_escape_string($conn,$submittedBy); $getUser=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE email='$s'")); }
    if($getUser){
        $userEmail=$getUser['email']; $userName=$getUser['name']??'Customer';
        $subject="EstateFlow Proposal Update";
        $body="<h2 style='color:#ef4444'>Greetings from EstateFlow</h2><p>Dear <b>$userName</b>,</p><p>Your JV Land proposal could <b style='color:red'>not be approved</b> at this stage.</p><p><b>Land:</b> {$getLand['land_name']}<br><b>Location:</b> {$getLand['location']}<br><b>Status:</b> Rejected ❌</p><p>You may resubmit with updated details.</p><p>Warm Regards,<br><b>EstateFlow Support Team</b></p>";
        sendMail($userEmail,$subject,$body);
    }
    header("Location:manage_jv.php"); exit();
}

/* DELETE */
if(isset($_GET['delete'])){ $id=intval($_GET['delete']); mysqli_query($conn,"DELETE FROM jv_lands WHERE id='$id'"); header("Location:manage_jv.php"); exit(); }

$getJV = mysqli_query($conn,"SELECT * FROM jv_lands ORDER BY id DESC");
$total    = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM jv_lands"));
$pending  = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM jv_lands WHERE status='Pending'"));
$approved = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM jv_lands WHERE status='approved'"));
$rejected = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM jv_lands WHERE status='Rejected'"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manage JV Lands – EstateFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Sora',sans-serif;}
body{background:#020617;min-height:100vh;color:white;overflow-x:hidden;}

.slide-bg{position:fixed;inset:0;z-index:0;}
.slide{position:absolute;inset:0;background-size:cover;background-position:center;opacity:0;transition:opacity 2.4s ease-in-out;animation:kb 16s ease-in-out infinite alternate;}
.slide.active{opacity:1;}
@keyframes kb{0%{transform:scale(1)}100%{transform:scale(1.08)}}
.slide:nth-child(1){background-image:url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=1920&q=95');}
.slide:nth-child(2){background-image:url('https://images.unsplash.com/photo-1460317442991-0ec209397118?w=1920&q=95');}
.slide:nth-child(3){background-image:url('https://images.unsplash.com/photo-1494526585095-c41746248156?w=1920&q=95');}
.slide-overlay{position:fixed;inset:0;z-index:1;background:rgba(2,6,23,0.75);}

/* TOPBAR */
.topbar{position:sticky;top:0;z-index:100;display:flex;justify-content:space-between;align-items:center;padding:16px 36px;background:rgba(2,6,23,0.65);backdrop-filter:blur(22px);border-bottom:1px solid rgba(255,255,255,0.07);}
.logo{font-size:24px;font-weight:900;background:linear-gradient(135deg,#f8d66d,#d78655);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.back-btn{text-decoration:none;padding:10px 22px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#6366f1);color:white;font-size:13px;font-weight:700;transition:.2s;display:flex;align-items:center;gap:7px;}
.back-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(59,130,246,0.35);}

/* PAGE WRAP */
.page-wrap{position:relative;z-index:10;padding:30px 36px 50px;}

/* PAGE HEAD */
.page-head{margin-bottom:24px;}
.page-head h1{font-size:36px;font-weight:900;letter-spacing:-1.5px;margin-bottom:5px;}
.page-head h1 span{background:linear-gradient(135deg,#3b82f6,#6366f1);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.page-head p{font-size:13px;color:rgba(255,255,255,0.45);}

/* STATS */
.stats-row{display:flex;gap:12px;margin-bottom:22px;flex-wrap:wrap;}
.stat-pill{padding:11px 20px;border-radius:13px;background:rgba(4,10,30,0.60);border:1px solid rgba(255,255,255,0.08);backdrop-filter:blur(10px);font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;}
.sp-num{font-size:20px;font-weight:900;}

/* SEARCH + FILTER BAR */
.search-bar{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;}
.search-input-wrap{position:relative;flex:1;min-width:220px;}
.search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;color:rgba(255,255,255,0.35);pointer-events:none;}
.search-input{width:100%;padding:12px 14px 12px 42px;background:rgba(4,10,30,0.60);border:1px solid rgba(255,255,255,0.10);border-radius:13px;color:white;font-family:'Sora',sans-serif;font-size:13.5px;outline:none;transition:.2s;backdrop-filter:blur(10px);}
.search-input:focus{border-color:rgba(59,130,246,0.60);box-shadow:0 0 0 3px rgba(59,130,246,0.12);}
.search-input::placeholder{color:rgba(255,255,255,0.28);}
.filter-select{padding:12px 16px;background:rgba(4,10,30,0.60);border:1px solid rgba(255,255,255,0.10);border-radius:13px;color:white;font-family:'Sora',sans-serif;font-size:13px;outline:none;cursor:pointer;backdrop-filter:blur(10px);min-width:150px;}
.filter-select option{background:#0d1424;}
.search-count{font-size:12.5px;color:rgba(255,255,255,0.38);font-weight:600;white-space:nowrap;padding:0 4px;}
.clear-btn{padding:11px 16px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.10);border-radius:12px;color:rgba(255,255,255,0.55);font-family:'Sora',sans-serif;font-size:12.5px;font-weight:700;cursor:pointer;transition:.2s;}
.clear-btn:hover{background:rgba(255,255,255,0.10);color:white;}

/* TABLE */
.table-box{background:rgba(4,10,30,0.52);border:1px solid rgba(255,255,255,0.08);backdrop-filter:blur(14px);border-radius:22px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:860px;}
thead tr{background:rgba(255,255,255,0.04);}
th{text-align:left;padding:15px 18px;font-size:11px;font-weight:700;color:rgba(255,255,255,0.38);text-transform:uppercase;letter-spacing:0.8px;border-bottom:1px solid rgba(255,255,255,0.07);}
td{padding:15px 18px;font-size:13.5px;border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:middle;}
tr.data-row:last-child td{border-bottom:none;}
tr.data-row:hover td{background:rgba(255,255,255,0.025);}
tr.data-row.hidden-row{display:none;}

.badge-pending {background:rgba(245,158,11,0.18);color:#fbbf24;border:1px solid rgba(245,158,11,0.28);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;}
.badge-approved{background:rgba(16,185,129,0.18);color:#34d399;border:1px solid rgba(16,185,129,0.28);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;}
.badge-rejected{background:rgba(239,68,68,0.18);color:#f87171;border:1px solid rgba(239,68,68,0.28);padding:5px 13px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;}

.act{display:inline-flex;align-items:center;gap:5px;padding:7px 13px;border-radius:9px;font-size:12px;font-weight:700;text-decoration:none;transition:.2s;margin-right:5px;border:none;cursor:pointer;}
.act:hover{transform:translateY(-1px);}
.act-approve{background:linear-gradient(135deg,#10b981,#059669);color:white;}
.act-reject {background:linear-gradient(135deg,#f59e0b,#d97706);color:white;}
.act-delete {background:linear-gradient(135deg,#ef4444,#dc2626);color:white;}

/* No results */
.no-results{text-align:center;padding:50px 20px;color:rgba(255,255,255,0.28);display:none;}
.no-results .nr-icon{font-size:44px;margin-bottom:12px;}

/* Highlight match */
.highlight{background:rgba(245,158,11,0.30);border-radius:4px;padding:1px 3px;color:#fbbf24;}

@media(max-width:900px){.page-wrap{padding:20px;}.page-head h1{font-size:26px;}.topbar{padding:14px 18px;}.search-bar{flex-direction:column;}.search-input-wrap,.filter-select{width:100%;min-width:unset;}}
</style>
</head>
<body>
<div class="slide-bg"><div class="slide active"></div><div class="slide"></div><div class="slide"></div></div>
<div class="slide-overlay"></div>

<div class="topbar">
    <div class="logo">EstateFlow</div>
    <a href="admin_dashboard.php" class="back-btn">🏠 Dashboard</a>
</div>

<div class="page-wrap">
    <div class="page-head">
        <h1>Manage <span>JV Lands</span></h1>
        <p>Review, approve or reject joint venture land submissions</p>
    </div>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-pill"><span>📋</span><span class="sp-num"><?= $total ?></span> Total</div>
        <div class="stat-pill" style="border-color:rgba(245,158,11,0.25)"><span>⏳</span><span class="sp-num" style="color:#fbbf24"><?= $pending ?></span> Pending</div>
        <div class="stat-pill" style="border-color:rgba(16,185,129,0.25)"><span>✅</span><span class="sp-num" style="color:#34d399"><?= $approved ?></span> Approved</div>
        <div class="stat-pill" style="border-color:rgba(239,68,68,0.25)"><span>❌</span><span class="sp-num" style="color:#f87171"><?= $rejected ?></span> Rejected</div>
    </div>

    <!-- SEARCH BAR -->
    <div class="search-bar">
        <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="searchInput"
                   placeholder="Search by land name, location, builder...">
        </div>
        <select class="filter-select" id="statusFilter">
            <option value="all">All Status</option>
            <option value="pending">⏳ Pending</option>
            <option value="approved">✅ Approved</option>
            <option value="rejected">❌ Rejected</option>
        </select>
        <span class="search-count" id="searchCount"></span>
        <button class="clear-btn" onclick="clearSearch()">✕ Clear</button>
    </div>

    <!-- TABLE -->
    <div class="table-box">
        <div class="table-scroll">
        <table>
            <thead>
            <tr>
                <th>#</th><th>Land Name</th><th>Location</th><th>Builder</th><th>Acres</th><th>Deal Value</th><th>Submitted By</th><th>Status</th><th>Actions</th>
            </tr>
            </thead>
            <tbody id="tableBody">
            <?php $i=1; while($row=mysqli_fetch_assoc($getJV)): $s=strtolower($row['status']); ?>
            <tr class="data-row"
                data-name="<?= strtolower(htmlspecialchars($row['land_name'])) ?>"
                data-location="<?= strtolower(htmlspecialchars($row['location'])) ?>"
                data-builder="<?= strtolower(htmlspecialchars($row['builder'])) ?>"
                data-status="<?= $s ?>">
                <td style="color:rgba(255,255,255,0.30);font-size:12px;"><?= $i++ ?></td>
                <td style="font-weight:700;" class="cell-name"><?= htmlspecialchars($row['land_name']) ?></td>
                <td style="color:rgba(255,255,255,0.62);" class="cell-location">📍 <?= htmlspecialchars($row['location']) ?></td>
                <td class="cell-builder"><?= htmlspecialchars($row['builder']) ?></td>
                <td><?= htmlspecialchars($row['acres']) ?> ac</td>
                <td style="color:#fbbf24;font-weight:700;">₹<?= htmlspecialchars($row['deal_value']) ?></td>
                <td style="font-size:12px;color:rgba(255,255,255,0.45);"><?= htmlspecialchars($row['submitted_by'] ?? '—') ?></td>
                <td>
                    <?php if($s==='approved') echo "<span class='badge-approved'>✅ Approved</span>";
                    elseif($s==='rejected')   echo "<span class='badge-rejected'>❌ Rejected</span>";
                    else                      echo "<span class='badge-pending'>⏳ Pending</span>"; ?>
                </td>
                <td>
                    <?php if($s!=='approved'): ?>
                    <a href="?approve=<?= $row['id'] ?>" class="act act-approve" onclick="return confirm('Approve this JV Land?')">✅ Approve</a>
                    <?php endif; ?>
                    <?php if($s!=='rejected'): ?>
                    <a href="?reject=<?= $row['id'] ?>" class="act act-reject" onclick="return confirm('Reject this JV Land?')">❌ Reject</a>
                    <?php endif; ?>
                    <a href="?delete=<?= $row['id'] ?>" class="act act-delete" onclick="return confirm('Delete permanently?')">🗑</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <div class="no-results" id="noResults">
            <div class="nr-icon">🔍</div>
            <p>No results found. Try a different search.</p>
        </div>
        </div>
    </div>
</div>

<script>
(function(){ var s=document.querySelectorAll('.slide'),c=0; setInterval(function(){ s[c].classList.remove('active'); c=(c+1)%s.length; s[c].classList.add('active'); },7000); })();

var searchInput  = document.getElementById('searchInput');
var statusFilter = document.getElementById('statusFilter');
var searchCount  = document.getElementById('searchCount');
var noResults    = document.getElementById('noResults');

function filterTable(){
    var q      = searchInput.value.toLowerCase().trim();
    var status = statusFilter.value;
    var rows   = document.querySelectorAll('.data-row');
    var shown  = 0;

    rows.forEach(function(row){
        var name     = row.getAttribute('data-name');
        var location = row.getAttribute('data-location');
        var builder  = row.getAttribute('data-builder');
        var rowStatus= row.getAttribute('data-status');

        var matchSearch = !q || name.includes(q) || location.includes(q) || builder.includes(q);
        var matchStatus = status==='all' || rowStatus===status || (status==='pending' && rowStatus==='pending');

        if(matchSearch && matchStatus){
            row.classList.remove('hidden-row');
            shown++;
            /* highlight */
            if(q){
                highlightCell(row.querySelector('.cell-name'), q);
                highlightCell(row.querySelector('.cell-location'), q);
                highlightCell(row.querySelector('.cell-builder'), q);
            } else {
                clearHighlight(row.querySelector('.cell-name'));
                clearHighlight(row.querySelector('.cell-location'));
                clearHighlight(row.querySelector('.cell-builder'));
            }
        } else {
            row.classList.add('hidden-row');
        }
    });

    searchCount.textContent = shown + ' result' + (shown!==1?'s':'') + ' shown';
    noResults.style.display = shown===0 ? 'block' : 'none';
}

function highlightCell(cell, q){
    if(!cell) return;
    var text = cell.textContent;
    var idx  = text.toLowerCase().indexOf(q);
    if(idx>=0){
        cell.innerHTML = text.substring(0,idx)+'<span class="highlight">'+text.substring(idx,idx+q.length)+'</span>'+text.substring(idx+q.length);
    }
}
function clearHighlight(cell){ if(cell) cell.innerHTML = cell.textContent; }

function clearSearch(){
    searchInput.value=''; statusFilter.value='all';
    filterTable();
    searchCount.textContent='';
    document.querySelectorAll('.data-row').forEach(function(r){ r.classList.remove('hidden-row'); clearHighlight(r.querySelector('.cell-name')); clearHighlight(r.querySelector('.cell-location')); clearHighlight(r.querySelector('.cell-builder')); });
    noResults.style.display='none';
}

searchInput.addEventListener('input', filterTable);
statusFilter.addEventListener('change', filterTable);
searchInput.addEventListener('keydown', function(e){ if(e.key==='Escape') clearSearch(); });
</script>
</body>
</html>
<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
session_start();
include 'config/db.php';

if(!isset($_SESSION['admin'])){
    header("Location:admin_login.php");
    exit();
}

$adminId  = $_SESSION['admin'];
$getAdmin = mysqli_query($conn, "SELECT * FROM admin WHERE id='$adminId' LIMIT 1");
$admin    = mysqli_fetch_assoc($getAdmin);

if(!$admin){
    session_destroy();
    header("Location:admin_login.php");
    exit();
}

/* ── COUNTS ── */
$userCount       = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM users"));
$jvApproved      = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM jv_lands WHERE status='approved'"));
$outrateApproved = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM outrate_lands WHERE status='approved'"));
$builderCount    = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM builders"));

$photoSrc = (!empty($admin['photo']) && file_exists($admin['photo']))
            ? $admin['photo']
            : 'https://i.pravatar.cc/100?img=12';

/* ══════════════════════════════════════════════
   GRAPH DATA — Area-wise Market Value
   jv_lands      : location + deal_value     (varchar e.g. "10 Cr")
   outrate_lands : location + expected_price (varchar e.g. "75 Cr")
   Parse Indian price strings → numeric (Cr→×1Cr, L→×1L, K→×1K)
══════════════════════════════════════════════ */

/**
 * Parse Indian price strings like "10 Cr", "75 Cr", "50 L", "500 K", "5000000"
 * Returns numeric value in rupees
 */
function parseIndianPrice($str){
    if(empty($str)) return 0;
    $str = trim($str);
    // Remove ₹ and commas
    $str = str_replace(['₹',','], '', $str);
    $str = trim($str);
    $lower = strtolower($str);

    if(strpos($lower,'cr') !== false){
        $num = floatval($str);
        return $num * 10000000; // 1 Cr = 1,00,00,000
    } elseif(strpos($lower,'l') !== false || strpos($lower,'lac') !== false || strpos($lower,'lakh') !== false){
        $num = floatval($str);
        return $num * 100000;
    } elseif(strpos($lower,'k') !== false){
        $num = floatval($str);
        return $num * 1000;
    } else {
        return floatval($str);
    }
}

$graphLabels   = [];
$jvValues      = [];
$outrateValues = [];
$allAreas      = [];

/* ── Collect all unique locations ── */
$r = mysqli_query($conn,"SELECT DISTINCT location FROM jv_lands WHERE location IS NOT NULL AND location!='' ORDER BY location LIMIT 12");
while($row = mysqli_fetch_assoc($r)) $allAreas[$row['location']] = true;

$r = mysqli_query($conn,"SELECT DISTINCT location FROM outrate_lands WHERE location IS NOT NULL AND location!='' ORDER BY location LIMIT 12");
while($row = mysqli_fetch_assoc($r)) $allAreas[$row['location']] = true;

if(!empty($allAreas)){
    foreach(array_keys($allAreas) as $area){
        $graphLabels[] = $area;
        $safeArea = mysqli_real_escape_string($conn, $area);

        /* JV — fetch all deal_value strings for this area, parse & average */
        $jvTotal = 0; $jvCount = 0;
        $r = mysqli_query($conn,
            "SELECT deal_value FROM jv_lands
             WHERE location='$safeArea' AND deal_value IS NOT NULL AND deal_value!=''");
        while($row = mysqli_fetch_assoc($r)){
            $parsed = parseIndianPrice($row['deal_value']);
            if($parsed > 0){ $jvTotal += $parsed; $jvCount++; }
        }
        $jvValues[] = $jvCount > 0 ? round($jvTotal / $jvCount) : 0;

        /* Outrate — fetch all expected_price strings for this area, parse & average */
        $orTotal = 0; $orCount = 0;
        $r = mysqli_query($conn,
            "SELECT expected_price FROM outrate_lands
             WHERE location='$safeArea' AND expected_price IS NOT NULL AND expected_price!=''");
        while($row = mysqli_fetch_assoc($r)){
            $parsed = parseIndianPrice($row['expected_price']);
            if($parsed > 0){ $orTotal += $parsed; $orCount++; }
        }
        $outrateValues[] = $orCount > 0 ? round($orTotal / $orCount) : 0;
    }
}

/* ── Fallback sample data if DB has no data ── */
if(empty($graphLabels)){
    $graphLabels   = ['Jayanagar','Koramangala','Whitefield','HSR Layout','Indiranagar','Bannerghatta','Sarjapur','Hebbal'];
    $jvValues      = [42000000,58000000,65000000,51000000,72000000,38000000,46000000,54000000];
    $outrateValues = [38000000,52000000,59000000,47000000,68000000,34000000,42000000,49000000];
}

/* JSON for JS */
$labelsJson   = json_encode($graphLabels);
$jvJson       = json_encode($jvValues);
$outrateJson  = json_encode($outrateValues);

/* ── Determine high / medium / low areas ── */
$combined = [];
foreach($graphLabels as $i => $label){
    $combined[$label] = max($jvValues[$i], $outrateValues[$i]);
}
arsort($combined);
$sortedAreas = array_keys($combined);
$totalAreas  = count($sortedAreas);
$highAreas   = array_slice($sortedAreas, 0, max(1, intval($totalAreas*0.33)));
$lowAreas    = array_slice($sortedAreas, -max(1, intval($totalAreas*0.33)));
$midAreas    = array_diff($sortedAreas, $highAreas, $lowAreas);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EstateFlow Premium Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Sora',sans-serif; }
body{ background:#020617; min-height:100vh; overflow-x:hidden; color:white; display:flex; }

/* ── Slideshow bg (unchanged) ── */
.slide-bg{ position:fixed; top:0; left:0; width:100%; height:100%; z-index:0; }
.slide{ position:absolute; inset:0; background-size:cover; background-position:center; background-repeat:no-repeat; opacity:0; transition:opacity 2s ease; animation:zoom 14s linear infinite; }
.slide.active{ opacity:1; }
@keyframes zoom{ 0%{transform:scale(1)} 100%{transform:scale(1.08)} }
.slide:nth-child(1){ background-image:url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=1920&q=95'); }
.slide:nth-child(2){ background-image:url('https://images.unsplash.com/photo-1494526585095-c41746248156?w=1920&q=95'); }
.slide:nth-child(3){ background-image:url('https://images.unsplash.com/photo-1460317442991-0ec209397118?w=1920&q=95'); }
.slide:nth-child(4){ background-image:url('https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=1920&q=95'); }
.slide:nth-child(5){ background-image:url('https://images.unsplash.com/photo-1511818966892-d7d671e672a2?w=1920&q=95'); }
.overlay{ position:fixed; inset:0; background:rgba(2,6,23,.45); z-index:1; }

/* ── Sidebar (unchanged) ── */
.sidebar{ width:250px; height:100vh; position:fixed; left:0; top:0; z-index:100; padding:28px 18px; display:flex; flex-direction:column; justify-content:space-between; background:rgba(2,6,23,.55); backdrop-filter:blur(18px); border-right:1px solid rgba(255,255,255,.06); }
.logo{ font-size:34px; font-weight:800; margin-bottom:40px; background:linear-gradient(135deg,#f8d66d,#d78655); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.menu{ display:flex; flex-direction:column; gap:8px; }
.menu a{ text-decoration:none; padding:14px 16px; border-radius:14px; font-size:14px; font-weight:600; color:rgba(255,255,255,.72); transition:.3s; display:flex; align-items:center; gap:8px; }
.menu a:hover{ background:rgba(255,255,255,.08); color:white; }
.menu .active{ background:linear-gradient(135deg,#3b82f6,#9333ea); color:white; }
.logout{ display:flex; justify-content:center; align-items:center; padding:14px; border-radius:14px; text-decoration:none; background:linear-gradient(135deg,#ef4444,#dc2626); font-weight:700; color:white; gap:8px; transition:.2s; }
.logout:hover{ opacity:.85; transform:translateY(-1px); }

/* ── Main ── */
.main{ margin-left:250px; width:calc(100% - 250px); padding:30px; position:relative; z-index:10; }
.topbar{ display:flex; justify-content:space-between; align-items:center; gap:16px; margin-bottom:28px; }
.welcome-box{ flex:1; padding:24px; border-radius:22px; background:linear-gradient(135deg,rgba(109,60,200,.55),rgba(56,108,220,.35)); border:1px solid rgba(255,255,255,.10); backdrop-filter:blur(10px); }
.welcome-box h2{ font-size:24px; font-weight:800; margin-bottom:6px; }
.welcome-box p{ font-size:13px; color:rgba(255,255,255,.72); }
.right-top{ display:flex; align-items:center; gap:14px; }
.time-box{ padding:14px 18px; border-radius:18px; background:rgba(2,6,23,.35); border:1px solid rgba(255,255,255,.08); backdrop-filter:blur(10px); }
.t-date{ font-size:11px; color:rgba(255,255,255,.55); margin-bottom:4px; }
.t-time{ font-size:22px; font-weight:800; }
.admin-box{ display:flex; align-items:center; gap:12px; padding:12px 16px; border-radius:18px; background:rgba(2,6,23,.35); border:1px solid rgba(255,255,255,.08); backdrop-filter:blur(10px); }
.admin-box img{ width:46px; height:46px; border-radius:50%; object-fit:cover; border:2px solid rgba(255,255,255,.15); }
.a-name{ font-size:15px; font-weight:700; }
.a-email{ font-size:11px; color:rgba(255,255,255,.55); margin-top:3px; }
.main-title h1{ font-size:42px; font-weight:800; margin-bottom:8px; text-shadow:0 2px 30px rgba(0,0,0,.45); }
.main-title p{ font-size:14px; color:rgba(255,255,255,.70); }

/* ── Stat cards (unchanged + improved colours) ── */
.cards{ display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-top:26px; }
.card{ height:150px; padding:22px; border-radius:22px; display:flex; flex-direction:column; justify-content:center; backdrop-filter:blur(8px); transition:.3s; box-shadow:0 6px 20px rgba(0,0,0,.25); }
.card:hover{ transform:translateY(-5px); }
.c-label{ font-size:14px; font-weight:700; margin-bottom:12px; }
.c-value{ font-size:54px; font-weight:800; line-height:1; color:#fff; }
.green { background:linear-gradient(135deg,rgba(34,197,94,.30),rgba(16,90,50,.45)); border:1px solid rgba(34,197,94,.28); }
.blue  { background:linear-gradient(135deg,rgba(59,130,246,.30),rgba(30,64,175,.45)); border:1px solid rgba(59,130,246,.28); }
.purple{ background:linear-gradient(135deg,rgba(168,85,247,.30),rgba(91,33,182,.45)); border:1px solid rgba(168,85,247,.28); }
.orange{ background:linear-gradient(135deg,rgba(251,146,60,.30),rgba(154,52,18,.45)); border:1px solid rgba(251,146,60,.28); }
.green .c-label{ color:rgba(134,239,172,.85); }
.blue  .c-label{ color:rgba(147,197,253,.85); }
.purple .c-label{ color:rgba(196,181,253,.85); }
.orange .c-label{ color:rgba(253,186,116,.85); }

/* ── Bottom grid (unchanged) ── */
.bottom-grid{ display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-top:28px; }
.glass-panel{ background:rgba(4,10,30,.35); padding:26px; border-radius:22px; border:1px solid rgba(255,255,255,.08); backdrop-filter:blur(10px); }
.glass-panel h3{ font-size:20px; font-weight:700; margin-bottom:18px; }
table{ width:100%; border-collapse:collapse; }
table th{ text-align:left; padding-bottom:12px; font-size:12px; color:rgba(255,255,255,.45); border-bottom:1px solid rgba(255,255,255,.06); }
table td{ padding:14px 0; font-size:13px; border-bottom:1px solid rgba(255,255,255,.05); }
.badge{ background:rgba(16,185,129,.18); color:#34d399; padding:5px 12px; border-radius:20px; font-size:11px; font-weight:700; }
.activity-item{ display:flex; align-items:center; gap:12px; padding:14px 0; border-bottom:1px solid rgba(255,255,255,.05); font-size:13px; }
.activity-dot{ width:8px; height:8px; border-radius:50%; }

/* ══════════════════════════════════
   GRAPH SECTION — NEW
══════════════════════════════════ */
.graph-section{ margin-top:28px; }
.graph-header{ display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
.graph-header h2{ font-size:22px; font-weight:800; }
.graph-header p{ font-size:13px; color:rgba(255,255,255,.55); margin-top:3px; }

/* Legend tabs */
.graph-tabs{ display:flex; gap:8px; }
.gtab{ padding:8px 16px; border-radius:20px; font-size:12px; font-weight:700; cursor:pointer; border:1px solid rgba(255,255,255,.12); background:rgba(255,255,255,.05); color:rgba(255,255,255,.6); transition:.2s; }
.gtab.active{ background:rgba(255,255,255,.12); color:#fff; border-color:rgba(255,255,255,.25); }
.gtab:hover{ background:rgba(255,255,255,.10); color:#fff; }

/* Main chart card */
.chart-card{ background:rgba(4,10,30,.40); border-radius:22px; border:1px solid rgba(255,255,255,.08); backdrop-filter:blur(12px); padding:28px 26px 20px; position:relative; overflow:hidden; }
.chart-card::before{ content:''; position:absolute; top:-60px; right:-60px; width:200px; height:200px; background:radial-gradient(circle,rgba(99,102,241,.15),transparent 70%); pointer-events:none; }
.chart-wrap{ position:relative; height:320px; }

/* Zone badges row */
.zone-row{ display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-top:20px; }
.zone-card{ padding:16px 18px; border-radius:16px; display:flex; align-items:flex-start; gap:12px; }
.zone-card.high  { background:rgba(239,68,68,.10); border:1px solid rgba(239,68,68,.22); }
.zone-card.medium{ background:rgba(245,158,11,.10); border:1px solid rgba(245,158,11,.22); }
.zone-card.low   { background:rgba(34,197,94,.10);  border:1px solid rgba(34,197,94,.22); }
.zone-pip{ width:10px; height:10px; border-radius:50%; flex-shrink:0; margin-top:4px; }
.zone-card.high   .zone-pip{ background:#ef4444; box-shadow:0 0 8px #ef444466; }
.zone-card.medium .zone-pip{ background:#f59e0b; box-shadow:0 0 8px #f59e0b66; }
.zone-card.low    .zone-pip{ background:#22c55e; box-shadow:0 0 8px #22c55e66; }
.zone-title{ font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; margin-bottom:5px; }
.zone-card.high   .zone-title{ color:#f87171; }
.zone-card.medium .zone-title{ color:#fbbf24; }
.zone-card.low    .zone-title{ color:#4ade80; }
.zone-areas{ font-size:13px; color:rgba(255,255,255,.75); line-height:1.6; }

/* Mini stats row */
.mini-stats{ display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-top:14px; }
.mini-stat{ background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); border-radius:14px; padding:14px 16px; }
.mini-stat-label{ font-size:11px; color:rgba(255,255,255,.45); margin-bottom:5px; text-transform:uppercase; letter-spacing:.06em; }
.mini-stat-value{ font-size:20px; font-weight:800; }

@media(max-width:1200px){ .cards{ grid-template-columns:repeat(2,1fr); } .zone-row{ grid-template-columns:1fr; } }
@media(max-width:1000px){ .sidebar{display:none;} .main{margin-left:0;width:100%;} .bottom-grid{grid-template-columns:1fr;} .topbar{flex-direction:column;align-items:flex-start;} }
@media(max-width:700px){ .cards{grid-template-columns:1fr;} .main-title h1{font-size:30px;} .mini-stats{grid-template-columns:1fr;} }
</style>
</head>
<body>

<div class="slide-bg">
    <div class="slide active"></div><div class="slide"></div><div class="slide"></div>
    <div class="slide"></div><div class="slide"></div>
</div>
<div class="overlay"></div>

<!-- SIDEBAR (unchanged) -->
<div class="sidebar">
    <div>
        <div class="logo">EstateFlow</div>
        <div class="menu">
            <a href="admin_dashboard.php" class="active"><span>🏠</span> Dashboard</a>
            <a href="users.php"><span>👥</span> Users</a>
            <a href="manage_jv.php"><span>🏢</span> JV Lands</a>
            <a href="manage_outrate.php"><span>🤝</span> Outrate Lands</a>
            <a href="manage_builders.php"><span>👷</span> Builders</a>
            <a href="settings.php"><span>⚙️</span> Settings</a>
        </div>
    </div>
    <a href="admin_logout.php" class="logout"><span>🚪</span> Logout</a>
</div>

<div class="main">

    <!-- TOPBAR (unchanged) -->
    <div class="topbar">
        <div class="welcome-box">
            <h2>Welcome Back, <?= htmlspecialchars($admin['name']) ?> 👋</h2>
            <p>Manage users, approvals and builder activities in real-time</p>
        </div>
        <div class="right-top">
            <div class="time-box">
                <div class="t-date" id="date"></div>
                <div class="t-time" id="time"></div>
            </div>
            <div class="admin-box">
                <img src="<?= $photoSrc ?>" alt="admin">
                <div>
                    <div class="a-name"><?= htmlspecialchars($admin['name']) ?></div>
                    <div class="a-email"><?= htmlspecialchars($admin['email']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- TITLE (unchanged) -->
    <div class="main-title">
        <h1>EstateFlow Dashboard</h1>
        <p>Here's what's happening with EstateFlow today.</p>
    </div>

    <!-- STAT CARDS (unchanged) -->
    <div class="cards">
        <div class="card green"><div class="c-label">Total Users</div><div class="c-value"><?= $userCount ?></div></div>
        <div class="card blue"><div class="c-label">JV Lands</div><div class="c-value"><?= $jvApproved ?></div></div>
        <div class="card purple"><div class="c-label">Outrate Lands</div><div class="c-value"><?= $outrateApproved ?></div></div>
        <div class="card orange"><div class="c-label">Builders</div><div class="c-value"><?= $builderCount ?></div></div>
    </div>

    <!-- ══════════════════════════════════════
         MARKET VALUE GRAPH — NEW SECTION
    ══════════════════════════════════════ -->
    <div class="graph-section">
        <div class="graph-header">
            <div>
                <h2>📊 Area-wise Market Value</h2>
                <p>Average land price comparison — JV vs Outrate (approved listings)</p>
            </div>
            <div class="graph-tabs">
                <button class="gtab active" onclick="setChart('bar',this)">Bar</button>
                <button class="gtab" onclick="setChart('line',this)">Line</button>
                <button class="gtab" onclick="setChart('radar',this)">Radar</button>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-wrap">
                <canvas id="marketChart"></canvas>
            </div>

            <!-- Mini summary stats -->
            <div class="mini-stats">
                <?php
                $allMerged  = array_merge($jvValues, $outrateValues);
                $allNonZero = array_values(array_filter($allMerged, function($v){ return $v > 0; }));
                $maxVal     = !empty($allMerged)  ? max($allMerged)   : 0;
                $minVal     = !empty($allNonZero) ? min($allNonZero)  : 0;
                $totalItems = count($jvValues) + count($outrateValues);
                $sumAll     = array_sum($allMerged);
                $avgAll     = ($totalItems > 0 && $sumAll > 0) ? round($sumAll / $totalItems) : 0;
                $maxLabel   = '';
                foreach($graphLabels as $i => $lbl){
                    $jvV = isset($jvValues[$i])     ? $jvValues[$i]     : 0;
                    $orV = isset($outrateValues[$i]) ? $outrateValues[$i]: 0;
                    if($maxVal > 0 && max($jvV,$orV) === $maxVal){ $maxLabel = $lbl; break; }
                }
                function fmtPrice($v){
                    if($v>=10000000) return '₹'.round($v/10000000,2).' Cr';
                    if($v>=100000)   return '₹'.round($v/100000,2).' L';
                    if($v>=1000)     return '₹'.round($v/1000,1).' K';
                    return $v>0?'₹'.$v:'N/A';
                }
                ?>
                <div class="mini-stat">
                    <div class="mini-stat-label">🔴 Highest Area</div>
                    <div class="mini-stat-value" style="color:#f87171;font-size:16px"><?= htmlspecialchars($maxLabel) ?: 'N/A' ?></div>
                    <div style="font-size:12px;color:rgba(255,255,255,.45);margin-top:3px"><?= fmtPrice($maxVal) ?></div>
                </div>
                <div class="mini-stat">
                    <div class="mini-stat-label">📈 Avg Market Value</div>
                    <div class="mini-stat-value" style="color:#fbbf24"><?= fmtPrice($avgAll) ?></div>
                </div>
                <div class="mini-stat">
                    <div class="mini-stat-label">🟢 Total Areas Tracked</div>
                    <div class="mini-stat-value" style="color:#4ade80"><?= count($graphLabels) ?></div>
                </div>
            </div>

            <!-- Zone cards: High / Medium / Low -->
            <div class="zone-row" style="margin-top:18px">
                <div class="zone-card high">
                    <div class="zone-pip"></div>
                    <div>
                        <div class="zone-title">🔴 High Value Zones</div>
                        <div class="zone-areas">
                            <?= implode(', ', array_map('htmlspecialchars', $highAreas)) ?: 'N/A' ?>
                        </div>
                    </div>
                </div>
                <div class="zone-card medium">
                    <div class="zone-pip"></div>
                    <div>
                        <div class="zone-title">🟡 Medium Value Zones</div>
                        <div class="zone-areas">
                            <?= implode(', ', array_map('htmlspecialchars', array_values($midAreas))) ?: 'N/A' ?>
                        </div>
                    </div>
                </div>
                <div class="zone-card low">
                    <div class="zone-pip"></div>
                    <div>
                        <div class="zone-title">🟢 Affordable Zones</div>
                        <div class="zone-areas">
                            <?= implode(', ', array_map('htmlspecialchars', $lowAreas)) ?: 'N/A' ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTTOM GRID (unchanged) -->
    <div class="bottom-grid">
        <div class="glass-panel">
            <h3>Latest Registered Users</h3>
            <table>
                <tr><th>User</th><th>Email</th><th>Status</th></tr>
                <?php
                $getUsers = mysqli_query($conn,"SELECT * FROM users ORDER BY id DESC LIMIT 5");
                while($row = mysqli_fetch_assoc($getUsers)):
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?></td>
                    <td style="color:rgba(255,255,255,.50)"><?= htmlspecialchars($row['email']) ?></td>
                    <td><span class="badge">✓ Verified</span></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        <div class="glass-panel">
            <h3>Recent Activities</h3>
            <div class="activity-item"><div class="activity-dot" style="background:#f59e0b"></div>EstateFlow Admin Panel Live</div>
            <div class="activity-item"><div class="activity-dot" style="background:#3b82f6"></div>JV Approval System Active</div>
            <div class="activity-item"><div class="activity-dot" style="background:#12b886"></div>Outrate Approval System Active</div>
            <div class="activity-item"><div class="activity-dot" style="background:#9333ea"></div>Builder Management Active</div>
            <div class="activity-item"><div class="activity-dot" style="background:#34d399"></div>User Verification Enabled</div>
        </div>
    </div>

</div><!-- /main -->

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
/* ── Clock ── */
function updateClock(){
    var now=new Date();
    document.getElementById('date').textContent=now.toLocaleDateString('en-US',{weekday:'long',month:'long',day:'numeric',year:'numeric'});
    document.getElementById('time').textContent=now.toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
}
setInterval(updateClock,1000); updateClock();

/* ── Slideshow ── */
(function(){
    var s=document.querySelectorAll('.slide'),c=0;
    setInterval(function(){ s[c].classList.remove('active'); c=(c+1)%s.length; s[c].classList.add('active'); },6000);
})();

/* ══════════════════════════════════
   CHART.JS — Market Value Graph
══════════════════════════════════ */
var LABELS  = <?= $labelsJson ?>;
var JV_DATA = <?= $jvJson ?>;
var OR_DATA = <?= $outrateJson ?>;

/* Price formatter for tooltips & axis */
function fmtRs(v){
    if(v>=10000000) return '₹'+(v/10000000).toFixed(2)+' Cr';
    if(v>=100000)   return '₹'+(v/100000).toFixed(1)+' L';
    if(v>=1000)     return '₹'+(v/1000).toFixed(0)+' K';
    return v>0?'₹'+v:'₹0';
}

/* Gradient helpers */
function makeGrad(ctx, c1, c2){
    var g=ctx.createLinearGradient(0,0,0,320);
    g.addColorStop(0,c1); g.addColorStop(1,c2);
    return g;
}

var chartInst = null;
var currentType = 'bar';

function buildChart(type){
    var ctx = document.getElementById('marketChart').getContext('2d');

    var jvGrad  = makeGrad(ctx,'rgba(99,102,241,0.85)','rgba(99,102,241,0.25)');
    var orGrad  = makeGrad(ctx,'rgba(201,168,76,0.85)','rgba(201,168,76,0.20)');

    var isArea = (type==='line');

    var datasets = [
        {
            label: 'JV Lands — Avg Value',
            data: JV_DATA,
            backgroundColor: type==='radar' ? 'rgba(99,102,241,0.25)' : (isArea ? 'rgba(99,102,241,0.18)' : jvGrad),
            borderColor: 'rgba(99,102,241,0.90)',
            borderWidth: type==='bar' ? 0 : 2,
            borderRadius: type==='bar' ? 10 : 0,
            pointBackgroundColor: '#6366f1',
            pointRadius: type==='line' ? 5 : 3,
            pointHoverRadius: 8,
            fill: isArea,
            tension: 0.42,
        },
        {
            label: 'Outrate Lands — Avg Value',
            data: OR_DATA,
            backgroundColor: type==='radar' ? 'rgba(201,168,76,0.20)' : (isArea ? 'rgba(201,168,76,0.15)' : orGrad),
            borderColor: 'rgba(201,168,76,0.90)',
            borderWidth: type==='bar' ? 0 : 2,
            borderRadius: type==='bar' ? 10 : 0,
            pointBackgroundColor: '#c9a84c',
            pointRadius: type==='line' ? 5 : 3,
            pointHoverRadius: 8,
            fill: isArea,
            tension: 0.42,
        }
    ];

    var options = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 900, easing: 'easeOutQuart' },
        interaction: { mode:'index', intersect:false },
        plugins:{
            legend:{
                display: true,
                position: 'top',
                labels:{
                    color:'rgba(255,255,255,0.72)',
                    font:{ family:'Sora', size:12, weight:'600' },
                    boxWidth:14, padding:20,
                    usePointStyle: true, pointStyle:'circle'
                }
            },
            tooltip:{
                backgroundColor:'rgba(4,10,30,0.92)',
                borderColor:'rgba(255,255,255,0.10)',
                borderWidth:1,
                titleColor:'#fff',
                bodyColor:'rgba(255,255,255,0.75)',
                padding:14,
                cornerRadius:12,
                callbacks:{
                    label: function(ctx){
                        return '  '+ctx.dataset.label+': '+fmtRs(ctx.raw);
                    },
                    title: function(items){
                        return '📍 '+items[0].label;
                    }
                }
            }
        },
        scales: type==='radar' ? {
            r:{
                grid:{ color:'rgba(255,255,255,0.07)' },
                pointLabels:{ color:'rgba(255,255,255,0.70)', font:{size:11,family:'Sora'} },
                ticks:{ display:false },
                angleLines:{ color:'rgba(255,255,255,0.06)' }
            }
        } : {
            x:{
                grid:{ color:'rgba(255,255,255,0.05)' },
                ticks:{ color:'rgba(255,255,255,0.65)', font:{size:11,family:'Sora'} },
                border:{ display:false }
            },
            y:{
                grid:{ color:'rgba(255,255,255,0.05)' },
                ticks:{
                    color:'rgba(255,255,255,0.55)',
                    font:{size:11,family:'Sora'},
                    callback: function(v){ return fmtRs(v); }
                },
                border:{ display:false }
            }
        }
    };

    if(chartInst) chartInst.destroy();
    chartInst = new Chart(ctx, { type: type==='line'?'line':type, data:{ labels:LABELS, datasets:datasets }, options:options });
}

function setChart(type, btn){
    currentType = type;
    document.querySelectorAll('.gtab').forEach(function(b){ b.classList.remove('active'); });
    btn.classList.add('active');
    buildChart(type);
}

/* Initial render */
buildChart('bar');
</script>
</body>
</html>
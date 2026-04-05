<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

$trip_id = $_GET['id'] ?? null;
if (!$trip_id) { header("Location: dashboard.php"); exit; }

$stmt = $pdo->prepare("SELECT * FROM trips WHERE id=? AND user_id=?");
$stmt->execute([$trip_id, $user_id]);
$trip = $stmt->fetch();
if (!$trip) { header("Location: dashboard.php"); exit; }

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['trip_name']);
    $dest  = $_POST['destination'];
    $start = $_POST['start_date'];
    $end   = $_POST['end_date'];
    $budget= floatval($_POST['total_budget']);

    if (empty($name) || empty($dest) || empty($start) || empty($end)) {
        $error = "Please fill in all required fields.";
    } elseif ($end < $start) {
        $error = "End date cannot be before start date.";
    } else {
        $pdo->prepare("UPDATE trips SET trip_name=?, destination=?, start_date=?, end_date=?, total_budget=? WHERE id=? AND user_id=?")
            ->execute([$name, $dest, $start, $end, $budget, $trip_id, $user_id]);
        header("Location: trip_detail.php?id=$trip_id"); exit;
    }
}

$states = ['Johor','Kedah','Kelantan','Kuala Lumpur','Labuan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis','Pulau Pinang','Putrajaya','Sabah','Sarawak','Selangor','Terengganu'];
$dest_images = ['Johor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=800&q=80','Kedah'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&q=80','Kelantan'=>'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=800&q=80','Melaka'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&q=80','Pahang'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800&q=80','Perak'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=800&q=80','Pulau Pinang'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=800&q=80','Sabah'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&q=80','Sarawak'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=800&q=80','Terengganu'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80','Kuala Lumpur'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=800&q=80','default'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80'];
function getImg($dest,$imgs){foreach($imgs as $k=>$u){if($k!=='default'&&stripos($dest,$k)!==false)return $u;}return $imgs['default'];}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Edit Trip</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }
        .sidebar { width: 220px; min-width: 220px; background: white; border-right: 1px solid #f0f0f0; display: flex; flex-direction: column; height: 100vh; position: sticky; top: 0; padding: 20px 14px; }
        .sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 6px 10px; margin-bottom: 28px; }
        .logo-icon { width: 36px; height: 36px; background: #40E0D0; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 16px; }
        .logo-text { font-size: 16px; font-weight: 700; }
        .logo-sub { font-size: 11px; color: #94a3b8; }
        .nav-section-label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: #cbd5e1; padding: 0 10px; margin: 20px 0 6px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 500; color: #64748b; transition: all 0.18s; margin-bottom: 2px; }
        .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; fill: none; stroke: currentColor; stroke-width: 2; }
        .nav-item:hover { background: #f8fafc; color: #1e293b; }
        .nav-item.active { background: #f0fffe; color: #40E0D0; font-weight: 600; }
        .sidebar-bottom { margin-top: auto; padding: 14px; }
        .btn-create { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; background: #40E0D0; color: white; border-radius: 12px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.3); }
        .btn-create:hover { background: #2bcfc0; }
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; }
        .search-wrap svg { width: 16px; height: 16px; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; }
        .uplan { font-size: 11px; color: #94a3b8; }
        .content { padding: 32px 36px; flex: 1; overflow-y: auto; height: 0; display: flex; gap: 28px; align-items: flex-start; }

        /* HERO PREVIEW */
        .preview-col { width: 340px; min-width: 340px; position: sticky; top: 0; }
        .preview-card { border-radius: 20px; overflow: hidden; box-shadow: 0 12px 40px rgba(0,0,0,0.12); }
        .preview-img { height: 200px; background-size: cover; background-position: center; position: relative; transition: all 0.4s; }
        .preview-overlay { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 30%, rgba(0,0,0,0.7)); }
        .preview-content { position: absolute; bottom: 0; left: 0; right: 0; padding: 20px; }
        .preview-name { font-size: 20px; font-weight: 700; color: white; margin-bottom: 4px; }
        .preview-meta { font-size: 12px; color: rgba(255,255,255,0.75); display: flex; gap: 12px; }
        .preview-body { background: white; padding: 20px; }
        .preview-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f8fafc; font-size: 13px; }
        .preview-row:last-child { border-bottom: none; }
        .preview-lbl { color: #94a3b8; }
        .preview-val { font-weight: 600; color: #1e293b; }
        .preview-val.teal { color: #40E0D0; }

        /* FORM */
        .form-col { flex: 1; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #94a3b8; margin-bottom: 20px; }
        .breadcrumb a { color: #94a3b8; text-decoration: none; }
        .breadcrumb a:hover { color: #40E0D0; }
        .breadcrumb span { color: #1e293b; font-weight: 600; }
        .page-title { font-size: 24px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .page-sub { font-size: 14px; color: #94a3b8; margin-bottom: 28px; }
        .form-card { background: white; border-radius: 18px; border: 1px solid #f0f0f0; padding: 24px 28px; margin-bottom: 16px; }
        .form-card-title { font-size: 15px; font-weight: 700; color: #1e293b; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
        .field { margin-bottom: 16px; }
        .field:last-child { margin-bottom: 0; }
        .field label { display: block; font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.05em; }
        .field input, .field select { width: 100%; padding: 12px 14px; border: 1.5px solid #e2e8f0; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; color: #1e293b; background: #fafafa; outline: none; transition: all 0.2s; }
        .field input:focus, .field select:focus { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .prefix-wrap { position: relative; }
        .prefix-wrap input { padding-left: 44px; }
        .prefix { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 13px; font-weight: 600; color: #94a3b8; }
        .btn-save { width: 100%; padding: 14px; background: #40E0D0; border: none; border-radius: 13px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 15px; font-weight: 700; color: white; cursor: pointer; transition: all 0.2s; box-shadow: 0 6px 20px rgba(64,224,208,0.3); margin-top: 4px; }
        .btn-save:hover { background: #2bcfc0; transform: translateY(-1px); }
        .btn-cancel { display: block; text-align: center; margin-top: 12px; color: #94a3b8; text-decoration: none; font-size: 13px; }
        .btn-cancel:hover { color: #ef4444; }
        .alert-error { background: #fff0f0; border: 1px solid #fecaca; color: #dc2626; padding: 12px 16px; border-radius: 11px; font-size: 13px; margin-bottom: 16px; }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">✈</div>
        <div><div class="logo-text">TripWise</div><div class="logo-sub">Travel Planner</div></div>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-item"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</a>
        <a href="my_trips.php" class="nav-item active"><svg viewBox="0 0 24 24"><path d="M9 6H20M9 12H20M9 18H20M5 6v.01M5 12v.01M5 18v.01"/></svg>My Trips</a>
        <a href="explore.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>Explore</a>
        <a href="saved.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Saved</a>
        <div class="nav-section-label">Preferences</div>
        <a href="settings.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Settings</a>
    </nav>
    <div class="sidebar-bottom">
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a>
        <a href="create_trip.php" class="btn-create"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Create Trip</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search...">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></a>
            <a href="settings.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar ?></div>
                <div><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="content">
        <!-- LIVE PREVIEW -->
        <div class="preview-col">
            <div class="preview-card">
                <div class="preview-img" id="prevImg" style="background-image:url('<?= getImg($trip['destination'],$dest_images) ?>')">
                    <div class="preview-overlay"></div>
                    <div class="preview-content">
                        <div class="preview-name" id="prevName"><?= htmlspecialchars($trip['trip_name']) ?></div>
                        <div class="preview-meta">
                            <span id="prevDest">📍 <?= htmlspecialchars($trip['destination']) ?></span>
                            <span id="prevDays"> <span id="daysCount">—</span> days</span>
                        </div>
                    </div>
                </div>
                <div class="preview-body">
                    <div class="preview-row"><span class="preview-lbl">Start</span><span class="preview-val" id="prevStart"><?= date('d M Y', strtotime($trip['start_date'])) ?></span></div>
                    <div class="preview-row"><span class="preview-lbl">End</span><span class="preview-val" id="prevEnd"><?= date('d M Y', strtotime($trip['end_date'])) ?></span></div>
                    <div class="preview-row"><span class="preview-lbl">Budget</span><span class="preview-val teal" id="prevBudget">RM <?= number_format($trip['total_budget'],0) ?></span></div>
                </div>
            </div>
        </div>

        <!-- FORM -->
        <div class="form-col">
            <div class="breadcrumb">
                <a href="dashboard.php">Dashboard</a> ›
                <a href="trip_detail.php?id=<?= $trip_id ?>"><?= htmlspecialchars($trip['trip_name']) ?></a> ›
                <span>Edit Trip</span>
            </div>
            <div class="page-title">Edit Trip </div>
            <div class="page-sub">Update your trip details below.</div>

            <?php if ($error): ?><div class="alert-error">⚠ <?= $error ?></div><?php endif; ?>

            <form method="POST" oninput="updatePreview()">
                <div class="form-card">
                    <div class="form-card-title">Trip Details</div>
                    <div class="field">
                        <label>Trip Name</label>
                        <input type="text" name="trip_name" id="f_name" value="<?= htmlspecialchars($trip['trip_name']) ?>" required placeholder="e.g. Summer Escape">
                    </div>
                    <div class="field">
                        <label>Destination</label>
                        <select name="destination" id="f_dest">
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s ?>" <?= $trip['destination']===$s?'selected':'' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-card">
                    <div class="form-card-title">Travel Dates</div>
                    <div class="grid-2">
                        <div class="field">
                            <label>Start Date</label>
                            <input type="date" name="start_date" id="f_start" value="<?= $trip['start_date'] ?>" required>
                        </div>
                        <div class="field">
                            <label>End Date</label>
                            <input type="date" name="end_date" id="f_end" value="<?= $trip['end_date'] ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form-card">
                    <div class="form-card-title">Budget</div>
                    <div class="field">
                        <label>Total Budget (RM)</label>
                        <div class="prefix-wrap">
                            <span class="prefix">RM</span>
                            <input type="number" name="total_budget" id="f_budget" value="<?= $trip['total_budget'] ?>" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-save">Save Changes</button>
                <a href="trip_detail.php?id=<?= $trip_id ?>" class="btn-cancel">Cancel & go back</a>
            </form>
        </div>
    </div>
</div>

<script>
const destImages = <?= json_encode($dest_images) ?>;
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

function fmtDate(str) {
    if (!str) return '—';
    const d = new Date(str);
    return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
}

function updatePreview() {
    const name   = document.getElementById('f_name').value || 'Trip Name';
    const dest   = document.getElementById('f_dest').value;
    const start  = document.getElementById('f_start').value;
    const end    = document.getElementById('f_end').value;
    const budget = parseFloat(document.getElementById('f_budget').value) || 0;

    document.getElementById('prevName').textContent = name;
    document.getElementById('prevDest').textContent = '📍 ' + dest;
    document.getElementById('prevStart').textContent = fmtDate(start);
    document.getElementById('prevEnd').textContent = fmtDate(end);
    document.getElementById('prevBudget').textContent = 'RM ' + budget.toLocaleString();

    const img = destImages[dest] || destImages['default'];
    document.getElementById('prevImg').style.backgroundImage = "url('" + img + "')";

    if (start && end) {
        const diff = Math.round((new Date(end) - new Date(start)) / 86400000) + 1;
        document.getElementById('daysCount').textContent = diff > 0 ? diff : '—';
    }
}
updatePreview();
</script>
</body>
</html>
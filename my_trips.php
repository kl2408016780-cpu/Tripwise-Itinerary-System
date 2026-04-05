<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

// Filter
$filter = $_GET['filter'] ?? 'all';
$today = date('Y-m-d');

$sql = "SELECT * FROM trips WHERE user_id = ?";
if ($filter === 'upcoming') $sql .= " AND start_date >= '$today'";
elseif ($filter === 'ongoing') $sql .= " AND start_date <= '$today' AND end_date >= '$today'";
elseif ($filter === 'past') $sql .= " AND end_date < '$today'";
$sql .= " ORDER BY start_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$trips = $stmt->fetchAll();

// Stats
$all = $pdo->prepare("SELECT COUNT(*) as t, COUNT(DISTINCT destination) as d, SUM(total_budget) as b FROM trips WHERE user_id=?");
$all->execute([$user_id]);
$stats = $all->fetch();

$dest_images = ['Johor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','Kedah'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=600&q=80','Kelantan'=>'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=600&q=80','Melaka'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&q=80','Pahang'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=600&q=80','Perak'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=600&q=80','Pulau Pinang'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=600&q=80','Sabah'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=600&q=80','Sarawak'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=600&q=80','Terengganu'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80','Kuala Lumpur'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','Selangor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','default'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80'];
function getImg($dest,$imgs){foreach($imgs as $k=>$u){if($k!=='default'&&stripos($dest,$k)!==false)return $u;}return $imgs['default'];}

function tripStatus($start,$end,$today){
    if($today < $start) return ['Upcoming','#40E0D0','#f0fffe'];
    if($today > $end) return ['Completed','#94a3b8','#f8fafc'];
    return ['Ongoing','#f59e0b','#fffbeb'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | My Trips</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }

        /* SIDEBAR */
        .sidebar { width: 220px; min-width: 220px; background: white; border-right: 1px solid #f0f0f0; display: flex; flex-direction: column; height: 100vh; position: sticky; top: 0; padding: 20px 14px; }
        .sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 6px 10px; margin-bottom: 28px; }
        .logo-icon { width: 36px; height: 36px; background: #40E0D0; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 16px; flex-shrink: 0; }
        .logo-text { font-size: 16px; font-weight: 700; color: #1e293b; }
        .logo-sub { font-size: 11px; color: #94a3b8; }
        .nav-section-label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: #cbd5e1; padding: 0 10px; margin: 20px 0 6px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 500; color: #64748b; transition: all 0.18s; margin-bottom: 2px; }
        .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; fill: none; stroke: currentColor; stroke-width: 2; }
        .nav-item:hover { background: #f8fafc; color: #1e293b; }
        .nav-item.active { background: #f0fffe; color: #40E0D0; font-weight: 600; }
        .sidebar-bottom { margin-top: auto; padding: 14px; }
        .btn-create { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; background: #40E0D0; color: white; border-radius: 12px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.3); }
        .btn-create:hover { background: #2bcfc0; transform: translateY(-1px); }

        /* MAIN */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; transition: all 0.2s; }
        .search-wrap:focus-within { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .search-wrap svg { width: 16px; height: 16px; flex-shrink: 0; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .uplan { font-size: 11px; color: #94a3b8; }

        /* CONTENT */
        .content { padding: 32px 36px; flex: 1; overflow-y: auto; height: 0; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .page-title { font-size: 24px; font-weight: 700; color: #1e293b; letter-spacing: -0.3px; margin-bottom: 4px; }
        .page-sub { font-size: 14px; color: #94a3b8; }
        .btn-new { display: flex; align-items: center; gap: 7px; padding: 11px 20px; background: #40E0D0; border: none; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: white; text-decoration: none; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.25); }
        .btn-new:hover { background: #2bcfc0; transform: translateY(-1px); }

        /* STATS ROW */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 28px; }
        .stat-card { background: white; border-radius: 14px; padding: 16px 20px; border: 1px solid #f0f0f0; }
        .stat-label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #b0bac6; margin-bottom: 5px; }
        .stat-value { font-size: 22px; font-weight: 700; color: #1e293b; }

        /* FILTER TABS */
        .filter-row { display: flex; gap: 6px; margin-bottom: 24px; }
        .filter-btn { padding: 8px 16px; border-radius: 100px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 500; border: 1.5px solid #e2e8f0; background: white; color: #64748b; text-decoration: none; transition: all 0.18s; cursor: pointer; }
        .filter-btn:hover { border-color: #40E0D0; color: #40E0D0; }
        .filter-btn.active { background: #40E0D0; border-color: #40E0D0; color: white; font-weight: 600; }

        /* TRIP GRID */
        .trip-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px; }

        .trip-card { background: white; border-radius: 18px; overflow: hidden; border: 1px solid #f0f0f0; text-decoration: none; display: block; transition: all 0.22s; }
        .trip-card:hover { transform: translateY(-5px); box-shadow: 0 14px 30px rgba(0,0,0,0.08); border-color: #e2e8f0; }

        .trip-card-img { height: 160px; background-size: cover; background-position: center; position: relative; }
        .trip-card-img-overlay { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.35)); }
        .trip-status-badge { position: absolute; top: 12px; left: 12px; padding: 4px 10px; border-radius: 100px; font-size: 10px; font-weight: 700; letter-spacing: 0.05em; }
        .trip-days-badge { position: absolute; bottom: 12px; right: 12px; background: rgba(255,255,255,0.15); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.25); color: white; padding: 4px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }

        .trip-card-body { padding: 18px 20px; }
        .trip-card-dest { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #40E0D0; margin-bottom: 4px; }
        .trip-card-name { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .trip-card-dates { font-size: 12px; color: #94a3b8; margin-bottom: 14px; display: flex; align-items: center; gap: 5px; }

        .trip-card-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 14px; border-top: 1px solid #f8fafc; }
        .trip-budget { font-size: 15px; font-weight: 700; color: #1e293b; }
        .trip-budget span { font-size: 11px; color: #94a3b8; font-weight: 400; margin-left: 3px; }
        .trip-manage-btn { padding: 7px 14px; background: #f0fffe; border: 1.5px solid #c8f5f2; border-radius: 9px; font-size: 12px; font-weight: 600; color: #20B2AA; transition: all 0.18s; }
        .trip-card:hover .trip-manage-btn { background: #40E0D0; border-color: #40E0D0; color: white; }

        /* ADD NEW CARD */
        .trip-card-new { background: white; border-radius: 18px; border: 2px dashed #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 20px; text-decoration: none; transition: all 0.2s; min-height: 280px; }
        .trip-card-new:hover { border-color: #40E0D0; background: #f0fffe; transform: translateY(-3px); }
        .plus-circle { width: 48px; height: 48px; background: #f0fffe; border: 1.5px solid #c8f5f2; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #40E0D0; font-size: 24px; margin-bottom: 14px; transition: all 0.2s; }
        .trip-card-new:hover .plus-circle { background: #40E0D0; border-color: #40E0D0; color: white; }
        .trip-card-new .new-label { font-size: 14px; font-weight: 600; color: #64748b; margin-bottom: 4px; }
        .trip-card-new .new-sub { font-size: 12px; color: #b0bac6; }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 18px; border: 2px dashed #e2e8f0; }
        .empty-icon { width: 72px; height: 72px; background: #f0fffe; border-radius: 18px; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; font-size: 32px; border: 1.5px solid #c8f5f2; }
        .empty-state h3 { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
        .empty-state p { font-size: 14px; color: #94a3b8; margin-bottom: 22px; max-width: 340px; margin-left: auto; margin-right: auto; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">&#9992;</div>
        <div><div class="logo-text">TripWise</div><div class="logo-sub">Travel Planner</div></div>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard
        </a>
        <a href="my_trips.php" class="nav-item active">
            <svg viewBox="0 0 24 24"><path d="M9 6H20M9 12H20M9 18H20M5 6v.01M5 12v.01M5 18v.01"/></svg>My Trips
        </a>
        <a href="explore.php" class="nav-item">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>Explore
        </a>
        <a href="saved.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Saved
        </a>
        <div class="nav-section-label">Preferences</div>
        <a href="settings.php" class="nav-item">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Settings
        </a>
    </nav>
    <div class="sidebar-bottom">
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a><a href="create_trip.php" class="btn-create">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Create Trip
        </a>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search destinations, hotels, activities..." id="searchInput" onkeyup="filterTrips()">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn" style="position:relative"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></a>
            <a href="settings.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar ?></div>
                <div><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="content">
        <!-- HEADER -->
        <div class="page-header">
            <div>
                <div class="page-title">My Trips</div>
                <div class="page-sub">All your journeys in one place.</div>
            </div>
            <a href="create_trip.php" class="btn-new">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                New Trip
            </a>
        </div>

        <!-- STATS -->
        <div class="stats-row">
            <div class="stat-card"><div class="stat-label">Total Trips</div><div class="stat-value"><?= $stats['t'] ?></div></div>
            <div class="stat-card"><div class="stat-label">Destinations</div><div class="stat-value"><?= str_pad($stats['d'],2,'0',STR_PAD_LEFT) ?></div></div>
            <div class="stat-card"><div class="stat-label">Total Budget</div><div class="stat-value">RM <?= number_format($stats['b'],0) ?></div></div>
        </div>

        <!-- FILTER -->
        <div class="filter-row">
            <a href="?filter=all" class="filter-btn <?= $filter==='all'?'active':'' ?>">All Trips</a>
            <a href="?filter=upcoming" class="filter-btn <?= $filter==='upcoming'?'active':'' ?>">Upcoming</a>
            <a href="?filter=ongoing" class="filter-btn <?= $filter==='ongoing'?'active':'' ?>">Ongoing</a>
            <a href="?filter=past" class="filter-btn <?= $filter==='past'?'active':'' ?>">Past</a>
        </div>

        <!-- TRIPS GRID -->
        <div class="trip-grid" id="tripGrid">
            <?php if (empty($trips)): ?>
            <div class="empty-state" style="grid-column:1/-1">
                <div class="empty-icon">&#9992;</div>
                <h3>No trips found</h3>
                <p>You don't have any <?= $filter !== 'all' ? $filter : '' ?> trips yet. Start planning your next adventure!</p>
                <a href="create_trip.php" class="btn-new" style="display:inline-flex">+ Plan New Trip</a>
            </div>
            <?php else: foreach ($trips as $t):
                [$status, $statusColor, $statusBg] = tripStatus($t['start_date'], $t['end_date'], $today);
                $img = getImg($t['destination'], $dest_images);
                $start = new DateTime($t['start_date']);
                $end = new DateTime($t['end_date']);
                $days = $start->diff($end)->days + 1;
            ?>
            <a href="trip_detail.php?id=<?= $t['id'] ?>" class="trip-card" data-name="<?= strtolower($t['trip_name']) ?>" data-dest="<?= strtolower($t['destination']) ?>">
                <div class="trip-card-img" style="background-image:url('<?= $img ?>')">
                    <div class="trip-card-img-overlay"></div>
                    <span class="trip-status-badge" style="color:<?= $statusColor ?>;background:<?= $statusBg ?>;"><?= $status ?></span>
                    <span class="trip-days-badge"><?= $days ?> days</span>
                </div>
                <div class="trip-card-body">
                    <div class="trip-card-dest">&#128205; <?= htmlspecialchars($t['destination']) ?></div>
                    <div class="trip-card-name"><?= htmlspecialchars($t['trip_name']) ?></div>
                    <div class="trip-card-dates">
                        &#128197; <?= date('d M Y', strtotime($t['start_date'])) ?> &ndash; <?= date('d M Y', strtotime($t['end_date'])) ?>
                    </div>
                    <div class="trip-card-footer">
                        <div class="trip-budget">RM <?= number_format($t['total_budget'],0) ?><span>budget</span></div>
                        <div class="trip-manage-btn">Manage &rarr;</div>
                    </div>
                </div>
            </a>
            <?php endforeach; endif; ?>

            <a href="create_trip.php" class="trip-card-new">
                <div class="plus-circle">+</div>
                <div class="new-label">Plan New Adventure</div>
                <div class="new-sub">Start your next journey</div>
            </a>
        </div>
    </div>
</div>

<script>
function filterTrips() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.trip-card[data-name]').forEach(card => {
        const match = card.dataset.name.includes(q) || card.dataset.dest.includes(q);
        card.style.display = match ? 'block' : 'none';
    });
}
</script>
</body>
</html>
<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

// Stats
$trips_res = $pdo->prepare("SELECT * FROM trips WHERE user_id = ? ORDER BY start_date ASC");
$trips_res->execute([$user_id]);
$all_trips = $trips_res->fetchAll();
$total_trips = count($all_trips);

$dest_count = $pdo->prepare("SELECT COUNT(DISTINCT destination) as c FROM trips WHERE user_id = ?");
$dest_count->execute([$user_id]);
$dest_count = $dest_count->fetch()['c'];

$budget_sum = $pdo->prepare("SELECT SUM(total_budget) as t FROM trips WHERE user_id = ?");
$budget_sum->execute([$user_id]);
$total_budget = $budget_sum->fetch()['t'] ?? 0;

// Upcoming trip
$upcoming = null;
$today = date('Y-m-d');
foreach ($all_trips as $t) {
    if ($t['end_date'] >= $today) { $upcoming = $t; break; }
}

// Destination images
$dest_images = [
    'Johor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=800&q=80',
    'Kedah'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&q=80',
    'Kelantan'=>'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=800&q=80',
    'Melaka'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&q=80',
    'Pahang'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800&q=80',
    'Perak'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=800&q=80',
    'Pulau Pinang'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=800&q=80',
    'Sabah'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&q=80',
    'Sarawak'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=800&q=80',
    'Terengganu'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80',
    'Kuala Lumpur'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=800&q=80',
    'default'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80',
];
function getImg($dest, $imgs) {
    foreach ($imgs as $k=>$u) { if ($k!=='default' && stripos($dest,$k)!==false) return $u; }
    return $imgs['default'];
}

// User avatar initial
$avatar = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: 220px; min-width: 220px;
            background: white;
            border-right: 1px solid #f0f0f0;
            display: flex; flex-direction: column;
            height: 100vh; position: sticky; top: 0;
            padding: 20px 14px;
        }

        .sidebar-logo {
            display: flex; align-items: center; gap: 10px;
            padding: 6px 10px; margin-bottom: 28px;
        }
        .logo-icon {
            width: 36px; height: 36px; background: #40E0D0;
            border-radius: 10px; display: flex; align-items: center;
            justify-content: center; color: white; font-size: 16px; flex-shrink: 0;
        }
        .logo-text { font-size: 16px; font-weight: 700; color: #1e293b; }
        .logo-sub { font-size: 11px; color: #94a3b8; font-weight: 400; }

        .nav-section-label {
            font-size: 10px; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.1em; color: #cbd5e1; padding: 0 10px;
            margin: 20px 0 6px;
        }

        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 10px;
            text-decoration: none; font-size: 14px; font-weight: 500;
            color: #64748b; transition: all 0.18s; margin-bottom: 2px;
        }
        .nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }
        .nav-item:hover { background: #f8fafc; color: #1e293b; }
        .nav-item.active { background: #f0fffe; color: #40E0D0; font-weight: 600; }
        .nav-item.active svg { stroke: #40E0D0; }

        .sidebar-bottom {
            margin-top: auto;
            padding: 14px;
        }
        .btn-create-trip {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; padding: 12px;
            background: #40E0D0; color: white;
            border-radius: 12px; text-decoration: none;
            font-size: 14px; font-weight: 600;
            transition: all 0.2s;
            box-shadow: 0 4px 14px rgba(64,224,208,0.3);
        }
        .btn-create-trip:hover { background: #2bcfc0; transform: translateY(-1px); }

        /* ── MAIN ── */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }

        /* TOPBAR */
        .topbar {
            background: white; border-bottom: 1px solid #f0f0f0;
            padding: 0 32px; height: 60px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 50;
        }
        .search-wrap {
            display: flex; align-items: center; gap: 10px;
            background: #f8fafc; border: 1.5px solid #f0f0f0;
            border-radius: 12px; padding: 9px 16px;
            width: 360px; transition: all 0.2s;
        }
        .search-wrap:focus-within { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .search-wrap svg { width: 16px; height: 16px; color: #94a3b8; flex-shrink: 0; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }

        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn {
            width: 36px; height: 36px; background: #f8fafc;
            border-radius: 10px; display: flex; align-items: center;
            justify-content: center; border: 1px solid #f0f0f0;
            cursor: pointer; color: #94a3b8; text-decoration: none;
            transition: all 0.18s;
        }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .topbar-icon-btn svg { width: 18px; height: 18px; }

        .user-pill {
            display: flex; align-items: center; gap: 10px;
            padding: 6px 12px 6px 6px;
            background: #f8fafc; border: 1px solid #f0f0f0;
            border-radius: 100px; cursor: pointer; transition: all 0.18s;
        }
        .user-pill:hover { background: #f0fffe; border-color: #c8f5f2; }
        .user-avatar {
            width: 28px; height: 28px; background: #40E0D0;
            border-radius: 50%; display: flex; align-items: center;
            justify-content: center; color: white; font-weight: 700; font-size: 12px;
        }
        .user-info { line-height: 1.2; }
        .user-info .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .user-info .uplan { font-size: 11px; color: #94a3b8; font-weight: 400; }

        /* ── CONTENT ── */
        .content { padding: 32px 36px; overflow-y: auto; flex: 1; height: 0; }

        .page-title { font-size: 26px; font-weight: 700; color: #1e293b; letter-spacing: -0.3px; margin-bottom: 4px; }
        .page-sub { font-size: 14px; color: #94a3b8; font-weight: 400; margin-bottom: 28px; }

        /* STATS */
        .stats-row { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 28px; }
        .stat-card { background: white; border-radius: 16px; padding: 18px 20px; border: 1px solid #f0f0f0; }
        .stat-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #b0bac6; margin-bottom: 6px; }
        .stat-value { font-size: 24px; font-weight: 700; color: #1e293b; }
        .stat-card.accent { background: #1e293b; border-color: #1e293b; }
        .stat-card.accent .stat-label { color: #475569; }
        .stat-card.accent .stat-value { color: white; }

        /* HERO */
        .hero { background: white; border-radius: 20px; border: 1px solid #f0f0f0; display: flex; overflow: hidden; margin-bottom: 28px; min-height: 240px; }
        .hero-img { width: 40%; background-size: cover; background-position: center; flex-shrink: 0; }
        .hero-body { flex: 1; padding: 32px 36px; display: flex; flex-direction: column; justify-content: center; }
        .hero-tag { display: inline-block; background: #f0fffe; color: #20B2AA; padding: 4px 12px; border-radius: 100px; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 12px; width: fit-content; }
        .hero-body h2 { font-size: 26px; font-weight: 700; color: #1e293b; letter-spacing: -0.3px; margin-bottom: 6px; }
        .hero-meta { font-size: 13px; color: #94a3b8; margin-bottom: 20px; }
        .prog-label { display: flex; justify-content: space-between; font-size: 12px; font-weight: 500; color: #64748b; margin-bottom: 7px; }
        .prog-bar { height: 6px; background: #f1f5f9; border-radius: 100px; overflow: hidden; margin-bottom: 20px; }
        .prog-fill { height: 100%; background: #40E0D0; border-radius: 100px; }
        .hero-actions { display: flex; gap: 10px; }
        .btn-primary { padding: 12px 22px; background: #40E0D0; border: none; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: white; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .btn-primary:hover { background: #2bcfc0; }
        .btn-secondary { padding: 12px 16px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 500; color: #64748b; cursor: pointer; transition: all 0.2s; }
        .btn-secondary:hover { border-color: #40E0D0; color: #40E0D0; }
        .dropdown-wrap { position: relative; }
        .dropdown-menu { position: absolute; bottom: calc(100% + 8px); left: 0; background: white; border-radius: 14px; box-shadow: 0 8px 32px rgba(0,0,0,0.12); border: 1px solid #f0f0f0; padding: 6px; min-width: 180px; display: none; z-index: 100; }
        .dropdown-menu.show { display: block; animation: fadeUp 0.15s ease; }
        @keyframes fadeUp { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }
        .drop-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 9px; text-decoration: none; font-size: 13px; font-weight: 500; color: #475569; transition: all 0.15s; }
        .drop-item svg { width: 15px; height: 15px; flex-shrink: 0; }
        .drop-item:hover { background: #f8fafc; color: #1e293b; }
        .drop-item.danger { color: #ef4444; }
        .drop-item.danger:hover { background: #fff0f0; }
        .drop-divider { height: 1px; background: #f0f0f0; margin: 4px 0; }

        /* EMPTY STATE */
        .empty-hero { background: white; border-radius: 20px; border: 2px dashed #e2e8f0; margin-bottom: 28px; padding: 60px 40px; text-align: center; }
        .empty-hero-icon { width: 80px; height: 80px; background: #f0fffe; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; border: 1.5px solid #c8f5f2; }
        .empty-hero-icon svg { width: 36px; height: 36px; stroke: #40E0D0; }
        .empty-hero h2 { font-size: 20px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
        .empty-hero p { font-size: 14px; color: #94a3b8; line-height: 1.7; margin-bottom: 24px; max-width: 380px; margin-left: auto; margin-right: auto; }

        /* SECTION */
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .section-title { font-size: 16px; font-weight: 600; color: #1e293b; }
        .section-link { font-size: 13px; color: #40E0D0; text-decoration: none; font-weight: 500; }

        /* TRIP GRID */
        .trip-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px,1fr)); gap: 16px; }
        .trip-card { background: white; border-radius: 16px; overflow: hidden; border: 1px solid #f0f0f0; text-decoration: none; display: block; transition: all 0.2s; }
        .trip-card:hover { transform: translateY(-5px); box-shadow: 0 12px 28px rgba(0,0,0,0.07); }
        .trip-card-img { height: 140px; background-size: cover; background-position: center; position: relative; }
        .trip-card-badge { position: absolute; top: 10px; left: 10px; background: rgba(255,255,255,0.92); backdrop-filter: blur(4px); color: #20B2AA; padding: 3px 9px; border-radius: 100px; font-size: 10px; font-weight: 600; text-transform: uppercase; }
        .trip-card-fav { position: absolute; top: 10px; right: 10px; width: 28px; height: 28px; background: rgba(255,255,255,0.9); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .trip-card-body { padding: 16px 18px; }
        .trip-card-body h4 { font-size: 15px; font-weight: 600; color: #1e293b; margin-bottom: 3px; }
        .trip-card-body .dates { font-size: 12px; color: #94a3b8; margin-bottom: 12px; }
        .trip-card-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 12px; border-top: 1px solid #f8fafc; }
        .trip-budget { font-size: 14px; font-weight: 700; color: #40E0D0; }
        .trip-arrow { width: 26px; height: 26px; background: #f8fafc; border-radius: 7px; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 12px; }

        /* NEW CARD */
        .trip-card-new { background: white; border-radius: 16px; border: 2px dashed #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 36px 20px; text-decoration: none; transition: 0.2s; min-height: 240px; }
        .trip-card-new:hover { border-color: #40E0D0; background: #f0fffe; }
        .trip-card-new .plus-circle { width: 40px; height: 40px; background: #f0fffe; border: 1.5px solid #c8f5f2; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #40E0D0; font-size: 22px; margin-bottom: 12px; }
        .trip-card-new span { font-size: 14px; font-weight: 600; color: #64748b; }
        .trip-card-new small { font-size: 12px; color: #b0bac6; margin-top: 4px; }

        /* QUICK GUIDE */
        .guide-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 14px; margin-bottom: 32px; }
        .guide-card { background: white; border-radius: 14px; padding: 18px; border: 1px solid #f0f0f0; display: flex; gap: 14px; align-items: flex-start; transition: all 0.2s; }
        .guide-card:hover { border-color: #c8f5f2; box-shadow: 0 4px 14px rgba(64,224,208,0.12); transform: translateY(-2px); }
        .guide-icon { width: 36px; height: 36px; background: #f0fffe; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1.5px solid #c8f5f2; }
        .guide-icon svg { width: 18px; height: 18px; stroke: #40E0D0; }
        .guide-card h4 { font-size: 13px; font-weight: 600; color: #1e293b; margin-bottom: 4px; }
        .guide-card p { font-size: 12px; color: #94a3b8; line-height: 1.5; font-weight: 400; }
        .guide-arrow { margin-left: auto; font-size: 14px; color: #cbd5e1; flex-shrink: 0; transition: all 0.2s; align-self: center; }
        .guide-card:hover .guide-arrow { color: #40E0D0; transform: translateX(3px); }
        .step-dot { width: 8px; height: 8px; border-radius: 50%; background: #e2e8f0; transition: all 0.25s; }
        .step-dot.active { background: #40E0D0; width: 24px; border-radius: 100px; }
        .step-item { display: flex; gap: 14px; padding: 13px 0; border-bottom: 1px solid #f8fafc; align-items: flex-start; }
        .step-item:last-child { border-bottom: none; }
        .step-num { width: 28px; height: 28px; background: #f0fffe; border: 1.5px solid #c8f5f2; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #40E0D0; flex-shrink: 0; margin-top: 1px; }
        .step-text h5 { font-size: 13px; font-weight: 600; color: #1e293b; margin-bottom: 3px; }
        .step-text p { font-size: 12px; color: #64748b; line-height: 1.5; }
        .tip-box { background: #f0fffe; border: 1px solid #c8f5f2; border-radius: 11px; padding: 12px 14px; margin-top: 14px; font-size: 12px; color: #0f766e; line-height: 1.5; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">&#9992;</div>
        <div>
            <div class="logo-text">TripWise</div>
            <div class="logo-sub">Travel Planner</div>
        </div>
    </div>

    <nav>
        <a href="dashboard.php" class="nav-item active">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>
        <a href="my_trips.php" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6H20M9 12H20M9 18H20M5 6v.01M5 12v.01M5 18v.01"/></svg>
            My Trips
        </a>
        <a href="explore.php" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
            Explore
        </a>
        <a href="saved.php" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            Saved
        </a>

        <div class="nav-section-label">Preferences</div>

        <a href="settings.php" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Settings
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a><a href="create_trip.php" class="btn-create-trip">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create Trip
        </a>
    </div>
</aside>

<!-- MAIN -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search destinations, hotels, activities...">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </a>
            <a href="settings.php" class="topbar-icon-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar ?></div>
                <div class="user-info">
                    <div class="uname"><?= htmlspecialchars($first_name) ?></div>
                    <div class="uplan">Free Plan</div>
                </div>
            </div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <div class="page-title">Welcome to TripWise, <?= htmlspecialchars($first_name) ?>!</div>
        <div class="page-sub">The world is waiting. Where will you go next?</div>

        <!-- STATS -->
        <div class="stats-row">
            <div class="stat-card"><div class="stat-label">Total Trips</div><div class="stat-value"><?= $total_trips ?></div></div>
            <div class="stat-card"><div class="stat-label">Destinations</div><div class="stat-value"><?= str_pad($dest_count,2,'0',STR_PAD_LEFT) ?></div></div>
            <div class="stat-card"><div class="stat-label">Total Budget</div><div class="stat-value">RM <?= number_format($total_budget,0) ?></div></div>
            <div class="stat-card accent"><div class="stat-label">Status</div><div class="stat-value">Active</div></div>
        </div>

        <!-- HERO -->
        <?php if ($upcoming): ?>
        <div class="hero">
            <div class="hero-img" style="background-image:url('<?= getImg($upcoming['destination'],$dest_images) ?>')"></div>
            <div class="hero-body">
                <span class="hero-tag">Upcoming Trip</span>
                <h2><?= htmlspecialchars($upcoming['trip_name']) ?></h2>
                <div class="hero-meta">
                    <?= htmlspecialchars($upcoming['destination']) ?> &nbsp;&bull;&nbsp;
                    <?= date('d M Y', strtotime($upcoming['start_date'])) ?> &ndash; <?= date('d M Y', strtotime($upcoming['end_date'])) ?>
                </div>
                <div class="prog-label"><span>Planning Progress</span><span>75%</span></div>
                <div class="prog-bar"><div class="prog-fill" style="width:75%"></div></div>
                <div class="hero-actions">
                    <a href="trip_detail.php?id=<?= $upcoming['id'] ?>" class="btn-primary">Manage Itinerary</a>
                    <div class="dropdown-wrap">
                        <button class="btn-secondary" onclick="toggleDropdown()" id="dropBtn">&bull;&bull;&bull;</button>
                        <div class="dropdown-menu" id="dropMenu">
                            <a href="edit_trip.php?id=<?= $upcoming['id'] ?>" class="drop-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Edit Trip
                            </a>
                            <a href="trip_detail.php?id=<?= $upcoming['id'] ?>" onclick="setTimeout(()=>document.querySelector('#inviteBtn')?.click(),300);return true;" class="drop-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                Invite Friends
                            </a>
                            <div class="drop-divider"></div>
                            <a href="trip_detail.php?id=<?= $upcoming['id'] ?>&delete_trip=1" class="drop-item danger" onclick="return confirm('Delete this trip permanently?')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                Delete Trip
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php else: ?>
        <div class="empty-hero">
            <div class="empty-hero-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503-10.498l4.875 2.437c.381.19.622.58.622 1.006v4.514c0 .426-.24.816-.622 1.006l-4.875 2.437a1.125 1.125 0 01-1.006 0l-4.875-2.437A1.125 1.125 0 014.5 16.22v-4.514c0-.426.241-.816.622-1.006l4.875-2.437a1.125 1.125 0 011.006 0z"/></svg>
            </div>
            <h2>No trips planned yet</h2>
            <p>Ready to see Malaysia? Start planning your first trip and we'll help you manage every detail from budget to packing list.</p>
            <a href="create_trip.php" class="btn-primary">Plan Your First Trip</a>
        </div>
        <?php endif; ?>

        <!-- QUICK GUIDE -->
        <div class="section-header">
            <span class="section-title">Quick Start Guide</span>
            <a href="#" class="section-link" onclick="openModal(0);return false;">View all tutorials</a>
        </div>
        <div class="guide-grid">
            <div class="guide-card" onclick="openModal(0)" style="cursor:pointer">
                <div class="guide-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
                <div><h4>Create a Trip</h4><p>Set your destination, dates and budget to get started.</p></div>
                <span class="guide-arrow"></span>
            </div>
            <div class="guide-card" onclick="openModal(1)" style="cursor:pointer">
                <div class="guide-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
                <div><h4>Build Itinerary</h4><p>Add activities day by day — food, sightseeing, transport.</p></div>
                <span class="guide-arrow"></span>
            </div>
            <div class="guide-card" onclick="openModal(2)" style="cursor:pointer">
                <div class="guide-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></div>
                <div><h4>Track Budget</h4><p>Log expenses and monitor spending against your budget.</p></div>
                <span class="guide-arrow"></span>
            </div>
        </div>

        <!-- TUTORIAL MODAL -->
        <div id="tutorialModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center;">
            <div style="background:white;border-radius:24px;width:520px;max-width:90vw;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,0.2);">
                <!-- Modal Header -->
                <div style="background:linear-gradient(135deg,#0f766e,#40E0D0);padding:28px 32px;position:relative;">
                    <div id="modalStep" style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;color:rgba(255,255,255,0.7);margin-bottom:6px;"></div>
                    <div id="modalTitle" style="font-size:22px;font-weight:700;color:white;margin-bottom:4px;"></div>
                    <div id="modalSub" style="font-size:13px;color:rgba(255,255,255,0.75);"></div>
                    <button onclick="closeModal()" style="position:absolute;top:16px;right:16px;background:rgba(255,255,255,0.15);border:none;border-radius:50%;width:32px;height:32px;color:white;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;">×</button>
                </div>
                <!-- Steps dots -->
                <div style="display:flex;justify-content:center;gap:6px;padding:20px 0 0;">
                    <div class="step-dot" id="dot0"></div>
                    <div class="step-dot" id="dot1"></div>
                    <div class="step-dot" id="dot2"></div>
                </div>
                <!-- Modal Body -->
                <div id="modalBody" style="padding:20px 32px 28px;"></div>
                <!-- Modal Footer -->
                <div style="padding:0 32px 28px;display:flex;justify-content:space-between;align-items:center;">
                    <button id="prevBtn" onclick="changeStep(-1)" style="padding:10px 20px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:11px;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:500;color:#64748b;cursor:pointer;">← Previous</button>
                    <button id="nextBtn" onclick="changeStep(1)" style="padding:10px 24px;background:#40E0D0;border:none;border-radius:11px;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:600;color:white;cursor:pointer;box-shadow:0 4px 12px rgba(64,224,208,0.3);">Next </button>
                </div>
            </div>
        </div>

        <!-- TRIPS -->
        <div class="section-header">
            <span class="section-title">Your Journeys</span>
            <a href="my_trips.php" class="section-link">View All</a>
        </div>
        <div class="trip-grid">
            <?php foreach ($all_trips as $t): ?>
            <a href="trip_detail.php?id=<?= $t['id'] ?>" class="trip-card">
                <div class="trip-card-img" style="background-image:url('<?= getImg($t['destination'],$dest_images) ?>')">
                    <span class="trip-card-badge">Upcoming</span>
                    <span class="trip-card-fav">&#9825;</span>
                </div>
                <div class="trip-card-body">
                    <h4><?= htmlspecialchars($t['trip_name']) ?></h4>
                    <p class="dates"><?= date('d M', strtotime($t['start_date'])) ?> &ndash; <?= date('d M Y', strtotime($t['end_date'])) ?></p>
                    <div class="trip-card-footer">
                        <span class="trip-budget">RM <?= number_format($t['total_budget'],0) ?></span>
                        <span class="trip-arrow">&#8594;</span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
            <a href="create_trip.php" class="trip-card-new">
                <div class="plus-circle">+</div>
                <span>Plan New Adventure</span>
                <small>Start your next journey</small>
            </a>
        </div>

    </div>
</div>

<script>
const tutorials = [
    {
        title: 'Create a Trip',
        sub: 'Step 1 of 3 — Getting Started',
        steps: [
            { n:1, h:'Click "+ Create Trip"', p:'Find the teal button at the bottom of the sidebar or the "+ New Trip" button on My Trips page.' },
            { n:2, h:'Fill in trip details', p:'Enter your trip name, choose a destination state, set your start and end dates.' },
            { n:3, h:'Set your budget', p:'Enter your total budget in RM. This helps you track spending later.' },
            { n:4, h:'Choose a theme', p:'Pick a trip theme like Beach, Nature or Food — then click "Create Journey"!' },
        ],
        tip: '💡 Tip: You can create multiple trips and manage them all from My Trips page.'
    },
    {
        title: 'Build Your Itinerary',
        sub: 'Step 2 of 3 — Planning Activities',
        steps: [
            { n:1, h:'Open your trip', p:'Go to My Trips and click on any trip card to open the trip detail page.' },
            { n:2, h:'Select a day tab', p:'Each day of your trip has its own tab. Click the day you want to plan.' },
            { n:3, h:'Add an activity', p:'Fill in the time, activity name, location and optional notes — then click Add.' },
            { n:4, h:'Repeat for each day', p:'Switch between day tabs to plan activities for every day of your trip.' },
        ],
        tip: '💡 Tip: Add packing items under the Packing List tab to remember everything you need!'
    },
    {
        title: 'Track Your Budget',
        sub: 'Step 3 of 3 — Managing Expenses',
        steps: [
            { n:1, h:'Go to Expenses tab', p:'Inside your trip, tap the "Expenses" tab to see your spending dashboard.' },
            { n:2, h:'Log each expense', p:'Choose a category (Food, Transport, etc.), add a description and the amount in RM.' },
            { n:3, h:'Monitor the budget bar', p:'The right sidebar shows your budget progress — green means you\'re on track!' },
            { n:4, h:'Review by category', p:'See exactly how much you\'ve spent on food, accommodation, activities and more.' },
        ],
        tip: '💡 Tip: Log expenses as you spend to get accurate real-time budget tracking!'
    }
];

let currentStep = 0;

function openModal(idx) {
    currentStep = idx;
    document.getElementById('tutorialModal').style.display = 'flex';
    renderModal();
}
function closeModal() {
    document.getElementById('tutorialModal').style.display = 'none';
}
function changeStep(dir) {
    const next = currentStep + dir;
    if (next < 0 || next > 2) { closeModal(); return; }
    currentStep = next;
    renderModal();
}
function renderModal() {
    const t = tutorials[currentStep];
    document.getElementById('modalStep').textContent = t.sub;
    document.getElementById('modalTitle').textContent = t.title;
    document.getElementById('modalBody').innerHTML =
        t.steps.map(s => `<div class="step-item"><div class="step-num">${s.n}</div><div class="step-text"><h5>${s.h}</h5><p>${s.p}</p></div></div>`).join('') +
        `<div class="tip-box">${t.tip}</div>`;
    document.querySelectorAll('.step-dot').forEach((d,i) => d.classList.toggle('active', i===currentStep));
    document.getElementById('prevBtn').style.visibility = currentStep === 0 ? 'hidden' : 'visible';
    document.getElementById('nextBtn').textContent = currentStep === 2 ? '✓ Done' : 'Next →';
}
document.getElementById('tutorialModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
<script>
function toggleDropdown() {
    document.getElementById('dropMenu').classList.toggle('show');
}
// Close when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown-wrap')) {
        document.getElementById('dropMenu')?.classList.remove('show');
    }
});
</script>
</body>
</html>
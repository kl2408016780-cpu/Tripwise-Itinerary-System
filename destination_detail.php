<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

$dest = $_GET['dest'] ?? 'Langkawi';
$state = $_GET['state'] ?? 'Kedah';

$dest_images = [
    'Langkawi'          => 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1200&q=80',
    'George Town'       => 'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=1200&q=80',
    'Kuala Lumpur'      => 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=1200&q=80',
    'Mount Kinabalu'    => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=1200&q=80',
    'Cameron Highlands' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1200&q=80',
    'Malacca City'      => 'https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=600&q=80',
    'Perhentian Islands'=> 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1200&q=80',
    'Kuching'           => 'https://images.unsplash.com/photo-1448375240586-882707db888b?w=1200&q=80',
    'Ipoh'              => 'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=1200&q=80',
];
$hero_img = $dest_images[$dest] ?? 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1200&q=80';

// Check if saved
$saved_stmt = $pdo->prepare("SELECT id FROM saved_destinations WHERE user_id=? AND destination_name=?");
$saved_stmt->execute([$user_id, $dest]);
$is_saved = (bool)$saved_stmt->fetch();

// Handle save toggle
if (isset($_GET['toggle_save'])) {
    if ($is_saved) {
        $pdo->prepare("DELETE FROM saved_destinations WHERE user_id=? AND destination_name=?")->execute([$user_id, $dest]);
    } else {
        $pdo->prepare("INSERT INTO saved_destinations (user_id, destination_name, state) VALUES (?,?,?)")->execute([$user_id, $dest, $state]);
    }
    header("Location: destination_detail.php?dest=".urlencode($dest)."&state=".urlencode($state));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | <?= htmlspecialchars($dest) ?></title>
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
        .content { flex: 1; overflow-y: auto; height: 0; }

        /* HERO */
        .dest-hero { height: 320px; background-size: cover; background-position: center; position: relative; }
        .dest-hero-overlay { position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.65) 100%); }
        .dest-hero-content { position: absolute; inset: 0; padding: 32px 40px; display: flex; flex-direction: column; justify-content: flex-end; }
        .dest-breadcrumb { position: absolute; top: 24px; left: 40px; display: flex; align-items: center; gap: 8px; font-size: 13px; color: rgba(255,255,255,0.7); }
        .dest-breadcrumb a { color: rgba(255,255,255,0.7); text-decoration: none; }
        .dest-breadcrumb a:hover { color: white; }
        .dest-state-pill { background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.3); padding: 5px 12px; border-radius: 100px; font-size: 11px; font-weight: 600; color: white; display: inline-block; margin-bottom: 10px; }
        .dest-hero-name { font-size: 36px; font-weight: 700; color: white; letter-spacing: -0.5px; margin-bottom: 16px; }
        .dest-hero-actions { display: flex; gap: 12px; align-items: center; }
        .btn-plan-hero { padding: 13px 28px; background: #40E0D0; border: none; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 700; color: white; cursor: pointer; text-decoration: none; transition: all 0.2s; box-shadow: 0 4px 20px rgba(64,224,208,0.4); }
        .btn-plan-hero:hover { background: #2bcfc0; transform: translateY(-2px); }
        .btn-save-hero { padding: 12px 20px; background: rgba(255,255,255,0.15); backdrop-filter: blur(8px); border: 1.5px solid rgba(255,255,255,0.4); border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: white; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .btn-save-hero:hover { background: rgba(255,255,255,0.25); }
        .btn-save-hero.saved { background: rgba(239,68,68,0.3); border-color: rgba(239,68,68,0.6); }

        /* BODY */
        .dest-body { padding: 32px 40px; max-width: 1100px; }

        /* AI SECTION */
        .ai-section { background: white; border-radius: 20px; border: 1px solid #f0f0f0; overflow: hidden; margin-bottom: 24px; }
        .ai-header { background: linear-gradient(135deg, #0f766e, #40E0D0); padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; }
        .ai-header-left { display: flex; align-items: center; gap: 12px; }
        .ai-icon { width: 38px; height: 38px; background: rgba(255,255,255,0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .ai-header h3 { font-size: 15px; font-weight: 700; color: white; margin-bottom: 2px; }
        .ai-header p { font-size: 12px; color: rgba(255,255,255,0.75); }
        .btn-refresh { padding: 8px 16px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); border-radius: 9px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; font-weight: 600; color: white; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 6px; }
        .btn-refresh:hover { background: rgba(255,255,255,0.3); }
        .btn-refresh.spinning svg { animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .ai-body { padding: 24px; }

        /* LOADING */
        .loading-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px; gap: 14px; }
        .loading-dots { display: flex; gap: 6px; }
        .loading-dots span { width: 8px; height: 8px; background: #40E0D0; border-radius: 50%; animation: bounce 1.2s infinite; }
        .loading-dots span:nth-child(2) { animation-delay: 0.2s; }
        .loading-dots span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes bounce { 0%,60%,100%{transform:translateY(0)}30%{transform:translateY(-10px)} }
        .loading-text { font-size: 14px; color: #94a3b8; font-weight: 500; }

        /* RECO GRID */
        .reco-tabs { display: flex; gap: 6px; margin-bottom: 20px; flex-wrap: wrap; }
        .reco-tab { padding: 7px 16px; border-radius: 100px; font-size: 12px; font-weight: 600; border: 1.5px solid #e2e8f0; background: white; color: #64748b; cursor: pointer; transition: all 0.18s; }
        .reco-tab.active { background: #40E0D0; border-color: #40E0D0; color: white; }
        .reco-panel { display: none; }
        .reco-panel.active { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
        .reco-card { background: #f8fafa; border-radius: 14px; padding: 16px; border: 1px solid #f0f0f0; transition: all 0.2s; }
        .reco-card:hover { background: white; box-shadow: 0 4px 14px rgba(0,0,0,0.06); transform: translateY(-2px); }
        .reco-card-icon { font-size: 24px; margin-bottom: 10px; }
        .reco-card-name { font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .reco-card-desc { font-size: 12px; color: #64748b; line-height: 1.5; margin-bottom: 8px; }
        .reco-card-meta { font-size: 11px; color: #94a3b8; display: flex; align-items: center; gap: 6px; }
        .reco-card-badge { display: inline-block; padding: 2px 8px; border-radius: 100px; font-size: 10px; font-weight: 600; background: #f0fffe; color: #0f766e; }

        /* TIPS */
        .tips-list { display: flex; flex-direction: column; gap: 10px; }
        .tip-item { display: flex; gap: 12px; align-items: flex-start; padding: 14px; background: #f8fafa; border-radius: 12px; }
        .tip-num { width: 26px; height: 26px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: white; flex-shrink: 0; }
        .tip-text { font-size: 13px; color: #475569; line-height: 1.6; }

        /* BUDGET BREAKDOWN */
        .budget-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .budget-item { background: #f8fafa; border-radius: 12px; padding: 16px; text-align: center; }
        .budget-cat { font-size: 11px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px; }
        .budget-range { font-size: 16px; font-weight: 700; color: #40E0D0; }

        .error-state { text-align: center; padding: 32px; color: #94a3b8; }
        .error-state button { margin-top: 12px; padding: 10px 20px; background: #40E0D0; border: none; border-radius: 10px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 600; color: white; cursor: pointer; }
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
        <a href="my_trips.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M9 6H20M9 12H20M9 18H20M5 6v.01M5 12v.01M5 18v.01"/></svg>My Trips</a>
        <a href="explore.php" class="nav-item active"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>Explore</a>
        <a href="saved.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Saved</a>
        <div class="nav-section-label">Preferences</div>
        <a href="settings.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Settings</a>
    </nav>
    <div class="sidebar-bottom">
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a>
        <a href="create_trip.php?dest=<?= urlencode($state) ?>" class="btn-create"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Plan This Trip</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search destinations...">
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
        <!-- HERO -->
        <div class="dest-hero" style="background-image:url('<?= $hero_img ?>')">
            <div class="dest-hero-overlay"></div>
            <div class="dest-breadcrumb">
                <a href="explore.php">← Explore</a> › <?= htmlspecialchars($dest) ?>
            </div>
            <div class="dest-hero-content">
                <div class="dest-state-pill">📍 <?= htmlspecialchars($state) ?></div>
                <div class="dest-hero-name"><?= htmlspecialchars($dest) ?></div>
                <div class="dest-hero-actions">
                    <a href="create_trip.php?dest=<?= urlencode($state) ?>" class="btn-plan-hero">✈ Plan This Trip</a>
                    <a href="?dest=<?= urlencode($dest) ?>&state=<?= urlencode($state) ?>&toggle_save=1" class="btn-save-hero <?= $is_saved?'saved':'' ?>">
                        <?= $is_saved ? '❤️ Saved' : '🤍 Save' ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="dest-body">
            <!-- AI RECOMMENDATIONS -->
            <div class="ai-section">
                <div class="ai-header">
                    <div class="ai-header-left">
                        <div class="ai-icon">✨</div>
                        <div>
                            <h3>AI Travel Guide — <?= htmlspecialchars($dest) ?></h3>
                            <p>Attractions, food, tips & budget</p>
                        </div>
                    </div>
                    <button class="btn-refresh" id="refreshBtn" onclick="loadRecommendations()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                        Refresh
                    </button>
                </div>
                <div class="ai-body" id="aiBody">
                    <div class="loading-state">
                        <div class="loading-dots"><span></span><span></span><span></span></div>
                        <div class="loading-text">Generating travel recommendations for <?= htmlspecialchars($dest) ?>...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const DEST = <?= json_encode($dest) ?>;
const STATE = <?= json_encode($state) ?>;

async function loadRecommendations() {
    const body = document.getElementById('aiBody');
    const refreshBtn = document.getElementById('refreshBtn');

    body.innerHTML = `<div class="loading-state"><div class="loading-dots"><span></span><span></span><span></span></div><div class="loading-text">Loading travel guide for ${DEST}...</div></div>`;
    refreshBtn.classList.add('spinning');
    await new Promise(r => setTimeout(r, 500));

    const allData = {
        "Langkawi": { tagline: "Island paradise with crystal waters, duty-free shopping and dramatic limestone peaks", best_time: "Nov – Apr", attractions: [ { icon: "🚡", name: "Langkawi Sky Bridge", desc: "Curved pedestrian bridge suspended 700m above sea level with breathtaking views. Access via cable car from Oriental Village.", type: "Adventure", est_cost: "RM30–55" }, { icon: "🦅", name: "Eagle Square (Dataran Lang)", desc: "Iconic 12-metre eagle statue at the main jetty of Kuah town, symbolising Langkawi's name.", type: "Landmark", est_cost: "Free" }, { icon: "🌿", name: "Kilim Karst Geoforest Park", desc: "Mangrove river cruise through limestone caves and karst formations. Home to eagles, monkeys, and bats.", type: "Nature", est_cost: "RM40–80" }, { icon: "🏖", name: "Pantai Cenang Beach", desc: "Most popular beach with clear waters, watersports, and vibrant beachfront restaurants.", type: "Beach", est_cost: "Free" }, { icon: "🌊", name: "Underwater World Langkawi", desc: "One of SE Asia's largest aquariums with 5,000+ marine creatures and a walk-through tunnel.", type: "Family", est_cost: "RM38–48" } ], food: [ { icon: "🦞", name: "Grilled Seafood at Pantai Cenang", desc: "Fresh catch grilled to order along the beachfront. Try tiger prawns and stingray with sambal.", type: "Seafood", price: "RM25–60" }, { icon: "🍜", name: "Nasi Campur Warisan", desc: "Local favourite for authentic Malay rice with 10+ lauk choices. Signature rendang tok is outstanding.", type: "Hawker", price: "RM7–12" }, { icon: "🍢", name: "Kuah Night Market", desc: "Wednesday and Saturday nights — keropok lekor, satay, and local kuih by the waterfront.", type: "Street Food", price: "RM2–8" }, { icon: "🍹", name: "Barn Thai Restaurant", desc: "Best Tom Yam in Langkawi — authentic Thai-Malay fusion with fresh coconut drinks.", type: "Restaurant", price: "RM15–35" }, { icon: "🧋", name: "Cenang Beach Rooftop Cafés", desc: "Chill spots with sea views and sunset drinks. Perfect for ending a beach day.", type: "Café", price: "RM10–25" } ], tips: [ "Langkawi is duty-free — alcohol, chocolates and cigarettes are significantly cheaper than the mainland.", "Rent a motorcycle or car to explore the island freely — public transport is very limited.", "Visit the Sky Bridge early morning (before 9am) to avoid crowds and get the clearest views.", "Best snorkeling is at Pulau Payar Marine Park — book day trips from Pantai Cenang.", "Avoid May–Oct monsoon season as heavy rain can disrupt outdoor activities and boat tours." ], budget: { budget: "RM80–120 per day", mid: "RM150–280 per day", luxury: "RM400+ per day" } },
        "George Town": { tagline: "UNESCO heritage city where Peranakan culture, street art and hawker heaven collide", best_time: "Dec – Feb", attractions: [ { icon: "🎨", name: "George Town Street Art Trail", desc: "World-famous murals and iron rod sculptures by Ernest Zacharevic scattered across the old city.", type: "Culture", est_cost: "Free" }, { icon: "🕌", name: "Clan Jetties (Chew Jetty)", desc: "Historic wooden stilt villages built over the sea by Chinese clans — still inhabited today.", type: "History", est_cost: "Free" }, { icon: "🏛", name: "Kek Lok Si Temple", desc: "Largest Buddhist temple in Malaysia with a stunning 7-storey pagoda and beautiful light displays.", type: "Religious", est_cost: "Free–RM2" }, { icon: "🔫", name: "Fort Cornwallis", desc: "Largest standing fort in Malaysia built by the British East India Company in 1786.", type: "History", est_cost: "RM20" }, { icon: "🌸", name: "Penang Botanic Gardens", desc: "Lush 30-hectare garden with monkeys, exotic flora and a peaceful waterfall hiking trail.", type: "Nature", est_cost: "Free" } ], food: [ { icon: "🍜", name: "Char Kway Teow (Lorong Selamat)", desc: "The definitive Penang dish — flat rice noodles wok-fried with prawns, cockles, egg and bean sprouts.", type: "Hawker", price: "RM6–10" }, { icon: "🍲", name: "Penang Asam Laksa (Air Itam)", desc: "Sour fish broth laksa with shrimp paste, pineapple and cucumber — Air Itam market is best.", type: "Local", price: "RM5–8" }, { icon: "🥟", name: "Gurney Drive Hawker Centre", desc: "Iconic seafood hawker stretch — oyster omelette, prawn mee and fresh coconut are must-tries.", type: "Hawker", price: "RM8–20" }, { icon: "🍞", name: "Kopitiam Toasted Bread", desc: "Old-school kaya toast with half-boiled eggs and white coffee — a classic Penang morning ritual.", type: "Breakfast", price: "RM4–8" }, { icon: "🧆", name: "Nasi Kandar Line Clear (24hr)", desc: "Legendary 24-hour nasi kandar — rich curry gravies over rice with fried chicken or fish.", type: "Local", price: "RM8–15" } ], tips: [ "George Town is very walkable — the UNESCO heritage zone is best explored on foot or by trishaw.", "Visit street art early morning for photos without crowds — most murals are on Lebuh Armenian.", "Penang Hill offers stunning panoramic views — take the funicular railway (RM30 for adults).", "Many hawker stalls are closed on certain weekdays — check before making a special trip.", "Grab the free Heritage Trail map from Penang Tourism Centre for a self-guided walking tour." ], budget: { budget: "RM60–100 per day", mid: "RM120–220 per day", luxury: "RM300+ per day" } },
        "Kuala Lumpur": { tagline: "Malaysia's buzzing capital — iconic twin towers, world-class malls and insane street food", best_time: "Year round", attractions: [ { icon: "🏙", name: "Petronas Twin Towers", desc: "Malaysia's most iconic landmark at 452m. Sky bridge on floors 41-42 offers breathtaking views — book online.", type: "Landmark", est_cost: "RM80–170" }, { icon: "🌿", name: "KLCC Park & Fountain Show", desc: "Beautiful landscaped park at the base of the Twin Towers. Free fountain show nightly at 8pm and 9pm.", type: "Nature", est_cost: "Free" }, { icon: "🕌", name: "Batu Caves", desc: "Iconic Hindu shrine inside limestone caves — 272 rainbow-coloured steps lead to the main temple.", type: "Religious", est_cost: "Free" }, { icon: "🛍", name: "Bukit Bintang Shopping Strip", desc: "KL's premier shopping hub — Pavilion, Lot 10, and BB Plaza all within walking distance.", type: "Shopping", est_cost: "Free" }, { icon: "🌃", name: "KL Tower (Menara KL)", desc: "Observation deck at 421m height with 360° views of the entire city. Revolving restaurant for dinner.", type: "Landmark", est_cost: "RM52–105" } ], food: [ { icon: "🍱", name: "Jalan Alor Food Street", desc: "KL's most famous outdoor dining street — BBQ seafood, satay and Chinese hawker food packed nightly.", type: "Street Food", price: "RM10–40" }, { icon: "🍜", name: "Nasi Lemak Antarabangsa (24hr)", desc: "KL's most iconic nasi lemak — fragrant coconut rice with sambal, anchovies, egg and rendang.", type: "Local", price: "RM5–15" }, { icon: "🥩", name: "Bak Kut Teh Petaling Street", desc: "Hearty pork rib soup in dark herbal broth — a KL breakfast favourite.", type: "Chinese", price: "RM12–25" }, { icon: "🫕", name: "Madam Kwan's (KLCC)", desc: "Upscale Malaysian classics — nasi bojari, roti canai and teh tarik in comfortable surroundings.", type: "Restaurant", price: "RM20–45" }, { icon: "🍡", name: "Central Market (Pasar Seni)", desc: "Heritage market with local kuih-muih, rojak and snacks — try everything Malaysian under one roof.", type: "Hawker", price: "RM3–10" } ], tips: [ "Use the MRT/LRT and monorail to avoid KL's infamous traffic jams — very affordable at RM1–5 per trip.", "Batu Caves is free but dress modestly — shoulders and knees must be covered.", "Book Petronas Towers sky bridge tickets online in advance — they sell out fast on weekends.", "Use Grab app for transport — safer and cheaper than hailing street taxis.", "Avoid KL city centre during major public holidays as roads and malls get extremely congested." ], budget: { budget: "RM80–130 per day", mid: "RM180–320 per day", luxury: "RM500+ per day" } },
        "Mount Kinabalu": { tagline: "Summit Southeast Asia's highest peak — raw Borneo wilderness above the clouds", best_time: "Mar – Apr, Aug – Sep", attractions: [ { icon: "⛰", name: "Mount Kinabalu Summit (4,095m)", desc: "Overnight climb to the summit of Southeast Asia's highest peak. Guided climbs depart from Timpohon Gate.", type: "Adventure", est_cost: "RM200–400" }, { icon: "🌸", name: "Kinabalu Park Botanical Garden", desc: "UNESCO-listed garden with 5,000+ plant species including the Rafflesia, world's largest flower.", type: "Nature", est_cost: "RM15–35" }, { icon: "🧗", name: "Via Ferrata (World's Highest)", desc: "World's highest via ferrata route along iron rungs and bridges on the mountain face.", type: "Adventure", est_cost: "RM250–550" }, { icon: "♨", name: "Poring Hot Springs", desc: "Natural sulphur springs for soaking tired muscles after the climb, with a canopy walkway nearby.", type: "Relaxation", est_cost: "RM15–30" }, { icon: "🌄", name: "Kundasang War Memorial & Farm", desc: "Moving WWII memorial surrounded by rolling green farmland resembling New Zealand.", type: "Sightseeing", est_cost: "RM5–10" } ], food: [ { icon: "🍲", name: "Hinava (Raw Fish Salad)", desc: "Traditional Kadazan-Dusun dish — raw fish cured in lime juice with ginger and chilli.", type: "Local", price: "RM12–18" }, { icon: "🥬", name: "Highland Vegetables Stir Fry", desc: "Fresh vegetables grown in Kundasang's cool air — pumpkin flowers, mountain spinach and corn.", type: "Local", price: "RM6–12" }, { icon: "🍄", name: "Mushroom Soup (Kinabalu Park)", desc: "Warm local Sabah mushroom soup — perfect after a cold morning climb.", type: "Café", price: "RM8–15" }, { icon: "🐗", name: "Smoked Wild Boar (Babi Hutan)", desc: "Sabah specialty — smoked or grilled wild boar served with rice at Kundasang restaurants.", type: "Local", price: "RM15–25" }, { icon: "☕", name: "Sabah Tea Garden Café", desc: "Scenic tea plantation café with homegrown Sabah tea, scones and mountain views.", type: "Café", price: "RM10–20" } ], tips: [ "Climbing permits must be booked months in advance at mountkinabalu.com — spots fill extremely fast.", "Bring warm layers — summit temperature can drop to 2–5°C with strong winds even in summer.", "Drink plenty of water and hike slowly on Day 1 to avoid altitude sickness.", "Stay overnight at Laban Rata (3,270m) before the 2am summit push to catch sunrise from the top.", "An official guide is mandatory for all Kinabalu summit climbs — guides are knowledgeable and very helpful." ], budget: { budget: "RM150–200 per day", mid: "RM250–400 per day", luxury: "RM600+ per day" } },
        "Cameron Highlands": { tagline: "Cool highland escape with endless tea plantations, strawberry farms and misty forests", best_time: "Year round (coolest Apr–Aug)", attractions: [ { icon: "🍵", name: "BOH Tea Plantation & Visitor Centre", desc: "Malaysia's most famous tea estate — free factory tour and fresh-brewed tea at the stunning hilltop café.", type: "Nature", est_cost: "Free" }, { icon: "🍓", name: "Strawberry Farms (Tringkap)", desc: "Pick-your-own strawberries at various farms along the main road — fun for families and great for photos.", type: "Family", est_cost: "RM10–25" }, { icon: "🌺", name: "Cactus Valley & Flower Farm", desc: "Colourful garden with exotic cacti and highland flowers — great photo spot with rainbow flower carpets.", type: "Nature", est_cost: "RM5–10" }, { icon: "🦋", name: "Butterfly Farm & Mossy Forest", desc: "Interactive butterfly enclosure plus guided walk through the high-altitude mossy forest.", type: "Nature", est_cost: "RM8–15" }, { icon: "🏡", name: "Brinchang Night Market", desc: "Weekend night market with highland vegetables, fresh honey, and warm steamboat.", type: "Culture", est_cost: "Free" } ], food: [ { icon: "🫖", name: "Afternoon Tea with Scones", desc: "Classic Cameron tradition — scones with strawberry jam and clotted cream paired with BOH tea.", type: "Café", price: "RM18–35" }, { icon: "🍲", name: "Steamboat (Hotpot)", desc: "Perfect highland meal — fresh highland vegetables, seafood and meats in bubbling broth.", type: "Restaurant", price: "RM25–50" }, { icon: "🌽", name: "Grilled Sweet Corn (Roadside)", desc: "Freshly harvested highland corn — incredibly sweet compared to lowland varieties.", type: "Street Food", price: "RM3–5" }, { icon: "🍯", name: "Wild Forest Honey", desc: "Locally harvested Tualang honey sold at roadside stalls — unique to Cameron Highlands.", type: "Local", price: "RM15–40" }, { icon: "🍜", name: "Bah Kut Teh Cameron Style", desc: "Warming herbal pork rib soup — perfect for cold highland mornings along Tanah Rata main street.", type: "Chinese", price: "RM12–20" } ], tips: [ "Cameron Highlands is cool year-round (15–25°C) — bring a light jacket even during Malaysia's hot season.", "Visit on weekdays — weekend traffic can be very heavy on the single road up to the highlands.", "Buy fresh produce (vegetables, strawberries, tea) directly from farms for the cheapest prices.", "Wear proper hiking shoes for mossy forest trails — paths are slippery and guides are recommended.", "Visit BOH Tea Centre early to avoid tour buses — the hilltop café fills up by 11am on weekends." ], budget: { budget: "RM70–110 per day", mid: "RM130–220 per day", luxury: "RM300+ per day" } },
        "Malacca City": { tagline: "500 years of history in one city — Portuguese forts, Peranakan mansions and legendary chicken rice balls", best_time: "Mar – Oct", attractions: [ { icon: "🏰", name: "A Famosa Fort (Porta de Santiago)", desc: "Ruins of a 16th-century Portuguese fortress — one of the oldest surviving European architectural remains in Asia.", type: "History", est_cost: "Free" }, { icon: "🎡", name: "Jonker Street (Jalan Hang Jebat)", desc: "Melaka's most famous street with antique shops, cafés, and the legendary weekend night market.", type: "Culture", est_cost: "Free" }, { icon: "⛴", name: "Melaka River Cruise", desc: "Scenic 45-minute boat ride past murals, heritage buildings and mangrove trees.", type: "Sightseeing", est_cost: "RM30" }, { icon: "🏛", name: "Stadthuys (Red Square)", desc: "Iconic bright red Dutch colonial buildings dating back to 1650 — most photographed spot in Melaka.", type: "History", est_cost: "Free" }, { icon: "🕌", name: "Cheng Hoon Teng Temple", desc: "Oldest functioning Chinese temple in Malaysia (1646), built entirely from materials imported from China.", type: "Religious", est_cost: "Free" } ], food: [ { icon: "🍚", name: "Chicken Rice Balls (Chung Wah)", desc: "Melaka's most iconic dish — Hainanese chicken with golf ball-shaped compressed rice.", type: "Local", price: "RM8–15" }, { icon: "🌶", name: "Nyonya Laksa", desc: "Peranakan-style rich coconut curry broth with tofu puffs and cockles — unique to Melaka.", type: "Nyonya", price: "RM7–12" }, { icon: "🦑", name: "Satay Celup (Capitol Satay)", desc: "Unique Melaka street food — skewers dipped into communal boiling peanut sauce.", type: "Street Food", price: "RM15–30" }, { icon: "🍮", name: "Cendol with Durian (Jonker 88)", desc: "Famous Jonker Street cendol — shaved ice, pandan jelly, coconut milk, gula melaka and durian.", type: "Dessert", price: "RM5–10" }, { icon: "🫔", name: "Nyonya Popiah", desc: "Fresh spring rolls with turnip, egg, tofu and prawns with chilli and sweet sauce.", type: "Nyonya", price: "RM3–6" } ], tips: [ "Avoid weekends if possible — Jonker Street is extremely crowded on Friday and Saturday nights.", "Trishaw rides are iconic for seeing Melaka's old city — negotiate before boarding (RM30–50/hour).", "Buy a combo museum ticket at Stadthuys for better value across multiple heritage museums.", "Peranakan Museum on Jalan Tun Tan Cheng Lock is free on the first Sunday of every month.", "Park outside the heritage zone and walk in — parking is a nightmare inside the old city." ], budget: { budget: "RM60–100 per day", mid: "RM120–200 per day", luxury: "RM280+ per day" } },
        "Perhentian Islands": { tagline: "Tropical paradise with world-class diving, powder-white beaches and zero pretension", best_time: "Apr – Oct", attractions: [ { icon: "🤿", name: "Coral Bay Snorkeling", desc: "Crystal-clear shallow bay perfect for beginners — turtles, reef sharks and clownfish regularly spotted.", type: "Marine", est_cost: "RM30–50" }, { icon: "🦈", name: "Black Tip Reef Shark Diving", desc: "Perhentian is famous for easily-spotted reef sharks in shallow water — great for beginner divers.", type: "Diving", est_cost: "RM80–180" }, { icon: "🐢", name: "Turtle Bay (Teluk Pauh)", desc: "Green sea turtles feed on seagrass here — often spotted just snorkeling from shore.", type: "Wildlife", est_cost: "RM30–50" }, { icon: "🏖", name: "Long Beach (Perhentian Kecil)", desc: "Main beach of the smaller island — backpacker vibe, beach bars, hammocks and stunning sunsets.", type: "Beach", est_cost: "Free" }, { icon: "🚤", name: "Island Hopping Boat Tour", desc: "Full-day boat tour covering multiple snorkel spots and uninhabited beaches.", type: "Adventure", est_cost: "RM80–120" } ], food: [ { icon: "🦞", name: "Grilled Lobster on the Beach", desc: "Fresh catch grilled over charcoal right on the beachfront — a quintessential Perhentian experience.", type: "Seafood", price: "RM40–80" }, { icon: "🍹", name: "Smoothie Bowls (Panorama Restaurant)", desc: "Fresh tropical fruit smoothie bowls on Long Beach — great for breakfast after morning snorkeling.", type: "Café", price: "RM12–20" }, { icon: "🍛", name: "Nasi Goreng at Beach Warungs", desc: "Simple but delicious fried rice cooked by local families — freshest when ordered for lunch.", type: "Local", price: "RM7–12" }, { icon: "🐟", name: "Evening BBQ Fish Buffet", desc: "Unlimited grilled fish, squid and vegetables at most guesthouses and resorts.", type: "Seafood", price: "RM25–45" }, { icon: "🥥", name: "Fresh Beach Coconut", desc: "Young coconuts sold right on the sand — chilled, sweet and refreshing after snorkeling.", type: "Drinks", price: "RM4–6" } ], tips: [ "Perhentian is CLOSED Nov–Feb during monsoon — visit only between April and October.", "There are NO ATMs on the islands — bring enough cash from Kuala Besut on the mainland.", "Use reef-safe sunscreen only — chemical sunscreen damages the coral reefs. Buy before arriving.", "Book accommodation in advance for May–August peak season — popular chalets fill up weeks ahead.", "Alcohol is available on the islands but prices are significantly higher than the mainland." ], budget: { budget: "RM100–150 per day", mid: "RM180–300 per day", luxury: "RM400+ per day" } },
        "Kuching": { tagline: "Sarawak's charming cat city — Borneo wildlife, longhouse culture and incredible laksa", best_time: "May – Sep", attractions: [ { icon: "🦧", name: "Semenggoh Wildlife Centre", desc: "Orangutan rehabilitation centre — semi-wild orangutans return from the jungle for feeding sessions.", type: "Wildlife", est_cost: "RM10–20" }, { icon: "🐊", name: "Bako National Park", desc: "Sarawak's oldest national park — proboscis monkeys, pitcher plants and wild boar. Short boat ride to enter.", type: "Nature", est_cost: "RM20–40" }, { icon: "🏛", name: "Sarawak Museum (Old Wing)", desc: "One of Asia's best museums for Borneo ethnography — Iban, Bidayuh and Penan traditional exhibits.", type: "History", est_cost: "Free" }, { icon: "🐱", name: "Kuching Waterfront & Cat Statues", desc: "Scenic riverside promenade with famous cat sculptures — Kuching literally means 'cat' in Malay.", type: "Sightseeing", est_cost: "Free" }, { icon: "🌿", name: "Annah Rais Longhouse", desc: "Living Bidayuh longhouse village where traditional communities still reside — guided cultural tours.", type: "Culture", est_cost: "RM15–30" } ], food: [ { icon: "🍜", name: "Sarawak Laksa", desc: "Anthony Bourdain called it 'breakfast of the gods' — creamy coconut and sambal broth with prawns.", type: "Local", price: "RM6–10" }, { icon: "🍚", name: "Manok Pansoh (Bamboo Chicken)", desc: "Traditional Iban dish — chicken cooked inside bamboo with lemongrass over open fire.", type: "Indigenous", price: "RM15–25" }, { icon: "🥢", name: "Kolo Mee", desc: "Sarawak's dry wonton noodles tossed with char siu pork — lighter and springier than KL's version.", type: "Chinese", price: "RM5–8" }, { icon: "🌶", name: "Umai (Melanau Raw Fish)", desc: "Sarawak's ceviche — raw fish cured with lime, shallots and chilli. Freshest at coastal towns.", type: "Local", price: "RM10–18" }, { icon: "🧁", name: "Kueh Chap at Sunday Market", desc: "Flat rice sheets in dark soy broth with pork and tofu — a Teochew specialty unique to Sarawak.", type: "Chinese", price: "RM6–12" } ], tips: [ "Sarawak Laksa is served mainly for breakfast — get to popular stalls before 9am or they sell out.", "Semenggoh feeding times are 9–10am and 3–4pm — arrive 30 minutes early for best viewing.", "Kuching is spread out — rent a car or hire a driver for day trips to national parks.", "Bako National Park must be booked in advance at sarawakforestry.com.", "Sarawak has its own immigration — Malaysian citizens from Peninsula need their IC to enter." ], budget: { budget: "RM70–120 per day", mid: "RM150–250 per day", luxury: "RM350+ per day" } },
        "Ipoh": { tagline: "Old town charm, limestone cave temples, white coffee and the best bean sprout chicken in Malaysia", best_time: "Nov – Mar", attractions: [ { icon: "🏛", name: "Ipoh Old Town Heritage Walk", desc: "Beautifully preserved Edwardian colonial buildings and mural art along Jalan Panglima.", type: "History", est_cost: "Free" }, { icon: "⛩", name: "Sam Poh Tong Cave Temple", desc: "Spectacular Buddhist temple inside a limestone cave with a serene turtle pond and rock gardens.", type: "Religious", est_cost: "Free" }, { icon: "🏚", name: "Kellie's Castle", desc: "Mysterious unfinished Scottish mansion from the early 1900s — full of history and legends.", type: "History", est_cost: "RM5–10" }, { icon: "💧", name: "Lost World of Tambun", desc: "Hot spring water theme park surrounded by limestone cliffs — great for families.", type: "Family", est_cost: "RM88–118" }, { icon: "🎨", name: "Concubine Lane (Lorong Panglima)", desc: "Narrow heritage lane with boutique shops, local snacks and famous white coffee cafés.", type: "Culture", est_cost: "Free" } ], food: [ { icon: "🍗", name: "Bean Sprout Chicken (Lou Wong)", desc: "Ipoh's most famous dish — silky poached chicken with fat crunchy Ipoh bean sprouts. Lou Wong is legendary.", type: "Local", price: "RM10–18" }, { icon: "☕", name: "Ipoh White Coffee", desc: "Roasted with palm oil margarine for a caramel sweetness — the original Oldtown White Coffee.", type: "Café", price: "RM3–6" }, { icon: "🍜", name: "Curry Mee Ipoh Style", desc: "Thick coconut curry broth with yellow mee, prawns, cockles and pig skin.", type: "Hawker", price: "RM7–12" }, { icon: "🥐", name: "Dim Sum at Foh San", desc: "Ipoh's most famous dim sum restaurant — arrive at 7am on weekends before it sells out.", type: "Chinese", price: "RM15–30" }, { icon: "🧆", name: "Nasi Ganja (Legendary Curry Rice)", desc: "So addictive locals call it 'cannabis rice' — rich curry gravies you literally can't stop eating.", type: "Malay", price: "RM7–14" } ], tips: [ "Ipoh is only 2 hours from KL by car or ETS train — perfect for a weekend getaway.", "Most popular food stalls open only for breakfast and lunch — plan meals before 2pm.", "Rent a car or motorcycle to visit Kellie's Castle and the cave temples outside town.", "Ipoh tap water is famous for being exceptionally clean — locals say it's why the food tastes so good!", "Visit Old Town on weekdays — weekends get crowded with KL daytrippers during school holidays." ], budget: { budget: "RM60–100 per day", mid: "RM110–200 per day", luxury: "RM280+ per day" } }
    };

    const d = allData[DEST];
    if (!d) {
        body.innerHTML = `<div class="error-state"><div style="font-size:32px;margin-bottom:10px">😕</div><div>No data for ${DEST} yet.</div></div>`;
        refreshBtn.classList.remove('spinning');
        return;
    }
    renderGuide(d);
    refreshBtn.classList.remove('spinning');
}

function renderGuide(d) {
    const body = document.getElementById('aiBody');
    body.innerHTML = `
        <p style="font-size:14px;color:#475569;font-style:italic;margin-bottom:20px;padding:14px;background:#f0fffe;border-radius:11px;border-left:3px solid #40E0D0">"${d.tagline}" · Best time: <strong>${d.best_time}</strong></p>

        <div class="reco-tabs">
            <button class="reco-tab active" onclick="switchTab(this,'attractions')">Attractions</button>
            <button class="reco-tab" onclick="switchTab(this,'food')">Must-Eat</button>
            <button class="reco-tab" onclick="switchTab(this,'tips')">Travel Tips</button>
            <button class="reco-tab" onclick="switchTab(this,'budget')">Budget Guide</button>
        </div>

        <div id="tab-attractions" class="reco-panel active">
            ${d.attractions.map(a => `
            <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(a.name + ' ' + DEST)}" target="_blank" class="reco-card" style="text-decoration:none;">
                <div class="reco-card-icon">${a.icon}</div>
                <div class="reco-card-name">${a.name}</div>
                <div class="reco-card-desc">${a.desc}</div>
                <div class="reco-card-meta">
                    <span class="reco-card-badge">${a.type}</span>
                    <span>Entry: ${a.est_cost}</span>
                </div>
            </a>`).join('')}
        </div>

        <div id="tab-food" class="reco-panel">
            ${d.food.map(f => `
            <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(f.name + ' ' + DEST)}" target="_blank" class="reco-card" style="text-decoration:none;">
                <div class="reco-card-icon">${f.icon}</div>
                <div class="reco-card-name">${f.name}</div>
                <div class="reco-card-desc">${f.desc}</div>
                <div class="reco-card-meta">
                    <span class="reco-card-badge">${f.type}</span>
                    <span>${f.price}</span>
                </div>
            </a>`).join('')}
        </div>

        <div id="tab-tips" class="reco-panel" style="display:none">
            <div class="tips-list" style="grid-column:1/-1">
                ${d.tips.map((t,i) => `<div class="tip-item"><div class="tip-num">${i+1}</div><div class="tip-text">${t}</div></div>`).join('')}
            </div>
        </div>

        <div id="tab-budget" class="reco-panel" style="display:none">
            <div class="budget-grid" style="grid-column:1/-1">
                <div class="budget-item"><div class="budget-cat">Budget</div><div class="budget-range">${d.budget.budget}</div></div>
                <div class="budget-item"><div class="budget-cat">Mid-range</div><div class="budget-range">${d.budget.mid}</div></div>
                <div class="budget-item"><div class="budget-cat">Luxury</div><div class="budget-range">${d.budget.luxury}</div></div>
            </div>
        </div>
    `;
}


function switchTab(el, tabId) {
    document.querySelectorAll('.reco-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    document.querySelectorAll('.reco-panel').forEach(p => { p.style.display = 'none'; p.classList.remove('active'); });
    const panel = document.getElementById('tab-' + tabId);
    panel.style.display = tabId === 'tips' || tabId === 'budget' ? 'block' : 'grid';
    panel.classList.add('active');
}

// Auto-load on page open
loadRecommendations();
</script>
</body>
</html>
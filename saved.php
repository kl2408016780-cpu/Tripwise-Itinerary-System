<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

// Remove from saved
if (isset($_GET['remove'])) {
    $pdo->prepare("DELETE FROM saved_destinations WHERE user_id=? AND destination_name=?")->execute([$user_id, $_GET['remove']]);
    header("Location: saved.php"); exit;
}

// Fetch saved
$stmt = $pdo->prepare("SELECT * FROM saved_destinations WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$saved = $stmt->fetchAll();

$dest_data = [
    'Langkawi'         => ['img'=>'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=600&q=80','budget'=>'RM 800 – 1,500','tags'=>['Beach','Island']],
    'George Town'      => ['img'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=600&q=80','budget'=>'RM 500 – 1,200','tags'=>['Cultural','Food']],
    'Kuala Lumpur'     => ['img'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','budget'=>'RM 600 – 1,500','tags'=>['City','Shopping']],
    'Mount Kinabalu'   => ['img'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=600&q=80','budget'=>'RM 1,000 – 2,500','tags'=>['Adventure','Nature']],
    'Cameron Highlands'=> ['img'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=600&q=80','budget'=>'RM 400 – 900','tags'=>['Nature','Cool Weather']],
    'Malacca City'     => ['img'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&q=80','budget'=>'RM 400 – 900','tags'=>['Cultural','History']],
    'Perhentian Islands'=>['img'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80','budget'=>'RM 600 – 1,300','tags'=>['Beach','Diving']],
    'Kuching'          => ['img'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=600&q=80','budget'=>'RM 700 – 1,500','tags'=>['Nature','Wildlife']],
    'Ipoh'             => ['img'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=600&q=80','budget'=>'RM 300 – 700','tags'=>['Food','Heritage']],
];
$tag_colors = ['Beach'=>'#0ea5e9','Island'=>'#06b6d4','Nature'=>'#22c55e','Cultural'=>'#f59e0b','Food'=>'#ef4444','City'=>'#8b5cf6','Adventure'=>'#f97316','Shopping'=>'#ec4899','History'=>'#84cc16','Diving'=>'#14b8a6','Wildlife'=>'#a78bfa','Heritage'=>'#f59e0b','Cool Weather'=>'#38bdf8'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Saved</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }
        .sidebar { width: 220px; min-width: 220px; background: white; border-right: 1px solid #f0f0f0; display: flex; flex-direction: column; height: 100vh; position: sticky; top: 0; padding: 20px 14px; }
        .sidebar-logo { display: flex; align-items: center; gap: 10px; padding: 6px 10px; margin-bottom: 28px; }
        .logo-icon { width: 36px; height: 36px; background: #40E0D0; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 16px; }
        .logo-text { font-size: 16px; font-weight: 700; color: #1e293b; }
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
        .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .uplan { font-size: 11px; color: #94a3b8; }
        .content { padding: 32px 36px; flex: 1; overflow-y: auto; height: 0; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .page-title { font-size: 24px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .page-sub { font-size: 14px; color: #94a3b8; }
        .btn-explore { display: flex; align-items: center; gap: 7px; padding: 11px 20px; background: #40E0D0; border: none; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: white; text-decoration: none; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.25); }
        .btn-explore:hover { background: #2bcfc0; transform: translateY(-1px); }

        .saved-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px,1fr)); gap: 18px; }
        .saved-card { background: white; border-radius: 18px; overflow: hidden; border: 1px solid #f0f0f0; transition: all 0.22s; }
        .saved-card:hover { transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,0,0,0.07); }
        .saved-img { height: 160px; background-size: cover; background-position: center; position: relative; }
        .saved-img-overlay { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.4)); }
        .remove-btn { position: absolute; top: 12px; right: 12px; width: 32px; height: 32px; background: rgba(255,255,255,0.9); border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 15px; transition: all 0.2s; }
        .remove-btn:hover { background: #fee2e2; transform: scale(1.1); }
        .saved-state { position: absolute; bottom: 12px; left: 12px; color: white; font-size: 12px; font-weight: 600; }
        .saved-body { padding: 16px 18px; }
        .saved-name { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
        .saved-tags { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 14px; }
        .saved-tag { padding: 3px 8px; border-radius: 100px; font-size: 10px; font-weight: 600; color: white; }
        .saved-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 12px; border-top: 1px solid #f8fafc; }
        .saved-budget { font-size: 12px; color: #94a3b8; }
        .saved-budget strong { color: #40E0D0; font-weight: 700; }
        .btn-plan { padding: 8px 14px; background: #40E0D0; border: none; border-radius: 9px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; font-weight: 600; color: white; text-decoration: none; transition: all 0.18s; }
        .btn-plan:hover { background: #2bcfc0; }
        .saved-date { font-size: 10px; color: #b0bac6; margin-bottom: 12px; }

        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 18px; border: 2px dashed #e2e8f0; }
        .empty-icon { font-size: 48px; margin-bottom: 16px; }
        .empty-state h3 { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
        .empty-state p { font-size: 14px; color: #94a3b8; margin-bottom: 22px; }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">&#9992;</div>
        <div><div class="logo-text">TripWise</div><div class="logo-sub">Travel Planner</div></div>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-item"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</a>
        <a href="my_trips.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M9 6H20M9 12H20M9 18H20M5 6v.01M5 12v.01M5 18v.01"/></svg>My Trips</a>
        <a href="explore.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>Explore</a>
        <a href="saved.php" class="nav-item active"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Saved</a>
        <div class="nav-section-label">Preferences</div>
        <a href="settings.php" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Settings</a>
    </nav>
    <div class="sidebar-bottom">
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a><a href="create_trip.php" class="btn-create"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Create Trip</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search saved destinations...">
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
        <div class="page-header">
            <div>
                <div class="page-title">Saved Destinations</div>
                <div class="page-sub"><?= count($saved) ?> destination<?= count($saved)!=1?'s':'' ?> in your wishlist.</div>
            </div>
            <a href="explore.php" class="btn-explore">+ Explore More</a>
        </div>

        <?php if (empty($saved)): ?>
        <div class="empty-state">
            <div class="empty-icon">🤍</div>
            <h3>No saved destinations yet</h3>
            <p>Go to Explore and tap the heart icon on any destination to save it here!</p>
            <a href="explore.php" class="btn-explore" style="display:inline-flex">Explore Destinations</a>
        </div>
        <?php else: ?>
        <div class="saved-grid">
            <?php foreach ($saved as $s):
                $info = $dest_data[$s['destination_name']] ?? ['img'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80','budget'=>'—','tags'=>[]];
            ?>
            <div class="saved-card">
                <div class="saved-img" style="background-image:url('<?= $info['img'] ?>')">
                    <div class="saved-img-overlay"></div>
                    <a href="?remove=<?= urlencode($s['destination_name']) ?>" class="remove-btn" title="Remove from saved" onclick="return confirm('Remove from saved?')">🤍</a>
                    <div class="saved-state">📍 <?= htmlspecialchars($s['state']) ?></div>
                </div>
                <div class="saved-body">
                    <div class="saved-name"><?= htmlspecialchars($s['destination_name']) ?></div>
                    <div class="saved-date">Saved on <?= date('d M Y', strtotime($s['created_at'])) ?></div>
                    <div class="saved-tags">
                        <?php foreach ($info['tags'] as $tag): $c = $tag_colors[$tag] ?? '#64748b'; ?>
                        <span class="saved-tag" style="background:<?= $c ?>"><?= $tag ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="saved-footer">
                        <div class="saved-budget">Est. <strong><?= $info['budget'] ?></strong></div>
                        <a href="create_trip.php?dest=<?= urlencode($s['state']) ?>" class="btn-plan">Plan Trip →</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
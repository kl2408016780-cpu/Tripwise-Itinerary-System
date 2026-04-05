<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar_letter = strtoupper(substr($user_name, 0, 1));

// Handle accept/decline
if (isset($_GET['accept'])) {
    $inv_id = $_GET['accept'];
    $inv = $pdo->prepare("SELECT ti.*, t.trip_name FROM trip_invites ti JOIN trips t ON ti.trip_id=t.id WHERE ti.id=? AND ti.invited_email=(SELECT email FROM users WHERE id=?)");
    $inv->execute([$inv_id, $user_id]);
    $invite = $inv->fetch();
    if ($invite && $invite['status'] === 'pending') {
        $pdo->prepare("UPDATE trip_invites SET status='accepted' WHERE id=?")->execute([$inv_id]);
        // Add to trip_members
        $pdo->prepare("INSERT IGNORE INTO trip_members (trip_id, user_id, role) VALUES (?,?,'member')")->execute([$invite['trip_id'], $user_id]);
    }
    header("Location: notifications.php?msg=accepted"); exit;
}
if (isset($_GET['decline'])) {
    $inv_id = $_GET['decline'];
    $pdo->prepare("UPDATE trip_invites SET status='declined' WHERE id=? AND invited_email=(SELECT email FROM users WHERE id=?)")->execute([$inv_id, $user_id]);
    header("Location: notifications.php?msg=declined"); exit;
}

// Fetch user email
$ue = $pdo->prepare("SELECT email FROM users WHERE id=?"); $ue->execute([$user_id]);
$user_email = $ue->fetchColumn();

// Fetch invitations for this user
$inv_stmt = $pdo->prepare("
    SELECT ti.*, t.trip_name, t.destination, t.start_date, t.end_date, u.name as inviter_name
    FROM trip_invites ti
    JOIN trips t ON ti.trip_id = t.id
    JOIN users u ON ti.invited_by = u.id
    WHERE ti.invited_email = ?
    ORDER BY ti.created_at DESC
");
$inv_stmt->execute([$user_email]);
$invitations = $inv_stmt->fetchAll();

$pending = array_filter($invitations, fn($i) => $i['status'] === 'pending');
$others  = array_filter($invitations, fn($i) => $i['status'] !== 'pending');

$dest_images = ['Johor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=400&q=70','Kedah'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&q=70','Kelantan'=>'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=400&q=70','Melaka'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&q=70','Pahang'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=400&q=70','Perak'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=400&q=70','Pulau Pinang'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=400&q=70','Sabah'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=400&q=70','Sarawak'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=400&q=70','Terengganu'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=400&q=70','Kuala Lumpur'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=400&q=70','Selangor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=400&q=70','default'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=400&q=70'];
function getImg($dest,$imgs){foreach($imgs as $k=>$u){if($k!=='default'&&stripos($dest,$k)!==false)return $u;}return $imgs['default'];}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Notifications</title>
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
        .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; }
        .search-wrap svg { width: 16px; height: 16px; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; position: relative; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .notif-badge { position: absolute; top: -4px; right: -4px; width: 16px; height: 16px; background: #ef4444; border-radius: 50%; font-size: 9px; font-weight: 700; color: white; display: flex; align-items: center; justify-content: center; border: 2px solid white; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; }
        .uplan { font-size: 11px; color: #94a3b8; }
        .content { padding: 32px 36px; flex: 1; overflow-y: auto; height: 0; }
        .page-title { font-size: 24px; font-weight: 700; margin-bottom: 4px; }
        .page-sub { font-size: 14px; color: #94a3b8; margin-bottom: 28px; }

        .alert { padding: 12px 16px; border-radius: 11px; font-size: 13px; margin-bottom: 20px; }
        .alert-success { background: #f0fffe; border: 1px solid #c8f5f2; color: #0f766e; }
        .alert-decline { background: #fff8f0; border: 1px solid #fed7aa; color: #9a3412; }

        .section-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #94a3b8; margin-bottom: 12px; }

        /* INVITE CARD */
        .invite-card { background: white; border-radius: 18px; border: 1px solid #f0f0f0; overflow: hidden; margin-bottom: 14px; display: flex; transition: all 0.2s; }
        .invite-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,0.06); }
        .invite-img { width: 100px; min-width: 100px; background-size: cover; background-position: center; }
        .invite-body { flex: 1; padding: 18px 20px; }
        .invite-from { font-size: 11px; color: #94a3b8; margin-bottom: 4px; }
        .invite-from strong { color: #40E0D0; }
        .invite-trip { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 3px; }
        .invite-dest { font-size: 12px; color: #64748b; margin-bottom: 12px; display: flex; align-items: center; gap: 12px; }
        .invite-dest span { display: flex; align-items: center; gap: 4px; }
        .invite-actions { display: flex; gap: 8px; }
        .btn-accept { padding: 9px 20px; background: #40E0D0; border: none; border-radius: 10px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 600; color: white; cursor: pointer; text-decoration: none; transition: all 0.18s; box-shadow: 0 3px 10px rgba(64,224,208,0.3); }
        .btn-accept:hover { background: #2bcfc0; transform: translateY(-1px); }
        .btn-decline { padding: 9px 18px; background: white; border: 1.5px solid #e2e8f0; border-radius: 10px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 500; color: #64748b; cursor: pointer; text-decoration: none; transition: all 0.18s; }
        .btn-decline:hover { border-color: #f87171; color: #ef4444; }
        .invite-time { font-size: 11px; color: #b0bac6; margin-top: 8px; }

        /* STATUS BADGE */
        .status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; margin-bottom: 8px; }
        .badge-accepted { background: #f0fffe; color: #0f766e; }
        .badge-declined { background: #fff0f0; color: #dc2626; }
        .badge-pending { background: #fff8f0; color: #d97706; }

        /* EMPTY */
        .empty-notif { text-align: center; padding: 48px 20px; background: white; border-radius: 18px; border: 2px dashed #e2e8f0; }
        .empty-notif .eicon { font-size: 40px; margin-bottom: 14px; }
        .empty-notif h3 { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .empty-notif p { font-size: 13px; color: #94a3b8; }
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
        <a href="saved.php" class="nav-item"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Saved</a>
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
            <input type="text" placeholder="Search...">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn active" style="background:#f0fffe;color:#40E0D0;border-color:#c8f5f2">
                <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <?php if(count($pending)>0): ?><span class="notif-badge"><?= count($pending) ?></span><?php endif; ?>
            </a>
            <a href="settings.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar_letter ?></div>
                <div><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="page-title">Notifications</div>
        <div class="page-sub">Trip invitations and collaboration requests.</div>

        <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg']==='accepted'): ?>
        <div class="alert alert-success">✓ You've joined the trip! Check My Trips to view the shared itinerary.</div>
        <?php else: ?>
        <div class="alert alert-decline">You declined the invitation.</div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- PENDING -->
        <?php if (!empty($pending)): ?>
        <div class="section-label">Pending Invitations (<?= count($pending) ?>)</div>
        <?php foreach ($pending as $inv): ?>
        <div class="invite-card">
            <div class="invite-img" style="background-image:url('<?= getImg($inv['destination'],$dest_images) ?>')"></div>
            <div class="invite-body">
                <div class="invite-from">Invited by <strong><?= htmlspecialchars($inv['inviter_name']) ?></strong></div>
                <div class="invite-trip"><?= htmlspecialchars($inv['trip_name']) ?></div>
                <div class="invite-dest">
                    <span>📍 <?= htmlspecialchars($inv['destination']) ?></span>
                    <span>📅 <?= date('d M', strtotime($inv['start_date'])) ?> – <?= date('d M Y', strtotime($inv['end_date'])) ?></span>
                </div>
                <div class="invite-actions">
                    <a href="?accept=<?= $inv['id'] ?>" class="btn-accept">✓ Accept & Join Trip</a>
                    <a href="?decline=<?= $inv['id'] ?>" class="btn-decline" onclick="return confirm('Decline this invitation?')">✕ Decline</a>
                </div>
                <div class="invite-time">Received <?= date('d M Y, g:i A', strtotime($inv['created_at'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- PAST -->
        <?php if (!empty($others)): ?>
        <div class="section-label" style="margin-top:24px">Past Invitations</div>
        <?php foreach ($others as $inv): ?>
        <div class="invite-card" style="opacity:0.75">
            <div class="invite-img" style="background-image:url('<?= getImg($inv['destination'],$dest_images) ?>')"></div>
            <div class="invite-body">
                <span class="status-badge <?= $inv['status']==='accepted'?'badge-accepted':'badge-declined' ?>">
                    <?= $inv['status']==='accepted'?'✓ Joined':'✕ Declined' ?>
                </span>
                <div class="invite-trip"><?= htmlspecialchars($inv['trip_name']) ?></div>
                <div class="invite-dest">
                    <span>📍 <?= htmlspecialchars($inv['destination']) ?></span>
                    <span>Invited by <?= htmlspecialchars($inv['inviter_name']) ?></span>
                </div>
                <?php if ($inv['status']==='accepted'): ?>
                <a href="trip_detail.php?id=<?= $inv['trip_id'] ?>" class="btn-accept" style="display:inline-flex;margin-top:8px;padding:7px 16px;font-size:12px">View Trip →</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (empty($invitations)): ?>
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:60vh;">
            <div class="empty-notif" style="width:100%;max-width:480px;">
                <div class="eicon">🔔</div>
                <h3>No notifications yet</h3>
                <p>When friends invite you to their trips, you'll see them here.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
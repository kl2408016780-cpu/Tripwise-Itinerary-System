<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$user_id = $_SESSION['user_id'];

// Create tables if not exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS trip_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        trip_id INT NOT NULL,
        user_id INT NOT NULL,
        role ENUM('owner','member') DEFAULT 'member',
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_member (trip_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS trip_invites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        trip_id INT NOT NULL,
        invited_email VARCHAR(255) NOT NULL,
        invited_by INT NOT NULL,
        status ENUM('pending','accepted','declined') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch(Exception $e) {}

// Handle accept
if (isset($_GET['accept'])) {
    $inv_id = $_GET['accept'];
    $inv = $pdo->prepare("SELECT * FROM trip_invites WHERE id = ? AND invited_email = (SELECT email FROM users WHERE id = ?) AND status = 'pending'");
    $inv->execute([$inv_id, $user_id]);
    $invite = $inv->fetch();
    if ($invite) {
        $pdo->prepare("INSERT IGNORE INTO trip_members (trip_id, user_id, role) VALUES (?, ?, 'member')")->execute([$invite['trip_id'], $user_id]);
        $pdo->prepare("UPDATE trip_invites SET status = 'accepted' WHERE id = ?")->execute([$inv_id]);
    }
    header("Location: notifications.php"); exit;
}

// Handle decline
if (isset($_GET['decline'])) {
    $pdo->prepare("UPDATE trip_invites SET status = 'declined' WHERE id = ? AND invited_email = (SELECT email FROM users WHERE id = ?)")->execute([$_GET['decline'], $user_id]);
    header("Location: notifications.php"); exit;
}

// Get user email
$user_email = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$user_email->execute([$user_id]);
$email = $user_email->fetchColumn();

// Get pending invites for this user
$invites = $pdo->prepare("
    SELECT ti.*, t.title, t.destination, t.start_date, t.end_date, u.name as inviter_name
    FROM trip_invites ti
    JOIN trips t ON t.id = ti.trip_id
    JOIN users u ON u.id = ti.invited_by
    WHERE ti.invited_email = ? AND ti.status = 'pending'
    ORDER BY ti.created_at DESC
");
$invites->execute([$email]);
$invites = $invites->fetchAll();

$count = count($invites);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — Notifications</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f0ebe3; min-height: 100vh; display: flex; }
        .sidebar { background: #2c2416; width: 220px; min-width: 220px; min-height: 100vh; display: flex; flex-direction: column; padding: 28px 0; position: fixed; top: 0; left: 0; bottom: 0; z-index: 10; }
        .sidebar-brand { color: white; font-size: 18px; font-weight: 600; padding: 0 24px 24px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 16px; }
        .sidebar-nav { flex: 1; }
        .sidebar-nav a { display: flex; align-items: center; gap: 10px; padding: 12px 24px; color: #a89070; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color: white; background: rgba(255,255,255,0.06); border-left-color: #c9a96e; }
        .notif-dot { background: #e07070; color: white; font-size: 10px; font-weight: 700; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-left: auto; }
        .sidebar-footer { padding: 20px 24px; border-top: 1px solid rgba(255,255,255,0.08); margin-top: auto; }
        .sidebar-user { color: #a89070; font-size: 13px; margin-bottom: 10px; }
        .logout-btn { color: #e07070; text-decoration: none; font-size: 13px; font-weight: 500; }

        .main { margin-left: 220px; flex: 1; padding: 40px; display: flex; flex-direction: column; align-items: center; }
        .inner { width: 100%; max-width: 640px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 32px; color: #2c2416; margin-bottom: 8px; }
        .page-sub { color: #a89070; font-size: 14px; margin-bottom: 28px; }

        .invite-card {
            background: white;
            border-radius: 18px;
            padding: 24px 28px;
            border: 1.5px solid #e8e0d0;
            margin-bottom: 16px;
            transition: box-shadow 0.2s;
        }
        .invite-card:hover { box-shadow: 0 6px 20px rgba(92,74,42,0.1); }

        .invite-header { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 16px; }
        .invite-icon { font-size: 28px; flex-shrink: 0; margin-top: 2px; }
        .invite-text h3 { font-size: 16px; font-weight: 600; color: #2c2416; margin-bottom: 4px; }
        .invite-text p { font-size: 13px; color: #7a6a55; line-height: 1.5; }

        .trip-info-strip {
            background: #f5f0e8;
            border-radius: 10px;
            padding: 12px 16px;
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .strip-item { font-size: 13px; color: #5c4a2a; }

        .invite-actions { display: flex; gap: 10px; }
        .btn-accept { flex: 1; padding: 11px; background: #5c4a2a; color: white; border: none; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; transition: background 0.2s; }
        .btn-accept:hover { background: #3d3019; }
        .btn-decline { flex: 1; padding: 11px; background: white; color: #7a6a55; border: 1.5px solid #e0d5c5; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; cursor: pointer; text-align: center; text-decoration: none; transition: all 0.2s; }
        .btn-decline:hover { border-color: #e07070; color: #e07070; }

        .empty-state { background: white; border-radius: 18px; padding: 60px 40px; text-align: center; border: 2px dashed #e0d5c5; }
        .empty-icon { font-size: 48px; margin-bottom: 14px; }
        .empty-state h3 { font-size: 18px; color: #2c2416; margin-bottom: 8px; }
        .empty-state p { color: #a89070; font-size: 14px; }
    </style>
</head>
<body>
    <nav class="sidebar">
        <div class="sidebar-brand">✈ TripWise</div>
        <div class="sidebar-nav">
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="my_trips.php">🗺️ My Trips</a>
            <a href="create_trip.php">➕ New Trip</a>
            <a href="profile.php">👤 My Profile</a>
            <a href="settings.php">⚙️ Settings</a>
            <a href="notifications.php" class="active">
                🔔 Notifications
                <?php if ($count > 0): ?><span class="notif-dot"><?= $count ?></span><?php endif; ?>
            </a>
        </div>
        <div class="sidebar-footer">
            <div class="sidebar-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <main class="main">
        <div class="inner">
            <h1 class="page-title">Notifications</h1>
            <p class="page-sub"><?= $count > 0 ? "$count pending trip invite" . ($count > 1 ? 's' : '') : "You're all caught up!" ?></p>

            <?php if (empty($invites)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🔔</div>
                    <h3>No notifications</h3>
                    <p>When friends invite you to a trip, it'll appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($invites as $inv): ?>
                <div class="invite-card">
                    <div class="invite-header">
                        <div class="invite-icon">✈️</div>
                        <div class="invite-text">
                            <h3>Trip Invite from <?= htmlspecialchars($inv['inviter_name']) ?></h3>
                            <p>You've been invited to collaborate on <strong><?= htmlspecialchars($inv['title']) ?></strong>. Join to view and edit the itinerary, expenses and packing list together!</p>
                        </div>
                    </div>
                    <div class="trip-info-strip">
                        <span class="strip-item">📍 <?= htmlspecialchars($inv['destination']) ?></span>
                        <span class="strip-item">📅 <?= date('d M Y', strtotime($inv['start_date'])) ?> – <?= date('d M Y', strtotime($inv['end_date'])) ?></span>
                    </div>
                    <div class="invite-actions">
                        <a href="" class="btn-accept">✓ Accept Invite</a>
                        <a href="" class="btn-decline" onclick="return confirm('Decline this invite?')">✕ Decline</a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html><!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Untitled Document</title>
<link href="../../../Users/HP/Downloads/styles.css" rel="stylesheet" type="text/css">
</head>

<body>
</body>
</html>
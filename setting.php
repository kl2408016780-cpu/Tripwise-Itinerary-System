<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$user_id = $_SESSION['user_id'];

$success = '';

// Handle account deletion
if (isset($_POST['delete_account'])) {
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — Settings</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f0ebe3; min-height: 100vh; display: flex; }
        .sidebar { background: #2c2416; width: 220px; min-width: 220px; min-height: 100vh; display: flex; flex-direction: column; padding: 28px 0; position: fixed; top: 0; left: 0; bottom: 0; z-index: 10; }
        .sidebar-brand { color: white; font-size: 18px; font-weight: 600; padding: 0 24px 24px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 16px; }
        .sidebar-nav a { display: flex; align-items: center; gap: 10px; padding: 12px 24px; color: #a89070; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color: white; background: rgba(255,255,255,0.06); border-left-color: #c9a96e; }
        .sidebar-footer { padding: 20px 24px; border-top: 1px solid rgba(255,255,255,0.08); margin-top: auto; }
        .sidebar-user { color: #a89070; font-size: 13px; margin-bottom: 10px; }
        .logout-btn { color: #e07070; text-decoration: none; font-size: 13px; font-weight: 500; }
        .main { margin-left: 220px; flex: 1; padding: 36px 40px; max-width: 800px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 32px; color: #2c2416; margin-bottom: 28px; }
        .card { background: white; border-radius: 16px; padding: 28px; border: 1.5px solid #e8e0d0; margin-bottom: 20px; }
        .card h3 { font-size: 16px; font-weight: 600; color: #2c2416; margin-bottom: 6px; }
        .card p { font-size: 14px; color: #a89070; margin-bottom: 20px; }
        .setting-row { display: flex; justify-content: space-between; align-items: center; padding: 16px 0; border-bottom: 1px solid #f0ebe3; }
        .setting-row:last-child { border-bottom: none; }
        .setting-label { font-size: 14px; font-weight: 500; color: #2c2416; }
        .setting-desc { font-size: 12px; color: #a89070; margin-top: 2px; }
        .btn-logout { padding: 10px 20px; background: #f5f0e8; color: #5c4a2a; border: 1.5px solid #e0d5c5; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.2s; }
        .btn-logout:hover { background: #ede8df; }
        .btn-danger { padding: 10px 20px; background: #fdf0ef; color: #c0392b; border: 1.5px solid #f5c6c2; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.2s; }
        .btn-danger:hover { background: #fce4e4; }
        .danger-card { border-color: #f5c6c2; }
        .danger-card h3 { color: #c0392b; }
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
            <a href="settings.php" class="active">⚙️ Settings</a>
        </div>
        <div class="sidebar-footer">
            <div class="sidebar-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <main class="main">
        <h1 class="page-title">Settings</h1>

        <div class="card">
            <h3>⚙️ Account</h3>
            <p>Manage your account preferences</p>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Edit Profile</div>
                    <div class="setting-desc">Update your name, email or password</div>
                </div>
                <a href="profile.php" class="btn-logout">Go to Profile →</a>
            </div>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Sign Out</div>
                    <div class="setting-desc">Log out from your TripWise account</div>
                </div>
                <a href="logout.php" class="btn-logout">Sign Out</a>
            </div>
        </div>

        <div class="card">
            <h3>📋 About TripWise</h3>
            <p>Your personal travel planning companion</p>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Version</div>
                </div>
                <span style="color:#a89070;font-size:14px;">v1.0.0</span>
            </div>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Developed by</div>
                </div>
                <span style="color:#a89070;font-size:14px;">Siti Nur Farwizah — UPTM FYP 2025</span>
            </div>
        </div>

        <div class="card danger-card">
            <h3>🗑️ Danger Zone</h3>
            <p>These actions are irreversible. Please be careful.</p>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Delete Account</div>
                    <div class="setting-desc">Permanently delete your account and all trip data</div>
                </div>
                <form method="POST" onsubmit="return confirm('Are you sure? This cannot be undone!')">
                    <button type="submit" name="delete_account" class="btn-danger">Delete Account</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
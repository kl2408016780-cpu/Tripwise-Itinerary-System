 <?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

$success = ''; $error = '';

// Fetch current user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    if (empty($name) || empty($email)) {
        $error = "Name and email cannot be empty.";
    } else {
        $pdo->prepare("UPDATE users SET name=?, email=? WHERE id=?")->execute([$name, $email, $user_id]);
        $_SESSION['user_name'] = $name;
        $user['name'] = $name; $user['email'] = $email;
        $success = "Profile updated successfully!";
    }
}

// Update password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $cur = $_POST['current_password'];
    $new = $_POST['new_password'];
    $con = $_POST['confirm_password'];
    if (!password_verify($cur, $user['password'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new !== $con) {
        $error = "New passwords do not match.";
    } else {
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user_id]);
        $success = "Password updated successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Settings</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; min-height: 100vh; color: #1e293b; }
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
        .btn-create:hover { background: #2bcfc0; }
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; } .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; flex-shrink: 0; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; }
        .search-wrap svg { width: 16px; height: 16px; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar-lg { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .uplan { font-size: 11px; color: #94a3b8; }
        .content { padding: 32px 36px; flex: 1; overflow-y: auto; height: 0; }
        .page-title { font-size: 24px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .page-sub { font-size: 14px; color: #94a3b8; margin-bottom: 28px; }

        /* SETTINGS LAYOUT */
        .settings-wrap { display: flex; gap: 24px; align-items: flex-start; }
        .settings-nav { width: 200px; min-width: 200px; background: white; border-radius: 16px; border: 1px solid #f0f0f0; padding: 10px; position: sticky; top: 0; }
        .settings-nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; font-size: 13px; font-weight: 500; color: #64748b; cursor: pointer; transition: all 0.18s; margin-bottom: 2px; }
        .settings-nav-item:hover { background: #f8fafc; color: #1e293b; }
        .settings-nav-item.active { background: #f0fffe; color: #40E0D0; font-weight: 600; }
        .settings-content { flex: 1; display: flex; flex-direction: column; gap: 16px; }

        /* SETTING CARDS */
        .setting-card { background: white; border-radius: 16px; border: 1px solid #f0f0f0; padding: 24px 28px; }
        .setting-card-title { font-size: 15px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
        .setting-card-sub { font-size: 13px; color: #94a3b8; margin-bottom: 20px; }

        /* PROFILE AVATAR */
        .avatar-section { display: flex; align-items: center; gap: 16px; margin-bottom: 22px; padding-bottom: 22px; border-bottom: 1px solid #f8fafc; }
        .avatar-big { width: 64px; height: 64px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 26px; font-weight: 700; flex-shrink: 0; }
        .avatar-info h4 { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 3px; }
        .avatar-info p { font-size: 13px; color: #94a3b8; }
		/* FORM */
        .field { margin-bottom: 16px; }
        .field:last-of-type { margin-bottom: 0; }
        .field-label { display: block; font-size: 12px; font-weight: 500; color: #64748b; margin-bottom: 6px; }
        .field-input { width: 100%; padding: 11px 14px; border: 1.5px solid #e2e8f0; border-radius: 11px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; color: #1e293b; background: #fafafa; outline: none; transition: all 0.2s; }
        .field-input:focus { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .field-input::placeholder { color: #cbd5e1; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .btn-save { padding: 11px 24px; background: #40E0D0; border: none; border-radius: 11px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: white; cursor: pointer; transition: all 0.2s; margin-top: 20px; box-shadow: 0 4px 12px rgba(64,224,208,0.25); }
        .btn-save:hover { background: #2bcfc0; transform: translateY(-1px); }
        .alert-success { background: #f0fffe; border: 1px solid #c8f5f2; color: #0f766e; padding: 12px 16px; border-radius: 11px; font-size: 13px; margin-bottom: 16px; }
        .alert-error { background: #fff0f0; border: 1px solid #fecaca; color: #dc2626; padding: 12px 16px; border-radius: 11px; font-size: 13px; margin-bottom: 16px; }

        /* TOGGLE */
        .toggle-row { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #f8fafc; }
        .toggle-row:last-child { border-bottom: none; }
        .toggle-info h4 { font-size: 14px; font-weight: 500; color: #1e293b; margin-bottom: 2px; }
        .toggle-info p { font-size: 12px; color: #94a3b8; }
        .toggle { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
        .toggle input { opacity: 0; width: 0; height: 0; }
        .toggle-slider { position: absolute; cursor: pointer; inset: 0; background: #e2e8f0; border-radius: 100px; transition: 0.2s; }
        .toggle-slider:before { content: ""; position: absolute; height: 18px; width: 18px; left: 3px; bottom: 3px; background: white; border-radius: 50%; transition: 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.2); }
        .toggle input:checked + .toggle-slider { background: #40E0D0; }
        .toggle input:checked + .toggle-slider:before { transform: translateX(20px); }
[18/3/2026 12:10 AM] .: /* DANGER ZONE */
        .danger-card { background: white; border-radius: 16px; border: 1.5px solid #fee2e2; padding: 24px 28px; }
        .danger-title { font-size: 15px; font-weight: 700; color: #dc2626; margin-bottom: 4px; }
        .danger-sub { font-size: 13px; color: #94a3b8; margin-bottom: 16px; }
        .btn-danger { padding: 11px 24px; background: white; border: 1.5px solid #fecaca; border-radius: 11px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #dc2626; cursor: pointer; transition: all 0.2s; }
        .btn-danger:hover { background: #fee2e2; }
        .btn-logout { padding: 11px 24px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 11px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #64748b; cursor: pointer; transition: all 0.2s; text-decoration: none; display: inline-block; margin-right: 10px; }
        .btn-logout:hover { background: #f1f5f9; border-color: #94a3b8; }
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
        <a href="settings.php" class="nav-item active"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>Settings</a>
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
            <a href="notifications.php" class="topbar-icon-btn" style="position:relative"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar-lg"><?= $avatar ?></div>
                <div><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="page-title">Settings</div>
        <div class="page-sub">Manage your account and preferences.</div>

        <?php if ($success): ?><div class="alert-success">&#10003; <?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-error">&#9888; <?= $error ?></div><?php endif; ?>

        <div class="settings-wrap">
            <div class="settings-content">

                <!-- PROFILE -->
                <div class="setting-card">
                    <div class="setting-card-title">Profile Information</div>
                    <div class="setting-card-sub">Update your name and email address.</div>
                    <div class="avatar-section">
                        <div class="avatar-big"><?= $avatar ?></div>
                        <div class="avatar-info">
                            <h4><?= htmlspecialchars($user['name']) ?></h4>
                            <p><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="grid-2">
                            <div class="field">
                                <label class="field-label">Full Name</label>
                                <input type="text" name="name" class="field-input" value="<?= htmlspecialchars($user['name']) ?>" required>
                            </div>
                            <div class="field">
                                <label class="field-label">Email Address</label>
                                <input type="email" name="email" class="field-input" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-save">Save Changes</button>
                    </form>
                </div>
				<!-- PASSWORD -->
                <div class="setting-card">
                    <div class="setting-card-title">Change Password</div>
                    <div class="setting-card-sub">Make sure you use a strong password.</div>
                    <form method="POST">
                        <input type="hidden" name="update_password" value="1">
                        <div class="field">
                            <label class="field-label">Current Password</label>
                            <input type="password" name="current_password" class="field-input" placeholder="Enter current password" required>
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label class="field-label">New Password</label>
                                <input type="password" name="new_password" class="field-input" placeholder="Min. 6 characters" required>
                            </div>
                            <div class="field">
                                <label class="field-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="field-input" placeholder="Repeat new password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-save">Update Password</button>
                    </form>
                </div>

                <!-- NOTIFICATIONS -->
                <div class="setting-card">
                    <div class="setting-card-title">Notifications</div>
                    <div class="setting-card-sub">Choose what updates you want to receive.</div>
                    <div class="toggle-row">
                        <div class="toggle-info"><h4>Trip Reminders</h4><p>Get notified 3 days before your trip starts.</p></div>
                        <label class="toggle"><input type="checkbox" checked><span class="toggle-slider"></span></label>
                    </div>
                    <div class="toggle-row">
                        <div class="toggle-info"><h4>Budget Alerts</h4><p>Alert when you exceed 80% of your budget.</p></div>
                        <label class="toggle"><input type="checkbox" checked><span class="toggle-slider"></span></label>
                    </div>
                    <div class="toggle-row">
                        <div class="toggle-info"><h4>Packing Reminders</h4><p>Remind to pack 2 days before departure.</p></div>
                        <label class="toggle"><input type="checkbox"><span class="toggle-slider"></span></label>
                    </div>
                </div>

                <!-- DANGER ZONE -->
                <div class="danger-card">
                    <div class="danger-title">Danger Zone</div>
                    <div class="danger-sub">These actions are permanent and cannot be undone.</div>
                    <a href="logout.php" class="btn-logout">Log Out</a>
                    <button class="btn-danger" onclick="return confirm('Are you sure? This will permanently delete your account and all trip data.')">Delete Account</button>
                </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>
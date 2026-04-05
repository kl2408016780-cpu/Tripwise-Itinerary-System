<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$user_id = $_SESSION['user_id'];
$trip_id = $_GET['trip_id'] ?? null;
if (!$trip_id) { header("Location: dashboard.php"); exit; }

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

// Check trip belongs to user
$stmt = $pdo->prepare("SELECT * FROM trips WHERE id = ? AND user_id = ?");
$stmt->execute([$trip_id, $user_id]);
$trip = $stmt->fetch();
if (!$trip) { header("Location: dashboard.php"); exit; }

$error = '';
$success = '';

// Handle invite
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invite'])) {
    $email = trim($_POST['email']);

    // Check if that user exists
    $check = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $check->execute([$email]);
    $invite_user = $check->fetch();

    if (!$invite_user) {
        $error = "No TripWise account found with that email. Ask your friend to register first!";
    } elseif ($invite_user['id'] == $user_id) {
        $error = "You can't invite yourself!";
    } else {
        // Check already a member
        $mem = $pdo->prepare("SELECT * FROM trip_members WHERE trip_id = ? AND user_id = ?");
        $mem->execute([$trip_id, $invite_user['id']]);
        if ($mem->fetch()) {
            $error = "This person is already a member of this trip!";
        } else {
            // Check already invited
            $inv = $pdo->prepare("SELECT * FROM trip_invites WHERE trip_id = ? AND invited_email = ? AND status = 'pending'");
            $inv->execute([$trip_id, $email]);
            if ($inv->fetch()) {
                $error = "Invite already sent to this email!";
            } else {
                $pdo->prepare("INSERT INTO trip_invites (trip_id, invited_email, invited_by) VALUES (?,?,?)")
                    ->execute([$trip_id, $email, $user_id]);
                $success = "Invite sent to $email! They'll see it when they log in.";
            }
        }
    }
}

// Handle remove member
if (isset($_GET['remove'])) {
    $pdo->prepare("DELETE FROM trip_members WHERE trip_id = ? AND user_id = ? AND role != 'owner'")->execute([$trip_id, $_GET['remove']]);
    header("Location: invite.php?trip_id=$trip_id"); exit;
}

// Handle cancel invite
if (isset($_GET['cancel_invite'])) {
    $pdo->prepare("DELETE FROM trip_invites WHERE id = ? AND trip_id = ?")->execute([$_GET['cancel_invite'], $trip_id]);
    header("Location: invite.php?trip_id=$trip_id"); exit;
}

// Get current members
$members = $pdo->prepare("
    SELECT u.id, u.name, u.email, tm.role, tm.joined_at
    FROM trip_members tm
    JOIN users u ON u.id = tm.user_id
    WHERE tm.trip_id = ?
    ORDER BY tm.role DESC, tm.joined_at ASC
");
$members->execute([$trip_id]);
$members = $members->fetchAll();

// Get pending invites
$invites = $pdo->prepare("SELECT * FROM trip_invites WHERE trip_id = ? AND status = 'pending' ORDER BY created_at DESC");
$invites->execute([$trip_id]);
$invites = $invites->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — Invite Collaborators</title>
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

        .main { margin-left: 220px; flex: 1; padding: 40px; display: flex; flex-direction: column; align-items: center; }
        .inner { width: 100%; max-width: 640px; }

        .back-btn { display: inline-flex; align-items: center; gap: 8px; color: #7a6a55; text-decoration: none; font-size: 14px; font-weight: 500; background: white; padding: 9px 16px; border-radius: 10px; border: 1.5px solid #e0d5c5; margin-bottom: 24px; transition: all 0.2s; }
        .back-btn:hover { border-color: #5c4a2a; color: #5c4a2a; }

        .trip-badge { background: linear-gradient(135deg, #3d2f1a, #5c4a2a); border-radius: 16px; padding: 22px 28px; margin-bottom: 24px; display: flex; align-items: center; gap: 16px; }
        .trip-badge-icon { font-size: 32px; }
        .trip-badge h2 { font-family: 'Playfair Display', serif; font-size: 20px; color: white; margin-bottom: 2px; }
        .trip-badge p { color: rgba(255,255,255,0.6); font-size: 13px; }

        .card { background: white; border-radius: 18px; padding: 28px; border: 1.5px solid #e8e0d0; margin-bottom: 20px; }
        .card-title { font-size: 16px; font-weight: 600; color: #2c2416; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }

        .alert-success { background: #f0faf0; border: 1px solid #b7ddb7; color: #2e7d32; padding: 13px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 20px; }
        .alert-error { background: #fdf0ef; border: 1px solid #f5c6c2; color: #c0392b; padding: 13px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 20px; }

        .invite-row { display: flex; gap: 12px; }
        .field-input { flex: 1; padding: 13px 16px; border: 1.5px solid #e0d5c5; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #2c2416; background: #faf7f2; outline: none; transition: border-color 0.2s; }
        .field-input:focus { border-color: #5c4a2a; background: white; }
        .field-input::placeholder { color: #c5b9a8; }
        .btn-invite { padding: 13px 22px; background: #5c4a2a; color: white; border: none; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.2s; white-space: nowrap; }
        .btn-invite:hover { background: #3d3019; }

        .hint { font-size: 12px; color: #a89070; margin-top: 10px; }

        /* MEMBERS LIST */
        .member-item { display: flex; align-items: center; gap: 14px; padding: 14px 0; border-bottom: 1px solid #f5f0e8; }
        .member-item:last-child { border-bottom: none; }
        .member-avatar { width: 42px; height: 42px; border-radius: 50%; background: #5c4a2a; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 700; color: white; flex-shrink: 0; }
        .member-info { flex: 1; }
        .member-name { font-size: 15px; font-weight: 500; color: #2c2416; }
        .member-email { font-size: 12px; color: #a89070; }
        .role-badge { font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 100px; }
        .role-owner { background: #fdf3e3; color: #b07d2a; }
        .role-member { background: #f0f4ff; color: #4a6fa5; }
        .btn-remove { background: none; border: none; color: #e07070; font-size: 12px; cursor: pointer; font-family: 'DM Sans', sans-serif; font-weight: 500; padding: 4px 8px; border-radius: 6px; transition: background 0.2s; }
        .btn-remove:hover { background: #fdf0ef; }

        /* PENDING INVITES */
        .invite-item { display: flex; align-items: center; gap: 14px; padding: 12px 0; border-bottom: 1px solid #f5f0e8; }
        .invite-item:last-child { border-bottom: none; }
        .invite-avatar { width: 42px; height: 42px; border-radius: 50%; background: #e0d5c5; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .invite-email { flex: 1; font-size: 14px; color: #7a6a55; }
        .pending-badge { font-size: 11px; font-weight: 600; background: #fff8e6; color: #b07d2a; padding: 3px 10px; border-radius: 100px; border: 1px solid #f0d9a0; }
        .btn-cancel-inv { background: none; border: none; color: #e07070; font-size: 12px; cursor: pointer; font-family: 'DM Sans', sans-serif; font-weight: 500; padding: 4px 8px; border-radius: 6px; }
        .btn-cancel-inv:hover { background: #fdf0ef; }

        .empty-msg { text-align: center; padding: 24px; color: #b5a898; font-size: 14px; }
    </style>
</head>
<body>
    <nav class="sidebar">
        <div class="sidebar-brand">✈ TripWise</div>
        <div class="sidebar-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="my_trips.php">My Trips</a>
            <a href="create_trip.php">New Trip</a>
            <a href="profile.php">My Profile</a>
            <a href="settings.php">Settings</a>
        </div>
        <div class="sidebar-footer">
            <div class="sidebar-user"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <main class="main">
        <div class="inner">
            <a href="trip_detail.php?id=<?= $trip_id ?>" class="back-btn">Back to Trip</a>

            <div class="trip-badge">
                <div class="trip-badge-icon">✈️</div>
                <div>
                    <h2><?= htmlspecialchars($trip['title']) ?></h2>
                    <p>📍 <?= htmlspecialchars($trip['destination']) ?> &nbsp;·&nbsp; Manage collaborators</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert-success"> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-error">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- INVITE FORM -->
            <div class="card">
                <div class="card-title"> Invite a Friend</div>
                <form method="POST">
                    <div class="invite-row">
                        <input type="email" name="email" class="field-input" placeholder="Email Address" required>
                        <button type="submit" name="invite" class="btn-invite">Send Invite </button>
                    </div>
                    <p class="hint">Your friend must have a TripWise account. Once invited, they can view and edit all trip details.</p>
                </form>
            </div>

            <!-- CURRENT MEMBERS -->
            <div class="card">
                <div class="card-title">Trip Members (<?= count($members) + 1 ?>)</div>
                <!-- Owner always shown -->
                <div class="member-item">
                    <div class="member-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
                    <div class="member-info">
                        <div class="member-name"><?= htmlspecialchars($_SESSION['user_name']) ?> <span style="color:#a89070;font-size:12px">(you)</span></div>
                        <div class="member-email"><?= htmlspecialchars($pdo->query("SELECT email FROM users WHERE id=$user_id")->fetchColumn()) ?></div>
                    </div>
                    <span class="role-badge role-owner">Owner</span>
                </div>
                <?php if (empty($members)): ?>
                    <div class="empty-msg">No members yet. Invite your travel buddies above! </div>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                    <div class="member-item">
                        <div class="member-avatar"><?= strtoupper(substr($m['name'], 0, 1)) ?></div>
                        <div class="member-info">
                            <div class="member-name"><?= htmlspecialchars($m['name']) ?></div>
                            <div class="member-email"><?= htmlspecialchars($m['email']) ?></div>
                        </div>
                        <span class="role-badge role-member">Member</span>
                        <form method="GET">
                            <input type="hidden" name="trip_id" value="<?= $trip_id ?>">
                            <input type="hidden" name="remove" value="<?= $m['id'] ?>">
                            <button type="submit" class="btn-remove" onclick="return confirm('Remove this member?')">Remove</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- PENDING INVITES -->
            <?php if (!empty($invites)): ?>
            <div class="card">
                <div class="card-title">⏳ Pending Invites (<?= count($invites) ?>)</div>
                <?php foreach ($invites as $inv): ?>
                <div class="invite-item">
                    <div class="invite-avatar">📧</div>
                    <span class="invite-email"><?= htmlspecialchars($inv['invited_email']) ?></span>
                    <span class="pending-badge">Pending</span>
                    <a href="?trip_id=<?= $trip_id ?>&cancel_invite=<?= $inv['id'] ?>" class="btn-cancel-inv" onclick="return confirm('Cancel this invite?')">Cancel</a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$user_id = $_SESSION['user_id'];

// Add columns if not exist
try { $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255)"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN currency VARCHAR(10) DEFAULT 'RM'"); } catch(Exception $e) {}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $bio = trim($_POST['bio'] ?? '');
    $new_password = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    $photo = $user['profile_photo'] ?? '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (in_array($_FILES['photo']['type'], $allowed)) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            if (!is_dir('uploads/')) mkdir('uploads/', 0755, true);
            move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $filename);
            $photo = 'uploads/' . $filename;
        } else {
            $error = "Only JPG, PNG or WEBP images allowed.";
        }
    }

    if (empty($error)) {
        if (empty($name) || empty($email)) {
            $error = "Name and email cannot be empty.";
        } elseif (!empty($new_password) && $new_password !== $confirm) {
            $error = "Passwords do not match.";
        } elseif (!empty($new_password) && strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $currency = $_POST['currency'] ?? 'RM';
                $pdo->prepare("UPDATE users SET name=?, email=?, password=?, bio=?, profile_photo=?, currency=? WHERE id=?")->execute([$name, $email, $hashed, $bio, $photo, $currency, $user_id]);
            } else {
                $currency = $_POST['currency'] ?? 'RM';
                $pdo->prepare("UPDATE users SET name=?, email=?, bio=?, profile_photo=?, currency=? WHERE id=?")->execute([$name, $email, $bio, $photo, $currency, $user_id]);
            }
            $_SESSION['user_name'] = $name;
            $success = "Profile updated successfully!";
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        }
    }
}

// Stats
date_default_timezone_set('Asia/Kuala_Lumpur');
$today = date('Y-m-d');
$all_trips = $pdo->prepare("SELECT * FROM trips WHERE user_id = ?");
$all_trips->execute([$user_id]);
$all_trips = $all_trips->fetchAll();
$total_trips = count($all_trips);
$total_days = 0; $countries = []; $upcoming = 0; $past = 0;
foreach ($all_trips as $t) {
    $s = new DateTime($t['start_date']); $e = new DateTime($t['end_date']);
    $total_days += $s->diff($e)->days + 1;
    $parts = explode(',', $t['destination']);
    $countries[] = trim(end($parts));
    if ($t['start_date'] >= $today) $upcoming++;
    if ($t['end_date'] < $today) $past++;
}
$unique_countries = count(array_unique(array_filter($countries)));
$joined = date('d M Y', strtotime($user['created_at']));
$initials = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — My Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f0ebe3; min-height: 100vh; display: flex; }

        /* SIDEBAR */
        .sidebar { background: #2c2416; width: 220px; min-width: 220px; min-height: 100vh; display: flex; flex-direction: column; padding: 28px 0; position: fixed; top: 0; left: 0; bottom: 0; z-index: 10; }
        .sidebar-brand { color: white; font-size: 18px; font-weight: 600; padding: 0 24px 24px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 16px; }
        .sidebar-nav a { display: flex; align-items: center; gap: 10px; padding: 12px 24px; color: #a89070; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav a:hover, .sidebar-nav a.active { color: white; background: rgba(255,255,255,0.06); border-left-color: #c9a96e; }
        .sidebar-footer { padding: 20px 24px; border-top: 1px solid rgba(255,255,255,0.08); margin-top: auto; }
        .sidebar-user { color: #a89070; font-size: 13px; margin-bottom: 10px; }
        .logout-btn { color: #e07070; text-decoration: none; font-size: 13px; font-weight: 500; }

        /* MAIN */
        .main { margin-left: 220px; flex: 1; padding: 40px; display: flex; flex-direction: column; align-items: center; }
        .inner { width: 100%; max-width: 720px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 32px; color: #2c2416; margin-bottom: 28px; }

        /* PROFILE HERO */
        .profile-hero {
            background: linear-gradient(135deg, #2c2416 0%, #5c4a2a 60%, #8b6914 100%);
            border-radius: 24px;
            padding: 0;
            margin-bottom: 20px;
            overflow: hidden;
            position: relative;
        }

        .profile-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 80% 50%, rgba(201,169,110,0.2) 0%, transparent 55%);
        }

        .hero-top {
            padding: 36px 36px 28px;
            display: flex;
            gap: 24px;
            align-items: flex-start;
            position: relative;
        }

        /* AVATAR */
        .avatar-wrap { position: relative; flex-shrink: 0; }
        .avatar {
            width: 90px; height: 90px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.35);
            background: rgba(255,255,255,0.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 34px; font-weight: 700; color: white;
            overflow: hidden;
            cursor: pointer;
        }
        .avatar img { width: 100%; height: 100%; object-fit: cover; }
        .avatar-overlay {
            position: absolute; inset: 0; border-radius: 50%;
            background: rgba(0,0,0,0.45);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.2s; cursor: pointer;
            font-size: 20px;
        }
        .avatar-wrap:hover .avatar-overlay { opacity: 1; }
        #photo-quick { display: none; }

        .hero-info { flex: 1; }
        .hero-name { font-family: 'Playfair Display', serif; font-size: 26px; color: white; margin-bottom: 4px; }
        .hero-email { color: rgba(255,255,255,0.55); font-size: 13px; margin-bottom: 8px; }
        .hero-bio { color: rgba(255,255,255,0.8); font-size: 14px; font-style: italic; }
        .hero-joined { color: rgba(255,255,255,0.4); font-size: 12px; margin-top: 8px; }

        /* STATS STRIP */
        .stats-strip {
            background: rgba(0,0,0,0.2);
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .strip-stat {
            padding: 16px 12px;
            text-align: center;
            border-right: 1px solid rgba(255,255,255,0.08);
        }
        .strip-stat:last-child { border-right: none; }
        .strip-icon { font-size: 18px; margin-bottom: 4px; }
        .strip-val { font-size: 20px; font-weight: 700; color: white; margin-bottom: 2px; }
        .strip-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.6px; color: rgba(255,255,255,0.45); }

        /* ALERTS */
        .alert-success { background: #f0faf0; border: 1px solid #b7ddb7; color: #2e7d32; padding: 14px 18px; border-radius: 12px; font-size: 14px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: #fdf0ef; border: 1px solid #f5c6c2; color: #c0392b; padding: 14px 18px; border-radius: 12px; font-size: 14px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

        /* FORM CARD */
        .card { background: white; border-radius: 18px; padding: 30px; border: 1.5px solid #e8e0d0; margin-bottom: 20px; }
        .card-title { font-size: 16px; font-weight: 600; color: #2c2416; margin-bottom: 22px; display: flex; align-items: center; gap: 8px; }
        .field-label { display: block; font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #a89070; margin-bottom: 7px; }
        .field-note { font-weight: 400; text-transform: none; letter-spacing: 0; color: #b5a898; }
        .field-input { width: 100%; padding: 12px 15px; border: 1.5px solid #e0d5c5; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #2c2416; background: #faf7f2; outline: none; transition: border-color 0.2s, background 0.2s; margin-bottom: 18px; }
        .field-input:focus { border-color: #5c4a2a; background: white; }
        .field-input::placeholder { color: #c5b9a8; }
        textarea.field-input { resize: vertical; min-height: 90px; line-height: 1.6; }
        .form-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        /* Currency selector uses .field-input style */

        /* SAVE BUTTON */
        .btn-save { padding: 14px 32px; background: #5c4a2a; color: white; border: none; border-radius: 10px; font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.2s, transform 0.1s; }
        .btn-save:hover { background: #3d3019; transform: translateY(-1px); }
    </style>
</head>
<body>
    <nav class="sidebar">
        <div class="sidebar-brand">✈ TripWise</div>
        <div class="sidebar-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="my_trips.php">My Trips</a>
            <a href="profile.php" class="active">My Profile</a>
            <a href="settings.php">Settings</a>
			<a href="notifications.php">Notifications</a>
        </div>
        <div class="sidebar-footer">
            <div class="sidebar-user"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <main class="main">
        <div class="inner">
            <h1 class="page-title">My Profile</h1>

            <!-- HERO CARD -->
            <div class="profile-hero">
                <div class="hero-top">
                    <!-- Quick photo upload on avatar click -->
                    <form method="POST" enctype="multipart/form-data" id="quick-form">
                        <div class="avatar-wrap" onclick="document.getElementById('photo-quick').click()">
                            <div class="avatar">
                                <?php if (!empty($user['profile_photo']) && file_exists($user['profile_photo'])): ?>
                                    <img src="<?= htmlspecialchars($user['profile_photo']) ?>" alt="Profile">
                                <?php else: ?>
                                    <?= $initials ?>
                                <?php endif; ?>
                            </div>
                            <div class="avatar-overlay">📷</div>
                        </div>
                        <input type="file" name="photo" id="photo-quick" accept="image/*"
                               onchange="document.getElementById('quick-form').submit()">
                        <!-- Hidden fields to preserve data on quick upload -->
                        <input type="hidden" name="name" value="<?= htmlspecialchars($user['name']) ?>">
                        <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                        <input type="hidden" name="bio" value="<?= htmlspecialchars($user['bio'] ?? '') ?>">
                        <input type="hidden" name="new_password" value="">
                        <input type="hidden" name="confirm_password" value="">
                    </form>

                    <div class="hero-info">
                        <h2 class="hero-name"><?= htmlspecialchars($user['name']) ?></h2>
                        <p class="hero-email"> <?= htmlspecialchars($user['email']) ?></p>
                        <?php if (!empty($user['bio'])): ?>
                            <p class="hero-bio">"<?= htmlspecialchars($user['bio']) ?>"</p>
                        <?php else: ?>
                            <p class="hero-bio" style="opacity:0.4">No bio yet — add one below!</p>
                        <?php endif; ?>
                        <p class="hero-joined">Member since <?= $joined ?></p>
                    </div>
                </div>

                <!-- STATS STRIP -->
                <div class="stats-strip">
                    <div class="strip-stat">
                        <div class="strip-icon">
						</div>
                        <div class="strip-val"><?= $total_trips ?></div>
                        <div class="strip-label">Total Trips</div>
                    </div>
                    <div class="strip-stat">
                        <div class="strip-icon"></div>
                        <div class="strip-val"><?= $total_days ?></div>
                        <div class="strip-label">Days Travelled</div>
                    </div>
                    <div class="strip-stat">
                        <div class="strip-icon"></div>
                        <div class="strip-val"><?= $unique_countries ?></div>
                        <div class="strip-label">Countries</div>
                    </div>
                    <div class="strip-stat">
                        <div class="strip-icon"></div>
                        <div class="strip-val"><?= $upcoming ?></div>
                        <div class="strip-label">Upcoming</div>
                    </div>
                    <div class="strip-stat">
                        <div class="strip-icon"></div>
                        <div class="strip-val"><?= $past ?></div>
                        <div class="strip-label">Completed</div>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert-success"> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-error">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- EDIT FORM -->
            <div class="card">
                <div class="card-title">Edit Profile</div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-2col">
                        <div>
                            <label class="field-label">Full Name</label>
                            <input type="text" name="name" class="field-input" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div>
                            <label class="field-label">Email</label>
                            <input type="email" name="email" class="field-input" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>

                    <label class="field-label">Bio / About Me</label>
                    <textarea name="bio" class="field-input" placeholder="e.g. Solo traveller who loves beaches and local food "><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>

                    <label class="field-label">Preferred Currency</label>
                    <select name="currency" class="field-input" style="margin-bottom:18px">
                        <?php
                        $currencies = [
                            'RM' => ' MYR — Malaysian Ringgit',
                            'USD' => 'USD — US Dollar',
                            'EUR' => 'EUR — Euro',
                            'GBP' => 'GBP — British Pound',
                            'JPY' => 'JPY — Japanese Yen',
                            'AUD' => 'AUD — Australian Dollar',
                            'SGD' => 'SGD — Singapore Dollar',
                            'THB' => 'THB — Thai Baht',
                            'KRW' => 'KRW — South Korean Won',
                            'CNY' => 'CNY — Chinese Yuan',
                        ];
                        $saved_currency = $user['currency'] ?? 'RM';
                        foreach ($currencies as $code => $label):
                        ?>
                            <option value="<?= $code ?>" <?= $saved_currency === $code ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div class="form-2col">
                        <div>
                            <label class="field-label">New Password <span class="field-note"</span></label>
                            <input type="password" name="new_password" class="field-input" >
                        </div>
                        <div>
                            <label class="field-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="field-input" >
                        </div>
                    </div>

                    <button type="submit" class="btn-save">Save Changes </button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
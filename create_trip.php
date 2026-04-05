<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trip_name   = trim($_POST['trip_name']);
    $destination = trim($_POST['destination']);
    $start_date  = $_POST['start_date'];
    $end_date    = $_POST['end_date'];
    $budget      = floatval($_POST['total_budget'] ?? 0);

    if (empty($trip_name) || empty($destination) || empty($start_date) || empty($end_date)) {
        $error = "Please fill in all required fields.";
    } elseif ($end_date < $start_date) {
        $error = "End date cannot be before start date.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO trips (user_id, trip_name, destination, start_date, end_date, total_budget) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$user_id, $trip_name, $destination, $start_date, $end_date, $budget]);
        $trip_id = $pdo->lastInsertId();
        header("Location: trip_detail.php?id=$trip_id");
        exit;
    }
}

$states = ['Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis','Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','Kuala Lumpur','Labuan','Putrajaya'];
$themes = ['Nature','City','Beach','Cultural','Business','Backpacking','Food','Adventure'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Create Trip</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }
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
        .btn-create-trip { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; background: #40E0D0; color: white; border-radius: 12px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.3); }
        .btn-create-trip:hover { background: #2bcfc0; }
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; }
        .search-wrap svg { width: 16px; height: 16px; flex-shrink: 0; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; cursor: pointer; color: #94a3b8; text-decoration: none; transition: all 0.18s; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .user-info .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .user-info .uplan { font-size: 11px; color: #94a3b8; }
        .content { padding: 32px 36px; flex: 1; display: flex; gap: 28px; align-items: flex-start; overflow-y: auto; height: 0; }
        .form-col { flex: 1; min-width: 0; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #94a3b8; margin-bottom: 20px; }
        .breadcrumb a { color: #94a3b8; text-decoration: none; }
        .breadcrumb a:hover { color: #40E0D0; }
        .form-title { font-size: 24px; font-weight: 700; color: #1e293b; letter-spacing: -0.3px; margin-bottom: 6px; }
        .form-sub { font-size: 14px; color: #94a3b8; margin-bottom: 28px; }
        .alert-error { background: #fff0f0; border: 1px solid #fecaca; color: #dc2626; padding: 12px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 20px; }
        .form-card { background: white; border-radius: 18px; border: 1px solid #f0f0f0; padding: 24px 28px; margin-bottom: 16px; }
        .form-card-title { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
        .card-num { width: 22px; height: 22px; background: #f0fffe; border: 1.5px solid #c8f5f2; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: #40E0D0; flex-shrink: 0; }
        .field { margin-bottom: 16px; }
        .field:last-child { margin-bottom: 0; }
        .field-label { display: block; font-size: 12px; font-weight: 500; color: #64748b; margin-bottom: 6px; }
        .field-input { width: 100%; padding: 11px 14px; border: 1.5px solid #e2e8f0; border-radius: 11px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; color: #1e293b; background: #fafafa; outline: none; transition: all 0.2s; appearance: none; }
        .field-input:focus { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .field-input::placeholder { color: #cbd5e1; }
        select.field-input { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; background-size: 16px; padding-right: 36px; cursor: pointer; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .budget-wrap { position: relative; }
        .budget-prefix { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 13px; font-weight: 600; color: #40E0D0; }
        .budget-wrap .field-input { padding-left: 42px; }
        .theme-grid { display: flex; flex-wrap: wrap; gap: 8px; }
        .theme-pill input[type="radio"] { display: none; }
        .theme-pill .pill { display: block; padding: 7px 14px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 100px; font-size: 12px; font-weight: 500; color: #64748b; cursor: pointer; transition: all 0.18s; user-select: none; }
        .theme-pill .pill:hover { border-color: #40E0D0; color: #20B2AA; background: #f0fffe; }
        .theme-pill input:checked + .pill { background: #40E0D0; border-color: #40E0D0; color: white; box-shadow: 0 2px 8px rgba(64,224,208,0.3); }
        .form-actions { display: flex; gap: 12px; margin-top: 20px; }
        .btn-cancel { flex: 1; padding: 13px; background: white; border: 1.5px solid #e2e8f0; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 500; color: #64748b; cursor: pointer; text-align: center; text-decoration: none; transition: all 0.2s; }
        .btn-cancel:hover { border-color: #94a3b8; color: #475569; }
        .btn-submit { flex: 2; padding: 13px; background: #40E0D0; border: none; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: white; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.3); }
        .btn-submit:hover { background: #2bcfc0; transform: translateY(-1px); }
        .preview-col { width: 290px; min-width: 290px; position: sticky; top: 92px; }
        .preview-card { background: white; border-radius: 18px; border: 1px solid #f0f0f0; overflow: hidden; margin-bottom: 14px; }
        
        /* Ubah preview-img style di sini */
        .preview-img { height: 155px; background: linear-gradient(135deg, #40E0D0, #20B2AA); display: flex; align-items: center; justify-content: center; position: relative; padding: 0; overflow: hidden; }
        .preview-img-bg { position: absolute; inset: 0; background-size: cover; background-position: center; display: none; }
        .preview-placeholder { font-size: 44px; position: relative; z-index: 10; }
        
        .preview-body { padding: 18px 20px; }
        .preview-name { font-size: 15px; font-weight: 700; color: #1e293b; margin-bottom: 3px; min-height: 20px; }
        .preview-dest { font-size: 12px; color: #94a3b8; margin-bottom: 14px; min-height: 16px; }
        .preview-rows { display: flex; flex-direction: column; gap: 0; }
        .preview-row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #f8fafc; font-size: 12px; }
        .preview-row:last-child { border-bottom: none; }
        .preview-row .lbl { color: #94a3b8; }
        .preview-row .val { font-weight: 600; color: #1e293b; }
        .preview-row .val.teal { color: #40E0D0; }
        .tips-card { background: white; border-radius: 18px; border: 1px solid #f0f0f0; padding: 18px 20px; }
        .tips-title { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; margin-bottom: 12px; }
        .tip { display: flex; gap: 8px; font-size: 12px; color: #64748b; line-height: 1.5; margin-bottom: 8px; }
        .tip:last-child { margin-bottom: 0; }
        .tip-dot { width: 5px; height: 5px; background: #40E0D0; border-radius: 50%; flex-shrink: 0; margin-top: 5px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">&#9992;</div>
        <div><div class="logo-text">TripWise</div><div class="logo-sub">Travel Planner</div></div>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard
        </a>
        <a href="my_trips.php" class="nav-item">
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
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a>
        <a href="create_trip.php" class="btn-create-trip">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Create Trip
        </a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search destinations, hotels, activities...">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn" style="position:relative"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></a>
            <a href="settings.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar ?></div>
                <div class="user-info"><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="form-col">
            <div class="breadcrumb">
                <a href="dashboard.php">Dashboard</a> <span style="color:#e2e8f0">›</span> <span>Create Trip</span>
            </div>
            <div class="form-title">Plan a New Adventure</div>
            <div class="form-sub">Fill in the details below to start building your itinerary.</div>

            <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="tripForm">
                <div class="form-card">
                    <div class="form-card-title"><span class="card-num">1</span> Trip Basics</div>
                    <div class="field">
                        <label class="field-label">Trip Name</label>
                        <input type="text" name="trip_name" id="tripName" class="field-input" placeholder="e.g. Family Holiday to Langkawi" required value="<?= htmlspecialchars($_POST['trip_name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label class="field-label">Destination</label>
                        <select name="destination" id="tripDest" class="field-input" required>
                            <option value="" disabled selected>Select state...</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s ?>" <?= (($_POST['destination'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-card">
                    <div class="form-card-title"><span class="card-num">2</span> Travel Dates</div>
                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label">Start Date</label>
                            <input type="date" name="start_date" id="startDate" class="field-input" required value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label class="field-label">End Date</label>
                            <input type="date" name="end_date" id="endDate" class="field-input" required value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-card">
                    <div class="form-card-title"><span class="card-num">3</span> Budget</div>
                    <div class="field">
                        <label class="field-label">Total Budget (RM)</label>
                        <div class="budget-wrap">
                            <span class="budget-prefix">RM</span>
                            <input type="number" name="total_budget" id="tripBudget" class="field-input" placeholder="0.00" step="0.01" min="0" value="<?= htmlspecialchars($_POST['total_budget'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                

                <div class="form-actions">
                    <a href="dashboard.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit">Create Journey</button>
                </div>
            </form>
        </div>

        <div class="preview-col">
            <div class="preview-card">
                
                <!-- MAP IFRAME DITAMBAH DI SINI! -->
                <div class="preview-img" id="previewImg">
                    <!-- Ini yang jadikan dia Live Google Map -->
                    <iframe id="mapPreview" width="100%" height="100%" style="border:0; display:none; position:absolute; inset:0; z-index: 5;" loading="lazy" allowfullscreen src=""></iframe>
                    
                    <div class="preview-img-bg" id="previewBg"></div>
                    <div class="preview-placeholder" id="previewIcon">&#127758;</div>
                </div>
                <!-- ============================ -->

                <div class="preview-body">
                    <div class="preview-name" id="previewName">Trip name...</div>
                    <div class="preview-dest" id="previewDest">Select a destination</div>
                    <div class="preview-rows">
                        <div class="preview-row"><span class="lbl">Start Date</span><span class="val" id="previewStart">-</span></div>
                        <div class="preview-row"><span class="lbl">End Date</span><span class="val" id="previewEnd">-</span></div>
                        <div class="preview-row"><span class="lbl">Duration</span><span class="val" id="previewDays">-</span></div>
                        <div class="preview-row"><span class="lbl">Budget</span><span class="val teal" id="previewBudget">RM 0</span></div>
                    </div>
                </div>
            </div>
            <div class="tips-card">
                <div class="tips-title">Planning Tips</div>
                <div class="tip"><div class="tip-dot"></div><span>Book accommodation early especially during school holidays.</span></div>
                <div class="tip"><div class="tip-dot"></div><span>Set aside 10–15% of your budget for unexpected expenses.</span></div>
                <div class="tip"><div class="tip-dot"></div><span>Add activities day by day after creating your trip.</span></div>
            </div>
        </div>
    </div>
</div>

<script>
// Logic asal kau
const imgs = {'Johor':'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','Kedah':'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=600&q=80','Kelantan':'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=600&q=80','Melaka':'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&q=80','Pahang':'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=600&q=80','Perak':'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=600&q=80','Pulau Pinang':'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=600&q=80','Sabah':'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=600&q=80','Sarawak':'https://images.unsplash.com/photo-1448375240586-882707db888b?w=600&q=80','Terengganu':'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80','Kuala Lumpur':'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','default':'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80'};
function fmt(d){if(!d)return'-';const dt=new Date(d);return dt.toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});}
function days(s,e){if(!s||!e)return'-';const d=(new Date(e)-new Date(s))/86400000;return d<0?'-':(d+1)+' day'+(d>0?'s':'');}

function update(){
    const n=document.getElementById('tripName').value;
    const de=document.getElementById('tripDest').value;
    const s=document.getElementById('startDate').value;
    const e=document.getElementById('endDate').value;
    const b=document.getElementById('tripBudget').value;
    
    document.getElementById('previewName').textContent=n||'Trip name...';
    document.getElementById('previewDest').textContent=de||'Select a destination';
    document.getElementById('previewStart').textContent=fmt(s);
    document.getElementById('previewEnd').textContent=fmt(e);
    document.getElementById('previewDays').textContent=days(s,e);
    document.getElementById('previewBudget').textContent=b?'RM '+parseFloat(b).toLocaleString():'RM 0';
    
    // JS BARU: Ini yang update map
    if(de) {
        // Embed Google Maps Link dinamik
        const mapUrl = `https://maps.google.com/maps?q=${encodeURIComponent(de)}&t=&z=10&ie=UTF8&iwloc=&output=embed`;
        document.getElementById('mapPreview').src = mapUrl;
        
        // Tunjuk map, sorok gambar/ikon
        document.getElementById('mapPreview').style.display = 'block';
        document.getElementById('previewBg').style.display = 'none';
        document.getElementById('previewIcon').style.display = 'none';
    } else {
        // Hilangkan map & tunjuk ikon default kalau belum pilih
        document.getElementById('mapPreview').style.display = 'none';
        document.getElementById('mapPreview').src = '';
        document.getElementById('previewBg').style.display = 'none';
        document.getElementById('previewIcon').style.display = 'block';
    }
}
['tripName','tripDest','startDate','endDate','tripBudget'].forEach(id=>document.getElementById(id).addEventListener('input',update)||document.getElementById(id).addEventListener('change',update));
</script>
</body>
</html>

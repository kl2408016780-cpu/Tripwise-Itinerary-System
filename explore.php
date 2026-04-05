<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));

// HANDLE SAVE/UNSAVE via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_save'])) {
    $dest_name = $_POST['dest_name'];
    $state = $_POST['state'];
    $check = $pdo->prepare("SELECT id FROM saved_destinations WHERE user_id=? AND destination_name=?");
    $check->execute([$user_id, $dest_name]);
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM saved_destinations WHERE user_id=? AND destination_name=?")->execute([$user_id, $dest_name]);
        echo json_encode(['saved' => false]);
    } else {
        $pdo->prepare("INSERT INTO saved_destinations (user_id, destination_name, state) VALUES (?,?,?)")->execute([$user_id, $dest_name, $state]);
        echo json_encode(['saved' => true]);
    }
    exit;
}

// Get all saved by this user
$saved_stmt = $pdo->prepare("SELECT destination_name FROM saved_destinations WHERE user_id=?");
$saved_stmt->execute([$user_id]);
$saved_list = array_column($saved_stmt->fetchAll(), 'destination_name');

$destinations = [
    ['name'=>'Langkawi','state'=>'Kedah','img'=>'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=600&q=80','budget'=>'RM 800 – 1,500','best'=>'Nov – Apr','tags'=>['Beach','Island','Nature'],'desc'=>'Crystal clear waters, duty-free shopping and stunning cable car rides above the rainforest.'],
    ['name'=>'George Town','state'=>'Pulau Pinang','img'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=600&q=80','budget'=>'RM 500 – 1,200','best'=>'Dec – Feb','tags'=>['Cultural','Food','City'],'desc'=>'UNESCO heritage city famous for street art, hawker food and colonial architecture.'],
    ['name'=>'Kuala Lumpur','state'=>'Kuala Lumpur','img'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=600&q=80','budget'=>'RM 600 – 1,500','best'=>'Year round','tags'=>['City','Shopping','Food'],'desc'=>'The vibrant capital with iconic twin towers, world-class malls and diverse street food.'],
    ['name'=>'Mount Kinabalu','state'=>'Sabah','img'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=600&q=80','budget'=>'RM 1,000 – 2,500','best'=>'Mar – Apr','tags'=>['Adventure','Nature','Hiking'],'desc'=>'Southeast Asia\'s highest peak offering breathtaking summit views and rich biodiversity.'],
    ['name'=>'Cameron Highlands','state'=>'Pahang','img'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=600&q=80','budget'=>'RM 400 – 900','best'=>'Year round','tags'=>['Nature','Food','Cool Weather'],'desc'=>'Rolling tea plantations, strawberry farms and cool mountain air just 3 hours from KL.'],
    ['name'=>'Malacca City','state'=>'Melaka','img'=>'https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=600&q=80','budget'=>'RM 400 – 900','best'=>'Jul – Aug','tags'=>['Cultural','History','Food'],'desc'=>'500-year-old UNESCO port city with Portuguese, Dutch and British colonial heritage.'],
    ['name'=>'Perhentian Islands','state'=>'Terengganu','img'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80','budget'=>'RM 600 – 1,300','best'=>'Apr – Oct','tags'=>['Beach','Diving','Island'],'desc'=>'Pristine coral reefs, turquoise waters and some of Malaysia\'s best snorkelling spots.'],
    ['name'=>'Kuching','state'=>'Sarawak','img'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=600&q=80','budget'=>'RM 700 – 1,500','best'=>'May – Sep','tags'=>['Nature','Culture','Wildlife'],'desc'=>'Gateway to Borneo rainforests, orangutan sanctuaries and the iconic waterfront.'],
    ['name'=>'Ipoh','state'=>'Perak','img'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=600&q=80','budget'=>'RM 300 – 700','best'=>'Year round','tags'=>['Food','Heritage','Relaxed'],'desc'=>'Old town charm, limestone caves, colonial architecture and legendary white coffee.'],
];
$tag_colors = ['Beach'=>'#0ea5e9','Island'=>'#06b6d4','Nature'=>'#22c55e','Cultural'=>'#f59e0b','Food'=>'#ef4444','City'=>'#8b5cf6','Adventure'=>'#f97316','Shopping'=>'#ec4899','History'=>'#84cc16','Diving'=>'#14b8a6','Wildlife'=>'#a78bfa','Heritage'=>'#f59e0b','Hiking'=>'#22c55e','Cool Weather'=>'#38bdf8','Relaxed'=>'#94a3b8','Culture'=>'#f59e0b'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise | Explore</title>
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
        .btn-create { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; background: #40E0D0; color: white; border-radius: 12px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.2s; box-shadow: 0 4px 14px rgba(64,224,208,0.3); }
        .btn-create:hover { background: #2bcfc0; transform: translateY(-1px); }
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 360px; transition: all 0.2s; }
        .search-wrap:focus-within { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .search-wrap svg { width: 16px; height: 16px; flex-shrink: 0; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .uplan { font-size: 11px; color: #94a3b8; }
        .content { padding: 32px 36px; flex: 1; overflow-y: auto; height: 0; }

        .explore-hero { background: linear-gradient(135deg, #0f766e 0%, #40E0D0 100%); border-radius: 20px; padding: 40px 48px; margin-bottom: 28px; position: relative; overflow: hidden; }
        .explore-hero::before { content: ''; position: absolute; top: -40px; right: -40px; width: 200px; height: 200px; background: rgba(255,255,255,0.08); border-radius: 50%; }
        .explore-hero h1 { font-size: 28px; font-weight: 700; color: white; margin-bottom: 8px; letter-spacing: -0.3px; }
        .explore-hero p { font-size: 14px; color: rgba(255,255,255,0.75); margin-bottom: 20px; }
        .hero-search { display: flex; gap: 10px; max-width: 460px; }
        .hero-search input { flex: 1; padding: 12px 16px; border: none; border-radius: 12px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; outline: none; background: rgba(255,255,255,0.95); color: #1e293b; }
        .hero-search input::placeholder { color: #94a3b8; }
        .hero-search button { padding: 12px 20px; background: #1e293b; border: none; border-radius: 12px; color: white; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; cursor: pointer; }

        .filter-row { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
        .filter-tag { padding: 7px 14px; border-radius: 100px; font-size: 12px; font-weight: 500; border: 1.5px solid #e2e8f0; background: white; color: #64748b; cursor: pointer; transition: all 0.18s; }
        .filter-tag:hover, .filter-tag.active { background: #40E0D0; border-color: #40E0D0; color: white; }

        .section-title { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 16px; }
        .dest-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }

        .dest-card { background: white; border-radius: 18px; overflow: hidden; border: 1px solid #f0f0f0; transition: all 0.22s; }
        .dest-card:hover { transform: translateY(-5px); box-shadow: 0 14px 30px rgba(0,0,0,0.08); }
        .dest-img { height: 180px; background-size: cover; background-position: center; position: relative; }
        .dest-img-overlay { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.5)); }
        .dest-state { position: absolute; top: 12px; left: 12px; background: rgba(255,255,255,0.9); backdrop-filter: blur(4px); padding: 4px 10px; border-radius: 100px; font-size: 10px; font-weight: 600; color: #475569; }
        .dest-budget-badge { position: absolute; bottom: 12px; right: 12px; background: rgba(0,0,0,0.5); backdrop-filter: blur(8px); color: white; padding: 4px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }

        /* HEART BUTTON */
        .heart-btn { position: absolute; top: 12px; right: 12px; width: 34px; height: 34px; border-radius: 50%; border: none; background: rgba(255,255,255,0.9); backdrop-filter: blur(4px); cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
        .heart-btn:hover { transform: scale(1.15); }
        .heart-btn.saved { background: #fee2e2; }

        .dest-body { padding: 16px 18px; }
        .dest-name { font-size: 17px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        .dest-desc { font-size: 12px; color: #64748b; line-height: 1.6; margin-bottom: 12px; }
        .dest-tags { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 14px; }
        .dest-tag { padding: 3px 8px; border-radius: 100px; font-size: 10px; font-weight: 600; color: white; }
        .dest-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 12px; border-top: 1px solid #f8fafc; }
        .dest-best { font-size: 11px; color: #94a3b8; }
        .dest-best strong { color: #475569; font-weight: 600; }
        .btn-plan { padding: 8px 16px; background: #40E0D0; border: none; border-radius: 9px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; font-weight: 600; color: white; cursor: pointer; text-decoration: none; transition: all 0.18s; }
        .btn-plan:hover { background: #2bcfc0; }

        /* TOAST */
        .toast { position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(80px); background: #1e293b; color: white; padding: 12px 22px; border-radius: 100px; font-size: 13px; font-weight: 500; opacity: 0; transition: all 0.3s; z-index: 999; white-space: nowrap; }
        .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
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
        <a href="explore.php" class="nav-item active"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>Explore</a>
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
            <input type="text" id="topSearch" placeholder="Search destinations..." oninput="filterDest()">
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
        <div class="explore-hero">
            <h1>Discover Malaysia &#127474;&#127486;</h1>
            <p>Find your next adventure — tap the heart to save destinations you love!</p>
            <div class="hero-search">
                <input type="text" id="heroSearch" placeholder="Search destinations, states..." oninput="filterDest()">
                <button onclick="filterDest()">Search</button>
            </div>
        </div>

        <div class="filter-row">
            <span class="filter-tag active" onclick="filterByTag(this,'all')">All</span>
            <span class="filter-tag" onclick="filterByTag(this,'Beach')">Beach</span>
            <span class="filter-tag" onclick="filterByTag(this,'Nature')"> Nature</span>
            <span class="filter-tag" onclick="filterByTag(this,'City')">City</span>
            <span class="filter-tag" onclick="filterByTag(this,'Cultural')"> Cultural</span>
            <span class="filter-tag" onclick="filterByTag(this,'Food')">Food</span>
            <span class="filter-tag" onclick="filterByTag(this,'Adventure')">Adventure</span>
        </div>

        <div class="section-title">Popular Destinations</div>
        <div class="dest-grid" id="destGrid">
            <?php foreach ($destinations as $d):
                $isSaved = in_array($d['name'], $saved_list);
            ?>
            <div class="dest-card" data-tags="<?= implode(',', $d['tags']) ?>" data-name="<?= strtolower($d['name'].' '.$d['state']) ?>">
                <a href="destination_detail.php?dest=<?= urlencode($d['name']) ?>&state=<?= urlencode($d['state']) ?>" style="text-decoration:none;color:inherit;display:block">
                <div class="dest-img" style="background-image:url('<?= $d['img'] ?>')">
                    <div class="dest-img-overlay"></div>
                    <span class="dest-state"><?= $d['state'] ?></span>
                    <button class="heart-btn <?= $isSaved?'saved':'' ?>"
                        onclick="event.preventDefault();event.stopPropagation();toggleSave(this, '<?= addslashes($d['name']) ?>', '<?= addslashes($d['state']) ?>')"
                        title="<?= $isSaved?'Remove from saved':'Save destination' ?>">
                        <?= $isSaved ? '❤️' : '🤍' ?>
                    </button>
                    <span class="dest-budget-badge"><?= $d['budget'] ?></span>
                </div>
                <div class="dest-body">
                    <div class="dest-name"><?= $d['name'] ?></div>
                    <div class="dest-desc"><?= $d['desc'] ?></div>
                    <div class="dest-tags">
                        <?php foreach ($d['tags'] as $tag): $c = $tag_colors[$tag] ?? '#64748b'; ?>
                        <span class="dest-tag" style="background:<?= $c ?>"><?= $tag ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="dest-footer">
                        <div class="dest-best">Best time: <strong><?= $d['best'] ?></strong></div>
                        <span class="btn-plan">Explore</span>
                    </div>
                </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}

function toggleSave(btn, name, state) {
    fetch('explore.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'toggle_save=1&dest_name=' + encodeURIComponent(name) + '&state=' + encodeURIComponent(state)
    })
    .then(r => r.json())
    .then(data => {
        if (data.saved) {
            btn.textContent = '❤️';
            btn.classList.add('saved');
            showToast('❤️ ' + name + ' saved to wishlist!');
        } else {
            btn.textContent = '🤍';
            btn.classList.remove('saved');
            showToast('Removed ' + name + ' from saved.');
        }
    });
}

function filterDest() {
    const q = (document.getElementById('heroSearch').value || document.getElementById('topSearch').value).toLowerCase();
    document.querySelectorAll('.dest-card').forEach(c => {
        c.style.display = c.dataset.name.includes(q) ? '' : 'none';
    });
}

function filterByTag(el, tag) {
    document.querySelectorAll('.filter-tag').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    document.querySelectorAll('.dest-card').forEach(c => {
        c.style.display = (tag === 'all' || c.dataset.tags.includes(tag)) ? '' : 'none';
    });
}
</script>
</body>
</html>
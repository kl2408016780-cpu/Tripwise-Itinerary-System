<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$first_name = explode(' ', $user_name)[0];
$avatar = strtoupper(substr($user_name, 0, 1));
$trip_id = $_GET['id'] ?? null;
if (!$trip_id) { header("Location: dashboard.php"); exit; }

// Allow owner OR accepted member to view
$stmt = $pdo->prepare("SELECT * FROM trips WHERE id = ? AND (user_id = ? OR id IN (SELECT trip_id FROM trip_members WHERE user_id=?))");
$stmt->execute([$trip_id, $user_id, $user_id]);
$trip = $stmt->fetch();
if (!$trip) { header("Location: dashboard.php"); exit; }
$is_owner = ($trip['user_id'] == $user_id);

$start = new DateTime($trip['start_date']);
$end   = new DateTime($trip['end_date']);
$days  = $start->diff($end)->days + 1;
$day_list = [];
for ($i = 0; $i < $days; $i++) {
    $d = clone $start; $d->modify("+$i days");
    $day_list[] = $d;
}

$active_tab = $_GET['tab'] ?? 'schedule';
$active_day = $_GET['day'] ?? $trip['start_date'];
$invite_success = '';
$invite_error = '';

// HANDLE INVITE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_invite']) && $is_owner) {
    $inv_email = trim(strtolower($_POST['invite_email']));
    if (empty($inv_email) || !filter_var($inv_email, FILTER_VALIDATE_EMAIL)) {
        $invite_error = "Please enter a valid email address.";
    } else {
        $ue = $pdo->prepare("SELECT id FROM users WHERE email=?"); $ue->execute([$inv_email]);
        $inv_user = $ue->fetch();
        if ($inv_user && $inv_user['id'] == $user_id) {
            $invite_error = "You cannot invite yourself.";
        } else {
            $chk = $pdo->prepare("SELECT id FROM trip_invites WHERE trip_id=? AND invited_email=? AND status='pending'");
            $chk->execute([$trip_id, $inv_email]);
            if ($chk->fetch()) {
                $invite_error = "An invitation has already been sent to this email.";
            } else {
                $pdo->prepare("INSERT INTO trip_invites (trip_id, invited_email, invited_by) VALUES (?,?,?)")->execute([$trip_id, $inv_email, $user_id]);
                $invite_success = "Invitation sent to $inv_email! They'll see it in their Notifications.";
            }
        }
    }
}

// HANDLE EDIT SCHEDULE
if (isset($_POST['edit_schedule'])) {
    $stmt = $pdo->prepare("UPDATE itinerary_items SET time_slot=?, activity=?, location=?, notes=? WHERE id=? AND trip_id=?");
    $stmt->execute([
        $_POST['edit_time_slot'],
        $_POST['edit_activity'],
        $_POST['edit_location'],
        $_POST['edit_notes'],
        $_POST['edit_id'],
        $trip_id
    ]);
    header("Location: trip_detail.php?id=$trip_id&tab=schedule&day=$active_day");
    exit;
}

// HANDLE ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        $s = $pdo->prepare("INSERT INTO itinerary_items (trip_id, activity_date, time_slot, activity, location, notes) VALUES (?,?,?,?,?,?)");
        $s->execute([$trip_id, $_POST['activity_date'], $_POST['time_slot'], $_POST['activity'], $_POST['location'], $_POST['notes']]);
        header("Location: trip_detail.php?id=$trip_id&tab=schedule&day={$_POST['activity_date']}"); exit;
    }
    if (isset($_POST['add_expense'])) {
        $s = $pdo->prepare("INSERT INTO expenses (trip_id, category, description, amount, expense_date) VALUES (?,?,?,?,?)");
        $s->execute([$trip_id, $_POST['category'], $_POST['description'], $_POST['amount'], $_POST['expense_date']]);
        header("Location: trip_detail.php?id=$trip_id&tab=expenses"); exit;
    }
    if (isset($_POST['add_packing'])) {
        $s = $pdo->prepare("INSERT INTO packing_items (trip_id, item_name, category) VALUES (?,?,?)");
        $s->execute([$trip_id, $_POST['item_name'], $_POST['category']]);
        header("Location: trip_detail.php?id=$trip_id&tab=packing"); exit;
    }
}
if (isset($_GET['del_schedule'])) {
    $pdo->prepare("DELETE FROM itinerary_items WHERE id=? AND trip_id=?")->execute([$_GET['del_schedule'],$trip_id]);
    header("Location: trip_detail.php?id=$trip_id&tab=schedule&day=$active_day"); exit;
}
if (isset($_GET['del_expense'])) {
    $pdo->prepare("DELETE FROM expenses WHERE id=? AND trip_id=?")->execute([$_GET['del_expense'],$trip_id]);
    header("Location: trip_detail.php?id=$trip_id&tab=expenses"); exit;
}
if (isset($_GET['toggle_pack'])) {
    $cur = $pdo->prepare("SELECT is_packed FROM packing_items WHERE id=? AND trip_id=?");
    $cur->execute([$_GET['toggle_pack'],$trip_id]);
    $item = $cur->fetch();
    if ($item) { $pdo->prepare("UPDATE packing_items SET is_packed=? WHERE id=?")->execute([$item['is_packed']?0:1,$_GET['toggle_pack']]); }
    header("Location: trip_detail.php?id=$trip_id&tab=packing"); exit;
}
if (isset($_GET['del_pack'])) {
    $pdo->prepare("DELETE FROM packing_items WHERE id=? AND trip_id=?")->execute([$_GET['del_pack'],$trip_id]);
    header("Location: trip_detail.php?id=$trip_id&tab=packing"); exit;
}
if (isset($_GET['delete_trip'])) {
    $pdo->prepare("DELETE FROM trips WHERE id=? AND user_id=?")->execute([$trip_id,$user_id]);
    header("Location: dashboard.php"); exit;
}

// FETCH DATA
$sch_stmt = $pdo->prepare("SELECT * FROM itinerary_items WHERE trip_id=? AND activity_date=? ORDER BY time_slot");
$sch_stmt->execute([$trip_id, $active_day]);
$schedules = $sch_stmt->fetchAll();

$exp_stmt = $pdo->prepare("SELECT * FROM expenses WHERE trip_id=? ORDER BY expense_date DESC");
$exp_stmt->execute([$trip_id]);
$expenses = $exp_stmt->fetchAll();
$total_spent = array_sum(array_column($expenses,'amount'));
$budget = floatval($trip['total_budget']);
$budget_pct = $budget > 0 ? min(100, round(($total_spent/$budget)*100)) : 0;
$by_cat = [];
foreach ($expenses as $e) $by_cat[$e['category']] = ($by_cat[$e['category']] ?? 0) + $e['amount'];

$pack_stmt = $pdo->prepare("SELECT * FROM packing_items WHERE trip_id=? ORDER BY category, item_name");
$pack_stmt->execute([$trip_id]);
$packing = $pack_stmt->fetchAll();
$total_pack = count($packing);
$packed = count(array_filter($packing, fn($p) => $p['is_packed']));
$pack_pct = $total_pack > 0 ? round(($packed/$total_pack)*100) : 0;

// FETCH MEMBERS & INVITES
$mem_stmt = $pdo->prepare("SELECT u.id, u.name, u.email, tm.role FROM trip_members tm JOIN users u ON tm.user_id=u.id WHERE tm.trip_id=?");
$mem_stmt->execute([$trip_id]);
$members = $mem_stmt->fetchAll();

$pinv_stmt = $pdo->prepare("SELECT * FROM trip_invites WHERE trip_id=? AND status='pending'");
$pinv_stmt->execute([$trip_id]);
$pending_invites = $pinv_stmt->fetchAll();

// Owner info
$owner_stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id=?");
$owner_stmt->execute([$trip['user_id']]);
$owner = $owner_stmt->fetch();

// Bell badge count
$bell_stmt = $pdo->prepare("SELECT COUNT(*) FROM trip_invites ti JOIN users u ON u.id=? WHERE ti.invited_email=u.email AND ti.status='pending'");
$bell_stmt->execute([$user_id]);
$bell_count = $bell_stmt->fetchColumn();

// Fetch edit item
$edit_item = null;
if (isset($_GET['edit_schedule'])) {
    $stmt = $pdo->prepare("SELECT * FROM itinerary_items WHERE id=? AND trip_id=?");
    $stmt->execute([$_GET['edit_schedule'], $trip_id]);
    $edit_item = $stmt->fetch();
}

$dest_images = ['Johor'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=800&q=80','Kedah'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&q=80','Kelantan'=>'https://images.unsplash.com/photo-1555400038-63f5ba517a47?w=800&q=80','Melaka'=>'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&q=80','Pahang'=>'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800&q=80','Perak'=>'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?w=800&q=80','Pulau Pinang'=>'https://images.unsplash.com/photo-1596895111956-bf1cf0599ce5?w=800&q=80','Sabah'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&q=80','Sarawak'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=800&q=80','Terengganu'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80','Kuala Lumpur'=>'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?w=800&q=80','default'=>'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80'];
function getImg($dest,$imgs){foreach($imgs as $k=>$u){if($k!=='default'&&stripos($dest,$k)!==false)return $u;}return $imgs['default'];}

$exp_cats  = ['Food','Transport','Accommodation','Entertainment','Shopping','Others'];
$pack_cats = ['Clothing','Toiletries','Documents','Electronics','Medicine','Snacks','Others'];
$act_cats  = ['Food','Sightseeing','Transport','Shopping','Activity','Others'];
$cat_icons = ['Food'=>'🍽','Sightseeing'=>'🏛','Transport'=>'🚌','Shopping'=>'🛍','Activity'=>'⚡','Others'=>'📌'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TripWise — <?= htmlspecialchars($trip['trip_name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafa; display: flex; height: 100vh; overflow: hidden; color: #1e293b; }

        /* SIDEBAR */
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

        /* MAIN */
        .main { flex: 1; display: flex; flex-direction: column; min-width: 0; min-height: 0; overflow: hidden; }

        /* TOPBAR */
        .topbar { background: white; border-bottom: 1px solid #f0f0f0; padding: 0 32px; height: 60px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; z-index: 50; }
        .search-wrap { display: flex; align-items: center; gap: 10px; background: #f8fafc; border: 1.5px solid #f0f0f0; border-radius: 12px; padding: 9px 16px; width: 320px; }
        .search-wrap svg { width: 16px; height: 16px; flex-shrink: 0; fill: none; stroke: #94a3b8; stroke-width: 2; }
        .search-wrap input { border: none; background: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; width: 100%; }
        .search-wrap input::placeholder { color: #b0bac6; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-icon-btn { width: 36px; height: 36px; background: #f8fafc; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #f0f0f0; color: #94a3b8; text-decoration: none; transition: all 0.18s; position: relative; }
        .topbar-icon-btn svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .topbar-icon-btn:hover { background: #f0fffe; color: #40E0D0; border-color: #c8f5f2; }
        .notif-badge { position: absolute; top: -4px; right: -4px; width: 16px; height: 16px; background: #ef4444; border-radius: 50%; font-size: 9px; font-weight: 700; color: white; display: flex; align-items: center; justify-content: center; border: 2px solid white; }
        .user-pill { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f8fafc; border: 1px solid #f0f0f0; border-radius: 100px; }
        .user-avatar { width: 28px; height: 28px; background: #40E0D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .uname { font-size: 13px; font-weight: 600; color: #1e293b; }
        .uplan { font-size: 11px; color: #94a3b8; }

        /* PAGE */
        .page-wrap { display: flex; flex: 1; min-height: 0; overflow: hidden; }
        .content { flex: 1; padding: 28px 32px; overflow-y: auto; min-width: 0; min-height: 0; }
        .right-panel { width: 280px; min-width: 280px; border-left: 1px solid #f0f0f0; background: white; padding: 24px 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 16px; min-height: 0; flex-shrink: 0; }

        /* TRIP HERO HEADER */
        .trip-hero { border-radius: 20px; overflow: hidden; margin-bottom: 24px; position: relative; height: 180px; background-size: cover; background-position: center; }
        .trip-hero-overlay { position: absolute; inset: 0; background: linear-gradient(to right, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.1) 100%); }
        .trip-hero-content { position: absolute; inset: 0; padding: 24px 28px; display: flex; flex-direction: column; justify-content: space-between; }
        .trip-hero-top { display: flex; justify-content: space-between; align-items: flex-start; }
        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 12px; color: rgba(255,255,255,0.7); }
        .breadcrumb a { color: rgba(255,255,255,0.7); text-decoration: none; }
        .breadcrumb a:hover { color: white; }
        .trip-hero-btns { display: flex; gap: 8px; }
        .btn-hero { padding: 7px 14px; border-radius: 10px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; text-decoration: none; display: flex; align-items: center; gap: 5px; }
        .btn-hero-teal { background: #40E0D0; border: none; color: white; }
        .btn-hero-teal:hover { background: #2bcfc0; }
        .btn-hero-ghost { background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); color: white; backdrop-filter: blur(4px); }
        .btn-hero-ghost:hover { background: rgba(255,255,255,0.25); }
        .btn-hero-red { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.4); color: #fca5a5; backdrop-filter: blur(4px); }
        .trip-hero-bottom h1 { font-size: 24px; font-weight: 700; color: white; letter-spacing: -0.3px; margin-bottom: 6px; }
        .trip-hero-meta { display: flex; gap: 16px; }
        .trip-hero-meta span { font-size: 12px; color: rgba(255,255,255,0.75); display: flex; align-items: center; gap: 4px; }

        /* SECTION TABS */
        .section-tabs { display: flex; gap: 0; border-bottom: 2px solid #f0f0f0; margin-bottom: 20px; }
        .section-tab { padding: 9px 18px; font-size: 13px; font-weight: 500; color: #94a3b8; text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; }
        .section-tab:hover { color: #475569; }
        .section-tab.active { color: #40E0D0; border-bottom-color: #40E0D0; font-weight: 600; }

        /* DAY TABS */
        .day-tabs { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 20px; scrollbar-width: none; }
        .day-tabs::-webkit-scrollbar { display: none; }
        .day-tab { flex-shrink: 0; padding: 8px 14px; border-radius: 10px; text-decoration: none; text-align: center; transition: all 0.18s; border: 1.5px solid #e2e8f0; background: white; min-width: 66px; }
        .day-tab .dn { font-size: 9px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; margin-bottom: 2px; }
        .day-tab .dd { font-size: 13px; font-weight: 600; color: #475569; }
        .day-tab:hover { border-color: #40E0D0; }
        .day-tab.active { background: #40E0D0; border-color: #40E0D0; }
        .day-tab.active .dn { color: rgba(255,255,255,0.75); }
        .day-tab.active .dd { color: white; }

        /* ADD FORM */
        .add-card { background: white; border-radius: 14px; border: 2px dashed #e2e8f0; padding: 18px 20px; margin-bottom: 16px; }
        .add-card-title { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 14px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
        .field-sm { display: flex; flex-direction: column; gap: 5px; flex: 1; min-width: 100px; }
        .field-sm label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; }
        .field-sm input, .field-sm select { padding: 9px 11px; border: 1.5px solid #e2e8f0; border-radius: 9px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: #1e293b; background: #fafafa; outline: none; transition: all 0.2s; appearance: none; }
        .field-sm input:focus, .field-sm select:focus { border-color: #40E0D0; background: white; box-shadow: 0 0 0 3px rgba(64,224,208,0.1); }
        .field-sm input::placeholder { color: #cbd5e1; }
        .field-sm.grow { flex: 2; }
        .btn-add { padding: 9px 18px; background: #40E0D0; border: none; border-radius: 9px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 600; color: white; cursor: pointer; transition: all 0.18s; white-space: nowrap; align-self: flex-end; }
        .btn-add:hover { background: #2bcfc0; }

        /* TIMELINE */
        .timeline-item { display: flex; gap: 12px; margin-bottom: 12px; }
        .tl-icon { width: 34px; height: 34px; border-radius: 10px; background: #f0fffe; border: 1.5px solid #c8f5f2; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0; margin-top: 2px; }
        .activity-card { flex: 1; background: white; border-radius: 14px; padding: 14px 18px; border: 1px solid #f0f0f0; transition: all 0.2s; }
        .activity-card:hover { box-shadow: 0 4px 14px rgba(0,0,0,0.06); }
        .act-top { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .act-cat { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #40E0D0; }
        .act-time { font-size: 11px; color: #94a3b8; font-weight: 500; }
        .act-title { font-size: 14px; font-weight: 600; color: #1e293b; margin-bottom: 4px; }
        .act-notes { font-size: 12px; color: #64748b; line-height: 1.5; margin-bottom: 6px; }
        .act-loc { font-size: 11px; color: #94a3b8; }
        .act-del { background: none; border: none; cursor: pointer; color: #e2e8f0; font-size: 13px; transition: color 0.18s; padding: 2px; text-decoration: none; }
        .act-del:hover { color: #f87171; }

        /* EMPTY */
        .empty-state { text-align: center; padding: 40px 20px; color: #b0bac6; font-size: 13px; }

        /* EXPENSE TABLE */
        .exp-table { width: 100%; border-collapse: collapse; background: white; border-radius: 14px; overflow: hidden; border: 1px solid #f0f0f0; }
        .exp-table th { text-align: left; padding: 10px 14px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; border-bottom: 1px solid #f0f0f0; background: #fafafa; }
        .exp-table td { padding: 12px 14px; border-bottom: 1px solid #f8fafc; font-size: 13px; }
        .exp-table tr:last-child td { border-bottom: none; }
        .exp-table tr:hover td { background: #fafafa; }
        .cat-pill { display: inline-block; padding: 3px 9px; border-radius: 100px; font-size: 10px; font-weight: 600; background: #f0fffe; color: #20B2AA; }

        /* PACKING */
        .pack-section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #94a3b8; margin: 16px 0 8px; }
        .pack-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f8fafc; }
        .pack-item:last-child { border-bottom: none; }
        .pack-check { width: 20px; height: 20px; min-width: 20px; border-radius: 6px; border: 2px solid #c8f5f2; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.18s; color: white; font-size: 11px; }
        .pack-check:hover { border-color: #40E0D0; background: #f0fffe; }
        .pack-check.checked { background: #40E0D0; border-color: #40E0D0; }
        .pack-name { flex: 1; font-size: 13px; color: #1e293b; }
        .pack-item.done .pack-name { text-decoration: line-through; color: #b0bac6; }
        .pack-del { background: none; border: none; cursor: pointer; color: #e2e8f0; font-size: 12px; transition: color 0.18s; }
        .pack-del:hover { color: #f87171; }

        /* RIGHT SIDEBAR CARDS */
        .s-card { background: #f8fafa; border-radius: 14px; padding: 16px 18px; border: 1px solid #f0f0f0; }
        .s-card-title { font-size: 12px; font-weight: 600; color: #1e293b; margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
        .budget-spent { font-size: 20px; font-weight: 700; color: #1e293b; }
        .budget-sub { font-size: 11px; color: #94a3b8; margin-top: 2px; margin-bottom: 10px; }
        .budget-bar { height: 6px; background: #e2e8f0; border-radius: 100px; overflow: hidden; margin-bottom: 6px; }
        .budget-fill { height: 100%; background: #40E0D0; border-radius: 100px; }
        .budget-pct { font-size: 11px; color: #64748b; text-align: right; margin-bottom: 12px; }
        .budget-cat-row { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 6px; }
        .budget-cat-row:last-child { margin-bottom: 0; }
        .budget-cat-row .lbl { color: #94a3b8; }
        .budget-cat-row .val { font-weight: 600; color: #1e293b; }
        .pack-summary { display: flex; align-items: center; gap: 12px; }
        .pack-circle { position: relative; width: 54px; height: 54px; flex-shrink: 0; }
        .pack-circle svg { transform: rotate(-90deg); }
        .pack-circle-pct { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #1e293b; }
        .pack-info h4 { font-size: 13px; font-weight: 600; color: #1e293b; margin-bottom: 2px; }
        .pack-info p { font-size: 11px; color: #94a3b8; margin-bottom: 4px; }
        .pack-info a { font-size: 11px; color: #40E0D0; font-weight: 600; text-decoration: none; }
        .trip-info-row { display: flex; justify-content: space-between; font-size: 12px; padding: 7px 0; border-bottom: 1px solid #f0f0f0; }
        .trip-info-row:last-child { border-bottom: none; }
        .trip-info-row .lbl { color: #94a3b8; }
        .trip-info-row .val { font-weight: 600; color: #1e293b; }
        .trip-info-row .val.teal { color: #40E0D0; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">&#9992;</div>
        <div><div class="logo-text">TripWise</div><div class="logo-sub">Travel Planner</div></div>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard
        </a>
        <a href="my_trips.php" class="nav-item active">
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
        <a href="logout.php" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:10px;background:white;border:1.5px solid #f0f0f0;color:#94a3b8;border-radius:12px;text-decoration:none;font-size:13px;font-weight:500;margin-bottom:8px;transition:all 0.2s" onmouseover="this.style.borderColor='#fecaca';this.style.color='#ef4444'" onmouseout="this.style.borderColor='#f0f0f0';this.style.color='#94a3b8'"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Log Out</a><a href="create_trip.php" class="btn-create">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Create Trip
        </a>
    </div>
</aside>

<div class="main">
    <!-- TOPBAR -->
    <div class="topbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Search...">
        </div>
        <div class="topbar-right">
            <a href="notifications.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg><?php if($bell_count>0):?><span class="notif-badge"><?= $bell_count ?></span><?php endif;?></a>
            <a href="settings.php" class="topbar-icon-btn"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
            <div class="user-pill">
                <div class="user-avatar"><?= $avatar ?></div>
                <div><div class="uname"><?= htmlspecialchars($first_name) ?></div><div class="uplan">Free Plan</div></div>
            </div>
        </div>
    </div>

    <div class="page-wrap">
        <!-- CONTENT -->
        <div class="content">

            <!-- HERO HEADER -->
            <div class="trip-hero" style="background-image:url('<?= getImg($trip['destination'],$dest_images) ?>')">
                <div class="trip-hero-overlay"></div>
                <div class="trip-hero-content">
                    <div class="trip-hero-top">
                        <div class="breadcrumb">
                            <a href="dashboard.php">Dashboard</a> <span style="opacity:0.4">›</span>
                            <span><?= htmlspecialchars($trip['trip_name']) ?></span>
                        </div>
                        <div class="trip-hero-btns">
                            <?php if ($is_owner): ?>
                            <a href="?id=<?= $trip_id ?>&tab=schedule" class="btn-hero btn-hero-teal">+ New Activity</a>
                            <a href="?id=<?= $trip_id ?>&delete_trip=1" class="btn-hero btn-hero-red" onclick="return confirm('Delete this trip?')">Delete</a>
                            <?php else: ?>
                            <span style="background:rgba(255,255,255,0.15);padding:6px 14px;border-radius:9px;font-size:12px;color:rgba(255,255,255,0.85)">👁 Viewing as Member</span>
                            <a href="?id=<?= $trip_id ?>&tab=schedule" class="btn-hero btn-hero-teal">+ New Activity</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="trip-hero-bottom">
                        <h1><?= htmlspecialchars($trip['trip_name']) ?></h1>
                        <div class="trip-hero-meta">
                            <span>&#128197; <?= date('d M Y', strtotime($trip['start_date'])) ?> &ndash; <?= date('d M Y', strtotime($trip['end_date'])) ?></span>
                            <span>&#128205; <?= htmlspecialchars($trip['destination']) ?></span>
                            <span>&#9728; <?= $days ?> days</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION TABS -->
            <div class="section-tabs">
                <a href="?id=<?= $trip_id ?>&tab=schedule&day=<?= $active_day ?>" class="section-tab <?= $active_tab==='schedule'?'active':'' ?>">Itinerary</a>
                <a href="?id=<?= $trip_id ?>&tab=expenses" class="section-tab <?= $active_tab==='expenses'?'active':'' ?>">Expenses</a>
                <a href="?id=<?= $trip_id ?>&tab=packing" class="section-tab <?= $active_tab==='packing'?'active':'' ?>">Packing List</a>
            </div>

            <?php if ($active_tab === 'schedule'): ?>

            <!-- DAY TABS -->
            <div class="day-tabs">
                <?php foreach ($day_list as $i => $d):
                    $ds = $d->format('Y-m-d'); $isAct = $ds === $active_day; ?>
                <a href="?id=<?= $trip_id ?>&tab=schedule&day=<?= $ds ?>" class="day-tab <?= $isAct?'active':'' ?>">
                    <div class="dn">Day <?= $i+1 ?></div>
                    <div class="dd"><?= $d->format('d M') ?></div>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- ADD ACTIVITY -->
            <div class="add-card">
                <div class="add-card-title">+ Add Activity — <?= date('d M Y', strtotime($active_day)) ?></div>
                <form method="POST">
                    <input type="hidden" name="add_schedule" value="1">
                    <input type="hidden" name="activity_date" value="<?= $active_day ?>">
                    <div class="form-row">
                        <div class="field-sm"><label>Time</label><input type="text" name="time_slot" placeholder="e.g. 9:00 AM"></div>
                        <div class="field-sm grow"><label>Activity Name</label><input type="text" name="activity" placeholder="What are you doing?" required></div>
                        <div class="field-sm"><label>Location</label><input type="text" name="location" placeholder="Place name"></div>
                        <div class="field-sm grow"><label>Notes</label><input type="text" name="notes" placeholder="Optional notes"></div>
                        <button type="submit" class="btn-add">Add</button>
                    </div>
                </form>
            </div>

            <!-- SCHEDULE LIST -->
            <?php if (empty($schedules)): ?>
                <div class="empty-state">No activities planned for this day yet.</div>
            <?php else: foreach ($schedules as $s): ?>
            <div class="timeline-item">
                <div class="tl-icon">📌</div>
                <div class="activity-card">
                    <div class="act-top">
                        <span class="act-cat">Activity</span>
                        <div style="display:flex;gap:8px;align-items:center">
                            <span class="act-time"><?= htmlspecialchars($s['time_slot'] ?: '--') ?></span>
                            <a href="?id=<?= $trip_id ?>&tab=schedule&day=<?= $active_day ?>&edit_schedule=<?= $s['id'] ?>" class="act-del" style="font-size:14px;">✏️</a>
                            <a href="?id=<?= $trip_id ?>&tab=schedule&day=<?= $active_day ?>&del_schedule=<?= $s['id'] ?>" class="act-del" onclick="return confirm('Delete this activity?')" style="font-size:14px;">🗑️</a>
                        </div>
                    </div>
                    <div class="act-title"><?= htmlspecialchars($s['activity']) ?></div>
                    <?php if ($s['notes']): ?><div class="act-notes">📝 <?= htmlspecialchars($s['notes']) ?></div><?php endif; ?>
                    <?php if ($s['location']): ?><div class="act-loc">📍 <?= htmlspecialchars($s['location']) ?></div><?php endif; ?>
                </div>
            </div>
            <?php endforeach; endif; ?>

            <!-- EDIT MODAL -->
            <?php if ($edit_item): ?>
            <div id="editModal" style="display:flex;position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center">
                <div style="background:white;border-radius:22px;width:500px;max-width:90vw;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,0.2)">
                    <div style="background:linear-gradient(135deg,#0f766e,#40E0D0);padding:20px 24px;position:relative">
                        <div style="font-size:18px;font-weight:700;color:white;margin-bottom:4px">Edit Activity</div>
                        <div style="font-size:12px;color:rgba(255,255,255,0.8)">Update your travel plans</div>
                        <a href="?id=<?= $trip_id ?>&tab=schedule&day=<?= $active_day ?>" style="position:absolute;top:14px;right:14px;background:rgba(255,255,255,0.15);border:none;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;color:white;font-size:18px;text-decoration:none">×</a>
                    </div>
                    <form method="POST" style="padding:24px">
                        <input type="hidden" name="edit_schedule" value="1">
                        <input type="hidden" name="edit_id" value="<?= $edit_item['id'] ?>">
                        
                        <div style="margin-bottom:16px">
                            <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px">Activity Name *</label>
                            <input type="text" name="edit_activity" value="<?= htmlspecialchars($edit_item['activity']) ?>" required
                                style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:13px">
                        </div>
                        
                        <div style="display:flex;gap:12px;margin-bottom:16px">
                            <div style="flex:1">
                                <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px">Time</label>
                                <input type="text" name="edit_time_slot" value="<?= htmlspecialchars($edit_item['time_slot']) ?>"
                                    style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:13px" placeholder="e.g. 10:00 AM">
                            </div>
                            <div style="flex:1">
                                <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px">Location</label>
                                <input type="text" name="edit_location" value="<?= htmlspecialchars($edit_item['location']) ?>"
                                    style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:13px" placeholder="Where?">
                            </div>
                        </div>
                        
                        <div style="margin-bottom:20px">
                            <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px">Notes (Optional)</label>
                            <textarea name="edit_notes" rows="3" style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-family:inherit;font-size:13px;resize:vertical" placeholder="Any extra details..."><?= htmlspecialchars($edit_item['notes']) ?></textarea>
                        </div>
                        
                        <div style="display:flex;gap:12px;justify-content:flex-end">
                            <a href="?id=<?= $trip_id ?>&tab=schedule&day=<?= $active_day ?>" style="padding:9px 18px;background:#f1f5f9;border-radius:10px;text-decoration:none;font-size:13px;font-weight:500;color:#64748b">Cancel</a>
                            <button type="submit" style="padding:9px 20px;background:#40E0D0;border:none;border-radius:10px;font-family:inherit;font-size:13px;font-weight:600;color:white;cursor:pointer">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <?php elseif ($active_tab === 'expenses'): ?>

            <!-- ADD EXPENSE -->
            <div class="add-card">
                <div class="add-card-title">+ Add Expense</div>
                <form method="POST">
                    <input type="hidden" name="add_expense" value="1">
                    <div class="form-row">
                        <div class="field-sm"><label>Category</label><select name="category"><?php foreach($exp_cats as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
                        <div class="field-sm grow"><label>Description</label><input type="text" name="description" placeholder="What did you spend on?" required></div>
                        <div class="field-sm"><label>Amount (RM)</label><input type="number" name="amount" placeholder="0.00" step="0.01" min="0" required></div>
                        <div class="field-sm"><label>Date</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required></div>
                        <button type="submit" class="btn-add">Add</button>
                    </div>
                </form>
            </div>

            <!-- EXPENSE TABLE -->
            <?php if (empty($expenses)): ?>
                <div class="empty-state">No expenses recorded yet.</div>
            <?php else: ?>
            <table class="exp-table">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($expenses as $e): ?>
                <tr>
                    <td><?= date('d M Y', strtotime($e['expense_date'])) ?></td>
                    <td><span class="cat-pill"><?= htmlspecialchars($e['category']) ?></span></td>
                    <td><?= htmlspecialchars($e['description']) ?></td>
                    <td><strong>RM <?= number_format($e['amount'],2) ?></strong></td>
                    <td><a href="?id=<?= $trip_id ?>&tab=expenses&del_expense=<?= $e['id'] ?>" class="act-del" onclick="return confirm('Delete this expense?')" style="font-size:14px;">🗑️</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr style="background:#f8fafa"><td colspan="3" style="padding:12px 14px;font-weight:600;font-size:13px">Total Spent</td><td style="padding:12px 14px;font-weight:700;color:#40E0D0">RM <?= number_format($total_spent,2) ?></td><td></td></tr></tfoot>
            </table>
            <?php endif; ?>

            <?php elseif ($active_tab === 'packing'): ?>

            <!-- ADD PACKING -->
            <div class="add-card">
                <div class="add-card-title">+ Add Packing Item</div>
                <form method="POST">
                    <input type="hidden" name="add_packing" value="1">
                    <div class="form-row">
                        <div class="field-sm grow"><label>Item Name</label><input type="text" name="item_name" placeholder="e.g. Passport" required></div>
                        <div class="field-sm"><label>Category</label><select name="category"><?php foreach($pack_cats as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
                        <button type="submit" class="btn-add">Add</button>
                    </div>
                </form>
            </div>

            <!-- PACKING LIST -->
            <div style="background:white;border-radius:14px;border:1px solid #f0f0f0;padding:16px 20px;">
                <?php if (empty($packing)): ?>
                    <div class="empty-state" style="padding:24px 0">No items yet. Add your first one!</div>
                <?php else:
                    $grouped = [];
                    foreach ($packing as $p) $grouped[$p['category']][] = $p;
                    foreach ($grouped as $cat => $items): ?>
                    <div class="pack-section-title"><?= $cat ?></div>
                    <?php foreach ($items as $p): ?>
                    <div class="pack-item <?= $p['is_packed']?'done':'' ?>">
                        <a href="?id=<?= $trip_id ?>&tab=packing&toggle_pack=<?= $p['id'] ?>" class="pack-check <?= $p['is_packed']?'checked':'' ?>"><?= $p['is_packed']?'✓':'' ?></a>
                        <span class="pack-name"><?= htmlspecialchars($p['item_name']) ?></span>
                        <a href="?id=<?= $trip_id ?>&tab=packing&del_pack=<?= $p['id'] ?>" class="pack-del" onclick="return confirm('Delete this item?')">🗑️</a>
                    </div>
                    <?php endforeach; endforeach; endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT SIDEBAR -->
        <aside class="right-panel">

            <!-- BUDGET -->
            <div class="s-card">
                <div class="s-card-title">Budget Summary</div>
                <div class="budget-spent">RM <?= number_format($total_spent,2) ?></div>
                <div class="budget-sub">Spent &nbsp;·&nbsp; Total: RM <?= number_format($budget,2) ?></div>
                <div class="budget-bar"><div class="budget-fill" style="width:<?= $budget_pct ?>%"></div></div>
                <div class="budget-pct"><?= 100-$budget_pct ?>% remaining</div>
                <?php foreach ($by_cat as $cat=>$amt): ?>
                <div class="budget-cat-row"><span class="lbl"><?= htmlspecialchars($cat) ?></span><span class="val">RM <?= number_format($amt,2) ?></span></div>
                <?php endforeach; ?>
            </div>

            <!-- PACKING -->
            <div class="s-card">
                <div class="s-card-title">Packing List</div>
                <div class="pack-summary">
                    <div class="pack-circle">
                        <svg width="54" height="54" viewBox="0 0 54 54">
                            <circle cx="27" cy="27" r="22" fill="none" stroke="#e2e8f0" stroke-width="5"/>
                            <circle cx="27" cy="27" r="22" fill="none" stroke="#40E0D0" stroke-width="5"
                                stroke-dasharray="<?= round(2*M_PI*22) ?>"
                                stroke-dashoffset="<?= round(2*M_PI*22*(1-$pack_pct/100)) ?>"
                                stroke-linecap="round"/>
                        </svg>
                        <div class="pack-circle-pct"><?= $pack_pct ?>%</div>
                    </div>
                    <div class="pack-info">
                        <h4>Essentials Ready</h4>
                        <p><?= $packed ?> of <?= $total_pack ?> packed</p>
                        <a href="?id=<?= $trip_id ?>&tab=packing">View Checklist</a>
                    </div>
                </div>
            </div>

            <!-- TRIP INFO -->
            <div class="s-card">
                <div class="s-card-title"> Trip Info</div>
                <div class="trip-info-row"><span class="lbl">Destination</span><span class="val"><?= htmlspecialchars($trip['destination']) ?></span></div>
                <div class="trip-info-row"><span class="lbl">Duration</span><span class="val"><?= $days ?> days</span></div>
                <div class="trip-info-row"><span class="lbl">Start</span><span class="val"><?= date('d M Y', strtotime($trip['start_date'])) ?></span></div>
                <div class="trip-info-row"><span class="lbl">End</span><span class="val"><?= date('d M Y', strtotime($trip['end_date'])) ?></span></div>
                <div class="trip-info-row"><span class="lbl">Budget</span><span class="val teal">RM <?= number_format($budget,0) ?></span></div>
            </div>

            <!-- TRAVELLERS -->
            <div class="s-card">
                <div class="s-card-title" style="display:flex;justify-content:space-between;align-items:center">
                    <span>Travellers</span>
                    <?php if ($is_owner): ?>
                    <button onclick="document.getElementById('inviteModal').style.display='flex'" style="background:#40E0D0;border:none;border-radius:8px;padding:5px 10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:11px;font-weight:600;color:white;cursor:pointer;">+ Invite</button>
                    <?php endif; ?>
                </div>

                <!-- Owner -->
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f8fafc">
                    <div style="width:32px;height:32px;background:#40E0D0;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:13px;flex-shrink:0"><?= strtoupper(substr($owner['name'],0,1)) ?></div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:13px;font-weight:600;color:#1e293b"><?= htmlspecialchars($owner['name']) ?></div>
                        <div style="font-size:11px;color:#94a3b8">Owner</div>
                    </div>
                    <span style="font-size:10px;background:#f0fffe;color:#0f766e;border-radius:100px;padding:3px 8px;font-weight:600">Owner</span>
                </div>

                <!-- Members -->
                <?php foreach ($members as $m): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f8fafc">
                    <div style="width:32px;height:32px;background:#e2e8f0;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#64748b;font-weight:700;font-size:13px;flex-shrink:0"><?= strtoupper(substr($m['name'],0,1)) ?></div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:13px;font-weight:600;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($m['name']) ?></div>
                        <div style="font-size:11px;color:#94a3b8">Member</div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Pending invites -->
                <?php foreach ($pending_invites as $pi): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f8fafc;opacity:0.6">
                    <div style="width:32px;height:32px;background:#f8fafc;border:2px dashed #e2e8f0;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0">✉️</div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:12px;color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($pi['invited_email']) ?></div>
                        <div style="font-size:10px;color:#f59e0b;font-weight:600">Pending invite</div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($members) && empty($pending_invites)): ?>
                <div style="font-size:12px;color:#b0bac6;padding:12px 0;text-align:center">No collaborators yet.<br><?= $is_owner ? 'Click + Invite to add friends!' : '' ?></div>
                <?php endif; ?>
            </div>

        </aside>
    </div>
</div>

<!-- INVITE MODAL -->
<?php if ($is_owner): ?>
<div id="inviteModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center">
    <div style="background:white;border-radius:22px;width:460px;max-width:90vw;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,0.2)">
        <div style="background:linear-gradient(135deg,#0f766e,#40E0D0);padding:24px 28px;position:relative">
            <div style="font-size:20px;font-weight:700;color:white;margin-bottom:4px">Invite Friends</div>
            <div style="font-size:13px;color:rgba(255,255,255,0.75)">Share this trip with your travel buddies!</div>
            <button onclick="document.getElementById('inviteModal').style.display='none'" style="position:absolute;top:14px;right:14px;background:rgba(255,255,255,0.15);border:none;border-radius:50%;width:30px;height:30px;color:white;font-size:18px;cursor:pointer">×</button>
        </div>
        <div style="padding:24px 28px">
            <?php if ($invite_success): ?>
            <div style="background:#f0fffe;border:1px solid #c8f5f2;color:#0f766e;padding:11px 14px;border-radius:11px;font-size:13px;margin-bottom:16px">✓ <?= $invite_success ?></div>
            <?php endif; ?>
            <?php if ($invite_error): ?>
            <div style="background:#fff0f0;border:1px solid #fecaca;color:#dc2626;padding:11px 14px;border-radius:11px;font-size:13px;margin-bottom:16px">⚠ <?= $invite_error ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="send_invite" value="1">
                <label style="font-size:12px;font-weight:500;color:#64748b;display:block;margin-bottom:6px">Friend's Email Address</label>
                <div style="display:flex;gap:10px">
                    <input type="email" name="invite_email" 
                        style="flex:1;padding:11px 14px;border:1.5px solid #e2e8f0;border-radius:11px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;outline:none;transition:all 0.2s"
                        onfocus="this.style.borderColor='#40E0D0';this.style.boxShadow='0 0 0 3px rgba(64,224,208,0.12)'"
                        onblur="this.style.borderColor='#e2e8f0';this.style.boxShadow='none'">
                    <button type="submit" style="padding:11px 20px;background:#40E0D0;border:none;border-radius:11px;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:600;color:white;cursor:pointer;box-shadow:0 4px 12px rgba(64,224,208,0.3)">Send</button>
                </div>
            </form>
            <div style="margin-top:18px;padding-top:16px;border-top:1px solid #f0f0f0">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;margin-bottom:10px">How it works</div>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <div style="display:flex;gap:10px;align-items:flex-start;font-size:12px;color:#64748b">
                        <span style="background:#f0fffe;color:#40E0D0;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:10px;flex-shrink:0;margin-top:1px">1</span>
                        Enter your friend's registered TripWise email
                    </div>
                    <div style="display:flex;gap:10px;align-items:flex-start;font-size:12px;color:#64748b">
                        <span style="background:#f0fffe;color:#40E0D0;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:10px;flex-shrink:0;margin-top:1px">2</span>
                        They'll see a notification 🔔 in their dashboard
                    </div>
                    <div style="display:flex;gap:10px;align-items:flex-start;font-size:12px;color:#64748b">
                        <span style="background:#f0fffe;color:#40E0D0;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:10px;flex-shrink:0;margin-top:1px">3</span>
                        Once accepted, they can view & edit the shared itinerary!
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('inviteModal').addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
<?php if ($invite_success || $invite_error): ?>
document.getElementById('inviteModal').style.display='flex';
<?php endif; ?>
</script>
<?php endif; ?>

</body>
</html>
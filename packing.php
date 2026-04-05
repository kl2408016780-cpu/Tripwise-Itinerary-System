<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$user_id = $_SESSION['user_id'];
$trip_id = $_GET['trip_id'] ?? null;
if (!$trip_id) { header("Location: dashboard.php"); exit; }

$stmt = $pdo->prepare("SELECT * FROM trips WHERE id = ? AND user_id = ?");
$stmt->execute([$trip_id, $user_id]);
$trip = $stmt->fetch();
if (!$trip) { header("Location: dashboard.php"); exit; }

// Add item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $stmt = $pdo->prepare("INSERT INTO packing_items (trip_id, item_name, category) VALUES (?,?,?)");
    $stmt->execute([$trip_id, $_POST['item_name'], $_POST['category']]);
    header("Location: packing.php?trip_id=$trip_id"); exit;
}

// Toggle packed
if (isset($_GET['toggle'])) {
    $curr = $pdo->prepare("SELECT is_packed FROM packing_items WHERE id = ? AND trip_id = ?");
    $curr->execute([$_GET['toggle'], $trip_id]);
    $item = $curr->fetch();
    if ($item) {
        $new = $item['is_packed'] ? 0 : 1;
        $pdo->prepare("UPDATE packing_items SET is_packed = ? WHERE id = ?")->execute([$new, $_GET['toggle']]);
    }
    header("Location: packing.php?trip_id=$trip_id"); exit;
}

// Delete item
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM packing_items WHERE id = ? AND trip_id = ?")->execute([$_GET['delete'], $trip_id]);
    header("Location: packing.php?trip_id=$trip_id"); exit;
}

// Get all items
$items = $pdo->prepare("SELECT * FROM packing_items WHERE trip_id = ? ORDER BY category, item_name");
$items->execute([$trip_id]);
$items = $items->fetchAll();

$total = count($items);
$packed = count(array_filter($items, function($i) { return $i['is_packed']; }));
$pct = $total > 0 ? round(($packed / $total) * 100) : 0;

// Group by category
$grouped = [];
foreach ($items as $item) {
    $grouped[$item['category']][] = $item;
}

$categories = ['Clothing', 'Toiletries', 'Documents', 'Electronics', 'Medicine', 'Snacks', 'Others'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — Packing List</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="app-page">
    <nav class="sidebar">
        <div class="sidebar-brand">✈ TripWise</div>
        <ul class="sidebar-nav">
            <li><a href="dashboard.php">🏠 Dashboard</a></li>
            <li><a href="create_trip.php">➕ New Trip</a></li>
        </ul>
        <div class="sidebar-footer">
            <p>👤 <?= htmlspecialchars($_SESSION['user_name']) ?></p>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>🧳 Packing List</h1>
                <p><?= htmlspecialchars($trip['title']) ?> — <?= htmlspecialchars($trip['destination']) ?></p>
            </div>
            <a href="dashboard.php" class="btn btn-outline">← Back</a>
        </div>

        <!-- Progress -->
        <div class="packing-progress-card">
            <div class="progress-info">
                <span><?= $packed ?> / <?= $total ?> items packed</span>
                <span class="progress-pct"><?= $pct ?>%</span>
            </div>
            <div class="progress-bar big">
                <div class="progress-fill" style="width: <?= $pct ?>%"></div>
            </div>
            <?php if ($pct === 100 && $total > 0): ?>
                <p class="ready-msg">🎉 All packed! Have a great trip!</p>
            <?php endif; ?>
        </div>

        <!-- Add Item Form -->
        <div class="form-card">
            <h3>+ Add Item</h3>
            <form method="POST">
                <input type="hidden" name="add_item" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label>Item Name</label>
                        <input type="text" name="item_name" placeholder="e.g. Passport" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="category">
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c ?>"><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="align-self:flex-end">
                        <button type="submit" class="btn btn-primary">Add</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Packing List -->
        <?php if (empty($grouped)): ?>
            <div class="form-card"><div class="empty-state-sm">No items yet. Add one now!</div></div>
        <?php else: ?>
            <?php foreach ($grouped as $cat => $cat_items): ?>
            <div class="packing-group">
                <h3 class="packing-cat-title"><?= $cat ?></h3>
                <?php foreach ($cat_items as $item): ?>
                <div class="packing-item <?= $item['is_packed'] ? 'packed' : '' ?>">
                    <a href="?trip_id=<?= $trip_id ?>&toggle=<?= $item['id'] ?>" class="pack-check">
                        <?= $item['is_packed'] ? '✅' : '⬜' ?>
                    </a>
                    <span class="item-name"><?= htmlspecialchars($item['item_name']) ?></span>
                    <a href="?trip_id=<?= $trip_id ?>&delete=<?= $item['id'] ?>" onclick="return confirm('Delete this item?')" class="btn-delete">🗑️</a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
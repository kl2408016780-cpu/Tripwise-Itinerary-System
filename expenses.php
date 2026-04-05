<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$user_id = $_SESSION['user_id'];
$trip_id = $_GET['trip_id'] ?? null;

if (!$trip_id) { header("Location: dashboard.php"); exit; }

// Verify trip belongs to user
$stmt = $pdo->prepare("SELECT * FROM trips WHERE id = ? AND user_id = ?");
$stmt->execute([$trip_id, $user_id]);
$trip = $stmt->fetch();
if (!$trip) { header("Location: dashboard.php"); exit; }

// Add expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_expense'])) {
    $stmt = $pdo->prepare("INSERT INTO expenses (trip_id, category, description, amount, expense_date) VALUES (?,?,?,?,?)");
    $stmt->execute([$trip_id, $_POST['category'], $_POST['description'], $_POST['amount'], $_POST['expense_date']]);
    header("Location: expense.php?trip_id=$trip_id");
    exit;
}

// Delete expense
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM expenses WHERE id = ? AND trip_id = ?")->execute([$_GET['delete'], $trip_id]);
    header("Location: expense.php?trip_id=$trip_id");
    exit;
}

// Get all expenses
$expenses = $pdo->prepare("SELECT * FROM expenses WHERE trip_id = ? ORDER BY expense_date DESC");
$expenses->execute([$trip_id]);
$expenses = $expenses->fetchAll();

$total = array_sum(array_column($expenses, 'amount'));

// Group by category
$by_category = [];
foreach ($expenses as $e) {
    $by_category[$e['category']] = ($by_category[$e['category']] ?? 0) + $e['amount'];
}

$categories = ['Food', 'Transport', 'Accommodation', 'Entertainment', 'Shopping', 'Others'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise — Expenses</title>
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
                <h1>💰 Expense Tracker</h1>
                <p><?= htmlspecialchars($trip['title']) ?> — <?= htmlspecialchars($trip['destination']) ?></p>
            </div>
            <a href="dashboard.php" class="btn btn-outline">← Back</a>
        </div>

        <!-- Summary Cards -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-card-label">Total Spent</div>
                <div class="stat-card-value">RM <?= number_format($total, 2) ?></div>
            </div>
            <?php foreach ($by_category as $cat => $amt): ?>
            <div class="stat-card">
                <div class="stat-card-label"><?= $cat ?></div>
                <div class="stat-card-value">RM <?= number_format($amt, 2) ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Add Expense Form -->
        <div class="form-card">
            <h3>+ Add Expense</h3>
            <form method="POST">
                <input type="hidden" name="add_expense" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c ?>"><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" name="description" placeholder="e.g. Dinner in Tokyo" required>
                    </div>
                    <div class="form-group">
                        <label>Amount (RM)</label>
                        <input type="number" name="amount" step="0.01" min="0" placeholder="0.00" required>
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group" style="align-self:flex-end">
                        <button type="submit" class="btn btn-primary">Add</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Expense List -->
        <div class="table-card">
            <h3>Expense List</h3>
            <?php if (empty($expenses)): ?>
                <div class="empty-state-sm">No expenses yet. Add one now!</div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $e): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($e['expense_date'])) ?></td>
                            <td><span class="cat-badge"><?= htmlspecialchars($e['category']) ?></span></td>
                            <td><?= htmlspecialchars($e['description']) ?></td>
                            <td><strong>RM <?= number_format($e['amount'], 2) ?></strong></td>
                            <td><a href="" onclick="return confirm('Delete this item?')" class="btn-delete">🗑️</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3"><strong>TOTAL</strong></td>
                            <td><strong>RM <?= number_format($total, 2) ?></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
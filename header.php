<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php' && basename($_SERVER['PHP_SELF']) != 'register.php' && basename($_SERVER['PHP_SELF']) != 'index.php') {
    header('Location: login.php');
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TripWise - Travel Itinerary System</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php if (isset($_SESSION['user_id']) && $current_page != 'login.php' && $current_page != 'register.php' && $current_page != 'index.php'): ?>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                Trip<span>Wise</span>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="my-trips.php" class="nav-link <?php echo $current_page == 'my-trips.php' ? 'active' : ''; ?>">
                        <i class="fas fa-suitcase"></i>
                        <span>My Trips</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="itinerary.php" class="nav-link <?php echo $current_page == 'itinerary.php' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar"></i>
                        <span>Itinerary</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="expenses.php" class="nav-link <?php echo $current_page == 'expenses.php' ? 'active' : ''; ?>">
                        <i class="fas fa-wallet"></i>
                        <span>Expenses</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="packing-list.php" class="nav-link <?php echo $current_page == 'packing-list.php' ? 'active' : ''; ?>">
                        <i class="fas fa-box"></i>
                        <span>Packing List</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </aside>

        <main class="main-content">
    <?php endif; ?>
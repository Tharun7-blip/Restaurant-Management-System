<?php
require_once 'db.php';
check_login();

$user = get_logged_user();
$role = $user['role'];

// Fetch metric counts for Dashboard
$total_revenue_today = 0.00;
$orders_today_count = 0;
$active_menu_count = 0;
$staff_count = 0;
$pending_orders_count = 0;
$preparing_orders_count = 0;
$ready_orders_count = 0;
$unpaid_bills_count = 0;
$paid_bills_count = 0;

try {
    // Today's Total Revenue (from paid bills)
    $stmt = $pdo->query("SELECT SUM(grand_total) AS total FROM bills WHERE payment_status = 'Paid' AND DATE(created_at) = CURDATE()");
    $total_revenue_today = $stmt->fetch()['total'] ?? 0.00;

    // Today's Total Orders
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM orders WHERE DATE(created_at) = CURDATE()");
    $orders_today_count = $stmt->fetch()['count'] ?? 0;

    // Active Menu Items
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM menu_items WHERE availability = 1");
    $active_menu_count = $stmt->fetch()['count'] ?? 0;

    // Total Staff
    $stmt = $pdo->query("SELECT COUNT(*) AS count FROM users");
    $staff_count = $stmt->fetch()['count'] ?? 0;

    // Status Counts for Kitchen & POS
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders WHERE status != 'Served' AND status != 'Cancelled' GROUP BY status");
    $status_rows = $stmt->fetchAll();
    foreach ($status_rows as $row) {
        if ($row['status'] === 'Pending') $pending_orders_count = $row['count'];
        if ($row['status'] === 'Preparing') $preparing_orders_count = $row['count'];
        if ($row['status'] === 'Ready') $ready_orders_count = $row['count'];
    }

    // Bills status counts for Attendant
    $stmtBills = $pdo->query("SELECT payment_status, COUNT(*) as count FROM bills GROUP BY payment_status");
    $bill_rows = $stmtBills->fetchAll();
    foreach ($bill_rows as $brow) {
        if ($brow['payment_status'] === 'Unpaid') $unpaid_bills_count = $brow['count'];
        if ($brow['payment_status'] === 'Paid') $paid_bills_count = $brow['count'];
    }

    // Recent Orders
    $stmt = $pdo->query("SELECT o.*, u.name AS order_taker_name FROM orders o JOIN users u ON o.order_taker_id = u.id ORDER BY o.id DESC LIMIT 6");
    $recent_orders = $stmt->fetchAll();

} catch (PDOException $e) {
    $recent_orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Royal Spice Restaurant</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Dynamic Sidebar Navigation Based on User Role -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fa-solid fa-utensils"></i>
                </div>
                <div class="sidebar-title">
                    <h3>Royal Spice</h3>
                    <span>Management</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>

                <?php if ($role === 'Owner'): ?>
                    <a href="menu.php" class="nav-link">
                        <i class="fa-solid fa-book-open"></i>
                        <span>Food Menu</span>
                    </a>
                    <a href="reports.php" class="nav-link">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>Reports & Staff</span>
                    </a>
                <?php elseif ($role === 'Order Taker'): ?>
                    <a href="orders.php" class="nav-link">
                        <i class="fa-solid fa-cart-plus"></i>
                        <span>Order Taking</span>
                    </a>
                    <a href="billing.php" class="nav-link">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                        <span>Billing & Payments</span>
                    </a>
                <?php elseif ($role === 'Cook'): ?>
                    <a href="kitchen.php" class="nav-link">
                        <i class="fa-solid fa-fire-burner"></i>
                        <span>Cooking Status</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-user">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <h5><?= sanitize($user['name']) ?></h5>
                        <span class="user-badge"><?= sanitize($role) ?></span>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout" title="Logout">
                    <i class="fa-solid fa-power-off"></i>
                </a>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <main class="main-wrapper">
            <header class="top-bar">
                <div class="page-title">
                    <h2>Welcome back, <?= sanitize($user['name']) ?>!</h2>
                    <p>Role: <strong><?= sanitize($role) ?></strong> • Access authorized modules below</p>
                </div>
                <div class="top-actions">
                    <div class="live-clock-widget">
                        <i class="fa-regular fa-clock"></i> <span id="liveClock"><?= date('D, M j • g:i A') ?></span>
                    </div>
                    <span class="role-pill role-<?= strtolower(str_replace(' ', '', $role)) ?>">
                        <i class="fa-solid fa-shield-halved"></i> Role: <?= sanitize($role) ?>
                    </span>
                </div>
            </header>

            <div class="content-body">
                <!-- Metrics Bar -->
                <div class="metrics-grid">
                    <?php if ($role === 'Owner'): ?>
                        <div class="metric-card">
                            <div class="metric-icon icon-gold">
                                <i class="fa-solid fa-indian-rupee-sign"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= format_currency($total_revenue_today) ?></h3>
                                <p>Today's Revenue</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-orange">
                                <i class="fa-solid fa-basket-shopping"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $orders_today_count ?></h3>
                                <p>Orders Today</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-blue">
                                <i class="fa-solid fa-utensils"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $active_menu_count ?></h3>
                                <p>Active Dishes</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-green">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $staff_count ?></h3>
                                <p>System Employees</p>
                            </div>
                        </div>

                    <?php elseif ($role === 'Cook'): ?>
                        <div class="metric-card">
                            <div class="metric-icon icon-orange">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $pending_orders_count ?></h3>
                                <p>Pending Orders</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-gold">
                                <i class="fa-solid fa-fire-burner"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $preparing_orders_count ?></h3>
                                <p>Currently Preparing</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-blue">
                                <i class="fa-solid fa-bell-concierge"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $ready_orders_count ?></h3>
                                <p>Ready for Pickup</p>
                            </div>
                        </div>

                    <?php elseif ($role === 'Order Taker'): ?>
                        <div class="metric-card">
                            <div class="metric-icon icon-orange">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $orders_today_count ?></h3>
                                <p>Orders Taken Today</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-gold">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= $unpaid_bills_count ?></h3>
                                <p>Pending Unpaid Bills</p>
                            </div>
                        </div>

                        <div class="metric-card">
                            <div class="metric-icon icon-green">
                                <i class="fa-solid fa-indian-rupee-sign"></i>
                            </div>
                            <div class="metric-info">
                                <h3><?= format_currency($total_revenue_today) ?></h3>
                                <p>Today's Total Revenue</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Role Actions Banner -->
                <div class="panel" style="background: linear-gradient(135deg, rgba(230, 81, 0, 0.15), rgba(255, 179, 0, 0.05)); border-color: rgba(230, 81, 0, 0.3);">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
                        <div>
                            <h3 style="color:var(--accent-gold); font-size:18px; margin-bottom:4px;">
                                <i class="fa-solid fa-bolt"></i> Authorized Role Workflow
                            </h3>
                            <p style="color:var(--text-muted); font-size:13px;">Logged in as <strong><?= sanitize($role) ?></strong>. Launch your module below.</p>
                        </div>
                        <div style="display:flex; gap:10px;">
                            <?php if ($role === 'Owner'): ?>
                                <a href="menu.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Manage Food Menu</a>
                                <a href="reports.php" class="btn btn-secondary"><i class="fa-solid fa-chart-bar"></i> View Reports & Staff</a>
                            <?php elseif ($role === 'Cook'): ?>
                                <a href="kitchen.php" class="btn btn-primary"><i class="fa-solid fa-fire-burner"></i> Open Cooking Status Board</a>
                            <?php elseif ($role === 'Order Taker'): ?>
                                <a href="orders.php" class="btn btn-primary"><i class="fa-solid fa-cart-plus"></i> Take Table Orders (POS)</a>
                                <a href="billing.php" class="btn btn-secondary"><i class="fa-solid fa-receipt"></i> Process Billing & Receipts</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-list-check"></i> Recent Orders Activity</h3>
                        <?php if ($role === 'Cook'): ?>
                            <a href="kitchen.php" class="btn btn-secondary btn-sm">Cooking Status Board</a>
                        <?php elseif ($role === 'Order Taker'): ?>
                            <a href="orders.php" class="btn btn-secondary btn-sm">Order Taking POS</a>
                            <a href="billing.php" class="btn btn-secondary btn-sm">Billing & Receipts</a>
                        <?php elseif ($role === 'Owner'): ?>
                            <a href="reports.php" class="btn btn-secondary btn-sm">Owner Reports</a>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Table #</th>
                                    <th>Order Taker</th>
                                    <th>Status</th>
                                    <th>Total Amount</th>
                                    <th>Date / Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $ord): ?>
                                        <tr>
                                            <td><strong><?= sanitize($ord['order_number']) ?></strong></td>
                                            <td><span class="badge" style="background:#334155; color:#FFF;">Table <?= $ord['table_number'] ?></span></td>
                                            <td><?= sanitize($ord['order_taker_name']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= strtolower($ord['status']) ?>">
                                                    <?= sanitize($ord['status']) ?>
                                                </span>
                                            </td>
                                            <td><strong><?= format_currency($ord['total_amount']) ?></strong></td>
                                            <td><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center" style="color:var(--text-muted);">No recent orders found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="script.js"></script>
</body>
</html>

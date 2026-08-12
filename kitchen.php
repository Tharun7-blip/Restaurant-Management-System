<?php
require_once 'db.php';
check_role(['Cook']); // Strict RBAC: Cook Only

$user = get_logged_user();
$role = $user['role'];

$message = '';
$error = '';

// Handle Status Updates by Cook
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $order_id = (int)($_POST['order_id'] ?? 0);
        $new_status = sanitize($_POST['status'] ?? '');
        $allowed_statuses = ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'];

        if (in_array($new_status, $allowed_statuses) && $order_id > 0) {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $order_id])) {
                $message = "Order status updated to '$new_status' successfully!";
            } else {
                $error = "Failed to update order status.";
            }
        }
    }
}

// Fetch Active Kitchen Orders (Pending, Preparing, Ready)
$stmt = $pdo->query("SELECT o.*, u.name AS order_taker_name FROM orders o JOIN users u ON o.order_taker_id = u.id ORDER BY o.id ASC");
$all_orders = $stmt->fetchAll();

// Group order items by order ID
$order_items_map = [];
if (!empty($all_orders)) {
    $stmtItems = $pdo->query("SELECT * FROM order_items");
    $raw_items = $stmtItems->fetchAll();
    foreach ($raw_items as $item) {
        $order_items_map[$item['order_id']][] = $item;
    }
}

$active_kitchen_orders = array_filter($all_orders, function($o) {
    return in_array($o['status'], ['Pending', 'Preparing', 'Ready']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cooking Status (KDS) - Royal Spice</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo"><i class="fa-solid fa-utensils"></i></div>
                <div class="sidebar-title">
                    <h3>Royal Spice</h3>
                    <span>Management</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i><span>Dashboard</span></a>
                <a href="kitchen.php" class="nav-link active"><i class="fa-solid fa-fire-burner"></i><span>Cooking Status</span></a>
            </nav>

            <div class="sidebar-user">
                <div class="user-info">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div class="user-details">
                        <h5><?= sanitize($user['name']) ?></h5>
                        <span class="user-badge"><?= sanitize($role) ?></span>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <main class="main-wrapper">
            <header class="top-bar">
                <div class="page-title">
                    <h2>Kitchen Display System (KDS)</h2>
                    <p>Live cooking queue • Update preparation status for active table orders</p>
                </div>
                <div class="top-actions">
                    <div class="live-clock-widget">
                        <i class="fa-regular fa-clock"></i> <span id="liveClock"><?= date('D, M j • g:i A') ?></span>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="window.location.reload();">
                        <i class="fa-solid fa-rotate"></i> Refresh Queue
                    </button>
                </div>
            </header>

            <div class="content-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= sanitize($message) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= sanitize($error) ?></div>
                <?php endif; ?>

                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-fire-burner"></i> Active Cooking Queue</h3>
                        <span class="badge badge-ready"><i class="fa-solid fa-fire"></i> Cook Portal Only</span>
                    </div>

                    <div class="kitchen-board">
                        <?php if (!empty($active_kitchen_orders)): ?>
                            <?php foreach ($active_kitchen_orders as $ord): ?>
                                <div class="kitchen-card status-<?= $ord['status'] ?>">
                                    <div class="kitchen-card-header">
                                        <div>
                                            <span class="kitchen-order-id"><?= sanitize($ord['order_number']) ?></span>
                                            <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                                                <i class="fa-solid fa-clock"></i> <?= date('h:i A', strtotime($ord['created_at'])) ?> • By <?= sanitize($ord['order_taker_name']) ?>
                                            </div>
                                        </div>
                                        <span class="kitchen-table"><i class="fa-solid fa-chair"></i> Table <?= $ord['table_number'] ?></span>
                                    </div>

                                    <div class="kitchen-item-list">
                                        <?php if (isset($order_items_map[$ord['id']])): ?>
                                            <?php foreach ($order_items_map[$ord['id']] as $item): ?>
                                                <div class="kitchen-item">
                                                    <span><?= sanitize($item['item_name']) ?></span>
                                                    <span class="kitchen-qty">x<?= $item['quantity'] ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <div style="margin-top:15px; padding-top:10px; border-top:1px dashed var(--border-color); display:flex; justify-content:space-between; align-items:center;">
                                        <span class="badge badge-<?= strtolower($ord['status']) ?>"><?= $ord['status'] ?></span>
                                        
                                        <!-- COOK STATUS UPDATE ACTIONS -->
                                        <form action="kitchen.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">

                                            <?php if ($ord['status'] === 'Pending'): ?>
                                                <input type="hidden" name="status" value="Preparing">
                                                <button type="submit" class="btn btn-warning btn-sm">
                                                    <i class="fa-solid fa-fire"></i> Start Preparing
                                                </button>
                                            <?php elseif ($ord['status'] === 'Preparing'): ?>
                                                <input type="hidden" name="status" value="Ready">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fa-solid fa-bell"></i> Mark Ready
                                                </button>
                                            <?php elseif ($ord['status'] === 'Ready'): ?>
                                                <input type="hidden" name="status" value="Served">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fa-solid fa-check-double"></i> Mark Served
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="grid-column: 1 / -1; text-align:center; padding:50px 20px; color:var(--text-muted);">
                                <i class="fa-solid fa-circle-check" style="font-size:48px; margin-bottom:15px; color:var(--status-served);"></i>
                                <h4 style="color:var(--text-primary); margin-bottom:5px;">Kitchen Queue Clear</h4>
                                <p>There are no active orders requiring preparation at this moment.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ALL ORDERS COOK HISTORY -->
                <div class="panel" style="margin-top:25px;">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-history"></i> Recent Kitchen History</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Table #</th>
                                    <th>Order Taker</th>
                                    <th>Items</th>
                                    <th>Current Status</th>
                                    <th>Time</th>
                                    <th>Update Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_orders as $ord): ?>
                                    <tr>
                                        <td><strong><?= sanitize($ord['order_number']) ?></strong></td>
                                        <td><span class="badge" style="background:#334155; color:#FFF;">Table <?= $ord['table_number'] ?></span></td>
                                        <td><?= sanitize($ord['order_taker_name']) ?></td>
                                        <td><?= isset($order_items_map[$ord['id']]) ? count($order_items_map[$ord['id']]) : 0 ?> items</td>
                                        <td><span class="badge badge-<?= strtolower($ord['status']) ?>"><?= $ord['status'] ?></span></td>
                                        <td><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                                        <td>
                                            <form action="kitchen.php" method="POST" style="display:inline-flex; gap:6px;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                                <select name="status" class="form-control" style="padding:4px 8px; font-size:12px;" onchange="this.form.submit()">
                                                    <?php foreach (['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'] as $st): ?>
                                                        <option value="<?= $st ?>" <?= $ord['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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

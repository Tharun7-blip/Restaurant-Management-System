<?php
require_once 'db.php';
check_role(['Order Taker']); // Strict RBAC: Order Taker Only

$user = get_logged_user();
$role = $user['role'];

$message = '';
$error = '';

// Handle Actions: Create Order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_order') {
        $table_number = (int)($_POST['table_number'] ?? 1);
        $cart_json = $_POST['cart_items'] ?? '';
        $items = json_decode($cart_json, true);

        if (empty($items)) {
            $error = 'Cart is empty. Please select at least one menu item to place an order.';
        } else {
            try {
                $pdo->beginTransaction();

                // Calculate Subtotal Total
                $total_amount = 0;
                foreach ($items as $it) {
                    $total_amount += ((float)$it['price'] * (int)$it['quantity']);
                }

                // Generate Unique Order Number
                $order_number = 'ORD-' . rand(1000, 9999);

                // Insert into `orders`
                $stmt = $pdo->prepare("INSERT INTO orders (order_number, table_number, order_taker_id, status, total_amount) VALUES (?, ?, ?, 'Pending', ?)");
                $stmt->execute([$order_number, $table_number, $user['id'], $total_amount]);
                $order_id = $pdo->lastInsertId();

                // Insert items into `order_items`
                $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, item_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($items as $it) {
                    $subtotal = (float)$it['price'] * (int)$it['quantity'];
                    $stmtItem->execute([$order_id, $it['id'], $it['name'], $it['price'], $it['quantity'], $subtotal]);
                }

                // Auto-create initial Bill entry (GST 5%) for Attendant to collect
                $tax_amount = $total_amount * 0.05;
                $grand_total = $total_amount + $tax_amount;
                $stmtBill = $pdo->prepare("INSERT INTO bills (order_id, total_amount, tax_amount, grand_total, payment_status) VALUES (?, ?, ?, ?, 'Unpaid')");
                $stmtBill->execute([$order_id, $total_amount, $tax_amount, $grand_total]);

                $pdo->commit();
                $message = "Order $order_number created successfully for Table $table_number!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error creating order: ' . $e->getMessage();
            }
        }
    }
}

// Fetch All Orders
$stmt = $pdo->query("SELECT o.*, u.name AS order_taker_name FROM orders o JOIN users u ON o.order_taker_id = u.id ORDER BY o.id DESC");
$all_orders = $stmt->fetchAll();

// Group items by order
$order_items_map = [];
if (!empty($all_orders)) {
    $stmtItems = $pdo->query("SELECT * FROM order_items");
    $raw_items = $stmtItems->fetchAll();
    foreach ($raw_items as $item) {
        $order_items_map[$item['order_id']][] = $item;
    }
}

// Available Menu Items for POS selector
$stmtMenu = $pdo->query("SELECT * FROM menu_items WHERE availability = 1 ORDER BY category, name");
$available_menu = $stmtMenu->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Taking (POS) - Royal Spice</title>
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
                <a href="orders.php" class="nav-link active"><i class="fa-solid fa-cart-plus"></i><span>Order Taking</span></a>
                <a href="billing.php" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i><span>Billing & Payments</span></a>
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
                    <h2>Order Taking & POS System</h2>
                    <p>Order Taker Portal • Select dishes, choose table number, and add items to customer order list</p>
                </div>
                <div class="top-actions">
                    <div class="live-clock-widget">
                        <i class="fa-regular fa-clock"></i> <span id="liveClock"><?= date('D, M j • g:i A') ?></span>
                    </div>
                    <span class="role-pill role-ordertaker">
                        <i class="fa-solid fa-bell-concierge"></i> Order Taker Portal
                    </span>
                </div>
            </header>

            <div class="content-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= sanitize($message) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= sanitize($error) ?></div>
                <?php endif; ?>

                <!-- POS ORDER CREATION PANEL -->
                <div class="panel" id="posSection">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-cart-plus"></i> Add Items & Create Order</h3>
                        <span class="badge badge-pending"><i class="fa-solid fa-utensils"></i> Table POS</span>
                    </div>

                    <form action="orders.php" method="POST" id="orderForm">
                        <input type="hidden" name="action" value="create_order">
                        <input type="hidden" name="cart_items" id="cartItemsInput">

                        <div class="pos-layout">
                            <!-- Left Column: Dishes Selection Grid -->
                            <div>
                                <div class="menu-toolbar" style="margin-bottom:15px;">
                                    <div class="search-box" style="width:100%;">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                        <input type="text" id="menuSearch" placeholder="Search menu to add dishes into list...">
                                    </div>
                                </div>

                                <div class="food-grid" style="grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));">
                                    <?php if (!empty($available_menu)): ?>
                                        <?php foreach ($available_menu as $dish): ?>
                                            <div class="food-card" data-name="<?= sanitize($dish['name']) ?>" onclick="addToCart(<?= $dish['id'] ?>, '<?= addslashes($dish['name']) ?>', <?= $dish['price'] ?>)" style="cursor:pointer;">
                                                <div class="food-img-wrap" style="height:110px;">
                                                    <img src="uploads/<?= sanitize($dish['image']) ?>" alt="<?= sanitize($dish['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=300&q=80';">
                                                    <span class="price-badge" style="font-size:11px; padding:2px 6px;"><?= format_currency($dish['price']) ?></span>
                                                </div>
                                                <div class="food-details" style="padding:10px;">
                                                    <h5 class="food-title" style="font-size:13px; margin:0;"><?= sanitize($dish['name']) ?></h5>
                                                    <span style="font-size:11px; color:var(--accent-gold); font-weight:500; margin-top:4px; display:inline-block;"><i class="fa-solid fa-circle-plus"></i> Add Item</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted text-center" style="grid-column:1/-1; padding:30px;">No available menu items found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Right Column: Cart List & Table Selection -->
                            <div class="cart-panel">
                                <div class="cart-header">
                                    <h3>Customer Cart List</h3>
                                    <span class="badge" style="background:#334155; color:#FFF;"><i class="fa-solid fa-chair"></i> Table</span>
                                </div>

                                <div class="form-group" style="margin-bottom:15px;">
                                    <label><i class="fa-solid fa-chair"></i> Select Table Number</label>
                                    <select name="table_number" class="form-control" required>
                                        <?php for ($t = 1; $t <= 20; $t++): ?>
                                            <option value="<?= $t ?>">Table <?= $t ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>

                                <div class="cart-items" id="cartItems">
                                    <p class="text-muted text-center" style="padding:20px; font-size:13px;">No items in order list. Click dishes on the left to add items.</p>
                                </div>

                                <div class="cart-summary">
                                    <div class="summary-row">
                                        <span>Subtotal</span>
                                        <span id="cartSubtotal">₹0.00</span>
                                    </div>
                                    <div class="summary-row">
                                        <span>GST (5%)</span>
                                        <span id="cartTax">₹0.00</span>
                                    </div>
                                    <div class="summary-row total">
                                        <span>Grand Total</span>
                                        <span id="cartGrandTotal">₹0.00</span>
                                    </div>

                                    <button type="submit" id="placeOrderBtn" class="btn btn-primary btn-block" style="margin-top:15px;" disabled>
                                        <i class="fa-solid fa-paper-plane"></i> Send Order to Kitchen
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ORDERS HISTORY LOG -->
                <div class="panel" style="margin-top:25px;">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-list-check"></i> Orders History</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Table #</th>
                                    <th>Order Taker</th>
                                    <th>Items Count</th>
                                    <th>Status</th>
                                    <th>Total Amount</th>
                                    <th>Date / Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($all_orders)): ?>
                                    <?php foreach ($all_orders as $ord): ?>
                                        <tr>
                                            <td><strong><?= sanitize($ord['order_number']) ?></strong></td>
                                            <td><span class="badge" style="background:#334155; color:#FFF;">Table <?= $ord['table_number'] ?></span></td>
                                            <td><?= sanitize($ord['order_taker_name']) ?></td>
                                            <td><?= isset($order_items_map[$ord['id']]) ? count($order_items_map[$ord['id']]) : 0 ?> items</td>
                                            <td><span class="badge badge-<?= strtolower($ord['status']) ?>"><?= $ord['status'] ?></span></td>
                                            <td><strong><?= format_currency($ord['total_amount']) ?></strong></td>
                                            <td><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No orders recorded yet.</td>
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

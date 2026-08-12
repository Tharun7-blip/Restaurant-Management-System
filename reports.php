<?php
require_once 'db.php';
check_role(['Owner']); // Strict RBAC: Owner Only

$user = get_logged_user();
$message = '';
$error = '';

// Handle Employee Management POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_employee') {
        $name = sanitize($_POST['name'] ?? '');
        $username = sanitize($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $emp_role = sanitize($_POST['role'] ?? 'Order Taker');

        if (empty($name) || empty($username) || empty($password)) {
            $error = 'All fields are required to create an employee account.';
        } else {
            // Check username duplicate
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already exists. Please choose another.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $username, $hashed_password, $emp_role])) {
                    $message = "Employee account for '$name' created successfully!";
                } else {
                    $error = 'Failed to create employee account.';
                }
            }
        }
    }

    if ($action === 'delete_employee') {
        $emp_id = (int)$_POST['employee_id'];
        if ($emp_id === (int)$user['id']) {
            $error = 'You cannot delete your own active session account.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$emp_id]);
            $message = 'Employee account deleted successfully!';
        }
    }
}

// Analytics Queries
// Total Revenue (all time paid)
$total_revenue_all = $pdo->query("SELECT SUM(grand_total) AS total FROM bills WHERE payment_status = 'Paid'")->fetch()['total'] ?? 0;

// Total Revenue Today
$revenue_today = $pdo->query("SELECT SUM(grand_total) AS total FROM bills WHERE payment_status = 'Paid' AND DATE(created_at) = CURDATE()")->fetch()['total'] ?? 0;

// Average Order Value
$avg_order = $pdo->query("SELECT AVG(grand_total) AS avg_val FROM bills WHERE payment_status = 'Paid'")->fetch()['avg_val'] ?? 0;

// Payment Method Breakdown
$payment_stats = $pdo->query("SELECT payment_method, COUNT(*) as count, SUM(grand_total) as total FROM bills WHERE payment_status = 'Paid' GROUP BY payment_method")->fetchAll();

// Top Selling Dishes
$top_dishes = $pdo->query("
    SELECT item_name, SUM(quantity) as total_qty, SUM(subtotal) as total_sales 
    FROM order_items 
    GROUP BY item_name 
    ORDER BY total_qty DESC 
    LIMIT 5
")->fetchAll();

// All Staff Members
$employees = $pdo->query("SELECT id, name, username, role, created_at FROM users ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Employees - Royal Spice Owner</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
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
                <a href="menu.php" class="nav-link"><i class="fa-solid fa-book-open"></i><span>Food Menu</span></a>
                <a href="reports.php" class="nav-link active"><i class="fa-solid fa-chart-line"></i><span>Reports & Staff</span></a>
            </nav>

            <div class="sidebar-user">
                <div class="user-info">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div class="user-details">
                        <h5><?= sanitize($user['name']) ?></h5>
                        <span class="user-badge"><?= sanitize($user['role']) ?></span>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <main class="main-wrapper">
            <header class="top-bar">
                <div class="page-title">
                    <h2>Owner Dashboard - Revenue & Staff Analytics</h2>
                    <p>Financial performance reports and employee account administration</p>
                </div>
                <div class="top-actions">
                    <div class="live-clock-widget">
                        <i class="fa-regular fa-clock"></i> <span id="liveClock"><?= date('D, M j • g:i A') ?></span>
                    </div>
                    <button type="button" class="btn btn-primary" onclick="openModal('addEmpModal')">
                        <i class="fa-solid fa-user-plus"></i> Add Employee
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

                <!-- Revenue Summary Cards -->
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-icon icon-gold"><i class="fa-solid fa-coins"></i></div>
                        <div class="metric-info">
                            <h3><?= format_currency($total_revenue_all) ?></h3>
                            <p>Total All-Time Revenue</p>
                        </div>
                    </div>

                    <div class="metric-card">
                        <div class="metric-icon icon-orange"><i class="fa-solid fa-calendar-day"></i></div>
                        <div class="metric-info">
                            <h3><?= format_currency($revenue_today) ?></h3>
                            <p>Today's Sales</p>
                        </div>
                    </div>

                    <div class="metric-card">
                        <div class="metric-icon icon-green"><i class="fa-solid fa-receipt"></i></div>
                        <div class="metric-info">
                            <h3><?= format_currency($avg_order) ?></h3>
                            <p>Average Order Value</p>
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:25px; margin-bottom:30px;">
                    <!-- Payment Methods Analytics -->
                    <div class="panel" style="margin:0;">
                        <div class="panel-header">
                            <h3><i class="fa-solid fa-wallet"></i> Revenue by Payment Method</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th>Transactions</th>
                                        <th>Total Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($payment_stats)): ?>
                                        <?php foreach ($payment_stats as $ps): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge" style="background:rgba(255,179,0,0.15); color:var(--accent-gold); font-size:12px;">
                                                        <i class="fa-solid fa-money-check-dollar"></i> <?= sanitize($ps['payment_method']) ?>
                                                    </span>
                                                </td>
                                                <td><?= $ps['count'] ?> orders</td>
                                                <td><strong><?= format_currency($ps['total']) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" class="text-center text-muted">No payment records yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Top Selling Dishes -->
                    <div class="panel" style="margin:0;">
                        <div class="panel-header">
                            <h3><i class="fa-solid fa-fire"></i> Top Selling Menu Items</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Dish Name</th>
                                        <th>Qty Sold</th>
                                        <th>Total Sales</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($top_dishes)): ?>
                                        <?php foreach ($top_dishes as $td): ?>
                                            <tr>
                                                <td><strong><?= sanitize($td['item_name']) ?></strong></td>
                                                <td><span class="badge badge-served"><?= $td['total_qty'] ?> plates</span></td>
                                                <td><strong><?= format_currency($td['total_sales']) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" class="text-center text-muted">No sales data yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Employee Management Section -->
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-users-gear"></i> Employee Account Management</h3>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addEmpModal')">
                            <i class="fa-solid fa-plus"></i> New Employee
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Staff Name</th>
                                    <th>Username</th>
                                    <th>System Role</th>
                                    <th>Created Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employees as $emp): ?>
                                    <tr>
                                        <td>#EMP-<?= str_pad($emp['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                        <td><strong><?= sanitize($emp['name']) ?></strong></td>
                                        <td><code><?= sanitize($emp['username']) ?></code></td>
                                        <td>
                                            <span class="role-pill role-<?= strtolower(str_replace(' ', '', $emp['role'])) ?>" style="display:inline-flex; padding:2px 10px; font-size:11px;">
                                                <?= sanitize($emp['role']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y', strtotime($emp['created_at'])) ?></td>
                                        <td>
                                            <?php if ($emp['id'] !== $user['id']): ?>
                                                <form action="reports.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete employee account for <?= addslashes($emp['name']) ?>?');">
                                                    <input type="hidden" name="action" value="delete_employee">
                                                    <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-user-minus"></i> Remove</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge" style="background:#334155; color:#94A3B8;">Current Session</span>
                                            <?php endif; ?>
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

    <!-- Modal: Add Employee Account -->
    <div class="modal-overlay" id="addEmpModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fa-solid fa-user-plus"></i> Add New Employee</h3>
                <button class="btn-close-modal" onclick="closeModal('addEmpModal')">&times;</button>
            </div>
            <form action="reports.php" method="POST">
                <input type="hidden" name="action" value="add_employee">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Ramesh Patel" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="e.g. ramesh" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Assign password" required>
                </div>
                <div class="form-group">
                    <label>System Access Role</label>
                    <select name="role" class="form-control" required>
                        <option value="Order Taker">Order Taker (Order Taking POS & Billing)</option>
                        <option value="Cook">Cook (Kitchen Display KDS)</option>
                        <option value="Owner">Owner (Administrator)</option>
                    </select>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addEmpModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Account</button>
                </div>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>

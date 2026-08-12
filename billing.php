<?php
require_once 'db.php';
check_role(['Order Taker']); // Strict RBAC: Order Taker Only (Order Taker handles both order taking & billing)

$user = get_logged_user();
$role = $user['role'];

$message = '';
$error = '';

// Handle Payment Actions by Order Taker
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_paid') {
        $bill_id = (int)($_POST['bill_id'] ?? 0);
        $payment_method = sanitize($_POST['payment_method'] ?? 'Cash');

        if ($bill_id > 0) {
            $stmt = $pdo->prepare("UPDATE bills SET payment_status = 'Paid', payment_method = ? WHERE id = ?");
            if ($stmt->execute([$payment_method, $bill_id])) {
                $message = 'Payment marked as Paid successfully! Receipt is ready for customer.';
            } else {
                $error = 'Failed to process payment.';
            }
        }
    }
}

// Fetch Bills with Order details
$stmt = $pdo->query("
    SELECT b.*, o.order_number, o.table_number, o.created_at AS order_time, u.name AS order_taker_name 
    FROM bills b
    JOIN orders o ON b.order_id = o.id
    JOIN users u ON o.order_taker_id = u.id
    ORDER BY b.id DESC
");
$bills = $stmt->fetchAll();

// Map Order Items for receipt print modal
$order_items_map = [];
if (!empty($bills)) {
    $stmtItems = $pdo->query("SELECT * FROM order_items");
    $raw_items = $stmtItems->fetchAll();
    foreach ($raw_items as $item) {
        $order_items_map[$item['order_id']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing & Receipts - Order Taker - Royal Spice</title>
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
                <a href="orders.php" class="nav-link"><i class="fa-solid fa-cart-plus"></i><span>Order Taking</span></a>
                <a href="billing.php" class="nav-link active"><i class="fa-solid fa-file-invoice-dollar"></i><span>Billing & Payments</span></a>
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
                    <h2>Billing & Customer Receipts</h2>
                    <p>Order Taker Desk • Collect customer payments and issue printed tax receipts</p>
                </div>
                <div class="top-actions">
                    <div class="live-clock-widget">
                        <i class="fa-regular fa-clock"></i> <span id="liveClock"><?= date('D, M j • g:i A') ?></span>
                    </div>
                    <span class="role-pill role-ordertaker">
                        <i class="fa-solid fa-receipt"></i> Order Taker Billing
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

                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fa-solid fa-file-invoice"></i> Customer Bills Directory</h3>
                        <span class="badge badge-served"><i class="fa-solid fa-check"></i> Attendant Access Only</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Bill ID</th>
                                    <th>Order #</th>
                                    <th>Table #</th>
                                    <th>Subtotal</th>
                                    <th>GST (5%)</th>
                                    <th>Grand Total</th>
                                    <th>Payment Status</th>
                                    <th>Method</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($bills)): ?>
                                    <?php foreach ($bills as $b): ?>
                                        <tr>
                                            <td><strong>#BILL-<?= str_pad($b['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                                            <td><?= sanitize($b['order_number']) ?></td>
                                            <td><span class="badge" style="background:#334155; color:#FFF;">Table <?= $b['table_number'] ?></span></td>
                                            <td><?= format_currency($b['total_amount']) ?></td>
                                            <td><?= format_currency($b['tax_amount']) ?></td>
                                            <td><strong style="color:var(--accent-gold);"><?= format_currency($b['grand_total']) ?></strong></td>
                                            <td>
                                                <span class="badge badge-<?= strtolower($b['payment_status']) ?>">
                                                    <i class="fa-solid <?= $b['payment_status'] === 'Paid' ? 'fa-circle-check' : 'fa-clock' ?>"></i>
                                                    <?= $b['payment_status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($b['payment_method']): ?>
                                                    <span class="badge" style="background:rgba(255,179,0,0.15); color:var(--accent-gold);">
                                                        <?= sanitize($b['payment_method']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="display:flex; gap:6px;">
                                                    <?php if ($b['payment_status'] === 'Unpaid'): ?>
                                                        <button type="button" class="btn btn-success btn-sm" onclick="openPayModal(<?= $b['id'] ?>, '<?= $b['order_number'] ?>', <?= $b['grand_total'] ?>)">
                                                            <i class="fa-solid fa-indian-rupee-sign"></i> Collect Payment
                                                        </button>
                                                    <?php endif; ?>

                                                    <!-- Print Customer Receipt Button -->
                                                    <button type="button" class="btn btn-secondary btn-sm" onclick="openReceiptModal(<?= htmlspecialchars(json_encode($b), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($order_items_map[$b['order_id']] ?? []), ENT_QUOTES) ?>)">
                                                        <i class="fa-solid fa-print"></i> Give Receipt
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">No bills found in system.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal: Process Payment -->
    <div class="modal-overlay" id="payBillModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fa-solid fa-money-bill-wave"></i> Process Customer Payment</h3>
                <button class="btn-close-modal" onclick="closeModal('payBillModal')">&times;</button>
            </div>
            <form action="billing.php" method="POST">
                <input type="hidden" name="action" value="mark_paid">
                <input type="hidden" name="bill_id" id="pay_bill_id">

                <div style="text-align:center; padding:15px 0;">
                    <p style="color:var(--text-muted); font-size:13px;">Order Number: <strong id="pay_order_num" style="color:var(--text-primary);"></strong></p>
                    <h2 id="pay_amount" style="color:var(--accent-gold); font-size:32px; margin-top:5px;"></h2>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-credit-card"></i> Select Customer Payment Method</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="Cash">Cash Payment</option>
                        <option value="UPI">UPI / QR Code Scan</option>
                        <option value="Card">Credit / Debit Card</option>
                    </select>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('payBillModal')">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Mark Paid & Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Thermal Receipt & Customer Print Preview -->
    <div class="modal-overlay" id="receiptModal">
        <div class="modal-content" style="max-width:400px; padding:15px; background:#FFF; color:#000;">
            <div class="modal-header" style="border-bottom:1px solid #CCC; margin-bottom:10px; color:#000;">
                <h4 style="margin:0;"><i class="fa-solid fa-print"></i> Customer Bill Receipt</h4>
                <button class="btn-close-modal" onclick="closeModal('receiptModal')" style="color:#000;">&times;</button>
            </div>

            <div id="receiptPrintArea" class="receipt-printable">
                <div class="receipt-header">
                    <h2>ROYAL SPICE</h2>
                    <p>Authentic Indian Cuisine</p>
                    <p>GSTIN: 33ABCDE1234F1Z5</p>
                    <hr style="border:none; border-top:1px dashed #000; margin:8px 0;">
                    <div style="text-align:left;">
                        <p>Order: <span id="r_order_num"></span></p>
                        <p>Table: <span id="r_table_num"></span></p>
                        <p>Date: <span id="r_date"></span></p>
                        <p>Order Taker: <span id="r_taker"></span></p>
                    </div>
                </div>

                <table class="receipt-table">
                    <thead>
                        <tr style="border-bottom:1px solid #000;">
                            <th style="text-align:left;">Item</th>
                            <th style="text-align:center;">Qty</th>
                            <th style="text-align:right;">Price</th>
                            <th style="text-align:right;">Amt</th>
                        </tr>
                    </thead>
                    <tbody id="r_items">
                    </tbody>
                </table>

                <div class="receipt-totals">
                    <div class="receipt-row">
                        <span>Subtotal:</span>
                        <span id="r_subtotal"></span>
                    </div>
                    <div class="receipt-row">
                        <span>GST (5%):</span>
                        <span id="r_tax"></span>
                    </div>
                    <div class="receipt-row" style="font-weight:bold; font-size:13px;">
                        <span>Grand Total:</span>
                        <span id="r_grandtotal"></span>
                    </div>
                    <div class="receipt-row" style="margin-top:6px;">
                        <span>Status:</span>
                        <span id="r_status"></span>
                    </div>
                </div>

                <div class="receipt-footer">
                    <p>Thank you for dining with us!</p>
                    <p>Please Visit Again</p>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; margin-top:15px; border-top:1px solid #DDD; padding-top:10px;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('receiptModal')">Close</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="printReceipt()"><i class="fa-solid fa-print"></i> Print Bill Receipt</button>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        function openReceiptModal(bill, items) {
            document.getElementById('r_order_num').textContent = bill.order_number;
            document.getElementById('r_table_num').textContent = bill.table_number;
            document.getElementById('r_date').textContent = new Date(bill.created_at).toLocaleString();
            document.getElementById('r_taker').textContent = bill.order_taker_name;

            let tbody = document.getElementById('r_items');
            tbody.innerHTML = '';
            items.forEach(it => {
                let tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${escapeHtml(it.item_name)}</td>
                    <td style="text-align:center;">${it.quantity}</td>
                    <td style="text-align:right;">₹${parseFloat(it.price).toFixed(2)}</td>
                    <td style="text-align:right;">₹${parseFloat(it.subtotal).toFixed(2)}</td>
                `;
                tbody.appendChild(tr);
            });

            document.getElementById('r_subtotal').textContent = '₹' + parseFloat(bill.total_amount).toFixed(2);
            document.getElementById('r_tax').textContent = '₹' + parseFloat(bill.tax_amount).toFixed(2);
            document.getElementById('r_grandtotal').textContent = '₹' + parseFloat(bill.grand_total).toFixed(2);
            document.getElementById('r_status').textContent = bill.payment_status + (bill.payment_method ? ' (' + bill.payment_method + ')' : '');

            openModal('receiptModal');
        }
    </script>
</body>
</html>

<?php
require_once 'db.php';
check_role(['Owner']); // Strict RBAC: Owner Only

$user = get_logged_user();
$role = $user['role'];

$message = '';
$error = '';

// Handle Owner Menu Management Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'Owner') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item') {
        $name = sanitize($_POST['name'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $description = sanitize($_POST['description'] ?? '');
        $availability = isset($_POST['availability']) ? 1 : 0;
        
        $imageName = 'default_food.jpg';

        // Image upload processing
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image']['tmp_name'];
            $fileName = $_FILES['image']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $name) . '.' . $fileExtension;
                $uploadFileDir = __DIR__ . '/uploads/';

                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }

                $dest_path = $uploadFileDir . $newFileName;
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $imageName = $newFileName;
                }
            } else {
                $error = 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.';
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("INSERT INTO menu_items (name, category, description, image, price, availability) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $category, $description, $imageName, $price, $availability])) {
                $message = 'Food item added successfully!';
            } else {
                $error = 'Failed to add food item.';
            }
        }
    }

    if ($action === 'edit_item') {
        $id = (int)$_POST['item_id'];
        $name = sanitize($_POST['name'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $description = sanitize($_POST['description'] ?? '');
        $availability = (int)($_POST['availability'] ?? 1);

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image']['tmp_name'];
            $fileName = $_FILES['image']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $name) . '.' . $fileExtension;
                $uploadFileDir = __DIR__ . '/uploads/';
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $stmt = $pdo->prepare("UPDATE menu_items SET name=?, category=?, description=?, price=?, availability=?, image=? WHERE id=?");
                    $stmt->execute([$name, $category, $description, $price, $availability, $newFileName, $id]);
                    $message = 'Food item and image updated successfully!';
                }
            }
        } else {
            $stmt = $pdo->prepare("UPDATE menu_items SET name=?, category=?, description=?, price=?, availability=? WHERE id=?");
            $stmt->execute([$name, $category, $description, $price, $availability, $id]);
            $message = 'Food item updated successfully!';
        }
    }

    if ($action === 'delete_item') {
        $id = (int)$_POST['item_id'];
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Food item deleted successfully!';
    }

    if ($action === 'toggle_availability') {
        $id = (int)$_POST['item_id'];
        $stmt = $pdo->prepare("UPDATE menu_items SET availability = NOT availability WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Availability updated!';
    }
}

// Fetch Categories & All Menu Items
$categories = ['All', 'South Indian', 'Main Course', 'Biryani', 'Beverages', 'Desserts'];
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY id DESC");
$menu_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Menu - Royal Spice Restaurant</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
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
                <a href="dashboard.php" class="nav-link">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
                <a href="menu.php" class="nav-link active">
                    <i class="fa-solid fa-book-open"></i>
                    <span>Food Menu</span>
                </a>
                <a href="reports.php" class="nav-link">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Reports & Staff</span>
                </a>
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
                    <h2>Indian Food Menu Catalog</h2>
                    <p>View, search, and manage food dishes and pricing</p>
                </div>
                <div class="top-actions">
                    <div class="live-clock-widget">
                        <i class="fa-regular fa-clock"></i> <span id="liveClock"><?= date('D, M j • g:i A') ?></span>
                    </div>
                    <?php if ($role === 'Owner'): ?>
                        <button type="button" class="btn btn-primary" onclick="openModal('addMenuModal')">
                            <i class="fa-solid fa-plus"></i> Add New Dish
                        </button>
                    <?php endif; ?>
                </div>
            </header>

            <div class="content-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= sanitize($message) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= sanitize($error) ?></div>
                <?php endif; ?>

                <!-- Category Filters & Search Toolbar -->
                <div class="menu-toolbar">
                    <div class="category-tabs">
                        <?php foreach ($categories as $cat): ?>
                            <button type="button" class="tab-btn <?= $cat === 'All' ? 'active' : '' ?>" data-category="<?= sanitize($cat) ?>">
                                <?= sanitize($cat) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="menuSearch" placeholder="Search dishes by name...">
                    </div>
                </div>

                <!-- Food Item Cards Grid -->
                <div class="food-grid">
                    <?php foreach ($menu_items as $item): ?>
                        <div class="food-card" data-category="<?= sanitize($item['category']) ?>" data-name="<?= sanitize($item['name']) ?>">
                            <div class="food-img-wrap">
                                <img src="uploads/<?= sanitize($item['image']) ?>" alt="<?= sanitize($item['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80';">
                                <span class="price-badge"><?= format_currency($item['price']) ?></span>
                            </div>
                            <div class="food-details">
                                <span class="food-category"><?= sanitize($item['category']) ?></span>
                                <h4 class="food-title"><?= sanitize($item['name']) ?></h4>
                                <p class="food-desc"><?= sanitize($item['description']) ?></p>

                                <div class="food-actions">
                                    <?php if ($item['availability']): ?>
                                        <span class="badge badge-served"><i class="fa-solid fa-check"></i> Available</span>
                                    <?php else: ?>
                                        <span class="badge badge-pending"><i class="fa-solid fa-xmark"></i> Out of Stock</span>
                                    <?php endif; ?>

                                    <?php if ($role === 'Owner'): ?>
                                        <div style="display:flex; gap:6px;">
                                            <!-- Availability Toggle Button -->
                                            <form action="menu.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle_availability">
                                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm" title="Toggle Stock">
                                                    <i class="fa-solid fa-arrows-rotate"></i>
                                                </button>
                                            </form>

                                            <!-- Edit Item Button -->
                                            <button type="button" class="btn btn-warning btn-sm" onclick="openEditMenuModal(<?= $item['id'] ?>, '<?= addslashes($item['name']) ?>', '<?= addslashes($item['category']) ?>', <?= $item['price'] ?>, '<?= addslashes($item['description']) ?>', <?= $item['availability'] ?>)">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>

                                            <!-- Delete Item Button -->
                                            <form action="menu.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this dish?');">
                                                <input type="hidden" name="action" value="delete_item">
                                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete Dish">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal: Add New Menu Item (Owner Only) -->
    <?php if ($role === 'Owner'): ?>
    <div class="modal-overlay" id="addMenuModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fa-solid fa-utensils"></i> Add New Food Item</h3>
                <button class="btn-close-modal" onclick="closeModal('addMenuModal')">&times;</button>
            </div>
            <form action="menu.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_item">
                <div class="form-group">
                    <label>Dish Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Butter Naan" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" class="form-control" required>
                        <option value="South Indian">South Indian</option>
                        <option value="Main Course">Main Course</option>
                        <option value="Biryani">Biryani</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Desserts">Desserts</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (₹)</label>
                    <input type="number" step="0.01" name="price" class="form-control" placeholder="150.00" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" placeholder="Short description of ingredients/flavor"></textarea>
                </div>
                <div class="form-group">
                    <label>Food Image Upload</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                    <input type="checkbox" id="availability_check" name="availability" value="1" checked style="width:18px; height:18px;">
                    <label for="availability_check" style="margin:0; text-transform:none;">Mark as Available in stock</label>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addMenuModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Food Item</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Menu Item -->
    <div class="modal-overlay" id="editMenuModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fa-solid fa-pen-to-square"></i> Edit Food Item</h3>
                <button class="btn-close-modal" onclick="closeModal('editMenuModal')">&times;</button>
            </div>
            <form action="menu.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_item">
                <input type="hidden" name="item_id" id="edit_item_id">
                
                <div class="form-group">
                    <label>Dish Name</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="edit_category" class="form-control" required>
                        <option value="South Indian">South Indian</option>
                        <option value="Main Course">Main Course</option>
                        <option value="Biryani">Biryani</option>
                        <option value="Beverages">Beverages</option>
                        <option value="Desserts">Desserts</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (₹)</label>
                    <input type="number" step="0.01" name="price" id="edit_price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_description" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Availability</label>
                    <select name="availability" id="edit_availability" class="form-control">
                        <option value="1">Available</option>
                        <option value="0">Out of Stock</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Replace Image (Optional)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editMenuModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Item</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="script.js"></script>
</body>
</html>

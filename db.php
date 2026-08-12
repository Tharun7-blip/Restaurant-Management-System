<?php
/**
 * Database connection and session management helper
 * XAMPP Default credentials: host=localhost, user=root, password=''
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'restaurant_db';

try {
    // Connect to MySQL server first
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name`");

    // Auto-create tables if users table is missing
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
    if (!$tableCheck) {
        $sqlFile = __DIR__ . '/restaurant.sql';
        if (file_exists($sqlFile)) {
            $sqlContent = file_get_contents($sqlFile);
            $pdo->exec($sqlContent);
        }
    } else {
        // Ensure tharun6378 owner user account exists
        $ownerCheck = $pdo->query("SELECT id FROM users WHERE username = 'tharun6378'")->fetch();
        if (!$ownerCheck) {
            $passHash = '$2y$10$9ULDtSdLLnqfUwOMjbKWp.i4SJrOe1IVTuHY5tQtOeZyey1ZeDA9W';
            $pdo->exec("INSERT INTO users (name, username, password, role) VALUES ('Tharun S (Owner)', 'tharun6378', '$passHash', 'Owner')");
        }
    }
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

/**
 * Require user login check
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Role Based Access Control (RBAC) check
 * @param array $allowed_roles Array of role names like ['Owner', 'Cook']
 */
function check_role($allowed_roles = []) {
    check_login();
    $current_role = $_SESSION['user_role'] ?? '';
    if (!in_array($current_role, $allowed_roles)) {
        echo "<!DOCTYPE html><html lang='en'><head><title>Access Denied - Royal Spice</title><link rel='stylesheet' href='style.css'><link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'></head><body class='auth-body'>";
        echo "<div class='auth-container'><div class='auth-card text-center' style='max-width:500px;'>";
        echo "<div class='brand-logo' style='background:rgba(239, 68, 68, 0.2); color:#ef4444;'><i class='fa-solid fa-lock'></i></div>";
        echo "<h2 style='color:#f87171;'>Access Denied</h2>";
        echo "<p style='margin: 15px 0; color:var(--text-muted); font-size:14px;'>You are logged in as <strong>" . sanitize($current_role) . "</strong>.<br>Only <strong>" . implode(', ', array_map('sanitize', $allowed_roles)) . "</strong> role can access this page.</p>";
        echo "<a href='dashboard.php' class='btn btn-primary' style='display:inline-flex; align-items:center; gap:8px;'><i class='fa-solid fa-house'></i> Return to Dashboard</a>";
        echo "</div></div></body></html>";
        exit();
    }
}

/**
 * Sanitize output
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency in Indian Rupees
 */
function format_currency($amount) {
    return '₹' . number_format((float)$amount, 2);
}

/**
 * Get current logged in user details
 */
function get_logged_user() {
    return [
        'id' => $_SESSION['user_id'] ?? 0,
        'name' => $_SESSION['user_name'] ?? 'Guest',
        'username' => $_SESSION['user_username'] ?? '',
        'role' => $_SESSION['user_role'] ?? ''
    ];
}
?>

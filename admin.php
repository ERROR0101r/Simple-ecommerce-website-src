<?php
session_start();
define('DB_FILE', 'store.json');

// Admin Login (simple - change these!)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

// Check admin login
if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_POST['admin_login'])) {
        if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
            $_SESSION['admin_logged_in'] = true;
            header("Location: admin.php");
            exit;
        } else {
            $error = "Invalid credentials!";
        }
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Admin Login</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
            body { background: #2874f0; height: 100vh; display: flex; align-items: center; justify-content: center; }
            .login-box { background: white; padding: 40px; border-radius: 5px; width: 350px; }
            h2 { text-align: center; margin-bottom: 30px; color: #333; }
            input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 3px; }
            button { width: 100%; padding: 10px; background: #2874f0; color: white; border: none; border-radius: 3px; cursor: pointer; }
            .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 3px; margin-bottom: 20px; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>Admin Login</h2>
            <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="admin_login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Initialize database
if (!file_exists(DB_FILE)) {
    $initial_data = [
        'settings' => [
            'shop_name' => 'MyStore',
            'shop_email' => 'store@example.com',
            'shop_phone' => '9876543210',
            'shop_address' => 'New Delhi, India',
            'currency' => '₹',
            'shipping_charge' => 40,
            'free_shipping_above' => 499
        ],
        'categories' => [],
        'products' => [],
        'users' => [],
        'orders' => [],
        'notifications' => []
    ];
    file_put_contents(DB_FILE, json_encode($initial_data, JSON_PRETTY_PRINT));
}

function getDB() { return json_decode(file_get_contents(DB_FILE), true); }
function saveDB($data) { file_put_contents(DB_FILE, json_encode($data, JSON_PRETTY_PRINT)); }
function generateCode($l=8) { return substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, $l); }

// Handle all admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    // Update settings
    if (isset($_POST['update_settings'])) {
        $db['settings']['shop_name'] = $_POST['shop_name'];
        $db['settings']['shop_email'] = $_POST['shop_email'];
        $db['settings']['shop_phone'] = $_POST['shop_phone'];
        $db['settings']['shop_address'] = $_POST['shop_address'];
        $db['settings']['currency'] = $_POST['currency'];
        $db['settings']['shipping_charge'] = floatval($_POST['shipping_charge']);
        $db['settings']['free_shipping_above'] = floatval($_POST['free_shipping_above']);
        saveDB($db);
        $success = "Settings updated successfully!";
    }
    
    // Add category
    if (isset($_POST['add_category'])) {
        $id = 'CAT' . generateCode(4);
        $db['categories'][$id] = [
            'name' => $_POST['name'],
            'description' => $_POST['description']
        ];
        saveDB($db);
        $success = "Category added successfully!";
    }
    
    // Delete category
    if (isset($_POST['delete_category'])) {
        $id = $_POST['category_id'];
        unset($db['categories'][$id]);
        saveDB($db);
        $success = "Category deleted successfully!";
    }
    
    // Add product
    if (isset($_POST['add_product'])) {
        $id = 'PRD' . generateCode(6);
        $db['products'][$id] = [
            'name' => $_POST['name'],
            'category' => $_POST['category'],
            'price' => floatval($_POST['price']),
            'stock' => intval($_POST['stock']),
            'image' => $_POST['image'],
            'description' => $_POST['description']
        ];
        saveDB($db);
        $success = "Product added successfully!";
    }
    
    // Edit product - FIXED: Now properly working
    if (isset($_POST['edit_product'])) {
        $id = $_POST['product_id'];
        if (isset($db['products'][$id])) {
            $db['products'][$id] = [
                'name' => $_POST['name'],
                'category' => $_POST['category'],
                'price' => floatval($_POST['price']),
                'stock' => intval($_POST['stock']),
                'image' => $_POST['image'],
                'description' => $_POST['description']
            ];
            saveDB($db);
            $success = "Product updated successfully!";
        }
    }
    
    // Delete product
    if (isset($_POST['delete_product'])) {
        $id = $_POST['product_id'];
        unset($db['products'][$id]);
        saveDB($db);
        $success = "Product deleted successfully!";
    }
    
    // Update order status
    if (isset($_POST['update_order'])) {
        $id = $_POST['order_id'];
        $db['orders'][$id]['status'] = $_POST['status'];
        saveDB($db);
        $success = "Order status updated successfully!";
    }
    
    // Mark notification as read
    if (isset($_POST['mark_notification_read'])) {
        $notification_id = $_POST['notification_id'];
        if (isset($db['notifications'][$notification_id])) {
            $db['notifications'][$notification_id]['read'] = true;
            saveDB($db);
        }
        header("Location: admin.php?page=orders");
        exit;
    }
    
    // Mark all notifications as read
    if (isset($_POST['mark_all_read'])) {
        foreach ($db['notifications'] as $nid => $notification) {
            $db['notifications'][$nid]['read'] = true;
        }
        saveDB($db);
        $success = "All notifications marked as read!";
    }
    
    // Logout
    if (isset($_POST['logout'])) {
        session_destroy();
        header("Location: admin.php");
        exit;
    }
}

// Check for new orders and create notifications
$db = getDB();
$current_order_count = count($db['orders']);
if (!isset($_SESSION['last_order_count'])) {
    $_SESSION['last_order_count'] = $current_order_count;
} else {
    if ($current_order_count > $_SESSION['last_order_count']) {
        // New order detected
        $new_orders = $current_order_count - $_SESSION['last_order_count'];
        $latest_orders = array_slice($db['orders'], -$new_orders, $new_orders, true);
        
        foreach ($latest_orders as $oid => $order) {
            $notification_id = 'NOTIF' . generateCode(8);
            $user = $db['users'][$order['user_id']] ?? ['name' => 'Unknown'];
            $db['notifications'][$notification_id] = [
                'order_id' => $oid,
                'customer_name' => $user['name'],
                'amount' => $order['total'],
                'time' => time(),
                'read' => false
            ];
        }
        saveDB($db);
        $_SESSION['last_order_count'] = $current_order_count;
    }
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$unread_notifications = array_filter($db['notifications'] ?? [], function($n) { return !$n['read']; });

// Get product data for editing
$edit_product = null;
if (isset($_GET['edit_product'])) {
    $edit_id = $_GET['edit_product'];
    if (isset($db['products'][$edit_id])) {
        $edit_product = $db['products'][$edit_id];
        $edit_product['id'] = $edit_id;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo $db['settings']['shop_name']; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; background: #f4f4f4; }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }
        .sidebar-header h2 { font-size: 20px; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item {
            display: block;
            padding: 12px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: 0.3s;
            position: relative;
        }
        .menu-item:hover, .menu-item.active {
            background: #34495e;
            border-left: 3px solid #3498db;
        }
        .menu-item i { margin-right: 10px; width: 20px; }
        .notification-badge {
            position: absolute;
            right: 15px;
            top: 12px;
            background: #e74c3c;
            color: white;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: bold;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }
        
        /* Top Bar */
        .top-bar {
            background: white;
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .page-title h1 { font-size: 24px; color: #333; }
        .admin-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 3px;
            cursor: pointer;
        }
        
        /* Notifications Dropdown */
        .notifications {
            position: relative;
        }
        .notification-icon {
            position: relative;
            cursor: pointer;
            font-size: 20px;
            color: #555;
        }
        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: bold;
        }
        .notification-dropdown {
            position: absolute;
            right: 0;
            top: 40px;
            width: 320px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
        }
        .notifications:hover .notification-dropdown {
            display: block;
        }
        .notification-header {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notification-header h3 { font-size: 14px; color: #333; }
        .mark-read-btn {
            background: none;
            border: none;
            color: #3498db;
            font-size: 12px;
            cursor: pointer;
        }
        .notification-list {
            max-height: 300px;
            overflow-y: auto;
        }
        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid #f5f5f5;
            display: flex;
            gap: 10px;
            align-items: start;
        }
        .notification-item.unread {
            background: #ebf5ff;
        }
        .notification-icon-small {
            width: 30px;
            height: 30px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }
        .notification-content {
            flex: 1;
        }
        .notification-title {
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 3px;
        }
        .notification-time {
            font-size: 11px;
            color: #999;
        }
        
        /* Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stat-card h3 { color: #666; font-size: 14px; }
        .stat-card .value { font-size: 28px; font-weight: bold; color: #2c3e50; }
        
        /* Tables */
        .card {
            background: white;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .btn {
            padding: 8px 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-success { background: #27ae60; }
        .btn-danger { background: #e74c3c; }
        .btn-warning { background: #f39c12; }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        
        /* Forms */
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 5px;
            width: 500px;
            max-width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .close {
            font-size: 24px;
            cursor: pointer;
        }
        
        /* Status Badges */
        .status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending { background: #ffeeba; color: #856404; }
        .status-confirmed { background: #b8daff; color: #004085; }
        .status-shipped { background: #c3e6cb; color: #155724; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f5c6cb; color: #721c24; }
        
        /* Alert */
        .alert {
            padding: 12px 20px;
            border-radius: 3px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; }
        
        /* Edit Form */
        .edit-form {
            background: white;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 60px; }
            .sidebar-header h2, .menu-item span { display: none; }
            .main-content { margin-left: 60px; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><?php echo $db['settings']['shop_name']; ?></h2>
            <p style="font-size: 12px;">Admin Panel</p>
        </div>
        
        <div class="sidebar-menu">
            <a href="?page=dashboard" class="menu-item <?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
            </a>
            <a href="?page=orders" class="menu-item <?php echo $page === 'orders' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i> <span>Orders</span>
                <?php if (count($unread_notifications) > 0): ?>
                    <span class="notification-badge"><?php echo count($unread_notifications); ?></span>
                <?php endif; ?>
            </a>
            <a href="?page=products" class="menu-item <?php echo $page === 'products' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> <span>Products</span>
            </a>
            <a href="?page=categories" class="menu-item <?php echo $page === 'categories' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> <span>Categories</span>
            </a>
            <a href="?page=users" class="menu-item <?php echo $page === 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> <span>Users</span>
            </a>
            <a href="?page=settings" class="menu-item <?php echo $page === 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> <span>Settings</span>
            </a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>
                    <?php
                    switch($page) {
                        case 'dashboard': echo 'Dashboard'; break;
                        case 'orders': echo 'Orders Management'; break;
                        case 'products': echo 'Products Management'; break;
                        case 'categories': echo 'Categories Management'; break;
                        case 'users': echo 'Users Management'; break;
                        case 'settings': echo 'Store Settings'; break;
                        default: echo 'Dashboard';
                    }
                    ?>
                </h1>
            </div>
            
            <div class="admin-actions">
                <!-- Notifications -->
                <div class="notifications">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <?php if (count($unread_notifications) > 0): ?>
                            <span class="notification-count"><?php echo count($unread_notifications); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="notification-dropdown">
                        <div class="notification-header">
                            <h3>Notifications</h3>
                            <?php if (count($unread_notifications) > 0): ?>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="mark_all_read" class="mark-read-btn">Mark all as read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-list">
                            <?php if (empty($db['notifications'])): ?>
                                <div style="padding: 20px; text-align: center; color: #999;">No notifications</div>
                            <?php else: ?>
                                <?php foreach (array_reverse($db['notifications']) as $nid => $notif): ?>
                                    <div class="notification-item <?php echo $notif['read'] ? '' : 'unread'; ?>">
                                        <div class="notification-icon-small">
                                            <i class="fas fa-shopping-cart"></i>
                                        </div>
                                        <div class="notification-content">
                                            <div class="notification-title">
                                                New Order #<?php echo substr($notif['order_id'], -8); ?>
                                            </div>
                                            <div style="font-size: 12px; margin-bottom: 3px;">
                                                <?php echo $notif['customer_name']; ?> - <?php echo $db['settings']['currency']; ?><?php echo $notif['amount']; ?>
                                            </div>
                                            <div class="notification-time">
                                                <?php 
                                                $diff = time() - $notif['time'];
                                                if ($diff < 60) echo 'Just now';
                                                elseif ($diff < 3600) echo floor($diff/60) . ' mins ago';
                                                elseif ($diff < 86400) echo floor($diff/3600) . ' hours ago';
                                                else echo date('d M', $notif['time']);
                                                ?>
                                            </div>
                                        </div>
                                        <?php if (!$notif['read']): ?>
                                            <form method="POST">
                                                <input type="hidden" name="notification_id" value="<?php echo $nid; ?>">
                                                <button type="submit" name="mark_notification_read" style="background: none; border: none; color: #999; cursor: pointer; font-size: 12px;">✓</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <form method="POST">
                    <button type="submit" name="logout" class="logout-btn">Logout</button>
                </form>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <!-- DASHBOARD -->
        <?php if ($page === 'dashboard'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <div class="value"><?php echo count($db['products']); ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Orders</h3>
                    <div class="value"><?php echo count($db['orders']); ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="value"><?php echo count($db['users']); ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="value"><?php echo $db['settings']['currency']; ?><?php 
                        $revenue = 0;
                        foreach ($db['orders'] as $order) {
                            if ($order['status'] === 'delivered') {
                                $revenue += $order['total'];
                            }
                        }
                        echo $revenue;
                    ?></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Recent Orders</h2>
                    <a href="?page=orders" class="btn">View All</a>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $recent = array_slice($db['orders'], -5, 5, true);
                        foreach (array_reverse($recent) as $oid => $order): 
                            $user = $db['users'][$order['user_id']] ?? ['name' => 'Unknown'];
                        ?>
                            <tr>
                                <td><?php echo $oid; ?></td>
                                <td><?php echo $user['name']; ?></td>
                                <td><?php echo $db['settings']['currency']; ?><?php echo $order['total']; ?></td>
                                <td><span class="status status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                <td><?php echo date('d M Y', $order['order_date']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Low Stock Products</h2>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Stock</th>
                            <th>Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($db['products'] as $pid => $p): ?>
                            <?php if ($p['stock'] < 10): ?>
                                <tr>
                                    <td><?php echo $p['name']; ?></td>
                                    <td style="color: #e74c3c;"><?php echo $p['stock']; ?></td>
                                    <td><?php echo $db['settings']['currency']; ?><?php echo $p['price']; ?></td>
                                    <td><a href="?page=products&edit_product=<?php echo $pid; ?>" class="btn btn-warning" style="font-size: 12px;">Update</a></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <!-- ORDERS MANAGEMENT -->
        <?php elseif ($page === 'orders'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>All Orders</h2>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($db['orders']) as $oid => $order): 
                            $user = $db['users'][$order['user_id']] ?? ['name' => 'Unknown', 'phone' => 'N/A'];
                        ?>
                            <tr>
                                <td><strong><?php echo $oid; ?></strong></td>
                                <td>
                                    <?php echo $user['name']; ?><br>
                                    <small><?php echo $user['phone']; ?></small>
                                </td>
                                <td><?php echo count($order['items']); ?> items</td>
                                <td><?php echo $db['settings']['currency']; ?><?php echo $order['total']; ?></td>
                                <td><?php echo strtoupper($order['payment_method']); ?></td>
                                <td>
                                    <span class="status status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', $order['order_date']); ?></td>
                                <td>
                                    <button class="btn btn-success" onclick="updateOrder('<?php echo $oid; ?>', '<?php echo $order['status']; ?>')">Update</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Update Order Modal -->
            <div id="updateOrderModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Update Order Status</h2>
                        <span class="close" onclick="closeModal('updateOrderModal')">&times;</span>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="order_id" id="order_id">
                        
                        <div class="form-group">
                            <label>Order Status</label>
                            <select name="status" id="order_status" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="update_order" class="btn">Update Status</button>
                    </form>
                </div>
            </div>
            
        <!-- PRODUCTS MANAGEMENT -->
        <?php elseif ($page === 'products'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Products</h2>
                    <button class="btn" onclick="openModal('addProductModal')">+ Add New Product</button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($db['products'] as $pid => $p): ?>
                            <tr>
                                <td><img src="<?php echo $p['image']; ?>" style="width: 50px; height: 50px; object-fit: contain;"></td>
                                <td><?php echo $p['name']; ?></td>
                                <td><?php echo $db['categories'][$p['category']]['name'] ?? 'N/A'; ?></td>
                                <td><?php echo $db['settings']['currency']; ?><?php echo $p['price']; ?></td>
                                <td><?php echo $p['stock']; ?></td>
                                <td>
                                    <a href="?page=products&edit_product=<?php echo $pid; ?>" class="btn btn-success" style="margin-right: 5px;">Edit</a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                        <button type="submit" name="delete_product" class="btn btn-danger" onclick="return confirm('Delete this product?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Edit Product Form - FIXED: Now working -->
            <?php if ($edit_product): ?>
            <div class="edit-form">
                <h3 style="margin-bottom: 20px;">Edit Product: <?php echo $edit_product['name']; ?></h3>
                <form method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                    
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" value="<?php echo $edit_product['name']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <?php foreach ($db['categories'] as $cid => $cat): ?>
                                <option value="<?php echo $cid; ?>" <?php echo ($edit_product['category'] == $cid) ? 'selected' : ''; ?>>
                                    <?php echo $cat['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Price (<?php echo $db['settings']['currency']; ?>)</label>
                        <input type="number" name="price" step="0.01" value="<?php echo $edit_product['price']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" value="<?php echo $edit_product['stock']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Image URL</label>
                        <input type="text" name="image" value="<?php echo $edit_product['image']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3"><?php echo $edit_product['description']; ?></textarea>
                    </div>
                    
                    <button type="submit" name="edit_product" class="btn btn-success">Update Product</button>
                    <a href="?page=products" class="btn" style="background: #95a5a6;">Cancel</a>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Add Product Modal -->
            <div id="addProductModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Add New Product</h2>
                        <span class="close" onclick="closeModal('addProductModal')">&times;</span>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Product Name</label>
                            <input type="text" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <?php foreach ($db['categories'] as $cid => $cat): ?>
                                    <option value="<?php echo $cid; ?>"><?php echo $cat['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Price (<?php echo $db['settings']['currency']; ?>)</label>
                            <input type="number" name="price" step="0.01" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Stock Quantity</label>
                            <input type="number" name="stock" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Image URL</label>
                            <input type="text" name="image" placeholder="https://example.com/image.jpg" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" name="add_product" class="btn">Add Product</button>
                    </form>
                </div>
            </div>
            
        <!-- CATEGORIES MANAGEMENT -->
        <?php elseif ($page === 'categories'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Categories</h2>
                    <button class="btn" onclick="openModal('addCategoryModal')">+ Add Category</button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($db['categories'] as $cid => $cat): 
                            $product_count = count(array_filter($db['products'], function($p) use ($cid) {
                                return $p['category'] === $cid;
                            }));
                        ?>
                            <tr>
                                <td><strong><?php echo $cat['name']; ?></strong></td>
                                <td><?php echo $cat['description']; ?></td>
                                <td><?php echo $product_count; ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="category_id" value="<?php echo $cid; ?>">
                                        <button type="submit" name="delete_category" class="btn btn-danger" onclick="return confirm('Delete this category?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Add Category Modal -->
            <div id="addCategoryModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Add Category</h2>
                        <span class="close" onclick="closeModal('addCategoryModal')">&times;</span>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Category Name</label>
                            <input type="text" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" name="add_category" class="btn">Add Category</button>
                    </form>
                </div>
            </div>
            
        <!-- USERS MANAGEMENT -->
        <?php elseif ($page === 'users'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Registered Users</h2>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Orders</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($db['users'] as $uid => $user): 
                            $order_count = count(array_filter($db['orders'], function($o) use ($uid) {
                                return $o['user_id'] === $uid;
                            }));
                        ?>
                            <tr>
                                <td><?php echo $user['name']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo $user['phone']; ?></td>
                                <td><?php echo $user['address'] ?: 'Not provided'; ?></td>
                                <td><?php echo $order_count; ?></td>
                                <td><?php echo date('d M Y', $user['joined']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <!-- SETTINGS -->
        <?php elseif ($page === 'settings'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Store Settings</h2>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Store Name</label>
                        <input type="text" name="shop_name" value="<?php echo $db['settings']['shop_name']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Store Email</label>
                        <input type="email" name="shop_email" value="<?php echo $db['settings']['shop_email']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Store Phone</label>
                        <input type="text" name="shop_phone" value="<?php echo $db['settings']['shop_phone']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Store Address</label>
                        <textarea name="shop_address" rows="3"><?php echo $db['settings']['shop_address']; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Currency Symbol</label>
                        <input type="text" name="currency" value="<?php echo $db['settings']['currency']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Shipping Charge (<?php echo $db['settings']['currency']; ?>)</label>
                        <input type="number" name="shipping_charge" value="<?php echo $db['settings']['shipping_charge']; ?>" step="0.01">
                    </div>
                    
                    <div class="form-group">
                        <label>Free Shipping Above (<?php echo $db['settings']['currency']; ?>)</label>
                        <input type="number" name="free_shipping_above" value="<?php echo $db['settings']['free_shipping_above']; ?>" step="0.01">
                    </div>
                    
                    <button type="submit" name="update_settings" class="btn">Update Settings</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Modal functions
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        // Update order modal
        function updateOrder(orderId, currentStatus) {
            document.getElementById('order_id').value = orderId;
            document.getElementById('order_status').value = currentStatus;
            openModal('updateOrderModal');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>
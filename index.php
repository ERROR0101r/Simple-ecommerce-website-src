<?php
session_start();
define('DB_FILE', 'store.json');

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
        'orders' => []
    ];
    file_put_contents(DB_FILE, json_encode($initial_data, JSON_PRETTY_PRINT));
}

function getDB() { return json_decode(file_get_contents(DB_FILE), true); }
function saveDB($data) { file_put_contents(DB_FILE, json_encode($data, JSON_PRETTY_PRINT)); }
function generateCode($l=8) { return substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, $l); }

$public_pages = ['login', 'signup'];
$current_page = isset($_GET['page']) ? $_GET['page'] : 'login';

if (!isset($_SESSION['user_id']) && !in_array($current_page, $public_pages)) {
    header("Location: index.php?page=login");
    exit;
}

if (isset($_SESSION['user_id']) && in_array($current_page, $public_pages)) {
    header("Location: index.php?page=home");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (isset($_POST['login'])) {
        $email = $_POST['email'];
        $password = md5($_POST['password']);
        $found = false;
        
        foreach ($db['users'] as $uid => $user) {
            if ($user['email'] === $email && $user['password'] === $password) {
                $_SESSION['user'] = $user;
                $_SESSION['user_id'] = $uid;
                $found = true;
                header("Location: index.php?page=home");
                exit;
            }
        }
        
        if (!$found) {
            $error = "Invalid email or password!";
        }
    }
    
    if (isset($_POST['signup'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = $_POST['password'];
        
        $errors = [];
        
        if (strlen($name) < 3) {
            $errors[] = "Name must be at least 3 characters";
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        foreach ($db['users'] as $user) {
            if ($user['email'] === $email) {
                $errors[] = "Email already registered";
                break;
            }
        }
        
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($clean_phone) < 10 || strlen($clean_phone) > 12) {
            $errors[] = "Please enter a valid 10 digit phone number";
        } else {
            $phone = substr($clean_phone, -10);
        }
        
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters";
        }
        
        if (empty($errors)) {
            $uid = 'USR' . generateCode(6);
            $db['users'][$uid] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => md5($password),
                'address' => '',
                'city' => '',
                'pincode' => '',
                'joined' => time()
            ];
            saveDB($db);
            
            $_SESSION['user'] = $db['users'][$uid];
            $_SESSION['user_id'] = $uid;
            header("Location: index.php?page=home");
            exit;
        }
    }
    
    if (isset($_POST['add_to_cart'])) {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $_SESSION['cart'][$product_id] = $quantity;
        header("Location: index.php?page=cart");
        exit;
    }
    
    if (isset($_POST['update_cart'])) {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        if ($quantity > 0) {
            $_SESSION['cart'][$product_id] = $quantity;
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
        header("Location: index.php?page=cart");
        exit;
    }
    
    if (isset($_POST['place_order'])) {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?page=login");
            exit;
        }
        
        $order_id = 'ORD' . generateCode(8);
        $items = [];
        $subtotal = 0;
        
        foreach ($_SESSION['cart'] as $pid => $qty) {
            $product = $db['products'][$pid];
            $price = $product['price'];
            $subtotal += $price * $qty;
            $items[] = [
                'product_id' => $pid,
                'name' => $product['name'],
                'price' => $price,
                'quantity' => $qty
            ];
        }
        
        $shipping = $subtotal >= $db['settings']['free_shipping_above'] ? 0 : $db['settings']['shipping_charge'];
        $total = $subtotal + $shipping;
        
        $db['orders'][$order_id] = [
            'user_id' => $_SESSION['user_id'],
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $total,
            'address' => $_POST['address'],
            'city' => $_POST['city'],
            'pincode' => $_POST['pincode'],
            'phone' => $_POST['phone'],
            'status' => 'pending',
            'payment_method' => $_POST['payment_method'],
            'order_date' => time(),
            'delivery_date' => null
        ];
        
        saveDB($db);
        unset($_SESSION['cart']);
        header("Location: index.php?page=order&id=$order_id");
        exit;
    }
    
    if (isset($_POST['logout'])) {
        session_destroy();
        header("Location: index.php?page=login");
        exit;
    }
}

$db = getDB();
$settings = $db['settings'];
$page = isset($_GET['page']) ? $_GET['page'] : (isset($_SESSION['user_id']) ? 'home' : 'login');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo $settings['shop_name']; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        body { background: #f5f5f5; padding-bottom: 70px; min-height: 100vh; position: relative; }
        header { background: #2874f0; color: white; padding: 8px 0; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 12px; }
        .header-inner { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .logo { font-size: 18px; font-weight: bold; color: white; text-decoration: none; white-space: nowrap; }
        .search-box { flex: 1; max-width: 300px; }
        .search-box input { width: 100%; padding: 8px 12px; border: none; border-radius: 4px; font-size: 14px; }
        .header-links { display: flex; gap: 12px; align-items: center; }
        .header-links a, .header-links span { color: white; text-decoration: none; font-size: 13px; white-space: nowrap; }
        .header-links button { background: none; border: none; color: white; cursor: pointer; font-size: 13px; }
        main { padding: 12px 0; }
        .products-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
        .product-card { background: white; border-radius: 8px; padding: 12px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); transition: 0.2s; }
        .product-image { height: 120px; text-align: center; margin-bottom: 8px; }
        .product-image img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .product-name { font-weight: 500; margin-bottom: 4px; font-size: 14px; line-height: 1.3; height: 36px; overflow: hidden; }
        .product-price { color: #2874f0; font-size: 16px; font-weight: bold; margin-bottom: 8px; }
        .product-category { color: #666; font-size: 11px; margin-bottom: 4px; }
        .add-to-cart { width: 100%; padding: 8px; background: #fb641b; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 500; }
        .categories-scroll { overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; padding: 8px 0 16px; margin-bottom: 8px; scrollbar-width: none; }
        .categories-scroll::-webkit-scrollbar { display: none; }
        .category-chip { display: inline-block; padding: 8px 16px; background: white; border: 1px solid #ddd; border-radius: 30px; text-decoration: none; color: #333; margin-right: 8px; font-size: 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .category-chip:hover { background: #2874f0; color: white; }
        .cart-table { width: 100%; background: white; border-radius: 8px; overflow: hidden; font-size: 14px; }
        .cart-table th { background: #f5f5f5; padding: 10px; text-align: left; font-size: 13px; }
        .cart-table td { padding: 12px 10px; border-bottom: 1px solid #ddd; }
        .cart-table input[type="number"] { width: 50px; padding: 5px; }
        .auth-container { min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .form-container { max-width: 400px; width: 100%; background: white; padding: 30px 25px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .form-container h2 { margin-bottom: 25px; font-size: 24px; color: #333; text-align: center; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 14px; color: #555; font-weight: 500; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; transition: border 0.3s; }
        .form-group input:focus { border-color: #2874f0; outline: none; }
        .btn { padding: 14px 20px; background: #2874f0; color: white; border: none; border-radius: 8px; cursor: pointer; width: 100%; font-size: 16px; font-weight: 600; margin-top: 10px; }
        .btn:hover { background: #1a5dc7; }
        .auth-footer { text-align: center; margin-top: 20px; font-size: 14px; color: #666; }
        .auth-footer a { color: #2874f0; text-decoration: none; font-weight: 500; }
        .error-box { background: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border-left: 3px solid #c62828; }
        .order-card { background: white; border-radius: 8px; padding: 15px; margin-bottom: 12px; border-left: 3px solid #2874f0; font-size: 14px; }
        .order-status { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 500; }
        .status-pending { background: #ffeeba; color: #856404; }
        .status-confirmed { background: #b8daff; color: #004085; }
        .status-shipped { background: #c3e6cb; color: #155724; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f5c6cb; color: #721c24; }
        .bottom-nav { position: fixed; bottom: 0; left: 0; width: 100%; background: white; display: flex; justify-content: space-around; align-items: center; padding: 8px 0 12px; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); z-index: 1000; border-top: 1px solid #eee; }
        .nav-item { display: flex; flex-direction: column; align-items: center; text-decoration: none; color: #666; font-size: 11px; gap: 4px; flex: 1; }
        .nav-item i { font-size: 20px; }
        .nav-item.active { color: #2874f0; }
        .empty-state { text-align: center; padding: 40px 20px; background: white; border-radius: 8px; }
        .empty-state i { font-size: 48px; color: #ccc; margin-bottom: 15px; }
        footer { background: #172337; color: white; padding: 20px 0; text-align: center; font-size: 12px; margin-top: 20px; }
        @media (max-width: 480px) {
            .logo { font-size: 16px; }
            .header-links a, .header-links span { font-size: 12px; }
            .search-box { max-width: 160px; }
            .products-grid { gap: 8px; }
            .product-card { padding: 8px; }
            .product-image { height: 100px; }
        }
    </style>
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <header>
        <div class="container">
            <div class="header-inner">
                <a href="index.php?page=home" class="logo"><?php echo $settings['shop_name']; ?></a>
                <div class="search-box">
                    <form method="GET">
                        <input type="hidden" name="page" value="home">
                        <input type="text" name="search" placeholder="Search..." value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                    </form>
                </div>
                <div class="header-links">
                    <span><?php echo explode(' ', $_SESSION['user']['name'])[0]; ?></span>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="logout"><i class="fas fa-sign-out-alt"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </header>
    <?php endif; ?>
    
    <main>
        <div class="container">
            <?php if (isset($error)): ?>
                <div class="error-box"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="error-box">
                    <?php foreach ($errors as $err): ?>
                        <div>• <?php echo $err; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php
            if ($page === 'login'): ?>
                <div class="auth-container">
                    <div class="form-container">
                        <h2>Welcome Back</h2>
                        <form method="POST">
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" placeholder="Enter your email" required>
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" name="password" placeholder="Enter password" required>
                            </div>
                            <button type="submit" name="login" class="btn">Login</button>
                            <div class="auth-footer">
                                Don't have an account? <a href="index.php?page=signup">Sign up here</a>
                            </div>
                        </form>
                    </div>
                </div>
                
            <?php 
            elseif ($page === 'signup'): ?>
                <div class="auth-container">
                    <div class="form-container">
                        <h2>Create Account</h2>
                        <form method="POST">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="name" placeholder="Enter your full name" required>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" placeholder="Enter your email" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="phone" placeholder="10 digit mobile number" required>
                                <small style="color: #666; font-size: 12px;">Enter 10 digit number (e.g., 9876543210)</small>
                            </div>
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" name="password" placeholder="Minimum 6 characters" required>
                            </div>
                            <button type="submit" name="signup" class="btn">Sign Up</button>
                            <div class="auth-footer">
                                Already have an account? <a href="index.php?page=login">Login here</a>
                            </div>
                        </form>
                    </div>
                </div>
                
            <?php 
            elseif ($page === 'home'): 
                $products = $db['products'];
                if (isset($_GET['search'])) {
                    $search = $_GET['search'];
                    $products = array_filter($products, function($p) use ($search) {
                        return stripos($p['name'], $search) !== false;
                    });
                }
            ?>
                <div class="categories-scroll">
                    <a href="index.php?page=home" class="category-chip">All</a>
                    <?php foreach ($db['categories'] as $cid => $cat): ?>
                        <a href="index.php?page=category&id=<?php echo $cid; ?>" class="category-chip"><?php echo $cat['name']; ?></a>
                    <?php endforeach; ?>
                </div>
                
                <h2 style="margin-bottom: 12px; font-size: 18px;">All Products</h2>
                
                <div class="products-grid">
                    <?php if (empty($products)): ?>
                        <div style="grid-column: span 2; text-align: center; padding: 40px;">
                            <p>No products found</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php foreach ($products as $pid => $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                            </div>
                            <div class="product-category"><?php echo $db['categories'][$product['category']]['name'] ?? 'General'; ?></div>
                            <div class="product-name"><?php echo $product['name']; ?></div>
                            <div class="product-price"><?php echo $settings['currency']; ?><?php echo $product['price']; ?></div>
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="add_to_cart" class="add-to-cart">Add to Cart</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                
            <?php 
            elseif ($page === 'category' && isset($_GET['id'])):
                $cat_id = $_GET['id'];
                $cat = $db['categories'][$cat_id];
                $products = array_filter($db['products'], function($p) use ($cat_id) {
                    return $p['category'] === $cat_id;
                });
            ?>
                <h2 style="margin-bottom: 15px; font-size: 20px;"><?php echo $cat['name']; ?></h2>
                
                <div class="products-grid">
                    <?php foreach ($products as $pid => $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                            </div>
                            <div class="product-name"><?php echo $product['name']; ?></div>
                            <div class="product-price"><?php echo $settings['currency']; ?><?php echo $product['price']; ?></div>
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="add_to_cart" class="add-to-cart">Add to Cart</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                
            <?php 
            elseif ($page === 'cart'): ?>
                <h2 style="margin-bottom: 15px; font-size: 20px;">Shopping Cart</h2>
                
                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <p style="margin-bottom: 15px;">Your cart is empty</p>
                        <a href="index.php?page=home" class="btn" style="display: inline-block; width: auto; padding: 10px 25px;">Shop Now</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = 0;
                                foreach ($_SESSION['cart'] as $pid => $qty): 
                                    $product = $db['products'][$pid];
                                    $subtotal = $product['price'] * $qty;
                                    $total += $subtotal;
                                ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <img src="<?php echo $product['image']; ?>" style="width: 40px; height: 40px; object-fit: contain;">
                                                <span style="font-size: 13px;"><?php echo substr($product['name'], 0, 15); ?>..</span>
                                            </div>
                                        </td>
                                        <td><?php echo $settings['currency']; ?><?php echo $product['price']; ?></td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                                <input type="number" name="quantity" value="<?php echo $qty; ?>" min="0" style="width: 50px; padding: 5px;">
                                                <button type="submit" name="update_cart" style="padding: 5px 8px; background: #2874f0; color: white; border: none; border-radius: 3px; font-size: 12px;">✓</button>
                                            </form>
                                        </td>
                                        <td><?php echo $settings['currency']; ?><?php echo $subtotal; ?></td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                                <input type="hidden" name="quantity" value="0">
                                                <button type="submit" name="update_cart" style="background: none; border: none; color: red; font-size: 16px;">×</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div style="background: white; padding: 20px; border-radius: 8px; margin-top: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Subtotal:</span>
                            <span><?php echo $settings['currency']; ?><?php echo $total; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span>Shipping:</span>
                            <span><?php echo $settings['currency']; ?><?php echo $total >= $settings['free_shipping_above'] ? 0 : $settings['shipping_charge']; ?></span>
                        </div>
                        <hr style="margin: 12px 0;">
                        <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: bold;">
                            <span>Total:</span>
                            <span><?php echo $settings['currency']; ?><?php echo $total + ($total >= $settings['free_shipping_above'] ? 0 : $settings['shipping_charge']); ?></span>
                        </div>
                        <a href="index.php?page=checkout" class="btn" style="margin-top: 20px;">Proceed to Checkout</a>
                    </div>
                <?php endif; ?>
                
            <?php 
            elseif ($page === 'checkout'): 
                if (!isset($_SESSION['user_id'])) {
                    header("Location: index.php?page=login");
                    exit;
                }
                $user = $_SESSION['user'];
            ?>
                <h2 style="margin-bottom: 15px; font-size: 20px;">Checkout</h2>
                
                <div style="background: white; padding: 20px; border-radius: 8px;">
                    <form method="POST">
                        <h3 style="margin-bottom: 15px;">Shipping Address</h3>
                        
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" required><?php echo $user['address']; ?></textarea>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div class="form-group">
                                <label>City</label>
                                <input type="text" name="city" value="<?php echo $user['city']; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Pincode</label>
                                <input type="text" name="pincode" value="<?php echo $user['pincode']; ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" value="<?php echo $user['phone']; ?>" required>
                        </div>
                        
                        <h3 style="margin: 20px 0 15px;">Payment Method</h3>
                        
                        <div class="form-group">
                            <select name="payment_method" required>
                                <option value="cod">Cash on Delivery</option>
                                <option value="card">Credit/Debit Card</option>
                                <option value="upi">UPI</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="place_order" class="btn">Place Order</button>
                    </form>
                </div>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 15px;">
                    <h4 style="margin-bottom: 10px;">Order Summary</h4>
                    <?php 
                    $subtotal = 0;
                    foreach ($_SESSION['cart'] as $pid => $qty): 
                        $product = $db['products'][$pid];
                        $subtotal += $product['price'] * $qty;
                    ?>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 13px;">
                            <span><?php echo $product['name']; ?> x<?php echo $qty; ?></span>
                            <span><?php echo $settings['currency']; ?><?php echo $product['price'] * $qty; ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr style="margin: 10px 0;">
                    <div style="display: flex; justify-content: space-between; font-weight: bold;">
                        <span>Total:</span>
                        <span><?php echo $settings['currency']; ?><?php echo $subtotal + ($subtotal >= $settings['free_shipping_above'] ? 0 : $settings['shipping_charge']); ?></span>
                    </div>
                </div>
                
            <?php 
            elseif ($page === 'order' && isset($_GET['id'])):
                $order_id = $_GET['id'];
                $order = $db['orders'][$order_id] ?? null;
                
                if (!$order || $order['user_id'] !== $_SESSION['user_id']) {
                    echo "<p>Order not found</p>";
                } else {
            ?>
                <div style="text-align: center; background: white; padding: 40px 20px; border-radius: 12px;">
                    <i class="fas fa-check-circle" style="font-size: 60px; color: #28a745; margin-bottom: 15px;"></i>
                    <h2 style="color: #28a745; margin-bottom: 10px;">Order Placed!</h2>
                    <p style="margin-bottom: 10px;">Order ID: <strong><?php echo $order_id; ?></strong></p>
                    <p style="margin-bottom: 20px;">Total: <strong><?php echo $settings['currency']; ?><?php echo $order['total']; ?></strong></p>
                    <p style="margin-bottom: 30px;">We'll notify you when it ships.</p>
                    <a href="index.php?page=home" class="btn" style="display: inline-block; width: auto; padding: 12px 30px;">Continue Shopping</a>
                </div>
            <?php } ?>
            
            <?php 
            elseif ($page === 'orders' && isset($_SESSION['user_id'])):
                $user_orders = array_filter($db['orders'], function($o) {
                    return $o['user_id'] === $_SESSION['user_id'];
                });
            ?>
                <h2 style="margin-bottom: 15px; font-size: 20px;">My Orders</h2>
                
                <?php if (empty($user_orders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p style="margin-bottom: 15px;">No orders yet</p>
                        <a href="index.php?page=home" class="btn" style="display: inline-block; width: auto; padding: 10px 25px;">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <?php foreach (array_reverse($user_orders) as $oid => $order): ?>
                        <div class="order-card">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <span style="font-weight: bold;">#<?php echo substr($oid, -8); ?></span>
                                <span class="order-status status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span>
                            </div>
                            
                            <?php foreach ($order['items'] as $item): ?>
                                <div style="display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0;">
                                    <span><?php echo $item['name']; ?> x<?php echo $item['quantity']; ?></span>
                                    <span><?php echo $settings['currency']; ?><?php echo $item['price'] * $item['quantity']; ?></span>
                                </div>
                            <?php endforeach; ?>
                            
                            <hr style="margin: 10px 0;">
                            
                            <div style="display: flex; justify-content: space-between; font-weight: bold;">
                                <span>Total: <?php echo $settings['currency']; ?><?php echo $order['total']; ?></span>
                                <span style="font-size: 12px; color: #666;"><?php echo date('d M', $order['order_date']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="bottom-nav">
        <a href="index.php?page=home" class="nav-item <?php echo $page === 'home' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="index.php?page=cart" class="nav-item <?php echo $page === 'cart' ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Cart <?php echo isset($_SESSION['cart']) ? '('.count($_SESSION['cart']).')' : ''; ?></span>
        </a>
        <a href="index.php?page=orders" class="nav-item <?php echo $page === 'orders' ? 'active' : ''; ?>">
            <i class="fas fa-box"></i>
            <span>Orders</span>
        </a>
        <a href="#" class="nav-item" onclick="document.querySelector('.search-box input').focus(); return false;">
            <i class="fas fa-search"></i>
            <span>Search</span>
        </a>
    </div>
    <?php endif; ?>
    
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo $settings['shop_name']; ?></p>
            <p style="margin-top: 5px;"><?php echo $settings['shop_phone']; ?> | <?php echo $settings['shop_email']; ?></p>
        </div>
    </footer>
    
    <script>
        function focusSearch() {
            document.querySelector('.search-box input').focus();
        }
    </script>
</body>
</html>
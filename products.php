<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Initialize cart in session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Initialize wishlist in session if not exists
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle add to cart requests
if ($_POST && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    
    try {
        // Get product details from database
        $stmt = $db->prepare("SELECT id, name, price, image_url, stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && $product['stock_quantity'] > 0) {
            // Check if product already in cart
            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] == $product_id) {
                    if ($item['quantity'] < $product['stock_quantity']) {
                        $item['quantity'] += 1;
                        $found = true;
                        $_SESSION['cart_message'] = "Product quantity updated in cart!";
                    } else {
                        $_SESSION['cart_error'] = "Maximum stock limit reached for this product!";
                    }
                    break;
                }
            }
            
            // If not found, add new item
            if (!$found) {
                $_SESSION['cart'][] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image_url'],
                    'quantity' => 1
                ];
                $_SESSION['cart_message'] = "Product added to cart successfully!";
            }
        } else {
            $_SESSION['cart_error'] = "Product not available or out of stock!";
        }
    } catch (PDOException $e) {
        $_SESSION['cart_error'] = "Error adding product to cart!";
    }
    
    header("Location: products.php");
    exit;
}

// Handle add to wishlist requests
if ($_POST && isset($_POST['add_to_wishlist'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['cart_error'] = "Please login to add items to wishlist!";
        header("Location: products.php");
        exit;
    }
    
    $product_id = $_POST['product_id'];
    
    try {
        // Get product details from database
        $stmt = $db->prepare("SELECT id, name, price, image_url FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            // Check if product already in wishlist
            $found = false;
            foreach ($_SESSION['wishlist'] as $item) {
                if ($item['id'] == $product_id) {
                    $found = true;
                    break;
                }
            }
            
            // If not found, add to wishlist
            if (!$found) {
                $_SESSION['wishlist'][] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image_url']
                ];
                $_SESSION['cart_message'] = "Product added to wishlist!";
            } else {
                $_SESSION['cart_error'] = "Product already in wishlist!";
            }
        } else {
            $_SESSION['cart_error'] = "Product not found!";
        }
    } catch (PDOException $e) {
        $_SESSION['cart_error'] = "Error adding product to wishlist!";
    }
    
    header("Location: products.php");
    exit;
}

// Handle buy now requests
if ($_POST && isset($_POST['buy_now'])) {
    $product_id = $_POST['product_id'];
    
    try {
        // Get product details from database
        $stmt = $db->prepare("SELECT id, name, price, image_url, stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && $product['stock_quantity'] > 0) {
            // Clear cart and add only this product
            $_SESSION['cart'] = [[
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image_url'],
                'quantity' => 1
            ]];
            
            // Redirect to checkout
            header("Location: checkout.php");
            exit;
        } else {
            $_SESSION['cart_error'] = "Product not available or out of stock!";
            header("Location: products.php");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['cart_error'] = "Error processing your request!";
        header("Location: products.php");
        exit;
    }
}

// Get all products with categories
$products = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.stock_quantity > 0
    ORDER BY p.is_featured DESC, p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$categories = $db->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

// Handle search and filter
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

if ($search || $category_filter) {
    $query = "SELECT p.*, c.name as category_name FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.stock_quantity > 0";
    
    $params = [];
    
    if ($search) {
        $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($category_filter) {
        $query .= " AND p.category_id = ?";
        $params[] = $category_filter;
    }
    
    $query .= " ORDER BY p.is_featured DESC, p.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calculate cart count for display
$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += $item['quantity'];
}

// Calculate wishlist count for display
$wishlist_count = count($_SESSION['wishlist']);

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Products - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8B4513;
            --secondary: #2E8B57;
            --accent: #FF69B4;
            --light: #F5F5DC;
            --dark: #2F4F4F;
            --text: #333;
            --border: #D2B48C;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #F5F5DC 0%, #FFF8DC 100%);
            color: var(--text);
            min-height: 100vh;
        }
        
        .header {
            background: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        } 
        .logo img{
            width: 70px;
            height: 70px;
            border: 3px solid var(--pink);
            border-radius: 50%;
            object-fit: cover;
        }


        
        .nav-links {
            display: flex;
            gap: 30px;
            list-style: none;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .nav-links a:hover {
            color: var(--primary);
        }
        
        .user-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .cart-icon, .wishlist-icon {
            position: relative;
            font-size: 1.2rem;
            color: var(--primary);
            text-decoration: none;
        }
        
        .cart-count, .wishlist-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--accent);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .page-title h1 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .search-box, .category-filter {
            flex: 1;
            min-width: 200px;
        }
        
        .search-box input, .category-filter select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--light);
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 3px solid var(--accent);
        }
        
        .product-content {
            padding: 20px;
        }
        
        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .product-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
            flex: 1;
        }
        
        .featured-badge {
            background: linear-gradient(135deg, var(--accent) 0%, #FF1493 100%);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .product-description {
            color: var(--dark);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-price {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .current-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .original-price {
            font-size: 1rem;
            color: var(--dark);
            text-decoration: line-through;
            opacity: 0.7;
        }
        
        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-top: 10px;
            border-top: 1px solid var(--border);
        }
        
        .category-badge {
            background: var(--light);
            color: var(--primary);
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .stock-info {
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .stock-good {
            color: var(--success);
        }
        
        .stock-low {
            color: var(--warning);
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary) 0%, #3CB371 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.3);
        }
        
        .btn-accent {
            background: linear-gradient(135deg, var(--accent) 0%, #FF1493 100%);
            color: white;
        }
        
        .btn-accent:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 105, 180, 0.3);
        }
        
        .btn-wishlist {
            background: transparent;
            border: 2px solid var(--accent);
            color: var(--accent);
            padding: 10px;
            flex: 0 0 auto;
        }
        
        .btn-wishlist:hover {
            background: var(--accent);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 105, 180, 0.3);
        }
        
        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            grid-column: 1 / -1;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        /* Messages */
        .message {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .message.success {
            background: var(--success);
        }
        
        .message.error {
            background: var(--danger);
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .btn-wishlist {
                flex: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Messages -->
    <?php if (isset($_SESSION['cart_message'])): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i> <?php echo $_SESSION['cart_message']; ?>
        </div>
        <?php unset($_SESSION['cart_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['cart_error'])): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['cart_error']; ?>
        </div>
        <?php unset($_SESSION['cart_error']); ?>
    <?php endif; ?>

    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">
            <img src="logo.jpg" alt="Floral Bloom Logo">   
                Floral Bloom
            </a>
            
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php" style="color: var(--primary);">Products</a></li>
                <li><a href="wishlist.php">Wishlist</a></li>
            </ul>
            
            <div class="user-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="user/profile.php" class="user-profile">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                    </a>
                <?php else: ?>
                    <a href="index.php" class="login-btn">Login</a>
                <?php endif; ?>
                
                <a href="wishlist.php" class="wishlist-icon">
                    <i class="fas fa-heart"></i>
                    <?php if ($wishlist_count > 0): ?>
                        <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <div class="page-title">
            <h1>Our Beautiful Collection</h1>
            <p>Discover our handpicked selection of fresh flowers and arrangements</p>
        </div>

        <!-- Filters -->
        <form method="GET" class="filters">
            <div class="search-box">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="category-filter">
                <select name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: auto; padding: 12px 24px;">
                <i class="fas fa-filter"></i> Apply Filters
            </button>
            <?php if ($search || $category_filter): ?>
                <a href="products.php" class="btn" style="width: auto; padding: 12px 24px; background: var(--light); color: var(--dark);">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
            <?php endif; ?>
        </form>

        <!-- Products Grid -->
        <div class="products-grid">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>No Products Found</h3>
                    <p>Try adjusting your search or filter criteria</p>
                    <a href="products.php" class="btn btn-primary" style="width: auto; margin-top: 20px;">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/300x200/F5F5DC/8B4513?text=Floral+Bloom'; ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="product-image"
                         onerror="this.src='https://via.placeholder.com/300x200/F5F5DC/8B4513?text=Floral+Bloom'">
                    
                    <div class="product-content">
                        <div class="product-header">
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <?php if ($product['is_featured']): ?>
                                <span class="featured-badge">Featured</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-description">
                            <?php echo htmlspecialchars($product['description']); ?>
                        </div>
                        
                        <div class="product-price">
                            <span class="current-price">$<?php echo number_format($product['price'], 2); ?></span>
                            <?php if ($product['original_price'] > $product['price']): ?>
                                <span class="original-price">$<?php echo number_format($product['original_price'], 2); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-meta">
                            <span class="category-badge"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <span class="stock-info <?php echo $product['stock_quantity'] < 10 ? 'stock-low' : 'stock-good'; ?>">
                                <?php echo $product['stock_quantity']; ?> in stock
                            </span>
                        </div>
                        
                        <div class="product-actions">
                            <!-- Wishlist Button -->
                            <form method="POST" class="wishlist-form">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <button type="submit" name="add_to_wishlist" class="btn btn-wishlist" title="Add to Wishlist">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </form>
                            
                            <!-- Add to Cart Button -->
                            <form method="POST" class="cart-form">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <button type="submit" name="add_to_cart" class="btn btn-primary" 
                                        <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                            </form>
                            
                            <!-- Buy Now Button -->
                            <form method="POST" class="buynow-form">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <button type="submit" name="buy_now" class="btn btn-accent"
                                        <?php echo $product['stock_quantity'] == 0 ? 'disabled' : ''; ?>>
                                    <i class="fas fa-bolt"></i> Buy Now
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // Auto-hide messages after 3 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => message.remove(), 300);
            });
        }, 3000);

        // Add slideOut animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Handle wishlist form submissions
        document.addEventListener('DOMContentLoaded', function() {
            const wishlistForms = document.querySelectorAll('.wishlist-form');
            
            wishlistForms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    <?php if (!$isLoggedIn): ?>
                        e.preventDefault();
                        alert('Please login to add items to your wishlist.');
                        window.location.href = 'login.php';
                        return;
                    <?php endif; ?>
                    
                    // Form will submit normally for logged-in users
                });
            });
            
            // Add button animation on click
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!this.disabled) {
                        this.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            this.style.transform = '';
                        }, 150);
                    }
                });
            });
        });
    </script>
</body>
</html>
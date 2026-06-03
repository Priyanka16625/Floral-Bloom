<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle remove from wishlist
if ($_POST && isset($_POST['remove_from_wishlist'])) {
    $product_id = $_POST['product_id'];
    
    // Remove item from wishlist
    foreach ($_SESSION['wishlist'] as $key => $item) {
        if ($item['id'] == $product_id) {
            unset($_SESSION['wishlist'][$key]);
            $_SESSION['wishlist_success'] = "Product removed from wishlist!";
            break;
        }
    }
    // Reindex array
    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
    
    header("Location: wishlist.php");
    exit;
}

// Handle move to cart
if ($_POST && isset($_POST['move_to_cart'])) {
    $product_id = $_POST['product_id'];
    
    // Find product in wishlist
    $wishlist_item = null;
    foreach ($_SESSION['wishlist'] as $key => $item) {
        if ($item['id'] == $product_id) {
            $wishlist_item = $item;
            // Remove from wishlist
            unset($_SESSION['wishlist'][$key]);
            break;
        }
    }
    
    if ($wishlist_item) {
        // Check if product already in cart
        $found = false;
        foreach ($_SESSION['cart'] as &$cart_item) {
            if ($cart_item['id'] == $product_id) {
                $cart_item['quantity'] += 1;
                $found = true;
                break;
            }
        }
        
        // If not found, add to cart
        if (!$found) {
            $_SESSION['cart'][] = [
                'id' => $wishlist_item['id'],
                'name' => $wishlist_item['name'],
                'price' => $wishlist_item['price'],
                'image' => $wishlist_item['image'],
                'quantity' => 1
            ];
        }
        
        $_SESSION['cart_success'] = "Product moved to cart!";
        $_SESSION['wishlist_success'] = "Product moved to cart!";
    }
    
    header("Location: wishlist.php");
    exit;
}

// Get wishlist items with product details
$wishlist_items = [];
if (isset($_SESSION['wishlist'])) {
    foreach ($_SESSION['wishlist'] as $item) {
        $product_id = $item['id'];
        $product_query = $db->prepare("SELECT * FROM products WHERE id = ?");
        $product_query->execute([$product_id]);
        $product = $product_query->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            $wishlist_items[] = [
                'id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image_url'],
                'description' => $product['description'],
                'stock_quantity' => $product['stock_quantity']
            ];
        } else {
            // Remove invalid product from wishlist
            foreach ($_SESSION['wishlist'] as $key => $wishlist_item) {
                if ($wishlist_item['id'] == $product_id) {
                    unset($_SESSION['wishlist'][$key]);
                    break;
                }
            }
        }
    }
    // Reindex array after removal
    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
}

// Calculate cart count for display
$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Floral Bloom</title>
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
        
        .cart-icon {
            position: relative;
            font-size: 1.2rem;
            color: var(--primary);
            text-decoration: none;
        }
        
        .cart-count {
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
        
        .wishlist-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .wishlist-items {
            display: grid;
            gap: 20px;
        }
        
        .wishlist-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border: 2px solid var(--light);
            border-radius: 10px;
            gap: 20px;
            transition: all 0.3s ease;
        }
        
        .wishlist-item:hover {
            border-color: var(--accent);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 105, 180, 0.1);
        }
        
        .wishlist-item-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid var(--border);
        }
        
        .wishlist-item-details {
            flex: 1;
        }
        
        .wishlist-item-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .wishlist-item-description {
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1.5;
        }
        
        .wishlist-item-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .stock-info {
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .stock-good {
            color: var(--secondary);
        }
        
        .stock-low {
            color: #ffc107;
        }
        
        .stock-out {
            color: #dc3545;
        }
        
        .wishlist-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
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
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .empty-wishlist {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-wishlist i {
            font-size: 4rem;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        .continue-shopping {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .success-message {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .wishlist-item {
                flex-direction: column;
                text-align: center;
            }
            
            .wishlist-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <i class="fas fa-seedling"></i>
               
                Floral Bloom
             </a>
            
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="wishlist.php" style="color: var(--primary);">Wishlist</a></li>
                <li><a href="cart.php">Cart</a></li>
            </ul>
            
            <div class="user-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="user/profile.php" class="user-profile">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                <?php endif; ?>
                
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
            <h1>My Wishlist</h1>
            <p>Save your favorite products for later</p>
        </div>

        <div class="wishlist-container">
            <?php if (isset($_SESSION['wishlist_success'])): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['wishlist_success']; ?>
                </div>
                <?php unset($_SESSION['wishlist_success']); ?>
            <?php endif; ?>

            <?php if (empty($wishlist_items)): ?>
                <div class="empty-wishlist">
                    <i class="fas fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Add some beautiful flowers to your wishlist!</p>
                    <a href="products.php" class="continue-shopping">
                        <i class="fas fa-shopping-bag"></i> Explore Products
                    </a>
                </div>
            <?php else: ?>
                <div class="wishlist-items">
                    <?php foreach ($wishlist_items as $item): 
                        $is_in_stock = $item['stock_quantity'] > 0;
                        $stock_class = $is_in_stock ? ($item['stock_quantity'] < 10 ? 'stock-low' : 'stock-good') : 'stock-out';
                    ?>
                    <div class="wishlist-item">
                        <img src="<?php echo $item['image'] ?: 'https://via.placeholder.com/120x120/F5F5DC/8B4513?text=Floral+Bloom'; ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>" 
                             class="wishlist-item-image">
                        
                        <div class="wishlist-item-details">
                            <div class="wishlist-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <?php if (!empty($item['description'])): ?>
                                <div class="wishlist-item-description">
                                    <?php echo htmlspecialchars(substr($item['description'], 0, 100)); ?>...
                                </div>
                            <?php endif; ?>
                            <div class="wishlist-item-price">$<?php echo number_format($item['price'], 2); ?></div>
                            <div class="stock-info <?php echo $stock_class; ?>">
                                <?php if ($is_in_stock): ?>
                                    <?php echo $item['stock_quantity']; ?> in stock
                                <?php else: ?>
                                    Out of stock
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="wishlist-actions">
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" name="move_to_cart" class="btn btn-primary" <?php echo !$is_in_stock ? 'disabled' : ''; ?>>
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" name="remove_from_wishlist" class="btn btn-danger">
                                    <i class="fas fa-trash"></i> Remove
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // Auto-hide success message after 3 seconds
        setTimeout(() => {
            const successMessage = document.querySelector('.success-message');
            if (successMessage) {
                successMessage.style.display = 'none';
            }
        }, 3000);
    </script>
</body>
</html>
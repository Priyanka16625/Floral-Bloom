<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get user orders
$user_id = $_SESSION['user_id'];
$orders_query = $db->prepare("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity) as total_quantity
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.created_at DESC
");
$orders_query->execute([$user_id]);
$orders = $orders_query->fetchAll(PDO::FETCH_ASSOC);

// Get order details if specific order is selected
$order_details = [];
if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];
    $order_details_query = $db->prepare("
        SELECT oi.*, p.name as product_name, p.image_url
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $order_details_query->execute([$order_id]);
    $order_details = $order_details_query->fetchAll(PDO::FETCH_ASSOC);
    
    // Verify order belongs to user
    $order_verify = $db->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
    $order_verify->execute([$order_id, $user_id]);
    if (!$order_verify->fetch()) {
        header("Location: orders.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Floral Bloom</title>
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
        
        .orders-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .orders-list, .order-details {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 5px solid var(--accent);
        }
        
        .section-title {
            font-size: 1.3rem;
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }
        
        .order-card {
            background: var(--light);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .order-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .order-card.active {
            border-color: var(--primary);
            background: white;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .order-id {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .order-date {
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        .order-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .order-amount {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .order-items {
            font-size: 0.9rem;
            color: var(--dark);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: rgba(255, 193, 7, 0.2);
            color: #856404;
        }
        
        .status-confirmed {
            background: rgba(23, 162, 184, 0.2);
            color: #0c5460;
        }
        
        .status-processing {
            background: rgba(255, 105, 180, 0.2);
            color: #8B4513;
        }
        
        .status-shipped {
            background: rgba(40, 167, 69, 0.2);
            color: #155724;
        }
        
        .status-delivered {
            background: rgba(40, 167, 69, 0.2);
            color: #155724;
        }
        
        .status-cancelled {
            background: rgba(220, 53, 69, 0.2);
            color: #721c24;
        }
        
        .order-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid var(--light);
            gap: 15px;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid var(--border);
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .item-price {
            color: var(--secondary);
            font-weight: 600;
        }
        
        .item-quantity {
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        .item-subtotal {
            font-weight: 700;
            color: var(--primary);
        }
        
        .order-summary {
            background: var(--light);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .summary-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--primary);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--dark);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        .back-to-shop {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-to-shop:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 69, 19, 0.3);
        }
        
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .orders-layout {
                grid-template-columns: 1fr;
            }
            
            .order-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .order-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">
               <img src="logo.jpg" alt="Floral Bloom Logo">
                Floral Bloom
            </a>
            
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="orders.php" style="color: var(--primary);">My Orders</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            
            <div class="user-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="user/profile.php" class="user-profile">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                    </a>
                    <a href="cart.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <div class="page-title">
            <h1>My Orders</h1>
            <p>Track your orders and view order history</p>
        </div>

        <div class="orders-layout">
            <!-- Orders List -->
            <div class="orders-list">
                <h2 class="section-title">
                    <i class="fas fa-list"></i>
                    Order History
                </h2>
                
                <?php if (empty($orders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-bag"></i>
                        <h3>No Orders Yet</h3>
                        <p>You haven't placed any orders yet.</p>
                        <a href="products.php" class="back-to-shop">
                            <i class="fas fa-shopping-bag"></i> Start Shopping
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): 
                        $is_active = isset($_GET['order_id']) && $_GET['order_id'] == $order['id'];
                    ?>
                    <div class="order-card <?php echo $is_active ? 'active' : ''; ?>" 
                         onclick="window.location.href='orders.php?order_id=<?php echo $order['id']; ?>'">
                        <div class="order-header">
                            <div class="order-id">Order #<?php echo $order['id']; ?></div>
                            <div class="order-date">
                                <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="order-meta">
                            <div class="order-amount">$<?php echo number_format($order['total_amount'], 2); ?></div>
                            <div class="order-items">
                                <?php echo $order['item_count']; ?> items • <?php echo $order['total_quantity']; ?> total
                            </div>
                        </div>
                        
                        <div class="status-badge status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Order Details -->
            <div class="order-details">
                <?php if (isset($_GET['order_id']) && !empty($order_details)): ?>
                    <h2 class="section-title">
                        <i class="fas fa-file-invoice"></i>
                        Order Details #<?php echo $_GET['order_id']; ?>
                    </h2>
                    
                    <div class="order-items-list">
                        <?php foreach ($order_details as $item): ?>
                        <div class="order-item">
                            <img src="<?php echo $item['image_url'] ?: 'https://via.placeholder.com/80x80/F5F5DC/8B4513?text=Floral+Bloom'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                 class="item-image">
                            
                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="item-price">$<?php echo number_format($item['price'], 2); ?> each</div>
                                <div class="item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                            </div>
                            
                            <div class="item-subtotal">
                                $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php 
                    $current_order = array_filter($orders, function($order) {
                        return $order['id'] == $_GET['order_id'];
                    });
                    $current_order = reset($current_order);
                    ?>
                    
                    <div class="order-summary">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($current_order['total_amount'], 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping:</span>
                            <span>$0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Tax:</span>
                            <span>$0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Total:</span>
                            <span>$<?php echo number_format($current_order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                    
                <?php elseif (isset($_GET['order_id']) && empty($order_details)): ?>
                    <div class="empty-state">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>Order Not Found</h3>
                        <p>The requested order could not be found.</p>
                        <a href="orders.php" class="back-to-shop">
                            <i class="fas fa-arrow-left"></i> Back to Orders
                        </a>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h3>Select an Order</h3>
                        <p>Click on an order from the list to view its details</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Auto-select first order if none selected and orders exist
        document.addEventListener('DOMContentLoaded', function() {
            const orderCards = document.querySelectorAll('.order-card');
            const urlParams = new URLSearchParams(window.location.search);
            
            if (!urlParams.has('order_id') && orderCards.length > 0) {
                const firstOrderId = orderCards[0].querySelector('.order-id').textContent.replace('Order #', '');
                window.location.href = 'orders.php?order_id=' + firstOrderId;
            }
        });
    </script>
</body>
</html>
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get user's orders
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

// Get wishlist count
$wishlist_count = isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;

// Get orders count for sidebar
$orders_count_query = $db->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
$orders_count_query->execute([$user_id]);
$orders_count = $orders_count_query->fetch(PDO::FETCH_ASSOC)['order_count'];

// Get user details for sidebar
$user_query = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_query->execute([$user_id]);
$user = $user_query->fetch(PDO::FETCH_ASSOC);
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
            border: 3px solid var(--accent);
            border-radius: 50%;
            object-fit: cover;
        }
        
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }
        
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            height: fit-content;
        }
        
        .user-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--light);
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--accent) 0%, #FF1493 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 2rem;
        }
        
        .user-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .user-email {
            color: var(--dark);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        .user-role {
            background: var(--light);
            color: var(--primary);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .sidebar-nav {
            list-style: none;
        }
        
        .sidebar-nav li {
            margin-bottom: 10px;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: var(--dark);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: var(--light);
            color: var(--primary);
        }
        
        .sidebar-nav i {
            width: 20px;
            text-align: center;
        }
        
        .content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .page-title {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }
        
        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .order-card {
            background: var(--light);
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid var(--accent);
            transition: all 0.3s ease;
        }
        
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .order-id {
            font-size: 1.2rem;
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
            font-size: 1.3rem;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--dark);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--light);
            margin-bottom: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 69, 19, 0.3);
        }
        
        @media (max-width: 768px) {
            .main-container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                order: 2;
            }
            
            .content {
                order: 1;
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
            <a href="../index.php" class="logo">
                 <img src="../logo.jpg" alt="Floral Bloom Logo">
                Floral Bloom
            </a>
            
            <div class="user-actions">
                <a href="../products.php" class="btn">
                    <i class="fas fa-arrow-left"></i> Back to Shop
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="user-role"><?php echo ucfirst($user['role']); ?></div>
            </div>
            
            <ul class="sidebar-nav">
                <li><a href="profile.php"><i class="fas fa-user"></i> Profile Information</a></li>
                <li><a href="orders.php" class="active"><i class="fas fa-shopping-bag"></i> My Orders (<?php echo $orders_count; ?>)</a></li>
                <li><a href="../wishlist.php"><i class="fas fa-heart"></i> My Wishlist (<?php echo $wishlist_count; ?>)</a></li>
                <li><a href="address.php"><i class="fas fa-address-book"></i> Address Book</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <h1 class="page-title">My Orders</h1>
            
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <h3>No Orders Yet</h3>
                    <p>You haven't placed any orders yet.</p>
                    <a href="../products.php" class="btn">
                        <i class="fas fa-shopping-bag"></i> Start Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-id">Order #<?php echo $order['id']; ?></div>
                            <div class="order-date">
                                <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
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
                        
                        <div style="margin-top: 15px;">
                            <a href="order_details.php?order_id=<?php echo $order['id']; ?>" class="btn" style="background: var(--secondary);">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
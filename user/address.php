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

// Get user details
$user_query = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_query->execute([$user_id]);
$user = $user_query->fetch(PDO::FETCH_ASSOC);

// Get orders count for sidebar
$orders_count_query = $db->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
$orders_count_query->execute([$user_id]);
$orders_count = $orders_count_query->fetch(PDO::FETCH_ASSOC)['order_count'];

// Get wishlist count
$wishlist_count = isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Address Book - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same styles as orders.php - you can reuse the CSS */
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
            border: 3px solid var(--pink);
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
        
        .address-card {
            background: var(--light);
            border-radius: 10px;
            padding: 25px;
            border-left: 4px solid var(--accent);
            margin-bottom: 20px;
        }
        
        .address-type {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        .address-details {
            line-height: 1.6;
            color: var(--dark);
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
            border: none;
            cursor: pointer;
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
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="../index.php" class="logo">
            <img src="logo.jpg" alt="Floral Bloom Logo">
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
                <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> My Orders (<?php echo $orders_count; ?>)</a></li>
                <li><a href="../wishlist.php"><i class="fas fa-heart"></i> My Wishlist (<?php echo $wishlist_count; ?>)</a></li>
                <li><a href="address.php" class="active"><i class="fas fa-address-book"></i> Address Book</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <h1 class="page-title">Address Book</h1>
            
            <div class="address-card">
                <div class="address-type">Primary Address</div>
                <div class="address-details">
                    <?php if (!empty($user['address'])): ?>
                        <?php echo nl2br(htmlspecialchars($user['address'])); ?>
                    <?php else: ?>
                        <p style="color: #666; font-style: italic;">No address saved yet.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <p style="color: #666; margin-top: 20px;">
                <i class="fas fa-info-circle"></i> 
                You can update your address in the <a href="profile.php" style="color: var(--primary);">Profile Information</a> section.
            </p>
        </div>
    </main>
</body>
</html>
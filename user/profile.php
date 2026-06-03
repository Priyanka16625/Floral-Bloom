<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Get user orders
$orders = $db->prepare("
    SELECT o.*, COUNT(oi.id) as items_count 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.created_at DESC
");
$orders->execute([$user_id]);
$user_orders = $orders->fetchAll(PDO::FETCH_ASSOC);

// Handle profile update
$message = '';
if ($_POST && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $query = "UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    if ($stmt->execute([$name, $phone, $address, $user_id])) {
        $_SESSION['user_name'] = $name;
        $_SESSION['user_phone'] = $phone;
        $_SESSION['user_address'] = $address;
        $message = "<div class='success'>Profile updated successfully!</div>";
    } else {
        $message = "<div class='error'>Failed to update profile!</div>";
    }
}

// Get current user data
$user_query = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_query->execute([$user_id]);
$user_data = $user_query->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f5f5f5; 
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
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
            font-size: 2.4rem;
            font-weight: bold;
            color: #e91e63;
        }
        
        .user-nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .user-nav a {
            text-decoration: none;
            color: #333;
            font-size: 1.4rem;
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .user-nav a:hover {
            background: #f0f0f0;
        }
        
        .user-nav .btn {
            background: #e91e63;
            color: white;
        }
        
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }
        
        .profile-sidebar, .profile-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: #e91e63;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }
        
        .profile-header h2 {
            font-size: 2.4rem;
            margin-bottom: 5px;
        }
        
        .profile-header p {
            color: #666;
            font-size: 1.4rem;
        }
        
        .profile-menu {
            list-style: none;
        }
        
        .profile-menu li {
            margin-bottom: 10px;
        }
        
        .profile-menu a {
            display: block;
            padding: 15px;
            text-decoration: none;
            color: #333;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 1.4rem;
        }
        
        .profile-menu a:hover, .profile-menu a.active {
            background: #e91e63;
            color: white;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 1.4rem;
        }
        
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1.4rem;
            transition: border 0.3s ease;
        }
        
        .form-group input:focus, .form-group textarea:focus {
            border-color: #e91e63;
            outline: none;
        }
        
        .btn {
            padding: 12px 25px;
            background: #e91e63;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.4rem;
            transition: background 0.3s ease;
        }
        
        .btn:hover {
            background: #c2185b;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .orders-table th, .orders-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 1.4rem;
        }
        
        .orders-table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        
        .status {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .status.pending { background: #fff3cd; color: #856404; }
        .status.confirmed { background: #d1ecf1; color: #0c5460; }
        .status.shipped { background: #d4edda; color: #155724; }
        .status.delivered { background: #d4edda; color: #155724; }
        
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
        
        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .nav-container {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-container">
            <div class="logo">Floral Bloom</div>
            <div class="user-nav">
                <a href="../index.php">Home</a>
                <a href="profile.php" class="active">My Profile</a>
                <a href="orders.php">My Orders</a>
                <a href="../logout.php" class="btn">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <?php echo $message; ?>
        
        <div class="profile-container">
            <div class="profile-sidebar">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2><?php echo $_SESSION['user_name']; ?></h2>
                    <p><?php echo $_SESSION['user_email']; ?></p>
                    <p><small><?php echo ucfirst($_SESSION['user_role']); ?></small></p>
                </div>
                <ul class="profile-menu">
                    <li><a href="profile.php" class="active"><i class="fas fa-user"></i> Profile Information</a></li>
                    <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> My Orders</a></li>
                    <li><a href="address.php"><i class="fas fa-map-marker-alt"></i> Address Book</a></li>
                    <li><a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a></li>
                </ul>
            </div>

            <div class="profile-content">
                <h2 style="margin-bottom: 20px;">Profile Information</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address:</label>
                        <input type="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled>
                        <small style="color: #666;">Email cannot be changed</small>
                    </div>
                    <div class="form-group">
                        <label>Phone Number:</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user_data['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Address:</label>
                        <textarea name="address" rows="4"><?php echo htmlspecialchars($user_data['address']); ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="btn">Update Profile</button>
                </form>

                <div style="margin-top: 40px;">
                    <h3>Order History</h3>
                    <?php if (empty($user_orders)): ?>
                        <p>No orders found.</p>
                    <?php else: ?>
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['items_count']; ?> items</td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td><span class="status <?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>  
</body>
</html>
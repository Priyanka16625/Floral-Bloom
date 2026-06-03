<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get orders from database
$orders = $db->query("
    SELECT o.*, u.name as customer_name, u.email as customer_email,
           COUNT(oi.id) as items_count
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get order statistics
$total_orders = count($orders);
$pending_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$completed_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();
$processing_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'processing'")->fetchColumn();
$total_revenue = $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered'")->fetchColumn();

// Handle status updates
$message = '';
if ($_POST && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    
    $query = "UPDATE orders SET status = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    if ($stmt->execute([$new_status, $order_id])) {
        $message = "<div class='alert success'><i class='fas fa-check-circle'></i> Order status updated successfully!</div>";
        // Refresh the page to show updated status
        header("Location: orders.php");
        exit;
    } else {
        $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to update order status!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8e44ad;
            --primary-light: #9b59b6;
            --secondary: #27ae60;
            --secondary-light: #2ecc71;
            --accent: #e84393;
            --accent-light: #fd79a8;
            --light: #f8f9fa;
            --light-alt: #f1f2f6;
            --dark: #2d3436;
            --dark-light: #636e72;
            --success: #00b894;
            --warning: #fdcb6e;
            --danger: #e17055;
            --info: #0984e3;
            --border: #dfe6e9;
            --sidebar-width: 280px;
            --header-height: 80px;
            --transition: all 0.3s ease;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.05);
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            --gradient-secondary: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-light) 100%);
            --gradient-accent: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e7ec 100%);
            color: var(--dark);
            min-height: 100vh;
            line-height: 1.6;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--gradient-primary);
            color: white;
            padding: 0;
            box-shadow: var(--shadow);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: var(--transition);
        }
        
        .brand-section {
            padding: 30px 25px;
            background: rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
            backdrop-filter: blur(10px);
        }
        
        .brand-section h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            color: white;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        
        .brand-section p {
            font-size: 0.9rem;
            opacity: 0.9;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .nav-section {
            padding: 20px 0;
        }
        
        .nav-item {
            margin: 8px 15px;
            border-radius: 12px;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .nav-item.active {
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }
        
        .nav-link i {
            width: 25px;
            font-size: 1.1rem;
            margin-right: 12px;
            text-align: center;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            transition: var(--transition);
        }
        
        .header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--gradient-accent);
        }
        
        .page-title {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
        }
        
        .page-title i {
            color: var(--accent);
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .stat-card:nth-child(2)::before {
            background: var(--gradient-secondary);
        }
        
        .stat-card:nth-child(3)::before {
            background: var(--gradient-accent);
        }
        
        .stat-card:nth-child(4)::before {
            background: linear-gradient(135deg, var(--info) 0%, #74b9ff 100%);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.8rem;
            color: var(--primary);
            box-shadow: var(--shadow-light);
            transition: var(--transition);
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.1);
            background: var(--gradient-primary);
            color: white;
        }
        
        .stat-card:nth-child(2):hover .stat-icon {
            background: var(--gradient-secondary);
        }
        
        .stat-card:nth-child(3):hover .stat-icon {
            background: var(--gradient-accent);
        }
        
        .stat-card:nth-child(4):hover .stat-icon {
            background: linear-gradient(135deg, var(--info) 0%, #74b9ff 100%);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-card:nth-child(2) .stat-number {
            color: var(--secondary);
        }
        
        .stat-card:nth-child(3) .stat-number {
            color: var(--accent);
        }
        
        .stat-card:nth-child(4) .stat-number {
            color: var(--info);
        }
        
        .stat-label {
            color: var(--dark-light);
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Form Container */
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
        }
        
        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .form-title {
            font-size: 1.4rem;
            color: var(--primary);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        
        /* Orders Table */
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .orders-table th {
            background: var(--light);
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--primary);
            border-bottom: 2px solid var(--border);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .orders-table td {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            transition: var(--transition);
        }
        
        .orders-table tr:hover td {
            background: rgba(142, 68, 173, 0.02);
        }
        
        .order-id {
            font-weight: 700;
            color: var(--primary);
        }
        
        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .customer-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .customer-email {
            font-size: 0.85rem;
            color: var(--dark-light);
        }
        
        .order-date {
            color: var(--dark);
            font-weight: 500;
        }
        
        .order-total {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .order-items {
            font-size: 0.85rem;
            color: var(--dark-light);
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .status-pending {
            background: rgba(253, 203, 110, 0.2);
            color: #e17055;
        }
        
        .status-processing {
            background: rgba(116, 185, 255, 0.2);
            color: #0984e3;
        }
        
        .status-shipped {
            background: rgba(129, 236, 236, 0.2);
            color: #00b894;
        }
        
        .status-delivered {
            background: rgba(0, 184, 148, 0.2);
            color: #00b894;
        }
        
        .status-cancelled {
            background: rgba(225, 112, 85, 0.2);
            color: #e17055;
        }
        
        .order-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--dark);
        }
        
        .btn-outline:hover {
            background: var(--light);
            border-color: var(--primary);
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(142, 68, 173, 0.3);
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }
        
        .status-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .status-select {
            padding: 6px 12px;
            border: 2px solid var(--border);
            border-radius: 6px;
            background: white;
            color: var(--dark);
            font-size: 0.8rem;
        }
        
        /* Alert Styles */
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid;
            box-shadow: var(--shadow-light);
        }
        
        .alert.success {
            background: rgba(0, 184, 148, 0.1);
            color: var(--success);
            border-left-color: var(--success);
        }
        
        .alert.error {
            background: rgba(225, 112, 85, 0.1);
            color: var(--danger);
            border-left-color: var(--danger);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--dark-light);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .orders-table {
                display: block;
                overflow-x: auto;
            }
        }
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .orders-table th,
            .orders-table td {
                padding: 12px 8px;
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .order-actions {
                flex-direction: column;
            }
            
            .status-form {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="brand-section">
                <h1>Floral Bloom</h1>
                <p>Admin Panel</p>
            </div>
            
            <nav class="nav-section">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="products.php" class="nav-link">
                        <i class="fas fa-leaf"></i>
                        <span>Products</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="categories.php" class="nav-link">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                </div>
                
                <div class="nav-item active">
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="users.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="profile.php" class="nav-link">
                        <i class="fas fa-user"></i>
                        <span>My Profile</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="../logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-shopping-cart"></i>
                        Manage Orders
                    </h1>
                    <p>View and manage customer orders</p>
                </div>
                <div class="user-info" onclick="window.location.href='profile.php'" style="display: flex; align-items: center; gap: 15px; background: var(--light); padding: 12px 20px; border-radius: 12px; cursor: pointer; transition: var(--transition); box-shadow: var(--shadow-light); border: 1px solid var(--border);">
                    <div class="user-avatar" style="width: 50px; height: 50px; border-radius: 50%; background: var(--gradient-secondary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: white; font-weight: 600; box-shadow: var(--shadow-light);">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 2)); ?>
                    </div>
                    <div>
                        <strong style="color: var(--primary);"><?php echo $_SESSION['user_name']; ?></strong>
                        <p style="font-size: 0.8rem; color: var(--dark-light);">Administrator</p>
                    </div>
                </div>
            </div>

            <?php echo $message; ?>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_orders; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $pending_orders; ?></div>
                    <div class="stat-label">Pending Orders</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $completed_orders; ?></div>
                    <div class="stat-label">Completed Orders</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>

            <!-- Orders List -->
            <div class="form-container">
                <h2 class="form-title">
                    <i class="fas fa-list"></i>
                    All Orders (<?php echo $total_orders; ?>)
                </h2>
                
                <?php if (count($orders) > 0): ?>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="order-id">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="customer-info">
                                    <span class="customer-name"><?php echo $order['customer_name']; ?></span>
                                    <span class="customer-email"><?php echo $order['customer_email']; ?></span>
                                </div>
                            </td>
                            <td class="order-date"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                            <td class="order-items"><?php echo $order['items_count']; ?> items</td>
                            <td class="order-total">$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <i class="fas fa-circle"></i>
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="order-actions">
                                    <button class="btn btn-outline btn-sm" onclick="viewOrder(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <form method="POST" class="status-form">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="status" class="status-select" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3 style="color: var(--dark); margin-bottom: 10px;">No Orders Found</h3>
                    <p>When customers place orders, they will appear here.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // View order function
        function viewOrder(orderId) {
            // In a real application, you would open a modal or redirect to order details page
            alert('View order details for ID: ' + orderId + '\nThis would open order details in a real application.');
        }

        // Add hover animations to cards
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
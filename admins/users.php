<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle user actions
$message = '';
if ($_POST) {
    if (isset($_POST['update_role'])) {
        $user_id = $_POST['user_id'];
        $role = $_POST['role'];
        
        $query = "UPDATE users SET role = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$role, $user_id])) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> User role updated successfully!</div>";
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to update user role!</div>";
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Prevent admin from deleting themselves
        if ($user_id == $_SESSION['user_id']) {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> You cannot delete your own account!</div>";
        } else {
            $query = "DELETE FROM users WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$user_id])) {
                $message = "<div class='alert success'><i class='fas fa-check-circle'></i> User deleted successfully!</div>";
            } else {
                $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to delete user!</div>";
            }
        }
    }
}

// Get filter from URL or set default
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';

// Build query based on filter
if ($role_filter === 'admin') {
    $query = "SELECT id, name, email, role, created_at FROM users WHERE role = 'admin' ORDER BY created_at DESC";
    $filter_label = "Admins";
} elseif ($role_filter === 'customer') {
    $query = "SELECT id, name, email, role, created_at FROM users WHERE role = 'customer' ORDER BY created_at DESC";
    $filter_label = "Customers";
} else {
    $query = "SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC";
    $filter_label = "All Users";
}

// Get users based on filter
try {
    $users = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If users table doesn't exist or has issues, create sample data with current user
    $users = [
        [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? 'Admin User',
            'email' => $_SESSION['user_email'] ?? 'admin@floralbloom.com',
            'role' => $_SESSION['user_role'] ?? 'admin',
            'created_at' => date('Y-m-d H:i:s')
        ]
    ];
}

// If no users found, add current logged-in user
if (empty($users)) {
    $users = [
        [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? 'Current User',
            'email' => $_SESSION['user_email'] ?? 'user@floralbloom.com',
            'role' => $_SESSION['user_role'] ?? 'admin',
            'created_at' => date('Y-m-d H:i:s')
        ]
    ];
}

// Get counts for statistics
$total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$admin_users = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$customer_users = $db->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

// Update counts based on current filter
$filtered_count = count($users);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Floral Bloom</title>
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
        
        /* Users Grid */
        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .user-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        .user-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-accent);
        }
        
        .user-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .user-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
        }
        
        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            font-weight: 600;
            box-shadow: var(--shadow-light);
            transition: var(--transition);
        }
        
        .user-card:hover .user-avatar {
            transform: scale(1.1);
            background: var(--gradient-secondary);
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .user-email {
            color: var(--dark-light);
            font-size: 0.95rem;
        }
        
        .user-details {
            margin-bottom: 20px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .detail-label {
            color: var(--dark);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .detail-value {
            color: var(--text);
            font-weight: 500;
        }
        
        .role-badge {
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
        
        .role-admin {
            background: rgba(142, 68, 173, 0.2);
            color: var(--primary);
        }
        
        .role-customer {
            background: rgba(39, 174, 96, 0.2);
            color: var(--secondary);
        }
        
        .user-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(142, 68, 173, 0.3);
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
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #e74c3c 100%);
            color: white;
        }
        
        .btn-sm {
            padding: 8px 12px;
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
        
        /* Filter Section */
        .filter-section {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 12px 20px;
            border: 2px solid var(--border);
            border-radius: 10px;
            background: white;
            color: var(--dark);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .filter-btn:hover {
            background: var(--light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .filter-btn.active {
            background: var(--gradient-primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-light);
        }
        
        .filter-btn.active i {
            color: white;
        }
        
        .filter-info {
            color: var(--dark-light);
            font-size: 0.9rem;
            margin-left: auto;
            background: var(--light);
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        
        /* Role Select */
        .role-select {
            padding: 8px 12px;
            border: 2px solid var(--border);
            border-radius: 6px;
            background: white;
            color: var(--dark);
            font-size: 0.8rem;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .role-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(142, 68, 173, 0.1);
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
        @media (max-width: 1200px) {
            .users-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
            
            .users-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .filter-section {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-info {
                margin-left: 0;
                margin-top: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
                width: 100%;
            }
            
            .filter-btn {
                width: 100%;
                justify-content: center;
            }
            
            .user-header {
                flex-direction: column;
                text-align: center;
            }
            
            .user-actions {
                flex-direction: column;
            }
            
            .main-content {
                padding: 20px;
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
                
                <div class="nav-item">
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </div>
                
                <div class="nav-item active">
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
                        <i class="fas fa-users"></i>
                        Manage Users
                    </h1>
                    <p>View and manage all registered users on your floral shop</p>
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
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="stat-number"><?php echo $admin_users; ?></div>
                    <div class="stat-label">Admin Users</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-tag"></i>
                    </div>
                    <div class="stat-number"><?php echo $customer_users; ?></div>
                    <div class="stat-label">Customer Users</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-filter"></i>
                    </div>
                    <div class="stat-number"><?php echo $filtered_count; ?></div>
                    <div class="stat-label">Currently Showing</div>
                </div>
            </div>

            <!-- Users List -->
            <div class="form-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h2 class="form-title" style="margin: 0;">
                        <i class="fas fa-list"></i>
                        <?php echo $filter_label; ?> (<?php echo $filtered_count; ?>)
                    </h2>
                </div>
                
                <!-- Filter Buttons -->
                <div class="filter-section">
                    <div class="filter-buttons">
                        <a href="users.php" class="filter-btn <?php echo $role_filter === 'all' ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> All Users
                        </a>
                        <a href="users.php?role=admin" class="filter-btn <?php echo $role_filter === 'admin' ? 'active' : ''; ?>">
                            <i class="fas fa-user-shield"></i> Admins
                        </a>
                        <a href="users.php?role=customer" class="filter-btn <?php echo $role_filter === 'customer' ? 'active' : ''; ?>">
                            <i class="fas fa-user-tag"></i> Customers
                        </a>
                    </div>
                    <div class="filter-info">
                        <i class="fas fa-info-circle"></i>
                        Showing: <strong><?php echo $filter_label; ?></strong>
                    </div>
                </div>
                
                <?php if (count($users) > 0): ?>
                <div class="users-grid">
                    <?php foreach ($users as $user): 
                        $avatar_text = strtoupper(substr($user['name'], 0, 2));
                        $role_class = 'role-' . $user['role'];
                    ?>
                    <div class="user-card">
                        <div class="user-header">
                            <div class="user-avatar">
                                <?php echo $avatar_text; ?>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                            </div>
                        </div>
                        
                        <div class="user-details">
                            <div class="detail-row">
                                <span class="detail-label">Role:</span>
                                <span class="detail-value">
                                    <span class="role-badge <?php echo $role_class; ?>">
                                        <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'shield' : 'tag'; ?>"></i>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">User ID:</span>
                                <span class="detail-value">#<?php echo str_pad($user['id'], 4, '0', STR_PAD_LEFT); ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Joined:</span>
                                <span class="detail-value"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value">
                                    <span style="color: var(--success); font-weight: 600;">
                                        <i class="fas fa-check-circle"></i> Active
                                    </span>
                                </span>
                            </div>
                        </div>
                        
                        <div class="user-actions">
                            <button class="btn btn-primary btn-sm" onclick="viewUser(<?php echo $user['id']; ?>)">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="role" class="role-select" onchange="this.form.submit()">
                                    <option value="customer" <?php echo ($user['role'] == 'customer') ? 'selected' : ''; ?>>Customer</option>
                                    <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                                <input type="hidden" name="update_role">
                            </form>
                            
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3 style="color: var(--dark); margin-bottom: 10px;">No Users Found</h3>
                    <p>There are no <?php echo strtolower($filter_label); ?> in the system.</p>
                    <?php if ($role_filter !== 'all'): ?>
                    <a href="users.php" class="btn btn-primary" style="margin-top: 15px;">
                        <i class="fas fa-users"></i> View All Users
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // View user details
        function viewUser(userId) {
            // In a real application, this would open a modal or redirect to user details
            alert('Viewing user details for ID: ' + userId + '\nThis would open user details in a real application.');
        }

        // Add hover animations to cards
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            const userCards = document.querySelectorAll('.user-card');
            
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
            
            userCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.05}s`;
            });
        });
    </script>
</body>
</html>
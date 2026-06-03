<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle profile updates
$message = '';
$success = '';

if ($_POST) {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Get current user data
        $user_query = $db->prepare("SELECT * FROM users WHERE id = ?");
        $user_query->execute([$_SESSION['user_id']]);
        $current_user = $user_query->fetch(PDO::FETCH_ASSOC);
        
        // Validate email uniqueness
        $email_check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $email_check->execute([$email, $_SESSION['user_id']]);
        
        if ($email_check->rowCount() > 0) {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Email already exists!</div>";
        } else {
            // Update basic info
            $update_query = "UPDATE users SET name = ?, email = ?";
            $params = [$name, $email];
            
            // Handle password change if provided
            if (!empty($current_password) && !empty($new_password)) {
                if (password_verify($current_password, $current_user['password'])) {
                    if ($new_password === $confirm_password) {
                        if (strlen($new_password) >= 6) {
                            $update_query .= ", password = ?";
                            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
                        } else {
                            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> New password must be at least 6 characters!</div>";
                        }
                    } else {
                        $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> New passwords do not match!</div>";
                    }
                } else {
                    $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Current password is incorrect!</div>";
                }
            }
            
            if (empty($message)) {
                $update_query .= " WHERE id = ?";
                $params[] = $_SESSION['user_id'];
                
                $stmt = $db->prepare($update_query);
                if ($stmt->execute($params)) {
                    // Update session data
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    
                    $success = "<div class='alert success'><i class='fas fa-check-circle'></i> Profile updated successfully!</div>";
                } else {
                    $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to update profile!</div>";
                }
            }
        }
    }
}

// Get current user data
$user_query = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_query->execute([$_SESSION['user_id']]);
$user = $user_query->fetch(PDO::FETCH_ASSOC);

// Get user stats
$orders_count = $db->query("SELECT COUNT(*) FROM orders WHERE user_id = " . $_SESSION['user_id'])->fetchColumn();
$total_spent = $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = " . $_SESSION['user_id'] . " AND status = 'delivered'")->fetchColumn();
$products_count = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$customers_count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Floral Bloom</title>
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
        
        .back-btn {
            background: var(--light);
            color: var(--primary);
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            border: 2px solid var(--border);
            box-shadow: var(--shadow-light);
        }
        
        .back-btn:hover {
            background: var(--gradient-primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(142, 68, 173, 0.3);
        }
        
        /* Profile Layout */
        .profile-layout {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .profile-card, .profile-form {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
        }
        
        .profile-card:hover, .profile-form:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        /* Profile Card */
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            font-weight: 600;
            margin: 0 auto 20px;
            border: 5px solid var(--light);
            box-shadow: var(--shadow-light);
            transition: var(--transition);
        }
        
        .profile-card:hover .profile-avatar {
            transform: scale(1.05);
            background: var(--gradient-secondary);
        }
        
        .profile-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }
        
        .profile-role {
            background: var(--gradient-primary);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            box-shadow: var(--shadow-light);
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
            background: var(--light);
            border-radius: 12px;
            transition: var(--transition);
            border: 1px solid var(--border);
        }
        
        .stat-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-light);
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
            display: block;
        }
        
        .stat-card:nth-child(2) .stat-number {
            color: var(--secondary);
        }
        
        .stat-card:nth-child(3) .stat-number {
            color: var(--accent);
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: var(--dark-light);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .profile-info {
            margin-top: 25px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .info-label {
            color: var(--dark);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-value {
            color: var(--text);
            font-weight: 600;
        }
        
        /* Profile Form */
        .form-title {
            font-size: 1.4rem;
            color: var(--primary);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--light);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(142, 68, 173, 0.1);
            background: white;
        }
        
        .password-section {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
            margin: 25px 0;
            border-left: 4px solid var(--accent);
        }
        
        .section-title {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }
        
        .password-note {
            font-size: 0.85rem;
            color: var(--dark-light);
            margin-top: 5px;
            font-style: italic;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(142, 68, 173, 0.3);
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
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .profile-layout {
                grid-template-columns: 1fr;
                gap: 25px;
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
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .profile-stats {
                grid-template-columns: 1fr;
            }
            
            .back-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                padding: 20px;
            }
            
            .profile-card, .profile-form {
                padding: 20px;
            }
            
            .profile-avatar {
                width: 100px;
                height: 100px;
                font-size: 2rem;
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
                
                <div class="nav-item">
                    <a href="users.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </div>
                
                <div class="nav-item active">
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
                        <i class="fas fa-user-circle"></i>
                        My Profile
                    </h1>
                    <p>Manage your account settings and preferences</p>
                </div>
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>

            <?php echo $message; ?>
            <?php echo $success; ?>

            <div class="profile-layout">
                <!-- Profile Overview Card -->
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($user['name'], 0, 2)); ?>
                        </div>
                        <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div class="profile-role">
                            <i class="fas fa-shield-alt"></i>
                            Administrator
                        </div>
                    </div>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $products_count; ?></span>
                            <span class="stat-label">Products Managed</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $customers_count; ?></span>
                            <span class="stat-label">Customers</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $orders_count; ?></span>
                            <span class="stat-label">Total Orders</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">$<?php echo number_format($total_spent, 2); ?></span>
                            <span class="stat-label">Total Revenue</span>
                        </div>
                    </div>

                    <div class="profile-info">
                        <div class="info-item">
                            <span class="info-label">
                                <i class="fas fa-envelope"></i> Email:
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <i class="fas fa-calendar"></i> Member Since:
                            </span>
                            <span class="info-value"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <i class="fas fa-user-check"></i> Account Status:
                            </span>
                            <span class="info-value" style="color: var(--success); font-weight: 600;">
                                <i class="fas fa-check-circle"></i> Active
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">
                                <i class="fas fa-clock"></i> Last Login:
                            </span>
                            <span class="info-value">Just now</span>
                        </div>
                    </div>
                </div>

                <!-- Profile Edit Form -->
                <div class="profile-form">
                    <h2 class="form-title">
                        <i class="fas fa-user-edit"></i>
                        Edit Profile Information
                    </h2>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="name">
                                <i class="fas fa-user"></i> Full Name
                            </label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['name']); ?>" required
                                   placeholder="Enter your full name">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">
                                <i class="fas fa-envelope"></i> Email Address
                            </label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required
                                   placeholder="Enter your email address">
                        </div>
                        
                        <div class="password-section">
                            <div class="section-title">
                                <i class="fas fa-lock"></i> Change Password
                            </div>
                            <p class="password-note">Leave password fields blank to keep your current password</p>
                            
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" class="form-control" 
                                       placeholder="Enter your current password">
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" class="form-control" 
                                       placeholder="Enter new password (min. 6 characters)">
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                       placeholder="Confirm your new password">
                            </div>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Password validation
            const currentPassword = document.getElementById('current_password');
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            function validatePasswords() {
                if (newPassword.value && confirmPassword.value) {
                    if (newPassword.value !== confirmPassword.value) {
                        confirmPassword.style.borderColor = 'var(--danger)';
                        confirmPassword.style.boxShadow = '0 0 0 3px rgba(225, 112, 85, 0.1)';
                    } else {
                        confirmPassword.style.borderColor = 'var(--success)';
                        confirmPassword.style.boxShadow = '0 0 0 3px rgba(0, 184, 148, 0.1)';
                    }
                } else {
                    confirmPassword.style.borderColor = 'var(--border)';
                    confirmPassword.style.boxShadow = 'none';
                }
            }
            
            newPassword.addEventListener('input', validatePasswords);
            confirmPassword.addEventListener('input', validatePasswords);
            
            // Add animation to profile card
            const profileCard = document.querySelector('.profile-card');
            const profileForm = document.querySelector('.profile-form');
            
            setTimeout(() => {
                profileCard.style.opacity = '1';
                profileCard.style.transform = 'translateY(0)';
            }, 100);
            
            setTimeout(() => {
                profileForm.style.opacity = '1';
                profileForm.style.transform = 'translateY(0)';
            }, 200);
            
            // Initial styles for animation
            profileCard.style.opacity = '0';
            profileCard.style.transform = 'translateY(20px)';
            profileCard.style.transition = 'all 0.5s ease';
            
            profileForm.style.opacity = '0';
            profileForm.style.transform = 'translateY(20px)';
            profileForm.style.transition = 'all 0.5s ease';
        });
    </script>
</body>
</html>
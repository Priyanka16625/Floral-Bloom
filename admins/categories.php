<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle category actions
$message = '';
if ($_POST) {
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        $query = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$name, $description])) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> Category added successfully!</div>";
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to add category!</div>";
        }
    }
    
    if (isset($_POST['delete_category'])) {
        $category_id = $_POST['category_id'];
        $query = "DELETE FROM categories WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$category_id])) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> Category deleted successfully!</div>";
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to delete category! Make sure no products are using this category.</div>";
        }
    }
}

// Get all categories
$categories = $db->query("SELECT * FROM categories ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$total_categories = count($categories);

// Get product counts per category
$category_stats = $db->query("
    SELECT c.id, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id
")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Floral Bloom</title>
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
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
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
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
            padding: 10px 18px;
            font-size: 0.9rem;
        }
        
        /* Categories Grid */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .category-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-accent);
        }
        
        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .category-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            gap: 15px;
        }
        
        .category-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary);
            transition: var(--transition);
            box-shadow: var(--shadow-light);
        }
        
        .category-card:hover .category-icon {
            transform: scale(1.1);
            background: var(--gradient-primary);
            color: white;
        }
        
        .category-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary);
            flex: 1;
        }
        
        .category-description {
            color: var(--dark-light);
            line-height: 1.6;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        
        .category-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--light);
            border-radius: 10px;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            display: block;
        }
        
        .stat-label-small {
            font-size: 0.8rem;
            color: var(--dark-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .category-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid var(--border);
        }
        
        .category-date {
            font-size: 0.85rem;
            color: var(--dark-light);
        }
        
        .category-actions {
            display: flex;
            gap: 8px;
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
            .categories-grid {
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
            
            .categories-grid {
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
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .category-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .category-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .category-stats {
                flex-direction: column;
                gap: 10px;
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
                
                <div class="nav-item active">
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
                        <i class="fas fa-tags"></i>
                        Manage Categories
                    </h1>
                    <p>Add, edit, and manage product categories for your floral shop</p>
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
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_categories; ?></div>
                    <div class="stat-label">Total Categories</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_categories; ?></div>
                    <div class="stat-label">Active Categories</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number"><?php echo array_sum($category_stats); ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
            </div>

            <!-- Add Category Form -->
            <div class="form-container" id="add-category">
                <h2 class="form-title">
                    <i class="fas fa-plus-circle"></i>
                    Add New Category
                </h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="category-name">
                            <i class="fas fa-tag"></i> Category Name
                        </label>
                        <input type="text" id="category-name" name="name" class="form-control" placeholder="Enter category name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category-description">
                            <i class="fas fa-align-left"></i> Description
                        </label>
                        <textarea id="category-description" name="description" class="form-control" placeholder="Enter category description" required></textarea>
                    </div>
                    
                    <button type="submit" name="add_category" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Category
                    </button>
                </form>
            </div>

            <!-- Categories List -->
            <div class="form-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h2 class="form-title" style="margin: 0;">
                        <i class="fas fa-list"></i>
                        All Categories (<?php echo $total_categories; ?>)
                    </h2>
                    
                    <button class="btn btn-outline" onclick="scrollToForm()">
                        <i class="fas fa-plus"></i> Add New
                    </button>
                </div>
                
                <?php if (count($categories) > 0): ?>
                <div class="categories-grid">
                    <?php foreach ($categories as $category): 
                        // Determine icon based on category name
                        $icon = 'fas fa-tag'; // default
                        $name_lower = strtolower($category['name']);
                        if (strpos($name_lower, 'rose') !== false) $icon = 'fas fa-spa';
                        elseif (strpos($name_lower, 'bouquet') !== false) $icon = 'fas fa-gift';
                        elseif (strpos($name_lower, 'carnation') !== false) $icon = 'fas fa-feather';
                        elseif (strpos($name_lower, 'plant') !== false) $icon = 'fas fa-leaf';
                        elseif (strpos($name_lower, 'seasonal') !== false) $icon = 'fas fa-calendar-alt';
                        elseif (strpos($name_lower, 'wedding') !== false) $icon = 'fas fa-heart';
                        elseif (strpos($name_lower, 'tropical') !== false) $icon = 'fas fa-umbrella-beach';
                        elseif (strpos($name_lower, 'succulent') !== false) $icon = 'fas fa-seedling';
                        
                        $product_count = $category_stats[$category['id']] ?? 0;
                    ?>
                    <div class="category-card">
                        <div class="category-header">
                            <div class="category-icon">
                                <i class="<?php echo $icon; ?>"></i>
                            </div>
                            <div class="category-name"><?php echo htmlspecialchars($category['name']); ?></div>
                        </div>
                        
                        <div class="category-description">
                            <?php echo htmlspecialchars($category['description']); ?>
                        </div>
                        
                        <div class="category-stats">
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $product_count; ?></span>
                                <span class="stat-label-small">Products</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $product_count * 12; ?></span>
                                <span class="stat-label-small">Monthly Sales</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $product_count > 0 ? 'Active' : 'Empty'; ?></span>
                                <span class="stat-label-small">Status</span>
                            </div>
                        </div>
                        
                        <div class="category-meta">
                            <div class="category-date">
                                <i class="far fa-calendar"></i>
                                Created: <?php echo date('M j, Y', strtotime($category['created_at'])); ?>
                            </div>
                            
                            <div class="category-actions">
                                <button class="btn btn-outline btn-sm" onclick="editCategory(<?php echo $category['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                    <button type="submit" name="delete_category" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this category?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-tags" style="font-size: 4rem; color: var(--border); margin-bottom: 20px;"></i>
                    <h3 style="color: var(--dark); margin-bottom: 10px;">No Categories Found</h3>
                    <p style="color: var(--dark-light);">Start by adding your first category using the form above.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Scroll to form function
        function scrollToForm() {
            document.getElementById('add-category').scrollIntoView({ 
                behavior: 'smooth' 
            });
            document.getElementById('category-name').focus();
        }

        // Edit category function
        function editCategory(categoryId) {
            // In a real application, you would open a modal or redirect to edit page
            alert('Edit category with ID: ' + categoryId + '\nThis would open an edit form in a real application.');
        }

        // Add hover animations to cards
        document.addEventListener('DOMContentLoaded', function() {
            const statCards = document.querySelectorAll('.stat-card');
            const categoryCards = document.querySelectorAll('.category-card');
            
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
            
            categoryCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.05}s`;
            });
        });
    </script>
</body>
</html>
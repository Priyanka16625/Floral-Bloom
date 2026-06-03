<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle product actions
$message = '';
if ($_POST) {
    if (isset($_POST['add_product'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = $_POST['price'];
        $original_price = $_POST['original_price'] ?: $price;
        $category_id = $_POST['category_id'];
        $stock_quantity = $_POST['stock_quantity'];
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;

        // Handle image upload
        $image_url = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../uploads/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $image_name = time() . '_' . basename($_FILES["image"]["name"]);
            $image_url = "uploads/" . $image_name;
            move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $image_name);
        }

        $query = "INSERT INTO products (name, description, price, original_price, category_id, image_url, stock_quantity, is_featured) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$name, $description, $price, $original_price, $category_id, $image_url, $stock_quantity, $is_featured])) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> Product added successfully!</div>";
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to add product!</div>";
        }
    }
    
    if (isset($_POST['delete_product'])) {
        $product_id = $_POST['product_id'];
        $query = "DELETE FROM products WHERE id = ?";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$product_id])) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> Product deleted successfully!</div>";
        } else {
            $message = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> Failed to delete product!</div>";
        }
    }
}

// Get all products with categories
$products = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get categories for dropdown
$categories = $db->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$total_products = count($products);
$featured_products = 0;
$low_stock = 0;

foreach ($products as $product) {
    if ($product['is_featured']) $featured_products++;
    if ($product['stock_quantity'] < 10) $low_stock++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Floral Bloom</title>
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
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 8px;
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
            min-height: 100px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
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
            padding: 8px 16px;
            font-size: 0.9rem;
        }
        
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid var(--border);
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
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
            background: var(--gradient-accent);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .product-description {
            color: var(--dark-light);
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
            margin-bottom: 10px;
        }
        
        .current-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary);
        }
        
        .original-price {
            font-size: 1rem;
            color: var(--dark-light);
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
        
        .stock-low {
            color: var(--danger);
        }
        
        .stock-good {
            color: var(--success);
        }
        
        .product-actions {
            display: flex;
            gap: 8px;
        }
        
        .product-actions .btn {
            flex: 1;
            text-align: center;
            justify-content: center;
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
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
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
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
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
            
            .product-header {
                flex-direction: column;
                gap: 8px;
            }
            
            .product-actions {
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
                
                <div class="nav-item active">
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
                        <i class="fas fa-leaf"></i>
                        Manage Products
                    </h1>
                    <p>Add, edit, and manage products for your floral shop</p>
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
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_products; ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-number"><?php echo $featured_products; ?></div>
                    <div class="stat-label">Featured Products</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-number"><?php echo $low_stock; ?></div>
                    <div class="stat-label">Low Stock</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-number"><?php echo count($categories); ?></div>
                    <div class="stat-label">Categories</div>
                </div>
            </div>

            <!-- Add Product Form -->
            <div class="form-container" id="add-product">
                <h2 class="form-title">
                    <i class="fas fa-plus-circle"></i>
                    Add New Product
                </h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="product-name">
                            <i class="fas fa-tag"></i> Product Name
                        </label>
                        <input type="text" id="product-name" name="name" class="form-control" placeholder="Enter product name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="product-description">
                            <i class="fas fa-align-left"></i> Description
                        </label>
                        <textarea id="product-description" name="description" class="form-control" placeholder="Enter product description" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="product-price">
                            <i class="fas fa-dollar-sign"></i> Current Price
                        </label>
                        <input type="number" id="product-price" name="price" step="0.01" class="form-control" placeholder="Enter current price" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="original-price">
                            <i class="fas fa-tag"></i> Original Price (for discount)
                        </label>
                        <input type="number" id="original-price" name="original_price" step="0.01" class="form-control" placeholder="Enter original price">
                    </div>
                    
                    <div class="form-group">
                        <label for="product-category">
                            <i class="fas fa-tags"></i> Category
                        </label>
                        <select id="product-category" name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="stock-quantity">
                            <i class="fas fa-boxes"></i> Stock Quantity
                        </label>
                        <input type="number" id="stock-quantity" name="stock_quantity" class="form-control" placeholder="Enter stock quantity" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="product-image">
                            <i class="fas fa-image"></i> Product Image
                        </label>
                        <input type="file" id="product-image" name="image" accept="image/*" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="is-featured" name="is_featured">
                            <label for="is-featured">Featured Product</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_product" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Product
                    </button>
                </form>
            </div>

            <!-- Products List -->
            <div class="form-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h2 class="form-title" style="margin: 0;">
                        <i class="fas fa-list"></i>
                        All Products (<?php echo $total_products; ?>)
                    </h2>
                    
                    <button class="btn btn-outline" onclick="scrollToForm()">
                        <i class="fas fa-plus"></i> Add New
                    </button>
                </div>
                
                <?php if (count($products) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): 
                        $stock_class = $product['stock_quantity'] < 10 ? 'stock-low' : 'stock-good';
                        $stock_text = $product['stock_quantity'] < 10 ? 'Low Stock' : 'In Stock';
                    ?>
                    <div class="product-card">
                        <img src="../<?php echo $product['image_url'] ?: 'assets/images/placeholder.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="product-image"
                             onerror="this.src='https://via.placeholder.com/300x200/f8f9fa/8e44ad?text=Floral+Bloom'">
                        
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
                                <span class="stock-info <?php echo $stock_class; ?>">
                                    <?php echo $stock_text; ?> (<?php echo $product['stock_quantity']; ?>)
                                </span>
                            </div>
                            
                            <div class="product-actions">
                                <button class="btn btn-outline btn-sm" onclick="editProduct(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display: inline; flex: 1;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" name="delete_product" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this product?')">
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
                    <i class="fas fa-box-open" style="font-size: 4rem; color: var(--border); margin-bottom: 20px;"></i>
                    <h3 style="color: var(--dark); margin-bottom: 10px;">No Products Found</h3>
                    <p style="color: var(--dark-light);">Start by adding your first product using the form above.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Scroll to form function
        function scrollToForm() {
            document.getElementById('add-product').scrollIntoView({ 
                behavior: 'smooth' 
            });
            document.getElementById('product-name').focus();
        }

        // Edit product function
        function editProduct(productId) {
            // In a real application, you would open a modal or redirect to edit page
            alert('Edit product with ID: ' + productId + '\nThis would open an edit form in a real application.');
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
<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];
$activeForm = $_SESSION['active_form'] ?? 'login';
$success_message = $_SESSION['login_success'] ?? $_SESSION['logout_success'] ?? '';

// Initialize cart and wishlist if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Get products from database
$products = [];
try {
    $stmt = $db->query("SELECT id, name, price, original_price, image_url, is_featured FROM products WHERE stock_quantity > 0 ORDER BY created_at DESC LIMIT 8");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If products table doesn't exist, use sample data
    $products = [
        [
            'id' => 1,
            'name' => 'Rose Bouquet',
            'price' => 45.99,
            'original_price' => 51.99,
            'image_url' => 'images/rose-bouquet.jpg',
            'is_featured' => 1
        ],
        [
            'id' => 2,
            'name' => 'Tulip Arrangement',
            'price' => 35.99,
            'original_price' => null,
            'image_url' => 'images/tulip-arrangement.jpg',
            'is_featured' => 0
        ],
        [
            'id' => 3,
            'name' => 'Sunflower Bundle',
            'price' => 29.99,
            'original_price' => 35.99,
            'image_url' => 'images/sunflower-bundle.jpg',
            'is_featured' => 1
        ],
        [
            'id' => 4,
            'name' => 'Orchid Plant',
            'price' => 55.99,
            'original_price' => null,
            'image_url' => 'images/orchid-plant.jpg',
            'is_featured' => 0
        ]
    ];
}

// Get reviews from database
$reviews = [];
$review_error = '';
$review_success = '';

// Check if user is logged in PROPERLY
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$userRole = $_SESSION['user_role'] ?? '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!$isLoggedIn) {
        $review_error = 'Please login to submit a review.';
    } else {
        $rating = $_POST['rating'] ?? 0;
        $comment = trim($_POST['comment'] ?? '');
        $user_id = $_SESSION['user_id'];
        $user_name = $_SESSION['user_name'];

        // Debug: Check what values we're getting
        error_log("Review Submission - User ID: $user_id, Rating: $rating, Comment: $comment");

        if ($rating < 1 || $rating > 5) {
            $review_error = 'Please select a valid rating (1-5 stars).';
        } elseif (empty($comment)) {
            $review_error = 'Please write your review comment.';
        } elseif (strlen($comment) < 10) {
            $review_error = 'Review comment must be at least 10 characters long.';
        } else {
            try {
                // Check if reviews table exists, if not create it
                $table_check = $db->query("SHOW TABLES LIKE 'reviews'");
                if ($table_check->rowCount() == 0) {
                    // Create reviews table
                    $db->query("CREATE TABLE reviews (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        user_name VARCHAR(100) NOT NULL,
                        rating INT NOT NULL,
                        comment TEXT NOT NULL,
                        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )");
                }

                // Check if user already submitted a review
                $check_stmt = $db->prepare("SELECT id FROM reviews WHERE user_id = ?");
                $check_stmt->execute([$user_id]);
                
                if ($check_stmt->rowCount() > 0) {
                    $review_error = 'You have already submitted a review.';
                } else {
                    // Insert new review
                    $insert_stmt = $db->prepare("INSERT INTO reviews (user_id, user_name, rating, comment, status) VALUES (?, ?, ?, ?, 'pending')");
                    $result = $insert_stmt->execute([$user_id, $user_name, $rating, $comment]);
                    
                    if ($result) {
                        $review_success = 'Thank you for your review! It will be visible after approval.';
                        // Clear the form
                        $_POST['rating'] = $_POST['comment'] = '';
                    } else {
                        $review_error = 'Failed to submit review. Please try again.';
                    }
                }
            } catch (PDOException $e) {
                error_log("Review submission error: " . $e->getMessage());
                $review_error = 'Failed to submit review. Please try again.';
            }
        }
    }
}

// Get approved reviews to display
try {
    $review_stmt = $db->query("SELECT user_name, rating, comment, created_at FROM reviews WHERE status = 'approved' ORDER BY created_at DESC LIMIT 3");
    $reviews = $review_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If reviews table doesn't exist or error, use sample reviews
    $reviews = [
        [
            'user_name' => 'Sarah Johnson',
            'rating' => 5,
            'comment' => 'Absolutely stunning flowers! The bouquet was even more beautiful than I expected. Fresh and delivered right on time.',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'user_name' => 'Michael Brown',
            'rating' => 4,
            'comment' => 'The flowers lasted so long and smelled amazing! Great customer service and fast delivery.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
        ]
    ];
}

// Calculate cart totals
$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += $item['quantity'];
}

$wishlist_count = count($_SESSION['wishlist']);

// Clear session errors
unset($_SESSION['login_error']);
unset($_SESSION['register_error']);
unset($_SESSION['active_form']);
unset($_SESSION['login_success']);
unset($_SESSION['logout_success']);

function showError($error) {
    return !empty($error) ? "<p class='error-message'>$error</p>" : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Floral Bloom - Flower Shop</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
  <style>
    /* Success Messages */
    .success-message, .cart-success, .wishlist-success {
        background: linear-gradient(135deg, #27ae60, #2ecc71);
        color: white;
        padding: 15px 20px;
        border-radius: 10px;
        margin: 10px 20px;
        text-align: center;
        animation: slideIn 0.3s ease;
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 10000;
        min-width: 300px;
    }

    .cart-error, .wishlist-error, .error-message {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        padding: 15px 20px;
        border-radius: 10px;
        margin: 10px 20px;
        text-align: center;
        animation: slideIn 0.3s ease;
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 10000;
        min-width: 300px;
    }

    /* Notification Styles */
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        font-weight: 600;
        z-index: 10000;
        animation: slideInRight 0.3s ease;
        min-width: 300px;
        text-align: center;
    }

    .notification.success {
        background: linear-gradient(135deg, #28a745, #20c997);
    }

    .notification.error {
        background: linear-gradient(135deg, #dc3545, #c82333);
    }

    @keyframes slideIn {
        from {
            transform: translateX(-50%) translateY(-20px);
            opacity: 0;
        }
        to {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
    }

    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }

    /* Cart and Wishlist Count Badges */
    .cart-icon, .wishlist-icon {
        position: relative;
        display: inline-block;
    }

    .cart-count, .wishlist-count {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #e74c3c;
        color: white;
        border-radius: 50%;
        width: 18px;
        height: 18px;
        font-size: 0.7rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
    }

    /* Product Card Enhancements */
    .box-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .box {
        background: #fff;
        border: 0.1rem solid rgba(0,0,0,0.1);
        border-radius: 0.5rem;
        text-align: center;
        padding: 2rem;
        position: relative;
        overflow: hidden;
        transition: 0.3s;
    }

    .box:hover {
        border-color: var(--pink);
        transform: translateY(-5px);
        box-shadow: 0 1rem 2rem rgba(0,0,0,0.1);
    }

    .box .image {
        position: relative;
        height: 200px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
    }

    .box .image img {
        max-width: 100%;
        max-height: 100%;
        object-fit: cover;
        border-radius: 0.5rem;
    }

    .box .image .placeholder {
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6c757d;
        font-size: 3rem;
    }

    .box .icons {
        position: absolute;
        top: 1rem;
        right: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .box .icons form {
        margin: 0;
    }

    .box .icons button {
        width: 3rem;
        height: 3rem;
        line-height: 3rem;
        background: #fff;
        border: none;
        border-radius: 50%;
        color: #333;
        font-size: 1.2rem;
        box-shadow: 0 0.1rem 0.5rem rgba(0,0,0,0.1);
        cursor: pointer;
        transition: 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .box .icons button:hover {
        background: var(--pink);
        color: #fff;
        transform: scale(1.1);
    }

    .box .discount {
        position: absolute;
        top: 1rem;
        left: 1rem;
        background: var(--pink);
        color: #fff;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        font-size: 1.2rem;
        font-weight: bold;
        z-index: 1;
    }

    .box .content {
        padding: 1rem 0 0;
    }

    .box .content h3 {
        color: #333;
        font-size: 1.7rem;
        margin-bottom: 0.5rem;
        height: 4rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .box .content .price {
        color: var(--pink);
        font-size: 1.7rem;
        font-weight: bolder;
        margin-bottom: 1rem;
    }

    .box .content .price span {
        color: #666;
        font-size: 1.5rem;
        text-decoration: line-through;
        margin-left: 0.5rem;
    }

    .btn {
        display: inline-block;
        margin-top: 1rem;
        padding: 0.8rem 2rem;
        background: var(--pink);
        color: #fff;
        border: none;
        border-radius: 0.5rem;
        font-size: 1.4rem;
        cursor: pointer;
        transition: 0.3s;
        text-decoration: none;
    }

    .btn:hover {
        background: #ff4d94;
        transform: translateY(-2px);
        box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.2);
    }

    /* Auth Buttons */
    .auth-buttons {
        display: flex;
        gap: 1rem;
    }

    .login-btn-modal, .register-btn-modal {
        padding: 0.8rem 1.5rem;
        background: var(--pink);
        color: white;
        border: none;
        border-radius: 0.5rem;
        cursor: pointer;
        font-size: 1.4rem;
        transition: 0.3s;
    }

    .login-btn-modal:hover, .register-btn-modal:hover {
        background: #ff4d94;
        transform: translateY(-2px);
    }

    /* Modal Styles */
    .auth-modal {
        display: none;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        padding: 2rem;
        border-radius: 1rem;
        box-shadow: 0 1rem 3rem rgba(0,0,0,0.3);
        z-index: 10001;
        min-width: 400px;
        max-width: 90%;
    }

    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 10000;
    }

    .close-btn-modal {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: none;
        border: none;
        font-size: 2rem;
        cursor: pointer;
        color: #666;
    }

    .close-btn-modal:hover {
        color: #333;
    }

    .form-box {
        display: none;
    }

    .form-box.active {
        display: block;
    }

    .input-box {
        position: relative;
        margin-bottom: 2rem;
    }

    .input-box input, .input-box textarea, .input-box select {
        width: 100%;
        padding: 1rem;
        border: 0.1rem solid rgba(0,0,0,0.1);
        border-radius: 0.5rem;
        font-size: 1.4rem;
    }

    .input-box i {
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #666;
    }

    .switch-form {
        color: var(--pink);
        text-decoration: none;
    }

    .switch-form:hover {
        text-decoration: underline;
    }

    /* User Dropdown */
    .user-menu {
        position: relative;
        display: inline-block;
    }

    .user-dropdown {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 0.5rem;
        box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1);
        padding: 1rem;
        min-width: 200px;
        display: none;
        z-index: 1000;
    }

    .user-menu:hover .user-dropdown {
        display: block;
    }

    .user-link, .admin-btn, .logout-btn {
        display: block;
        padding: 0.8rem 1rem;
        color: #333;
        text-decoration: none;
        border-radius: 0.3rem;
        transition: 0.3s;
        margin-bottom: 0.5rem;
        text-align: left;
    }

    .user-link:hover, .admin-btn:hover {
        background: var(--pink);
        color: white;
    }

    .logout-btn {
        background: #e74c3c;
        color: white;
        text-align: center;
        border: none;
        width: 100%;
        cursor: pointer;
    }

    .logout-btn:hover {
        background: #c0392b;
    }

    /* No Products Message */
    .no-products {
        grid-column: 1 / -1;
        text-align: center;
        padding: 4rem 2rem;
        color: #666;
    }

    .no-products i {
        font-size: 4rem;
        margin-bottom: 1rem;
        color: #ddd;
    }

    /* Review Section */
    .review {
        padding: 2rem 9%;
        background: #f9f9f9;
    }

    .review .box-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }

    .review .box {
        background: white;
        padding: 2rem;
        border-radius: 0.5rem;
        box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
        text-align: center;
        transition: 0.3s;
    }

    .review .box:hover {
        transform: translateY(-5px);
        box-shadow: 0 1rem 2rem rgba(0,0,0,0.15);
    }

    .review .box .stars {
        color: #ffd700;
        font-size: 1.5rem;
        margin-bottom: 1rem;
    }

    .review .box p {
        font-size: 1.4rem;
        color: #666;
        line-height: 1.8;
        margin-bottom: 1rem;
        font-style: italic;
    }

    .review .box .user {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        margin-top: 1rem;
    }

    .review .box .user .user-img {
        width: 5rem;
        height: 5rem;
        border-radius: 50%;
        background: var(--pink);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.8rem;
        font-weight: bold;
    }

    .review .box .user h3 {
        font-size: 1.6rem;
        color: #333;
        margin-bottom: 0.5rem;
    }

    .review .box .user span {
        font-size: 1.2rem;
        color: #999;
    }

    /* Review Form */
    .review-form {
        background: white;
        padding: 3rem;
        border-radius: 1rem;
        box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1);
        max-width: 600px;
        margin: 0 auto;
    }

    .review-form h3 {
        text-align: center;
        color: #333;
        margin-bottom: 2rem;
        font-size: 2.2rem;
    }

    .rating-input {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-bottom: 2rem;
        flex-direction: row-reverse;
    }

    .rating-input input {
        display: none;
    }

    .rating-input label {
        font-size: 2.5rem;
        color: #ddd;
        cursor: pointer;
        transition: 0.3s;
    }

    .rating-input label:hover,
    .rating-input label:hover ~ label,
    .rating-input input:checked ~ label {
        color: #ffd700;
    }

    .review-form .input-box {
        margin-bottom: 2rem;
    }

    .review-form textarea {
        height: 150px;
        resize: vertical;
    }

    .review-message {
        padding: 1rem;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        text-align: center;
        font-size: 1.4rem;
    }

    .review-message.success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .review-message.error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Contact Section */
    .contact {
        padding: 2rem 9%;
        background: white;
    }

    .contact .row {
        display: flex;
        flex-wrap: wrap;
        gap: 2rem;
    }

    .contact .map {
        flex: 1 1 300px;
        border-radius: 0.5rem;
        overflow: hidden;
    }

    .contact .map iframe {
        width: 100%;
        height: 300px;
        border: none;
    }

    .contact form {
        flex: 1 1 300px;
        background: #f9f9f9;
        padding: 2rem;
        border-radius: 0.5rem;
    }

    .contact form .input-box {
        margin-bottom: 1.5rem;
    }

    .contact form textarea {
        height: 150px;
        resize: none;
    }

    /* Footer */
    .footer {
        background: #635f5fff;
        color: black;
        padding: 3rem 9% 1rem;
    }

    .footer .box-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .footer .box h3 {
        font-size: 1.8rem;
        color: var(--pink);
        margin-bottom: 1.5rem;
    }

    .footer .box a {
        display: block;
        color: #070707ff;
        font-size: 1.4rem;
        margin-bottom: 1rem;
        text-decoration: none;
        transition: 0.3s;
    }

    .footer .box a:hover {
        color: var(--pink);
        padding-left: 0.5rem;
    }

    .footer .box p {
        font-size: 1.4rem;
        color: #050505ff;
        line-height: 1.8;
        margin-bottom: 1rem;
    }

    .footer .credit {
        text-align: center;
        padding-top: 2rem;
        margin-top: 2rem;
        border-top: 0.1rem solid rgba(255,255,255,0.1);
        font-size: 1.4rem;
        color: #060606ff;
    }

    .footer .social {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }

    .footer .social a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 4rem;
        height: 4rem;
        background: var(--pink);
        color: white;
        border-radius: 50%;
        font-size: 1.8rem;
        text-decoration: none;
        transition: 0.3s;
    }

    .footer .social a:hover {
        background: white;
        color: var(--pink);
        transform: translateY(-5px);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .box-container {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .box {
            padding: 1.5rem;
        }
        
        .user-dropdown {
            position: fixed;
            top: 60px;
            left: 0;
            right: 0;
            margin: 0 1rem;
        }
        
        .box .content h3 {
            font-size: 1.5rem;
            height: auto;
        }

        .auth-modal {
            min-width: 90%;
            padding: 1.5rem;
        }

        .auth-buttons {
            flex-direction: column;
            gap: 0.5rem;
        }

        .notification {
            left: 20px;
            right: 20px;
            min-width: auto;
        }

        .footer .box-container {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .footer .social {
            justify-content: center;
        }

        .review-form {
            padding: 2rem;
            margin: 0 1rem;
        }

        .rating-input label {
            font-size: 2rem;
        }
    }

    @media (max-width: 480px) {
        .box-container {
            grid-template-columns: 1fr;
        }
    }
  </style>
</head>
<body>
    <?php if (!empty($success_message)): ?>
        <div class="success-message"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <!-- Header -->
    <header>
        <input type="checkbox" name="" id="toggler">
        <label for="toggler" class="fas fa-bars"></label>
        <div class="logo">
            <img src="logo.jpg" alt="Floral Bloom Logo">
        </div>
        <h1 class="title"><b>Floral Bloom</b></h1>
        <nav class="navbar">
            <ul>
                <li><a href="#home">home</a></li>
                <li><a href="#about">about</a></li>
                <li><a href="#products">products</a></li>
                <li><a href="#review">review</a></li>
            </ul>
        </nav>
        <div class="user-auth">
            <?php if ($isLoggedIn): ?>
                <div class="user-menu">
                    <span>Welcome, <?php echo $userName; ?>!</span>
                    <div class="user-dropdown">
                        <a href="user/profile.php" class="user-link">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="user/orders.php" class="user-link">
                            <i class="fas fa-shopping-bag"></i> My Orders
                        </a>
                        <a href="wishlist.php" class="user-link">
                            <i class="fas fa-heart"></i> My Wishlist (<?php echo $wishlist_count; ?>)
                        </a>
                        <?php if ($userRole === 'admin'): ?>
                            <a href="admins/dashboard.php" class="admin-btn">
                                <i class="fas fa-cog"></i> Admin Panel
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="auth-buttons">
                    <button type="button" class="login-btn-modal" onclick="showLoginForm()">Login</button>
                    <button type="button" class="register-btn-modal" onclick="showRegisterForm()">Register</button>
                </div>
            <?php endif; ?>
        </div>
        <div class="icons">
            <div class="wishlist-icon">
                <a href="<?php echo $isLoggedIn ? 'wishlist.php' : 'javascript:void(0);'; ?>" 
                   class="fas fa-heart"
                   <?php if (!$isLoggedIn): ?>onclick="showLoginForm(); showNotification('Please login to view your wishlist', 'error');"<?php endif; ?>>
                    <?php if ($wishlist_count > 0): ?>
                        <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>          
            <div class="cart-icon">
                <a href="<?php echo $isLoggedIn ? 'cart.php' : 'javascript:void(0);'; ?>" 
                   class="fas fa-shopping-cart"
                   <?php if (!$isLoggedIn): ?>onclick="showLoginForm(); showNotification('Please login to view your cart', 'error');"<?php endif; ?>>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
       
            <a href="<?php echo $isLoggedIn ? 'user/profile.php' : 'javascript:void(0);'; ?>" 
               class="fas fa-user" 
               <?php if (!$isLoggedIn): ?>onclick="showLoginForm()"<?php endif; ?>></a> 
        </div>
    </header>

    <section class="home" id="home">
        <div class="content">
            <h3>Fresh Flowers</h3>
            <span> Natural and Beautiful Flowers</span>
            <center><p>Floral Bloom is a flower bouquet, Its is a creative arrangement of flowers,
                often handheld or displayed in a vase,
                used for expressing emotions, celebrating occasions, or as home decor.</p></center>
            <a href="#products" class="btn">Shop Now</a>
        </div>
    </section>

    <section class="about" id="about">
        <h1 class="heading"> <span>about</span> us </h1>
        <div class="row">
            <div class="video-container">
                <video src="aboutus.mp4" loop autoplay muted></video>
                <h3>Best Flower Sellers</h3>
            </div>
            <div class="content">
                <h3>Why Choose Us?</h3>
                <p>"Every bouquet tells a story-let yours bloom with love."</p>
                <p>We are the best flower sellers in the town. 
                    We provide fresh and beautiful flowers at affordable prices. 
                    We have a wide variety of flowers to choose from. 
                    We also provide flower delivery services.</p>
                <a href="#contact" class="btn">Contact Us</a>
            </div>
        </div>
    </section>

    <section class="icons-container">
        <div class="icons">
            <img src="free.jpg" alt="Free Delivery">
            <div class="info">
                <h3>Free delivery</h3>
                <span>on all orders</span>
            </div>
        </div>
        <div class="icons">
            <img src="money.jpg" alt="Money Back">
            <div class="info">
                <h3>10 days returns</h3>
                <span>moneyback guarantee</span>
            </div>
        </div>
        <div class="icons">
            <img src="gift.jpg" alt="Offers and Gifts">
            <div class="info">
                <h3>offers and gifts</h3>
                <span>on all orders</span>
            </div>
        </div>
        <div class="icons">
            <img src="securepay.jpg" alt="Secure Payments">
            <div class="info">
                <h3>secure payments</h3>
                <span>protected by paypal</span>
            </div>
        </div>
    </section>

    <section class="products" id="products">
        <h1 class="heading">Latest <span>products</span></h1>
        <div class="box-container">
            <?php if (empty($products)): ?>
                <div class="no-products">
                    <i class="fas fa-seedling"></i>
                    <h3>No Products Available</h3>
                    <p>Check back soon for our beautiful flower collection!</p>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="box">
                        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                            <?php 
                                $discount = round((($product['original_price'] - $product['price']) / $product['original_price']) * 100);
                            ?>
                            <div class="discount">-<?php echo $discount; ?>%</div>
                        <?php endif; ?>
                        
                        <div class="image">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?php echo $product['image_url']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="placeholder" style="display: none;">
                                    <i class="fas fa-flower"></i>
                                </div>
                            <?php else: ?>
                                <div class="placeholder">
                                    <i class="fas fa-flower"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="icons">
                                <form method="POST" class="wishlist-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" name="add_to_wishlist" title="Add to Wishlist" class="wishlist-btn">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                </form>
                                <form method="POST" class="cart-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" name="add_to_cart" title="Add to Cart" class="cart-btn">
                                        <i class="fas fa-shopping-cart"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="content">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="price">
                                $<?php echo number_format($product['price'], 2); ?>
                                <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                                    <span>$<?php echo number_format($product['original_price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="<?php echo $isLoggedIn ? 'products.php' : 'javascript:void(0);'; ?>" 
                               class="btn" 
                               <?php if (!$isLoggedIn): ?>onclick="showLoginForm(); showNotification('Please login to view product details', 'error');"<?php endif; ?>>
                               View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Review Section -->
    <section class="review" id="review">
        <h1 class="heading"> Customer's <span>review</span> </h1>
        
        <!-- Display existing reviews -->
        <div class="box-container">
            <?php if (empty($reviews)): ?>
                <div class="no-products">
                    <i class="fas fa-comments"></i>
                    <h3>No Reviews Yet</h3>
                    <p>Be the first to share your experience with us!</p>
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="box">
                        <div class="stars">
                            <?php
                            $rating = $review['rating'];
                            for ($i = 1; $i <= 5; $i++):
                                if ($i <= $rating):
                                    echo '<i class="fas fa-star"></i>';
                                else:
                                    echo '<i class="far fa-star"></i>';
                                endif;
                            endfor;
                            ?>
                        </div>
                        <p>"<?php echo htmlspecialchars($review['comment']); ?>"</p>
                        <div class="user">
                            <div class="user-img">
                                <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                            </div>
                            <div class="user-info">
                                <h3><?php echo htmlspecialchars($review['user_name']); ?></h3>
                                <span>
                                    <?php 
                                    $date = new DateTime($review['created_at']);
                                    echo $date->format('F j, Y');
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Review Submission Form -->
        <div class="review-form">
            <h3>Share Your Experience</h3>
            
            <?php if (!empty($review_error)): ?>
                <div class="review-message error">
                    <?php echo $review_error; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($review_success)): ?>
                <div class="review-message success">
                    <?php echo $review_success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($isLoggedIn): ?>
                <form method="POST" action="#review">
                    <div class="rating-input">
                        <input type="radio" id="star5" name="rating" value="5" <?php echo (isset($_POST['rating']) && $_POST['rating'] == 5) ? 'checked' : ''; ?>>
                        <label for="star5" title="5 stars"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star4" name="rating" value="4" <?php echo (isset($_POST['rating']) && $_POST['rating'] == 4) ? 'checked' : ''; ?>>
                        <label for="star4" title="4 stars"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star3" name="rating" value="3" <?php echo (isset($_POST['rating']) && $_POST['rating'] == 3) ? 'checked' : ''; ?>>
                        <label for="star3" title="3 stars"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star2" name="rating" value="2" <?php echo (isset($_POST['rating']) && $_POST['rating'] == 2) ? 'checked' : ''; ?>>
                        <label for="star2" title="2 stars"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="star1" name="rating" value="1" <?php echo (isset($_POST['rating']) && $_POST['rating'] == 1) ? 'checked' : ''; ?>>
                        <label for="star1" title="1 star"><i class="fas fa-star"></i></label>
                    </div>
                    
                    <div class="input-box">
                        <textarea name="comment" placeholder="Share your experience with our flowers and service..." required><?php echo $_POST['comment'] ?? ''; ?></textarea>
                    </div>
                    
                    <button type="submit" name="submit_review" class="btn">Submit Review</button>
                </form>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem;">
                    <p style="font-size: 1.6rem; color: #666; margin-bottom: 2rem;">
                        Please login to share your experience with us.
                    </p>
                    <button type="button" class="btn" onclick="showLoginForm()">Login to Review</button>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <section class="footer">
        <div class="box-container">
            <div class="box">
                <h3>Quick Links</h3>
                <a href="#home">Home</a>
                <a href="#about">About</a>
                <a href="#products">Products</a>
                <a href="#review">Review</a>
                <a href="#contact">Contact</a>
            </div>
            
            <div class="box">
                <h3>Locations</h3>
                <p>Bangalore</p>
                <p>Chennai</p>
                <p>Mumbai</p>
                <p>Delhi</p>
            </div>
            
            <div class="box">
                <h3>Contact Info</h3>
                <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                <p><i class="fas fa-envelope"></i> info@floralbloom.com</p>
                <p><i class="fas fa-map-marker-alt"></i> 123 Flower Street, NY 10001</p>
                <div class="social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-pinterest"></i></a>
                </div>
            </div>
        </div>
        
        <div class="credit">
            &copy; <?php echo date('Y'); ?> Floral Bloom. All rights reserved. | 
            Designed with <i class="fas fa-heart" style="color: var(--pink);"></i> by Floral Bloom Team
        </div>
    </section>

    <!-- Login/Register Modal -->
    <div class="auth-modal" id="authModal">
        <button type="button" class="close-btn-modal" id="closeModal"><i class='bx bx-x'></i></button>
        
        <div class="form-box login <?php echo $activeForm === 'login' ? 'active' : ''; ?>" id="loginForm">
            <h2>Login</h2>
            <form action="login_register.php" method="post">
                <?= showError($errors['login']) ?>
                <div class="input-box">
                    <input type="email" name="email" placeholder="Email" required value="<?php echo $_POST['email'] ?? ''; ?>">
                    <i class='bx bxs-envelope'></i> 
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Password" required>
                    <i class='bx bxs-lock'></i> 
                </div>
                <button type="submit" name="login_btn" class="btn">Login</button>
                <p>Don't have an account? <a href="#" class="switch-form" onclick="showRegisterForm()">Register</a></p>
            </form>
        </div>
        
        <div class="form-box register <?php echo $activeForm === 'register' ? 'active' : ''; ?>" id="registerForm">
            <h2>Register</h2>
            <form action="login_register.php" method="post">
                <?= showError($errors['register']) ?>
                <div class="input-box">
                    <input type="text" name="name" placeholder="Full Name" required value="<?php echo $_POST['name'] ?? ''; ?>">
                    <i class='bx bxs-user'></i> 
                </div>
                <div class="input-box">
                    <input type="email" name="email" placeholder="Email" required value="<?php echo $_POST['email'] ?? ''; ?>">
                    <i class='bx bxs-envelope'></i> 
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Password" required>
                    <i class='bx bxs-lock'></i> 
                </div>
                <div class="input-box">
                    <input type="tel" name="phone" placeholder="Phone Number" value="<?php echo $_POST['phone'] ?? ''; ?>">
                    <i class='bx bxs-phone'></i> 
                </div>
                <div class="input-box">
                    <textarea name="address" placeholder="Address" rows="3"><?php echo $_POST['address'] ?? ''; ?></textarea>
                </div>
                <select name="role" required>
                    <option value="">--Select Role--</option>
                    <option value="user" <?php echo (($_POST['role'] ?? '') === 'user') ? 'selected' : ''; ?>>User</option>
                    <option value="admin" <?php echo (($_POST['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
                <button type="submit" name="register_btn" class="btn">Register</button>
                <p>Already have an account? <a href="#" class="switch-form" onclick="showLoginForm()">Login</a></p>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalOverlay"></div>
    <script>
    // Modal functions
    function showLoginForm() {
        document.getElementById('loginForm').classList.add('active');
        document.getElementById('registerForm').classList.remove('active');
        document.getElementById('authModal').style.display = 'block';
        document.getElementById('modalOverlay').style.display = 'block';
    }

    function showRegisterForm() {
        document.getElementById('registerForm').classList.add('active');
        document.getElementById('loginForm').classList.remove('active');
        document.getElementById('authModal').style.display = 'block';
        document.getElementById('modalOverlay').style.display = 'block';
    }

    // Close modals
    document.getElementById('closeModal').addEventListener('click', function() {
        document.getElementById('authModal').style.display = 'none';
        document.getElementById('modalOverlay').style.display = 'none';
    });

    document.getElementById('modalOverlay').addEventListener('click', function() {
        document.getElementById('authModal').style.display = 'none';
        this.style.display = 'none';
    });

    // Smooth scrolling for all navbar links
    document.querySelectorAll('nav a').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Auto-hide success messages after 3 seconds
    setTimeout(function() {
        const messages = document.querySelectorAll('.success-message, .cart-success, .wishlist-success, .cart-error, .wishlist-error, .error-message');
        messages.forEach(message => {
            if (message) {
                message.style.display = 'none';
            }
        });
    }, 3000);

    // Handle image loading errors
    document.addEventListener('DOMContentLoaded', function() {
        const images = document.querySelectorAll('.box .image img');
        images.forEach(img => {
            img.addEventListener('error', function() {
                this.style.display = 'none';
                const placeholder = this.nextElementSibling;
                if (placeholder && placeholder.classList.contains('placeholder')) {
                    placeholder.style.display = 'flex';
                }
            });
        });

        // Handle wishlist buttons
        const wishlistForms = document.querySelectorAll('.wishlist-form');
        wishlistForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                <?php if (!$isLoggedIn): ?>
                    showLoginForm();
                    showNotification('Please login to add items to wishlist', 'error');
                    return false;
                <?php endif; ?>
                
                const formData = new FormData(this);
                const button = this.querySelector('.wishlist-btn');
                
                // Add loading state
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                button.disabled = true;
                
                fetch('add_to_wishlist.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    // Reset button state
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                    
                    if (data.success) {
                        // Update wishlist count
                        const wishlistCount = document.querySelector('.wishlist-count');
                        if (wishlistCount) {
                            wishlistCount.textContent = data.wishlist_count;
                        } else {
                            // Create wishlist count if it doesn't exist
                            const wishlistIcon = document.querySelector('.wishlist-icon a');
                            const countSpan = document.createElement('span');
                            countSpan.className = 'wishlist-count';
                            countSpan.textContent = data.wishlist_count;
                            wishlistIcon.appendChild(countSpan);
                        }
                        
                        // Show success message
                        showNotification(data.message, 'success');
                        
                        // Add visual feedback
                        button.style.background = 'var(--pink)';
                        button.style.color = 'white';
                        setTimeout(() => {
                            button.style.background = '';
                            button.style.color = '';
                        }, 1000);
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                    showNotification('Failed to add to wishlist. Please try again.', 'error');
                });
            });
        });
        
        // Handle cart buttons
        const cartForms = document.querySelectorAll('.cart-form');
        cartForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                <?php if (!$isLoggedIn): ?>
                    showLoginForm();
                    showNotification('Please login to add items to cart', 'error');
                    return false;
                <?php endif; ?>
                
                const formData = new FormData(this);
                const button = this.querySelector('.cart-btn');
                
                // Add loading state
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                button.disabled = true;
                
                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    // Reset button state
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                    
                    if (data.success) {
                        // Update cart count
                        const cartCount = document.querySelector('.cart-count');
                        if (cartCount) {
                            cartCount.textContent = data.cart_count;
                        } else {
                            // Create cart count if it doesn't exist
                            const cartIcon = document.querySelector('.cart-icon a');
                            const countSpan = document.createElement('span');
                            countSpan.className = 'cart-count';
                            countSpan.textContent = data.cart_count;
                            cartIcon.appendChild(countSpan);
                        }
                        
                        // Show success message
                        showNotification(data.message, 'success');
                        
                        // Add visual feedback
                        button.style.background = 'var(--pink)';
                        button.style.color = 'white';
                        setTimeout(() => {
                            button.style.background = '';
                            button.style.color = '';
                        }, 1000);
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                    showNotification('Failed to add to cart. Please try again.', 'error');
                });
            });
        });

        // Star rating interaction
        const starInputs = document.querySelectorAll('.rating-input input');
        starInputs.forEach(input => {
            input.addEventListener('change', function() {
                const labels = document.querySelectorAll('.rating-input label');
                const rating = parseInt(this.value);
                
                labels.forEach((label, index) => {
                    const starValue = 5 - index;
                    if (starValue <= rating) {
                        label.style.color = '#ffd700';
                    } else {
                        label.style.color = '#ddd';
                    }
                });
            });
        });

        // Initialize star colors based on checked input
        const checkedInput = document.querySelector('.rating-input input:checked');
        if (checkedInput) {
            checkedInput.dispatchEvent(new Event('change'));
        }
    });
    
    // Notification function
    function showNotification(message, type) {
        // Remove existing notifications
        const existingNotifications = document.querySelectorAll('.notification');
        existingNotifications.forEach(notification => notification.remove());
        
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
            ${message}
        `;
        
        document.body.appendChild(notification);
        
        // Remove notification after 3 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 300);
            }
        }, 3000);
    }

    // Add CSS animations if not already present
    if (!document.querySelector('#notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            @keyframes slideOutRight {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }
</script>              
</body>
</html>
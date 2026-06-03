<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get order ID from URL
$order_id = $_GET['order_id'] ?? 0;

// Fetch order details - ONLY FROM DATABASE
$order = [];
$order_items = [];
$order_status_history = [];

try {
    // Get order basic info
    $stmt = $db->prepare("
        SELECT o.*, u.name as customer_name, u.email, u.phone, u.address 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $_SESSION['error'] = "Order not found.";
        header("Location: orders.php");
        exit;
    }

    // Get order items - ONLY FROM DATABASE
    $stmt = $db->prepare("
        SELECT oi.* 
        FROM order_items oi 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get order status history - ONLY FROM DATABASE
    $stmt = $db->prepare("
        SELECT * FROM order_status_history 
        WHERE order_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$order_id]);
    $order_status_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Order details error: " . $e->getMessage());
    $_SESSION['error'] = "Failed to load order details. Please try again later.";
}

// If no order items found, show proper error
if (empty($order_items)) {
    $error_message = "No items found for this order. This order may not have been properly processed.";
}

// Get user details for sidebar
$user_id = $_SESSION['user_id'];
$user_query = $db->prepare("SELECT * FROM users WHERE id = ?");
$user_query->execute([$user_id]);
$user = $user_query->fetch(PDO::FETCH_ASSOC);

// Get orders count for sidebar
$orders_count_query = $db->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
$orders_count_query->execute([$user_id]);
$orders_count = $orders_count_query->fetch(PDO::FETCH_ASSOC)['order_count'];

// Get wishlist count
$wishlist_count = isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;

// Safe array access functions
function getOrderValue($order, $key, $default = '') {
    return isset($order[$key]) ? $order[$key] : $default;
}

function getItemValue($item, $key, $default = 0) {
    return isset($item[$key]) ? $item[$key] : $default;
}

// Calculate progress for tracking
$status_progress = [
    'ordered' => 25,
    'confirmed' => 50,
    'processing' => 50,
    'shipped' => 75,
    'out_for_delivery' => 90,
    'delivered' => 100
];

$current_status = getOrderValue($order, 'status', 'ordered');
$current_progress = isset($status_progress[$current_status]) ? $status_progress[$current_status] : 0;

// Status colors
$status_colors = [
    'ordered' => '#3498db',
    'confirmed' => '#f39c12',
    'processing' => '#f39c12',
    'shipped' => '#9b59b6',
    'out_for_delivery' => '#e67e22',
    'delivered' => '#27ae60',
    'cancelled' => '#e74c3c'
];

$current_status_color = isset($status_colors[$current_status]) ? $status_colors[$current_status] : '#95a5a6';
$payment_status = getOrderValue($order, 'payment_status', 'paid');
$payment_status_color = $payment_status === 'paid' ? '#27ae60' : '#e74c3c';

// Calculate totals from ACTUAL order items
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += getItemValue($item, 'total_price', 0);
}

$shipping = 9.99;
$tax = 0.00;
$grand_total = $subtotal + $shipping + $tax;

// Use the actual order total if available, otherwise calculate it
if (empty(getOrderValue($order, 'total_amount'))) {
    $order['total_amount'] = $grand_total;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo getOrderValue($order, 'order_number', 'N/A'); ?> - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Include your CSS styles here (same as before) -->
    <style>
        /* Your existing CSS styles */
        <?php include 'styles.css'; ?>
    </style>
</head>
<body>
    <!-- Your existing HTML structure -->
    <div class="container">
        <!-- Header, sidebar, etc. -->

        <!-- Content -->
        <div class="content">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="error-message">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- Order Header -->
            <div class="order-header">
                <div class="order-number">Order #<?php echo getOrderValue($order, 'order_number', 'N/A'); ?></div>
                <div class="order-date">
                    Placed on <?php echo date('F j, Y g:i A', strtotime(getOrderValue($order, 'created_at', 'now'))); ?>
                </div>
            </div>

            <!-- Order Items - ONLY SHOWING REAL DATA -->
            <div class="order-items">
                <h3><i class="fas fa-boxes"></i> Your Selected Products</h3>
                
                <?php if (empty($order_items)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>No order items found.</p>
                        <p class="small">This order may not have been processed correctly.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <div class="item-details">
                                <div class="item-name">
                                    <?php echo htmlspecialchars(getItemValue($item, 'product_name', 'Product')); ?>
                                </div>
                                <div class="item-price">
                                    $<?php echo number_format(getItemValue($item, 'unit_price', 0), 2); ?> each
                                </div>
                            </div>
                            <div class="item-quantity">
                                Qty: <?php echo getItemValue($item, 'quantity', 1); ?>
                            </div>
                            <div class="item-total">
                                $<?php echo number_format(getItemValue($item, 'total_price', 0), 2); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Rest of your order details HTML -->
        </div>
    </div>
</body>
</html>
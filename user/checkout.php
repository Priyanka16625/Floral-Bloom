<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get cart items
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header("Location: cart.php");
    exit;
}

// Calculate totals
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = 9.99;
$tax = 0.00;
$total = $subtotal + $shipping + $tax;

// Handle form submission
if ($_POST) {
    try {
        $db->beginTransaction();

        // Generate order number
        $order_number = 'FB-' . date('YmdHis') . rand(100, 999);
        
        // Get user address (you should have this in your users table)
        $user_stmt = $db->prepare("SELECT address FROM users WHERE id = ?");
        $user_stmt->execute([$_SESSION['user_id']]);
        $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        $address = $user['address'] ?? 'Not specified';

        // Create order
        $order_stmt = $db->prepare("
            INSERT INTO orders (user_id, order_number, total_amount, status, payment_status, shipping_address, billing_address) 
            VALUES (?, ?, ?, 'ordered', 'paid', ?, ?)
        ");
        $order_stmt->execute([
            $_SESSION['user_id'],
            $order_number,
            $total,
            $address,
            $address
        ]);
        
        $order_id = $db->lastInsertId();

        // Add order items
        $item_stmt = $db->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($cart as $item) {
            $item_total = $item['price'] * $item['quantity'];
            $item_stmt->execute([
                $order_id,
                $item['product_id'],
                $item['name'],
                $item['quantity'],
                $item['price'],
                $item_total
            ]);
        }

        // Add status history
        $status_stmt = $db->prepare("
            INSERT INTO order_status_history (order_id, status, description) 
            VALUES (?, 'ordered', 'Order placed successfully')
        ");
        $status_stmt->execute([$order_id]);

        $db->commit();

        // Clear cart and redirect to success page
        $_SESSION['cart'] = [];
        $_SESSION['last_order_id'] = $order_id;
        
        header("Location: order_success.php?order_id=" . $order_id);
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        $error = "Failed to place order: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Add your checkout styles here */
    </style>
</head>
<body>
    <!-- Checkout form with order summary -->
    <h1>Checkout</h1>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="order-summary">
        <h3>Your Order</h3>
        <?php foreach ($cart as $item): ?>
            <div class="order-item">
                <span><?php echo $item['name']; ?></span>
                <span>Qty: <?php echo $item['quantity']; ?></span>
                <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
            </div>
        <?php endforeach; ?>
        
        <div class="totals">
            <div>Subtotal: $<?php echo number_format($subtotal, 2); ?></div>
            <div>Shipping: $<?php echo number_format($shipping, 2); ?></div>
            <div>Tax: $<?php echo number_format($tax, 2); ?></div>
            <div><strong>Total: $<?php echo number_format($total, 2); ?></strong></div>
        </div>
    </div>

    <form method="POST">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-shopping-cart"></i> Place Order
        </button>
    </form>
</body>
</html>
<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle cart actions
if ($_POST) {
    if (isset($_POST['update_cart'])) {
        $cart_items = $_POST['cart_items'];
        
        foreach ($cart_items as $product_id => $quantity) {
            if ($quantity <= 0) {
                // Remove item if quantity is 0 or less
                foreach ($_SESSION['cart'] as $key => $item) {
                    if ($item['id'] == $product_id) {
                        unset($_SESSION['cart'][$key]);
                        break;
                    }
                }
            } else {
                // Update quantity
                foreach ($_SESSION['cart'] as &$item) {
                    if ($item['id'] == $product_id) {
                        $item['quantity'] = $quantity;
                        break;
                    }
                }
            }
        }
        // Reindex array
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    
    if (isset($_POST['checkout'])) {
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Create order
            $user_id = $_SESSION['user_id'];
            $total_amount = array_sum(array_map(function($item) {
                return $item['price'] * $item['quantity'];
            }, $_SESSION['cart']));
            
            $order_query = "INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')";
            $stmt = $db->prepare($order_query);
            $stmt->execute([$user_id, $total_amount]);
            $order_id = $db->lastInsertId();
            
            // Create order items with validation
            foreach ($_SESSION['cart'] as $item) {
                $product_id = $item['id'];
                
                // Validate product exists before inserting
                $check_product = $db->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id = ?");
                $check_product->execute([$product_id]);
                $product = $check_product->fetch(PDO::FETCH_ASSOC);
                
                if (!$product) {
                    throw new Exception("Product with ID $product_id not found in database");
                }
                
                if ($product['stock_quantity'] < $item['quantity']) {
                    throw new Exception("Insufficient stock for {$product['name']}. Available: {$product['stock_quantity']}, Requested: {$item['quantity']}");
                }
                
                // Insert order item
                $order_item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
                $stmt = $db->prepare($order_item_query);
                $stmt->execute([$order_id, $product_id, $item['quantity'], $item['price']]);
                
                // Update product stock
                $update_stock_query = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?";
                $stmt = $db->prepare($update_stock_query);
                $stmt->execute([$item['quantity'], $product_id]);
            }
            
            // Commit transaction
            $db->commit();
            
            // Clear cart
            $_SESSION['cart'] = [];
            
            header("Location: order_success.php?order_id=" . $order_id);
            exit;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $db->rollBack();
            $_SESSION['checkout_error'] = "Checkout failed: " . $e->getMessage();
            header("Location: cart.php");
            exit;
        }
    }
}

// Get cart items with product details and validation
$cart_items = [];
$total_amount = 0;

if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $product_id = $item['id'];
        $product_query = $db->prepare("SELECT * FROM products WHERE id = ?");
        $product_query->execute([$product_id]);
        $product = $product_query->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            $cart_items[] = [
                'id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image_url'],
                'quantity' => $item['quantity'],
                'stock_quantity' => $product['stock_quantity'],
                'subtotal' => $product['price'] * $item['quantity']
            ];
            $total_amount += $product['price'] * $item['quantity'];
        } else {
            // Remove invalid product from cart
            foreach ($_SESSION['cart'] as $key => $cart_item) {
                if ($cart_item['id'] == $product_id) {
                    unset($_SESSION['cart'][$key]);
                    break;
                }
            }
        }
    }
    // Reindex array after removal
    $_SESSION['cart'] = array_values($_SESSION['cart']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Add the same CSS styles from products.php */
        :root {
            --primary: #8B4513;
            --secondary: #2E8B57;
            --accent: #FF69B4;
            --light: #F5F5DC;
            --dark: #2F4F4F;
            --text: #333;
            --border: #D2B48C;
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
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .page-title h1 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .cart-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .cart-items {
            margin-bottom: 30px;
        }
        
        .cart-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--light);
            gap: 20px;
        }
        
        .cart-item-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .cart-item-price {
            font-size: 1.1rem;
            color: var(--secondary);
            font-weight: 600;
        }
        
        .stock-warning {
            color: #dc3545;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 35px;
            height: 35px;
            border: 2px solid var(--border);
            background: var(--light);
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .quantity-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 8px;
            border: 2px solid var(--border);
            border-radius: 5px;
        }
        
        .remove-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .cart-summary {
            background: var(--light);
            padding: 25px;
            border-radius: 10px;
            text-align: center;
        }
        
        .total-amount {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
        }
        
        .checkout-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--secondary) 0%, #3CB371 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 10px;
        }
        
        .checkout-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.3);
        }
        
        .checkout-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .update-btn {
            width: 100%;
            padding: 15px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 10px;
        }
        
        .update-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 69, 19, 0.3);
        }
        
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-cart i {
            font-size: 4rem;
            color: var(--border);
            margin-bottom: 20px;
        }
        
        .continue-shopping {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .error-message {
            background: #dc3545;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .auto-submit-notice {
            background: #d4edda;
            color: #155724;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="index.php" class="logo">
                 <img src="logo.jpg" alt="Floral Bloom Logo">
                Floral Bloom
            </a>
            
            <div class="user-actions">
                <a href="products.php" class="continue-shopping">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        <div class="page-title">
            <h1>Shopping Cart</h1>
            <p>Review your items and proceed to checkout</p>
        </div>

        <div class="cart-container">
            <?php if (isset($_SESSION['checkout_error'])): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['checkout_error']; ?>
                </div>
                <?php unset($_SESSION['checkout_error']); ?>
            <?php endif; ?>

            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Add some beautiful flowers to your cart!</p>
                    <a href="products.php" class="continue-shopping">
                        <i class="fas fa-shopping-bag"></i> Shop Now
                    </a>
                </div>
            <?php else: ?>
                <div class="auto-submit-notice">
                    <i class="fas fa-info-circle"></i> Changes are automatically saved when you update quantities
                </div>
                <form method="POST" id="cartForm">
                    <input type="hidden" name="update_cart" value="1">
                    <div class="cart-items">
                        <?php foreach ($cart_items as $item): 
                            $max_quantity = min($item['stock_quantity'], 99); // Limit to stock or 99
                            $is_low_stock = $item['stock_quantity'] < $item['quantity'];
                        ?>
                        <div class="cart-item">
                            <img src="<?php echo $item['image'] ?: 'https://via.placeholder.com/100x100/F5F5DC/8B4513?text=Floral+Bloom'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 class="cart-item-image">
                            
                            <div class="cart-item-details">
                                <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="cart-item-price">$<?php echo number_format($item['price'], 2); ?> each</div>
                                <?php if ($is_low_stock): ?>
                                    <div class="stock-warning">
                                        Only <?php echo $item['stock_quantity']; ?> in stock
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="quantity-controls">
                                <button type="button" class="quantity-btn" 
                                        onclick="updateQuantity(<?php echo $item['id']; ?>, -1)"
                                        <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>>-</button>
                                <input type="number" 
                                       name="cart_items[<?php echo $item['id']; ?>]" 
                                       value="<?php echo $item['quantity']; ?>" 
                                       min="1" 
                                       max="<?php echo $max_quantity; ?>"
                                       class="quantity-input"
                                       onchange="validateQuantity(<?php echo $item['id']; ?>, this.value)">
                                <button type="button" class="quantity-btn" 
                                        onclick="updateQuantity(<?php echo $item['id']; ?>, 1)"
                                        <?php echo $item['quantity'] >= $max_quantity ? 'disabled' : ''; ?>>+</button>
                            </div>
                            
                            <div class="item-subtotal">
                                $<?php echo number_format($item['subtotal'], 2); ?>
                            </div>
                            
                            <button type="button" class="remove-btn" onclick="removeItem(<?php echo $item['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="cart-summary">
                        <div class="total-amount">
                            Total: $<?php echo number_format($total_amount, 2); ?>
                        </div>
                        
                        <button type="submit" name="checkout" class="checkout-btn" id="checkoutBtn">
                            <i class="fas fa-credit-card"></i> Proceed to Checkout
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function updateQuantity(productId, change) {
            const input = document.querySelector(`input[name="cart_items[${productId}]"]`);
            const newValue = parseInt(input.value) + change;
            const max = parseInt(input.max);
            const min = parseInt(input.min);
            
            if (newValue >= min && newValue <= max) {
                input.value = newValue;
                // Enable/disable buttons based on new value
                const minusBtn = input.previousElementSibling;
                const plusBtn = input.nextElementSibling;
                minusBtn.disabled = newValue <= min;
                plusBtn.disabled = newValue >= max;
                
                // AUTO-SUBMIT THE FORM TO UPDATE CART AND TOTALS
                document.getElementById('cartForm').submit();
            }
        }
        
        function validateQuantity(productId, value) {
            const input = document.querySelector(`input[name="cart_items[${productId}]"]`);
            const max = parseInt(input.max);
            const min = parseInt(input.min);
            let newValue = parseInt(value);
            
            if (isNaN(newValue) || newValue < min) {
                newValue = min;
            } else if (newValue > max) {
                newValue = max;
            }
            
            input.value = newValue;
            
            // Update button states
            const minusBtn = input.previousElementSibling;
            const plusBtn = input.nextElementSibling;
            minusBtn.disabled = newValue <= min;
            plusBtn.disabled = newValue >= max;
            
            // AUTO-SUBMIT THE FORM TO UPDATE CART AND TOTALS
            document.getElementById('cartForm').submit();
        }
        
        function removeItem(productId) {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                const input = document.querySelector(`input[name="cart_items[${productId}]"]`);
                input.value = 0;
                document.getElementById('cartForm').submit();
            }
        }
        
        // Validate cart before checkout
        document.addEventListener('DOMContentLoaded', function() {
            const checkoutBtn = document.getElementById('checkoutBtn');
            
            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', function(e) {
                    // Check if any items exceed stock
                    const lowStockItems = document.querySelectorAll('.stock-warning');
                    if (lowStockItems.length > 0) {
                        e.preventDefault();
                        alert('Some items in your cart exceed available stock. Please update quantities before checkout.');
                        return false;
                    }
                    
                    // Confirm checkout
                    if (!confirm('Proceed to checkout?')) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get product ID from URL
$product_id = $_GET['id'] ?? 0;

// Fetch product details
$product = null;
try {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error or redirect
}

if (!$product) {
    header("Location: index.php");
    exit;
}

// Calculate cart count
$cart_count = 0;
foreach ($_SESSION['cart'] ?? [] as $item) {
    $cart_count += $item['quantity'];
}

$wishlist_count = count($_SESSION['wishlist'] ?? []);
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Floral Bloom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .product-details {
            padding: 2rem 9%;
            display: flex;
            flex-wrap: wrap;
            gap: 3rem;
            align-items: flex-start;
        }
        
        .product-image {
            flex: 1 1 400px;
            max-width: 500px;
        }
        
        .product-image img {
            width: 100%;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1);
        }
        
        .product-info {
            flex: 1 1 400px;
        }
        
        .product-info h1 {
            font-size: 3rem;
            color: #333;
            margin-bottom: 1rem;
        }
        
        .product-price {
            font-size: 2.5rem;
            color: var(--pink);
            margin-bottom: 2rem;
        }
        
        .product-price span {
            color: #666;
            text-decoration: line-through;
            font-size: 2rem;
            margin-left: 1rem;
        }
        
        .product-description {
            font-size: 1.6rem;
            line-height: 1.8;
            color: #666;
            margin-bottom: 2rem;
        }
        
        .product-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .btn-large {
            padding: 1.2rem 3rem;
            font-size: 1.6rem;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .quantity-selector input {
            width: 80px;
            padding: 1rem;
            border: 0.1rem solid rgba(0,0,0,0.1);
            border-radius: 0.5rem;
            text-align: center;
            font-size: 1.6rem;
        }
        
        .product-features {
            margin-top: 3rem;
        }
        
        .feature-list {
            list-style: none;
            padding: 0;
        }
        
        .feature-list li {
            padding: 1rem 0;
            font-size: 1.4rem;
            border-bottom: 0.1rem solid rgba(0,0,0,0.1);
        }
        
        .feature-list li:last-child {
            border-bottom: none;
        }
        
        .feature-list i {
            color: var(--pink);
            margin-right: 1rem;
        }
    </style>
</head>
<body>
    <!-- Include your header from index.php -->
    <?php include 'header.php'; ?>

    <section class="product-details">
        <div class="product-image">
            <?php if (!empty($product['image_url'])): ?>
                <img src="<?php echo $product['image_url']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 4rem; text-align: center; border-radius: 1rem;">
                    <i class="fas fa-flower" style="font-size: 8rem; color: #ddd;"></i>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="product-info">
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div class="product-price">
                $<?php echo number_format($product['price'], 2); ?>
                <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                    <span>$<?php echo number_format($product['original_price'], 2); ?></span>
                <?php endif; ?>
            </div>
            
            <div class="product-description">
                <?php echo nl2br(htmlspecialchars($product['description'] ?? 'Beautiful floral arrangement perfect for any occasion.')); ?>
            </div>
            
            <div class="quantity-selector">
                <label for="quantity" style="font-size: 1.6rem;">Quantity:</label>
                <input type="number" id="quantity" name="quantity" value="1" min="1" max="10">
            </div>
            
            <div class="product-actions">
                <form method="POST" action="add_to_cart.php" class="cart-form" style="margin: 0;">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <input type="hidden" name="quantity" id="quantity-input" value="1">
                    <button type="submit" name="add_to_cart" class="btn btn-large">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                </form>
                
                <form method="POST" action="add_to_wishlist.php" class="wishlist-form" style="margin: 0;">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <button type="submit" name="add_to_wishlist" class="btn btn-large" style="background: #666;">
                        <i class="fas fa-heart"></i> Add to Wishlist
                    </button>
                </form>
            </div>
            
            <div class="product-features">
                <h3 style="font-size: 2rem; margin-bottom: 1rem;">Product Features</h3>
                <ul class="feature-list">
                    <li><i class="fas fa-check"></i> Fresh flowers delivered daily</li>
                    <li><i class="fas fa-check"></i> Free delivery on orders over $50</li>
                    <li><i class="fas fa-check"></i> 7-day freshness guarantee</li>
                    <li><i class="fas fa-check"></i> Expert floral arrangement</li>
                </ul>
            </div>
        </div>
    </section>

    <script>
        // Update quantity in form when changed
        document.getElementById('quantity').addEventListener('change', function() {
            document.getElementById('quantity-input').value = this.value;
        });
        
        // Handle form submissions
        document.querySelectorAll('.cart-form, .wishlist-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                <?php if (!$isLoggedIn): ?>
                    showLoginForm();
                    showNotification('Please login to continue', 'error');
                    return;
                <?php endif; ?>
                
                const formData = new FormData(this);
                const button = this.querySelector('button');
                const originalHTML = button.innerHTML;
                
                // Add loading state
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                button.disabled = true;
                
                fetch(this.action, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                    
                    if (data.success) {
                        showNotification(data.message, 'success');
                        // Update cart/wishlist counts if needed
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                    showNotification('Failed to process request', 'error');
                });
            });
        });
        
        function showNotification(message, type) {
            // Your existing notification code
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
                ${message}
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>
</body>
</html>
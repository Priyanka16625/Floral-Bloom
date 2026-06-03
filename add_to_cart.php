<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if ($_POST && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get product details from database
        $stmt = $db->prepare("SELECT id, name, price, image_url, stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product && $product['stock_quantity'] > 0) {
            // Initialize cart if not exists
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            // Check if product already in cart
            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] == $product_id) {
                    if ($item['quantity'] < $product['stock_quantity']) {
                        $item['quantity'] += 1;
                        $found = true;
                    }
                    break;
                }
            }
            
            // If not found, add new item
            if (!$found) {
                $_SESSION['cart'][] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image_url'],
                    'quantity' => 1
                ];
            }
            
            // Calculate cart count
            $cart_count = 0;
            foreach ($_SESSION['cart'] as $item) {
                $cart_count += $item['quantity'];
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Product added to cart!',
                'cart_count' => $cart_count
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Product not available or out of stock!'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error adding product to cart!'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request!'
    ]);
}
?>
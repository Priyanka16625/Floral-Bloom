<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to add items to wishlist'
    ]);
    exit;
}

if ($_POST && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get product details from database
        $stmt = $db->prepare("SELECT id, name, price, image_url FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            // Initialize wishlist if not exists
            if (!isset($_SESSION['wishlist'])) {
                $_SESSION['wishlist'] = [];
            }
            
            // Check if product already in wishlist
            $found = false;
            foreach ($_SESSION['wishlist'] as $item) {
                if ($item['id'] == $product_id) {
                    $found = true;
                    break;
                }
            }
            
            // If not found, add to wishlist
            if (!$found) {
                $_SESSION['wishlist'][] = [
                    'id' => $product_id,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image' => $product['image_url']
                ];
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Product added to wishlist!',
                    'wishlist_count' => count($_SESSION['wishlist'])
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Product already in wishlist!'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Product not found!'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error adding product to wishlist!'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request!'
    ]);
}
?>
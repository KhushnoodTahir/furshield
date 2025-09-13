<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    json_response(array('success' => false, 'message' => 'Authentication required'), 401);
}

$user_id = get_user_id();
$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : 'get_cart';
    
    switch ($action) {
        case 'count':
            $stmt = $db->prepare("SELECT SUM(quantity) as total_items FROM cart WHERE user_id = ?");
            $stmt->execute(array($user_id));
            $result = $stmt->fetch();
            $count = $result['total_items'] ?: 0;
            
            json_response(array('success' => true, 'count' => (int)$count));
            break;
            
        case 'get_cart':
            $stmt = $db->prepare("
                SELECT c.*, p.name, p.price, p.product_image, p.stock_quantity
                FROM cart c 
                JOIN products p ON c.product_id = p.product_id 
                WHERE c.user_id = ? AND p.is_active = TRUE
                ORDER BY c.added_date DESC
            ");
            $stmt->execute(array($user_id));
            $cart_items = $stmt->fetchAll();
            
            $total = 0;
            foreach ($cart_items as $item) {
                $total += $item['price'] * $item['quantity'];
            }
            
            json_response(array(
                'success' => true, 
                'items' => $cart_items,
                'total' => $total,
                'count' => count($cart_items)
            ));
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : '';
    
    switch ($action) {
        case 'add':
            $product_id = (int)$input['product_id'];
            $quantity = (int)$input['quantity'];
            
            if ($quantity <= 0) {
                json_response(array('success' => false, 'message' => 'Invalid quantity'));
            }
            
            // Check if product exists and is active
            $stmt = $db->prepare("SELECT stock_quantity FROM products WHERE product_id = ? AND is_active = TRUE");
            $stmt->execute(array($product_id));
            $product = $stmt->fetch();
            
            if (!$product) {
                json_response(array('success' => false, 'message' => 'Product not found'));
            }
            
            if ($product['stock_quantity'] < $quantity) {
                json_response(array('success' => false, 'message' => 'Insufficient stock'));
            }
            
            // Check if item already in cart
            $stmt = $db->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute(array($user_id, $product_id));
            $existing_item = $stmt->fetch();
            
            if ($existing_item) {
                // Update quantity
                $new_quantity = $existing_item['quantity'] + $quantity;
                if ($new_quantity > $product['stock_quantity']) {
                    json_response(array('success' => false, 'message' => 'Insufficient stock for requested quantity'));
                }
                
                $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
                $success = $stmt->execute(array($new_quantity, $existing_item['cart_id']));
            } else {
                // Add new item
                $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $success = $stmt->execute(array($user_id, $product_id, $quantity));
            }
            
            if ($success) {
                json_response(array('success' => true, 'message' => 'Item added to cart'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to add item to cart'));
            }
            break;
            
        case 'update':
            $cart_id = (int)$input['cart_id'];
            $quantity = (int)$input['quantity'];
            
            if ($quantity <= 0) {
                json_response(array('success' => false, 'message' => 'Invalid quantity'));
            }
            
            // Verify cart item belongs to user and check stock
            $stmt = $db->prepare("
                SELECT c.product_id, p.stock_quantity 
                FROM cart c 
                JOIN products p ON c.product_id = p.product_id 
                WHERE c.cart_id = ? AND c.user_id = ?
            ");
            $stmt->execute(array($cart_id, $user_id));
            $cart_item = $stmt->fetch();
            
            if (!$cart_item) {
                json_response(array('success' => false, 'message' => 'Cart item not found'));
            }
            
            if ($quantity > $cart_item['stock_quantity']) {
                json_response(array('success' => false, 'message' => 'Insufficient stock'));
            }
            
            $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
            if ($stmt->execute(array($quantity, $cart_id))) {
                json_response(array('success' => true, 'message' => 'Cart updated'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to update cart'));
            }
            break;
            
        case 'remove':
            $cart_id = (int)$input['cart_id'];
            
            // Verify cart item belongs to user
            $stmt = $db->prepare("SELECT cart_id FROM cart WHERE cart_id = ? AND user_id = ?");
            $stmt->execute(array($cart_id, $user_id));
            if (!$stmt->fetch()) {
                json_response(array('success' => false, 'message' => 'Cart item not found'));
            }
            
            $stmt = $db->prepare("DELETE FROM cart WHERE cart_id = ?");
            if ($stmt->execute(array($cart_id))) {
                json_response(array('success' => true, 'message' => 'Item removed from cart'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to remove item'));
            }
            break;
            
        case 'clear':
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
            if ($stmt->execute(array($user_id))) {
                json_response(array('success' => true, 'message' => 'Cart cleared'));
            } else {
                json_response(array('success' => false, 'message' => 'Failed to clear cart'));
            }
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

json_response(array('success' => false, 'message' => 'Method not allowed'), 405);
?>

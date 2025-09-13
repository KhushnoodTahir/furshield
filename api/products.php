<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    switch ($action) {
        case 'get_product':
            $product_id = (int)$_GET['id'];
            
            $stmt = $db->prepare("SELECT * FROM products WHERE product_id = ? AND is_active = TRUE");
            $stmt->execute(array($product_id));
            $product = $stmt->fetch();
            
            if ($product) {
                json_response(array('success' => true, 'product' => $product));
            } else {
                json_response(array('success' => false, 'message' => 'Product not found'), 404);
            }
            break;
            
        case 'search':
            $query = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';
            $category = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';
            $species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 20;
            
            $where_conditions = array("is_active = TRUE");
            $params = array();
            
            if (!empty($query)) {
                $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
                $params[] = "%$query%";
                $params[] = "%$query%";
            }
            
            if (!empty($category)) {
                $where_conditions[] = "category = ?";
                $params[] = $category;
            }
            
            if (!empty($species) && $species !== 'all') {
                $where_conditions[] = "(species = ? OR species = 'all')";
                $params[] = $species;
            }
            
            $where_clause = implode(" AND ", $where_conditions);
            $sql = "SELECT * FROM products WHERE $where_clause ORDER BY name ASC LIMIT $limit";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            json_response(array('success' => true, 'products' => $products, 'count' => count($products)));
            break;
            
        default:
            json_response(array('success' => false, 'message' => 'Invalid action'), 400);
    }
}

json_response(array('success' => false, 'message' => 'Method not allowed'), 405);
?>

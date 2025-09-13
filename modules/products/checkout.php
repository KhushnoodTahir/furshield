<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$db = get_db_connection();

// Get cart items for the user
$cart_query = "
    SELECT c.*, p.name, p.price, p.product_image, p.stock_quantity,
           (c.quantity * p.price) as item_total
    FROM cart c 
    JOIN products p ON c.product_id = p.product_id 
    WHERE c.user_id = ?
";
$stmt = $db->prepare($cart_query);
$stmt->execute(array($user_id));
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['item_total'];
}

$shipping_fee = $subtotal >= 50 ? 0 : 9.99; // Free shipping over $50
$tax_rate = 0.08; // 8% tax
$tax_amount = $subtotal * $tax_rate;
$total = $subtotal + $shipping_fee + $tax_amount;

// Get user profile for billing info
$user_profile = get_user_profile($user_id);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $billing_name = sanitize_input($_POST['billing_name'] ?? '');
    $billing_email = sanitize_input($_POST['billing_email'] ?? '');
    $billing_phone = sanitize_input($_POST['billing_phone'] ?? '');
    $billing_address = sanitize_input($_POST['billing_address'] ?? '');
    $billing_city = sanitize_input($_POST['billing_city'] ?? '');
    $billing_state = sanitize_input($_POST['billing_state'] ?? '');
    $billing_zip = sanitize_input($_POST['billing_zip'] ?? '');
    
    $shipping_name = sanitize_input($_POST['shipping_name'] ?? '');
    $shipping_address = sanitize_input($_POST['shipping_address'] ?? '');
    $shipping_city = sanitize_input($_POST['shipping_city'] ?? '');
    $shipping_state = sanitize_input($_POST['shipping_state'] ?? '');
    $shipping_zip = sanitize_input($_POST['shipping_zip'] ?? '');
    
    $errors = array();
    
    // Validate required fields
    if (empty($billing_name)) $errors[] = "Billing name is required";
    if (empty($billing_email)) $errors[] = "Billing email is required";
    if (empty($billing_address)) $errors[] = "Billing address is required";
    if (empty($billing_city)) $errors[] = "Billing city is required";
    if (empty($billing_state)) $errors[] = "Billing state is required";
    if (empty($billing_zip)) $errors[] = "Billing ZIP code is required";
    
    if (empty($shipping_name)) $errors[] = "Shipping name is required";
    if (empty($shipping_address)) $errors[] = "Shipping address is required";
    if (empty($shipping_city)) $errors[] = "Shipping city is required";
    if (empty($shipping_state)) $errors[] = "Shipping state is required";
    if (empty($shipping_zip)) $errors[] = "Shipping ZIP code is required";
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Create order
            $order_query = "
                INSERT INTO orders (user_id, total_amount, status, billing_name, billing_email, billing_phone,
                                  billing_address, billing_city, billing_state, billing_zip,
                                  shipping_name, shipping_address, shipping_city, shipping_state, shipping_zip,
                                  payment_method, subtotal, shipping_fee, tax_amount, created_date)
                VALUES (?, ?, 'confirmed', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'cash', ?, ?, ?, NOW())
            ";
            $stmt = $db->prepare($order_query);
            $stmt->execute(array(
                $user_id, $total, $billing_name, $billing_email, $billing_phone,
                $billing_address, $billing_city, $billing_state, $billing_zip,
                $shipping_name, $shipping_address, $shipping_city, $shipping_state, $shipping_zip,
                $subtotal, $shipping_fee, $tax_amount
            ));
            
            $order_id = $db->lastInsertId();
            
            // Create order items
            foreach ($cart_items as $item) {
                $order_item_query = "
                    INSERT INTO order_items (order_id, product_id, quantity, price, total)
                    VALUES (?, ?, ?, ?, ?)
                ";
                $stmt = $db->prepare($order_item_query);
                $stmt->execute(array(
                    $order_id, $item['product_id'], $item['quantity'], 
                    $item['price'], $item['item_total']
                ));
                
                // Update product stock
                $update_stock_query = "
                    UPDATE products 
                    SET stock_quantity = stock_quantity - ? 
                    WHERE product_id = ?
                ";
                $stmt = $db->prepare($update_stock_query);
                $stmt->execute(array($item['quantity'], $item['product_id']));
            }
            
            // Clear cart
            $clear_cart_query = "DELETE FROM cart WHERE user_id = ?";
            $stmt = $db->prepare($clear_cart_query);
            $stmt->execute(array($user_id));
            
            // Order is automatically confirmed without payment processing
            
            $db->commit();
            
            // Redirect to success page
            header("Location: order-success.php?order_id=" . $order_id);
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "An error occurred while processing your order. Please try again. Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .checkout-step {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .checkout-step.active {
            border-color: #007bff;
            background-color: #f8f9ff;
        }
        .step-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .step-number {
            background: #007bff;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-weight: bold;
        }
        .order-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            position: sticky;
            top: 20px;
        }
        .product-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .product-item:last-child {
            border-bottom: none;
        }
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 10px;
        }
        .card-input {
            background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTIgNkg0VjE4SDIwVjZIMjJWMThDMjIgMTkuMSAyMS4xIDIwIDIwIDIwSDRDMi45IDIwIDIgMTkuMSAyIDE4VjZaIiBmaWxsPSIjNjY2NjY2Ii8+CjxwYXRoIGQ9Ik0yIDEwSDIyVjEySDJWMTBaIiBmaWxsPSIjNjY2NjY2Ii8+Cjwvc3ZnPgo=');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../index.php">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../../dashboard/owner-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="browse.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">Cart</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($user_profile['name'] ?? 'User'); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../../profile.php">Profile</a></li>
                            <li><a class="dropdown-item" href="../../settings.php">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="browse.php">Products</a></li>
                        <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                        <li class="breadcrumb-item active">Checkout</li>
                    </ol>
                </nav>
                
                <h2><i class="fas fa-credit-card me-2"></i>Checkout</h2>
                <p class="text-muted mb-4">Complete your order securely</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" id="checkoutForm">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Step 1: Billing Information -->
                    <div class="checkout-step active">
                        <div class="step-header">
                            <div class="step-number">1</div>
                            <h5 class="mb-0">Billing Information</h5>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label for="billing_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="billing_name" name="billing_name" 
                                       value="<?php echo htmlspecialchars($user_profile['name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="billing_email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="billing_email" name="billing_email" 
                                       value="<?php echo htmlspecialchars($user_profile['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <label for="billing_phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="billing_phone" name="billing_phone" 
                                       value="<?php echo htmlspecialchars($user_profile['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="billing_address" class="form-label">Address *</label>
                                <input type="text" class="form-control" id="billing_address" name="billing_address" 
                                       value="<?php echo htmlspecialchars($user_profile['address'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label for="billing_city" class="form-label">City *</label>
                                <input type="text" class="form-control" id="billing_city" name="billing_city" 
                                       value="<?php echo htmlspecialchars($user_profile['city'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="billing_state" class="form-label">State *</label>
                                <input type="text" class="form-control" id="billing_state" name="billing_state" 
                                       value="<?php echo htmlspecialchars($user_profile['state'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="billing_zip" class="form-label">ZIP Code *</label>
                                <input type="text" class="form-control" id="billing_zip" name="billing_zip" 
                                       value="<?php echo htmlspecialchars($user_profile['zip_code'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Shipping Information -->
                    <div class="checkout-step">
                        <div class="step-header">
                            <div class="step-number">2</div>
                            <h5 class="mb-0">Shipping Information</h5>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="sameAsBilling" onchange="copyBillingToShipping()">
                            <label class="form-check-label" for="sameAsBilling">
                                Same as billing address
                            </label>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label for="shipping_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="shipping_name" name="shipping_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="shipping_address" class="form-label">Address *</label>
                                <input type="text" class="form-control" id="shipping_address" name="shipping_address" required>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label for="shipping_city" class="form-label">City *</label>
                                <input type="text" class="form-control" id="shipping_city" name="shipping_city" required>
                            </div>
                            <div class="col-md-4">
                                <label for="shipping_state" class="form-label">State *</label>
                                <input type="text" class="form-control" id="shipping_state" name="shipping_state" required>
                            </div>
                            <div class="col-md-4">
                                <label for="shipping_zip" class="form-label">ZIP Code *</label>
                                <input type="text" class="form-control" id="shipping_zip" name="shipping_zip" required>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Order Confirmation -->
                    <div class="checkout-step">
                        <div class="step-header">
                            <div class="step-number">3</div>
                            <h5 class="mb-0">Order Confirmation</h5>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Payment Method:</strong> Cash on Delivery / Pay at Store
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="agreeTerms" required>
                            <label class="form-check-label" for="agreeTerms">
                                I agree to the <a href="#" target="_blank">terms and conditions</a> and confirm my order details are correct.
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="col-lg-4">
                    <div class="order-summary">
                        <h5><i class="fas fa-receipt me-2"></i>Order Summary</h5>
                        
                        <div class="mt-3">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="product-item">
                                    <?php if (!empty($item['product_image'])): ?>
                                        <img src="../../uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>" class="product-image">
                                    <?php else: ?>
                                        <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-box text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-grow-1">
                                        <div class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                                    </div>
                                    
                                    <div class="text-end">
                                        <strong>$<?php echo number_format($item['item_total'], 2); ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <span>Shipping:</span>
                            <span><?php echo $shipping_fee > 0 ? '$' . number_format($shipping_fee, 2) : 'FREE'; ?></span>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <span>Tax:</span>
                            <span>$<?php echo number_format($tax_amount, 2); ?></span>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total:</span>
                            <span>$<?php echo number_format($total, 2); ?></span>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-lg w-100 mt-3">
                            <i class="fas fa-check me-2"></i>Confirm Order
                        </button>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-truck me-1"></i>
                                Pay cash on delivery or at store pickup
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyBillingToShipping() {
            const checkbox = document.getElementById('sameAsBilling');
            if (checkbox.checked) {
                document.getElementById('shipping_name').value = document.getElementById('billing_name').value;
                document.getElementById('shipping_address').value = document.getElementById('billing_address').value;
                document.getElementById('shipping_city').value = document.getElementById('billing_city').value;
                document.getElementById('shipping_state').value = document.getElementById('billing_state').value;
                document.getElementById('shipping_zip').value = document.getElementById('billing_zip').value;
            } else {
                document.getElementById('shipping_name').value = '';
                document.getElementById('shipping_address').value = '';
                document.getElementById('shipping_city').value = '';
                document.getElementById('shipping_state').value = '';
                document.getElementById('shipping_zip').value = '';
            }
        }
    </script>
</body>
</html>

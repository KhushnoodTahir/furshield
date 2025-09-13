<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$db = get_db_connection();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    header('Location: browse.php');
    exit();
}

// Get order details
$order_query = "
    SELECT o.*, 
           COUNT(oi.order_item_id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    WHERE o.order_id = ? AND o.user_id = ?
    GROUP BY o.order_id
";
$stmt = $db->prepare($order_query);
$stmt->execute(array($order_id, $user_id));
$order = $stmt->fetch();

if (!$order) {
    header('Location: browse.php');
    exit();
}

// Get order items
$items_query = "
    SELECT oi.*, p.name, p.product_image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
";
$stmt = $db->prepare($items_query);
$stmt->execute(array($order_id));
$order_items = $stmt->fetchAll();

$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        .order-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .order-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f8f9fa;
        }
        .order-item:last-child {
            border-bottom: none;
        }
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .status-confirmed {
            background-color: #d4edda;
            color: #155724;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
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
                        <a class="nav-link" href="my-orders.php">My Orders</a>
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

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Success Message -->
                <div class="text-center mb-5">
                    <i class="fas fa-check-circle success-icon"></i>
                    <h1 class="mb-3">Order Confirmed!</h1>
                    <p class="lead text-muted">Thank you for your purchase. Your order has been successfully placed.</p>
                    <div class="alert alert-success d-inline-block">
                        <strong>Order #<?php echo $order_id; ?></strong> - 
                        <span class="status-badge <?php echo $order['status'] === 'confirmed' ? 'status-confirmed' : 'status-pending'; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                </div>

                <!-- Order Details -->
                <div class="order-card">
                    <h4><i class="fas fa-receipt me-2"></i>Order Details</h4>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p><strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_date'])); ?></p>
                            <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                            <p><strong>Items:</strong> <?php echo $order['item_count']; ?> item(s)</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Total Amount:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="status-badge <?php echo $order['status'] === 'confirmed' ? 'status-confirmed' : 'status-pending'; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="order-card">
                    <h4><i class="fas fa-box me-2"></i>Items Ordered</h4>
                    <div class="mt-3">
                        <?php foreach ($order_items as $item): ?>
                            <div class="order-item">
                                <?php if (!empty($item['product_image'])): ?>
                                    <img src="../../uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" class="product-image">
                                <?php else: ?>
                                    <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-box text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted">Quantity: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['price'], 2); ?></small>
                                </div>
                                
                                <div class="text-end">
                                    <strong>$<?php echo number_format($item['total'], 2); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6 offset-md-6">
                            <div class="d-flex justify-content-between">
                                <span>Subtotal:</span>
                                <span>$<?php echo number_format($order['subtotal'], 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Shipping:</span>
                                <span>$<?php echo number_format($order['shipping_fee'], 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Tax:</span>
                                <span>$<?php echo number_format($order['tax_amount'], 2); ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>Total:</span>
                                <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shipping Information -->
                <div class="order-card">
                    <h4><i class="fas fa-truck me-2"></i>Shipping Information</h4>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h6>Shipping Address:</h6>
                            <p class="mb-1"><?php echo htmlspecialchars($order['shipping_name']); ?></p>
                            <p class="mb-1"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                            <p class="mb-0"><?php echo htmlspecialchars($order['shipping_city'] . ', ' . $order['shipping_state'] . ' ' . $order['shipping_zip']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Estimated Delivery:</h6>
                            <p class="mb-1">
                                <?php 
                                $delivery_date = date('F j, Y', strtotime($order['created_date'] . ' +5 days'));
                                echo $delivery_date;
                                ?>
                            </p>
                            <p class="text-muted mb-0">
                                <i class="fas fa-info-circle me-1"></i>
                                You will receive tracking information via email once your order ships.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Next Steps -->
                <div class="order-card">
                    <h4><i class="fas fa-clipboard-list me-2"></i>What's Next?</h4>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-envelope text-primary me-2"></i>
                                    Order confirmation sent to your email
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-box-open text-primary me-2"></i>
                                    Order processing begins within 24 hours
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-shipping-fast text-primary me-2"></i>
                                    Tracking information will be provided
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <div class="d-grid gap-2">
                                <a href="my-orders.php" class="btn btn-primary">
                                    <i class="fas fa-list me-2"></i>View All Orders
                                </a>
                                <a href="browse.php" class="btn btn-outline-primary">
                                    <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Support Information -->
                <div class="text-center mt-4">
                    <p class="text-muted">
                        Need help with your order? 
                        <a href="../../contact.php" class="text-decoration-none">Contact our support team</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

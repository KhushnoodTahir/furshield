<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Get cart items
$stmt = $db->prepare("
    SELECT c.*, p.name, p.price, p.product_image, p.stock_quantity, p.category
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

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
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
                        <a class="nav-link" href="../pets/manage-pets.php">My Pets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../appointments/book-appointment.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="catalog.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../adoption/browse.php">Adoption</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link position-relative active" href="cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if (count($cart_items) > 0): ?>
                                <span class="notification-badge"><?php echo count($cart_items); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user_profile['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../../profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="../../settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="h3 mb-0">Shopping Cart</h1>
                    <p class="text-muted mb-0">Review and manage your cart items</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="catalog.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <?php if (count($cart_items) > 0): ?>
            <div class="row">
                <!-- Cart Items -->
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="mb-0">Cart Items (<?php echo count($cart_items); ?>)</h5>
                            <button class="btn btn-outline-danger btn-sm" onclick="clearCart()">
                                <i class="fas fa-trash me-1"></i>Clear Cart
                            </button>
                        </div>

                        <div class="cart-items">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-item" data-cart-id="<?php echo $item['cart_id']; ?>">
                                    <div class="row align-items-center">
                                        <div class="col-md-2">
                                            <?php if ($item['product_image']): ?>
                                                <img src="../../uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>" 
                                                     class="img-fluid rounded" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                            <?php else: ?>
                                                <div class="bg-light p-3 text-center rounded">
                                                    <i class="fas fa-box fa-2x text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                            <small class="text-muted"><?php echo ucfirst($item['category']); ?></small>
                                            <div class="mt-1">
                                                <span class="text-primary fw-bold">$<?php echo number_format($item['price'], 2); ?></span>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="quantity-controls">
                                                <label class="form-label small">Quantity</label>
                                                <div class="input-group input-group-sm">
                                                    <button class="btn btn-outline-secondary" type="button" 
                                                            onclick="updateQuantity(<?php echo $item['cart_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">
                                                        <i class="fas fa-minus"></i>
                                                    </button>
                                                    <input type="number" class="form-control text-center" 
                                                           value="<?php echo $item['quantity']; ?>" 
                                                           min="1" max="<?php echo $item['stock_quantity']; ?>"
                                                           onchange="updateQuantity(<?php echo $item['cart_id']; ?>, this.value)">
                                                    <button class="btn btn-outline-secondary" type="button" 
                                                            onclick="updateQuantity(<?php echo $item['cart_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>
                                                <small class="text-muted">Stock: <?php echo $item['stock_quantity']; ?></small>
                                            </div>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <div class="item-total fw-bold text-primary">
                                                $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                            </div>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button class="btn btn-outline-danger btn-sm" 
                                                    onclick="removeItem(<?php echo $item['cart_id']; ?>)"
                                                    title="Remove item">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="col-lg-4">
                    <div class="dashboard-card">
                        <h5 class="mb-4">Order Summary</h5>
                        
                        <div class="order-summary">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal (<?php echo count($cart_items); ?> items)</span>
                                <span id="subtotal">$<?php echo number_format($total, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping</span>
                                <span class="text-success">Free</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax</span>
                                <span id="tax">$<?php echo number_format($total * 0.08, 2); ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-4">
                                <strong>Total</strong>
                                <strong class="text-primary" id="total">$<?php echo number_format($total * 1.08, 2); ?></strong>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary btn-lg" onclick="proceedToCheckout()">
                                    <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                                </button>
                                <button class="btn btn-outline-secondary" onclick="saveForLater()">
                                    <i class="fas fa-bookmark me-2"></i>Save for Later
                                </button>
                            </div>
                        </div>

                        <!-- Promo Code -->
                        <div class="mt-4">
                            <h6>Have a promo code?</h6>
                            <div class="input-group">
                                <input type="text" class="form-control" id="promoCode" placeholder="Enter code">
                                <button class="btn btn-outline-primary" onclick="applyPromoCode()">Apply</button>
                            </div>
                        </div>

                        <!-- Shipping Info -->
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6><i class="fas fa-truck me-2"></i>Shipping Information</h6>
                            <small class="text-muted">
                                • Free shipping on all orders<br>
                                • Delivery within 3-5 business days<br>
                                • Express delivery available at checkout
                            </small>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Empty Cart -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">Your cart is empty</h4>
                <p class="text-muted mb-4">Add some products to your cart to get started.</p>
                <a href="catalog.php" class="btn btn-primary">
                    <i class="fas fa-shopping-bag me-2"></i>Browse Products
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalTitle">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="confirmModalBody">
                    Are you sure you want to proceed?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmModalAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        
        function updateQuantity(cartId, newQuantity) {
            if (newQuantity < 1) {
                removeItem(cartId);
                return;
            }
            
            fetch(siteUrl + '/api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update',
                    cart_id: cartId,
                    quantity: parseInt(newQuantity)
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // Refresh to update totals
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function removeItem(cartId) {
            showConfirmModal(
                'Remove Item',
                'Are you sure you want to remove this item from your cart?',
                () => {
                    fetch(siteUrl + '/api/cart.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'remove',
                            cart_id: cartId
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            showAlert('Error: ' + data.message, 'danger');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showAlert('An error occurred. Please try again.', 'danger');
                    });
                }
            );
        }
        
        function clearCart() {
            showConfirmModal(
                'Clear Cart',
                'Are you sure you want to remove all items from your cart?',
                () => {
                    fetch(siteUrl + '/api/cart.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'clear'
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            showAlert('Error: ' + data.message, 'danger');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showAlert('An error occurred. Please try again.', 'danger');
                    });
                }
            );
        }
        
        function proceedToCheckout() {
            window.location.href = 'checkout.php';
        }
        
        function saveForLater() {
            showAlert('Save for later functionality will be implemented in the next phase.', 'info');
        }
        
        function applyPromoCode() {
            const code = document.getElementById('promoCode').value.trim();
            if (!code) {
                showAlert('Please enter a promo code.', 'warning');
                return;
            }
            
            showAlert('Promo code functionality will be implemented in the next phase.', 'info');
        }
        
        function showConfirmModal(title, message, onConfirm) {
            document.getElementById('confirmModalTitle').textContent = title;
            document.getElementById('confirmModalBody').textContent = message;
            
            const confirmButton = document.getElementById('confirmModalAction');
            confirmButton.onclick = () => {
                bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
                onConfirm();
            };
            
            new bootstrap.Modal(document.getElementById('confirmModal')).show();
        }
    </script>
    <script src="../../assets/js/main.js"></script>
    
    <style>
        .cart-item {
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .quantity-controls .input-group {
            max-width: 120px;
        }
        
        .order-summary {
            font-size: 0.95rem;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</body>
</html>

<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$db = get_db_connection();

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';
$species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : 0;
$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : 0;
$sort = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'name_asc';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query for products
$where_conditions = array("p.is_active = 1", "p.stock_quantity > 0");
$params = array();

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category)) {
    $where_conditions[] = "p.category = ?";
    $params[] = $category;
}

if (!empty($species)) {
    $where_conditions[] = "(p.species = ? OR p.species = 'all')";
    $params[] = $species;
}

if ($price_min > 0) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $price_min;
}

if ($price_max > 0) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $price_max;
}

$where_clause = implode(" AND ", $where_conditions);

// Determine sort order
$sort_options = array(
    'name_asc' => 'p.name ASC',
    'name_desc' => 'p.name DESC',
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'newest' => 'p.created_date DESC'
);
$order_by = isset($sort_options[$sort]) ? $sort_options[$sort] : 'p.name ASC';

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_clause";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_products = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_products, $page);

// Get products (reviews table is for vet/shelter reviews, not products)
$query = "
    SELECT p.*
    FROM products p
    WHERE $where_clause 
    ORDER BY $order_by
    LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}
";
$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get available categories and species for filters
$categories_query = "SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category ASC";
$stmt = $db->prepare($categories_query);
$stmt->execute();
$available_categories = $stmt->fetchAll();

$species_query = "SELECT DISTINCT species FROM products WHERE is_active = 1 AND species != 'all' ORDER BY species ASC";
$stmt = $db->prepare($species_query);
$stmt->execute();
$available_species = $stmt->fetchAll();

// Get cart count for current user
$cart_count_query = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
$stmt = $db->prepare($cart_count_query);
$stmt->execute(array($user_id));
$cart_count = $stmt->fetch()['total'] ?? 0;

$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Products - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .product-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            transition: all 0.3s ease;
            height: 100%;
        }
        .product-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
        }
        .product-placeholder {
            width: 100%;
            height: 200px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px 10px 0 0;
        }
        .price-tag {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: bold;
        }
        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        .rating-stars {
            color: #ffc107;
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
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
                        <a class="nav-link active" href="browse.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="cart.php">
                            <i class="fas fa-shopping-cart me-1"></i>Cart
                            <?php if ($cart_count > 0): ?>
                                <span class="cart-badge"><?php echo $cart_count; ?></span>
                            <?php endif; ?>
                        </a>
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

    <div class="container py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-shopping-bag me-2"></i>Pet Products</h2>
                        <p class="text-muted mb-0">Find everything your pet needs</p>
                    </div>
                    <div class="text-muted">
                        <?php echo number_format($total_products); ?> products found
                    </div>
                </div>

                <!-- Search and Filters -->
                <div class="filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Product name, brand..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($available_categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                            <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(htmlspecialchars($cat['category'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="species" class="form-label">Pet Type</label>
                            <select class="form-select" id="species" name="species">
                                <option value="">All Pets</option>
                                <?php foreach ($available_species as $spec): ?>
                                    <option value="<?php echo htmlspecialchars($spec['species']); ?>" 
                                            <?php echo $species === $spec['species'] ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(htmlspecialchars($spec['species'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label for="price_min" class="form-label">Min $</label>
                            <input type="number" class="form-control" id="price_min" name="price_min" 
                                   min="0" step="0.01" value="<?php echo $price_min > 0 ? $price_min : ''; ?>">
                        </div>
                        <div class="col-md-1">
                            <label for="price_max" class="form-label">Max $</label>
                            <input type="number" class="form-control" id="price_max" name="price_max" 
                                   min="0" step="0.01" value="<?php echo $price_max > 0 ? $price_max : ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="sort" class="form-label">Sort By</label>
                            <select class="form-select" id="sort" name="sort">
                                <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name A-Z</option>
                                <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name Z-A</option>
                                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price Low-High</option>
                                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price High-Low</option>
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter"></i>
                            </button>
                        </div>
                    </form>
                    
                    <?php if (!empty($search) || !empty($category) || !empty($species) || $price_min > 0 || $price_max > 0): ?>
                        <div class="mt-3">
                            <a href="browse.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Products Grid -->
                <?php if (empty($products)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No products found</h4>
                        <p class="text-muted">Try adjusting your search criteria or browse all products.</p>
                        <a href="browse.php" class="btn btn-primary">
                            <i class="fas fa-shopping-bag me-2"></i>Browse All Products
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($products as $product): ?>
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                <div class="card product-card">
                                    <div class="position-relative">
                                        <?php if (!empty($product['product_image'])): ?>
                                            <img src="../../uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                 class="product-image">
                                        <?php else: ?>
                                            <div class="product-placeholder">
                                                <i class="fas fa-box fa-3x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="stock-badge">
                                            <?php echo $product['stock_quantity']; ?> in stock
                                        </div>
                                    </div>
                                    
                                    <div class="card-body">
                                        <h6 class="card-title mb-2"><?php echo htmlspecialchars($product['name']); ?></h6>
                                        
                                        <?php if (!empty($product['brand'])): ?>
                                            <small class="text-muted d-block mb-2">
                                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['brand']); ?>
                                            </small>
                                        <?php endif; ?>
                                        
                                        <div class="mb-2">
                                            <span class="badge bg-secondary me-1">
                                                <?php echo ucfirst($product['category']); ?>
                                            </span>
                                            <span class="badge bg-info">
                                                <?php echo ucfirst($product['species']); ?>
                                            </span>
                                        </div>
                                        
                                        <?php if (!empty($product['is_prescription'])): ?>
                            <div class="mb-2">
                                <span class="badge bg-warning">
                                    <i class="fas fa-prescription-bottle me-1"></i>Prescription Required
                                </span>
                            </div>
                        <?php endif; ?>
                                        
                                        
                                        <p class="card-text small text-muted">
                                            <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 80)) . (strlen($product['description'] ?? '') > 80 ? '...' : ''); ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="price-tag">
                                                $<?php echo number_format($product['price'], 2); ?>
                                            </div>
                                            
                                            <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['product_id']; ?>)">
                                                <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Products pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($pagination['current_page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&species=<?php echo urlencode($species); ?>&price_min=<?php echo $price_min; ?>&price_max=<?php echo $price_max; ?>&sort=<?php echo urlencode($sort); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&species=<?php echo urlencode($species); ?>&price_min=<?php echo $price_min; ?>&price_max=<?php echo $price_max; ?>&sort=<?php echo urlencode($sort); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&species=<?php echo urlencode($species); ?>&price_min=<?php echo $price_min; ?>&price_max=<?php echo $price_max; ?>&sort=<?php echo urlencode($sort); ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addToCart(productId) {
            fetch('../../api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add',
                    product_id: productId,
                    quantity: 1
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update cart badge
                    const cartBadge = document.querySelector('.cart-badge');
                    if (cartBadge) {
                        cartBadge.textContent = parseInt(cartBadge.textContent) + 1;
                    } else {
                        // Create cart badge if it doesn't exist
                        const cartLink = document.querySelector('a[href="cart.php"]');
                        if (cartLink) {
                            const badge = document.createElement('span');
                            badge.className = 'cart-badge';
                            badge.textContent = '1';
                            cartLink.appendChild(badge);
                        }
                    }
                    
                    // Show success message
                    showAlert('Product added to cart successfully!', 'success');
                } else {
                    showAlert(data.message || 'Failed to add product to cart', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.top = '20px';
            alertDiv.style.right = '20px';
            alertDiv.style.zIndex = '9999';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alertDiv);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 3000);
        }
    </script>
</body>
</html>

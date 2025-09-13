<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_role(array('owner'));

$user_id = get_user_id();
$db = get_db_connection();

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';
$species = isset($_GET['species']) ? sanitize_input($_GET['species']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Build query
$where_conditions = array("is_active = TRUE");
$params = array();

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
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

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM products WHERE $where_clause";
$stmt = $db->prepare($count_query);
$stmt->execute($params);
$total_products = $stmt->fetch()['total'];

// Calculate pagination
$pagination = paginate($total_products, $page);

// Get products
$query = "SELECT * FROM products WHERE $where_clause ORDER BY name ASC LIMIT {$pagination['records_per_page']} OFFSET {$pagination['offset']}";
$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get user profile
$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Catalog - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="catalog.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../adoption/browse.php">Adoption</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="notification-badge" id="cartCount" style="display: none;">0</span>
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
                    <h1 class="h3 mb-0">Product Catalog</h1>
                    <p class="text-muted mb-0">Browse and shop for pet care products</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="cart.php" class="btn btn-outline-primary">
                        <i class="fas fa-shopping-cart me-2"></i>View Cart
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Search and Filters -->
        <div class="dashboard-card mb-4">
            <form method="GET" action="catalog.php" class="row g-3">
                <div class="col-md-4">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="form-control search-input" name="search" 
                               placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="category">
                        <option value="">All Categories</option>
                        <option value="food" <?php echo $category == 'food' ? 'selected' : ''; ?>>Food</option>
                        <option value="toys" <?php echo $category == 'toys' ? 'selected' : ''; ?>>Toys</option>
                        <option value="medicine" <?php echo $category == 'medicine' ? 'selected' : ''; ?>>Medicine</option>
                        <option value="accessories" <?php echo $category == 'accessories' ? 'selected' : ''; ?>>Accessories</option>
                        <option value="grooming" <?php echo $category == 'grooming' ? 'selected' : ''; ?>>Grooming</option>
                        <option value="supplements" <?php echo $category == 'supplements' ? 'selected' : ''; ?>>Supplements</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control" name="species">
                        <option value="">All Species</option>
                        <option value="dog" <?php echo $species == 'dog' ? 'selected' : ''; ?>>Dogs</option>
                        <option value="cat" <?php echo $species == 'cat' ? 'selected' : ''; ?>>Cats</option>
                        <option value="bird" <?php echo $species == 'bird' ? 'selected' : ''; ?>>Birds</option>
                        <option value="fish" <?php echo $species == 'fish' ? 'selected' : ''; ?>>Fish</option>
                        <option value="rabbit" <?php echo $species == 'rabbit' ? 'selected' : ''; ?>>Rabbits</option>
                        <option value="all" <?php echo $species == 'all' ? 'selected' : ''; ?>>All Pets</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i>Search
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="catalog.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-1"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Products Grid -->
        <?php if (count($products) > 0): ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="card h-100">
                            <?php if ($product['product_image']): ?>
                                <img src="../../uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fas fa-box fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                
                                <div class="mb-2">
                                    <span class="badge bg-primary"><?php echo ucfirst($product['category']); ?></span>
                                    <?php if ($product['species'] !== 'all'): ?>
                                        <span class="badge bg-secondary"><?php echo ucfirst($product['species']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($product['is_prescription']): ?>
                                        <span class="badge bg-warning">Prescription</span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($product['brand']): ?>
                                    <p class="text-muted small mb-2">Brand: <?php echo htmlspecialchars($product['brand']); ?></p>
                                <?php endif; ?>
                                
                                <p class="card-text flex-grow-1">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?>
                                </p>
                                
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="h5 text-primary mb-0">$<?php echo number_format($product['price'], 2); ?></span>
                                        <small class="text-muted">
                                            <?php if ($product['stock_quantity'] > 0): ?>
                                                <i class="fas fa-check-circle text-success me-1"></i>In Stock (<?php echo $product['stock_quantity']; ?>)
                                            <?php else: ?>
                                                <i class="fas fa-times-circle text-danger me-1"></i>Out of Stock
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if ($product['stock_quantity'] > 0): ?>
                                            <button class="btn btn-primary" onclick="addToCart(<?php echo $product['product_id']; ?>)">
                                                <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled>
                                                <i class="fas fa-times me-1"></i>Out of Stock
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewProduct(<?php echo $product['product_id']; ?>)">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <nav aria-label="Product pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_previous']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&species=<?php echo urlencode($species); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&species=<?php echo urlencode($species); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&species=<?php echo urlencode($species); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php else: ?>
            <!-- Empty State -->
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-search fa-4x text-muted mb-3"></i>
                <h4 class="text-muted mb-3">No Products Found</h4>
                <p class="text-muted mb-4">
                    <?php if (!empty($search) || !empty($category) || !empty($species)): ?>
                        No products match your search criteria. Try adjusting your filters.
                    <?php else: ?>
                        No products are currently available in our catalog.
                    <?php endif; ?>
                </p>
                <?php if (!empty($search) || !empty($category) || !empty($species)): ?>
                    <a href="catalog.php" class="btn btn-primary">
                        <i class="fas fa-list me-2"></i>View All Products
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Product Details Modal -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productModalTitle">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="productModalBody">
                    <!-- Product details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
        
        function addToCart(productId) {
            fetch(siteUrl + '/api/cart.php', {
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
                    showAlert('Product added to cart!', 'success');
                    updateCartCount();
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function viewProduct(productId) {
            fetch(siteUrl + '/api/products.php?action=get_product&id=' + productId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('productModalTitle').textContent = data.product.name;
                    document.getElementById('productModalBody').innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                ${data.product.product_image ? 
                                    `<img src="${siteUrl}/uploads/products/${data.product.product_image}" class="img-fluid rounded" alt="${data.product.name}">` :
                                    '<div class="bg-light p-5 text-center rounded"><i class="fas fa-box fa-4x text-muted"></i></div>'
                                }
                            </div>
                            <div class="col-md-6">
                                <h4>$${parseFloat(data.product.price).toFixed(2)}</h4>
                                <p><strong>Category:</strong> ${data.product.category}</p>
                                <p><strong>Brand:</strong> ${data.product.brand || 'N/A'}</p>
                                <p><strong>Species:</strong> ${data.product.species === 'all' ? 'All Pets' : data.product.species}</p>
                                <p><strong>Stock:</strong> ${data.product.stock_quantity} available</p>
                                ${data.product.is_prescription ? '<p><span class="badge bg-warning">Prescription Required</span></p>' : ''}
                                <hr>
                                <p>${data.product.description}</p>
                                ${data.product.stock_quantity > 0 ? 
                                    `<button class="btn btn-primary" onclick="addToCart(${data.product.product_id}); bootstrap.Modal.getInstance(document.getElementById('productModal')).hide();">
                                        <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                    </button>` :
                                    '<button class="btn btn-secondary" disabled>Out of Stock</button>'
                                }
                            </div>
                        </div>
                    `;
                    new bootstrap.Modal(document.getElementById('productModal')).show();
                } else {
                    showAlert('Error loading product details', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred. Please try again.', 'danger');
            });
        }
        
        function updateCartCount() {
            fetch(siteUrl + '/api/cart.php?action=count')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.count > 0) {
                    document.getElementById('cartCount').textContent = data.count;
                    document.getElementById('cartCount').style.display = 'inline-block';
                } else {
                    document.getElementById('cartCount').style.display = 'none';
                }
            })
            .catch(error => console.error('Error updating cart count:', error));
        }
        
        // Update cart count on page load
        document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
    <script src="../../assets/js/main.js"></script>
</body>
</html>

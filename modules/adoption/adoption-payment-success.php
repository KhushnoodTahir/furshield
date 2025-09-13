<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$db = get_db_connection();

$payment_id = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;

if (!$payment_id) {
    header('Location: my-applications.php');
    exit();
}

// Get payment and adoption details
$query = "
    SELECT ap.*, aa.application_date, al.pet_name, al.listing_image, al.species, al.breed, al.age,
           u.name as shelter_name, u.email as shelter_email, u.phone as shelter_phone,
           u.address as shelter_address, u.city as shelter_city, u.state as shelter_state
    FROM adoption_payments ap
    JOIN adoption_applications aa ON ap.application_id = aa.application_id
    JOIN adoption_listings al ON ap.listing_id = al.listing_id
    JOIN users u ON al.shelter_id = u.user_id
    WHERE ap.payment_id = ? AND ap.payer_id = ?
";
$stmt = $db->prepare($query);
$stmt->execute(array($payment_id, $user_id));
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: my-applications.php');
    exit();
}

$user_profile = get_user_profile($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adoption Complete - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        .adoption-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
        }
        .pet-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 15px;
            border: 4px solid #28a745;
        }
        .celebration-banner {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
        }
        .payment-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        .next-steps {
            background: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 20px;
            border-radius: 0 10px 10px 0;
        }
        .contact-card {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 20px;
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
                        <a class="nav-link" href="browse.php">Browse Adoptions</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-applications.php">My Applications</a>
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
            <div class="col-lg-10">
                <!-- Celebration Banner -->
                <div class="celebration-banner">
                    <i class="fas fa-heart success-icon"></i>
                    <h1 class="mb-3">🎉 Congratulations! 🎉</h1>
                    <h3 class="mb-2">Your adoption is complete!</h3>
                    <p class="lead mb-0">Welcome <?php echo htmlspecialchars($payment['pet_name']); ?> to your forever home!</p>
                </div>

                <!-- Pet Information -->
                <div class="adoption-card">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center">
                            <?php if (!empty($payment['listing_image'])): ?>
                                <img src="../../uploads/adoption/<?php echo htmlspecialchars($payment['listing_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($payment['pet_name']); ?>" 
                                     class="pet-image">
                            <?php else: ?>
                                <div class="pet-image bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-paw fa-4x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <div class="mt-3">
                                <span class="badge bg-success fs-6">
                                    <i class="fas fa-home me-2"></i>ADOPTED
                                </span>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <h2><i class="fas fa-paw me-2 text-success"></i><?php echo htmlspecialchars($payment['pet_name']); ?></h2>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>Species:</strong><br>
                                    <?php echo ucfirst(htmlspecialchars($payment['species'])); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Breed:</strong><br>
                                    <?php echo htmlspecialchars($payment['breed'] ?? 'Mixed'); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Age:</strong><br>
                                    <?php echo htmlspecialchars($payment['age']); ?> years
                                </div>
                            </div>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Adoption Status:</strong> Complete! 
                                <?php echo htmlspecialchars($payment['pet_name']); ?> is now officially part of your family.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <!-- Payment Details -->
                        <div class="payment-details">
                            <h4><i class="fas fa-receipt me-2"></i>Payment Details</h4>
                            <hr>
                            <div class="row">
                                <div class="col-6"><strong>Payment ID:</strong></div>
                                <div class="col-6">#<?php echo $payment['payment_id']; ?></div>
                            </div>
                            <div class="row">
                                <div class="col-6"><strong>Transaction ID:</strong></div>
                                <div class="col-6"><?php echo htmlspecialchars($payment['transaction_id']); ?></div>
                            </div>
                            <div class="row">
                                <div class="col-6"><strong>Amount Paid:</strong></div>
                                <div class="col-6"><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></div>
                            </div>
                            <div class="row">
                                <div class="col-6"><strong>Payment Method:</strong></div>
                                <div class="col-6">
                                    <?php 
                                    echo ucfirst($payment['payment_method']);
                                    if ($payment['payment_method'] === 'card' && !empty($payment['card_last_four'])) {
                                        echo ' ending in ' . $payment['card_last_four'];
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6"><strong>Payment Date:</strong></div>
                                <div class="col-6"><?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></div>
                            </div>
                            <div class="row">
                                <div class="col-6"><strong>Status:</strong></div>
                                <div class="col-6">
                                    <span class="badge bg-success">
                                        <?php echo ucfirst($payment['payment_status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <!-- Shelter Contact -->
                        <div class="contact-card">
                            <h4><i class="fas fa-building me-2"></i>Shelter Contact</h4>
                            <hr>
                            <h5><?php echo htmlspecialchars($payment['shelter_name']); ?></h5>
                            <p class="mb-2">
                                <i class="fas fa-envelope me-2"></i>
                                <a href="mailto:<?php echo htmlspecialchars($payment['shelter_email']); ?>" class="text-decoration-none">
                                    <?php echo htmlspecialchars($payment['shelter_email']); ?>
                                </a>
                            </p>
                            <?php if (!empty($payment['shelter_phone'])): ?>
                                <p class="mb-2">
                                    <i class="fas fa-phone me-2"></i>
                                    <a href="tel:<?php echo htmlspecialchars($payment['shelter_phone']); ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($payment['shelter_phone']); ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($payment['shelter_address'])): ?>
                                <p class="mb-0">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    <?php 
                                    $address_parts = array_filter([
                                        $payment['shelter_address'],
                                        $payment['shelter_city'],
                                        $payment['shelter_state']
                                    ]);
                                    echo htmlspecialchars(implode(', ', $address_parts));
                                    ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Next Steps -->
                <div class="next-steps mt-4">
                    <h4><i class="fas fa-clipboard-list me-2"></i>What's Next?</h4>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h6><i class="fas fa-calendar-check me-2 text-primary"></i>Immediate Steps:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Contact the shelter to arrange pickup
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Prepare your home for your new pet
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Schedule a vet appointment
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Purchase necessary supplies
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-heart me-2 text-danger"></i>Long-term Care:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-stethoscope text-info me-2"></i>
                                    Regular veterinary checkups
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-graduation-cap text-warning me-2"></i>
                                    Training and socialization
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-running text-success me-2"></i>
                                    Daily exercise and play
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-users text-primary me-2"></i>
                                    Join pet owner communities
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="text-center mt-5">
                    <div class="d-grid gap-2 d-md-block">
                        <a href="../../modules/pets/add-pet.php" class="btn btn-success btn-lg me-2">
                            <i class="fas fa-plus me-2"></i>Add <?php echo htmlspecialchars($payment['pet_name']); ?> to My Pets
                        </a>
                        <a href="browse.php" class="btn btn-outline-primary btn-lg me-2">
                            <i class="fas fa-search me-2"></i>Help Another Pet
                        </a>
                        <a href="my-applications.php" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-list me-2"></i>View Applications
                        </a>
                    </div>
                </div>

                <!-- Thank You Message -->
                <div class="text-center mt-5 p-4" style="background: linear-gradient(135deg, #fff3cd, #ffeaa7); border-radius: 15px;">
                    <h4 class="text-dark">Thank You for Choosing Adoption! 🐾</h4>
                    <p class="text-dark mb-0">
                        You've given <?php echo htmlspecialchars($payment['pet_name']); ?> a second chance at happiness. 
                        Your kindness makes all the difference in the world.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add some celebration confetti effect (optional)
        document.addEventListener('DOMContentLoaded', function() {
            // Simple celebration animation
            const banner = document.querySelector('.celebration-banner');
            banner.style.animation = 'pulse 2s infinite';
        });
    </script>
</body>
</html>

<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

require_login();

$user_id = get_user_id();
$db = get_db_connection();

$application_id = isset($_GET['application_id']) ? (int)$_GET['application_id'] : 0;

if (!$application_id) {
    header('Location: my-applications.php');
    exit();
}

// Get application and listing details
$query = "
    SELECT aa.*, al.pet_name, al.adoption_fee, al.listing_image, al.species, al.breed, al.age,
           u.name as shelter_name, u.email as shelter_email, u.phone as shelter_phone
    FROM adoption_applications aa
    JOIN adoption_listings al ON aa.listing_id = al.listing_id
    JOIN users u ON al.shelter_id = u.user_id
    WHERE aa.application_id = ? AND aa.applicant_id = ? AND aa.status = 'approved'
";
$stmt = $db->prepare($query);
$stmt->execute(array($application_id, $user_id));
$application = $stmt->fetch();

if (!$application) {
    header('Location: my-applications.php');
    exit();
}

// Check if payment already exists
$payment_check = "SELECT * FROM adoption_payments WHERE application_id = ?";
$stmt = $db->prepare($payment_check);
$stmt->execute(array($application_id));
$existing_payment = $stmt->fetch();

if ($existing_payment && $existing_payment['payment_status'] === 'completed') {
    header('Location: adoption-payment-success.php?payment_id=' . $existing_payment['payment_id']);
    exit();
}

$user_profile = get_user_profile($user_id);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = sanitize_input($_POST['payment_method'] ?? '');
    $card_number = sanitize_input($_POST['card_number'] ?? '');
    $card_expiry = sanitize_input($_POST['card_expiry'] ?? '');
    $card_cvv = sanitize_input($_POST['card_cvv'] ?? '');
    $card_name = sanitize_input($_POST['card_name'] ?? '');
    
    $errors = array();
    
    if (empty($payment_method)) $errors[] = "Payment method is required";
    if ($payment_method === 'card') {
        if (empty($card_number)) $errors[] = "Card number is required";
        if (empty($card_expiry)) $errors[] = "Card expiry is required";
        if (empty($card_cvv)) $errors[] = "Card CVV is required";
        if (empty($card_name)) $errors[] = "Cardholder name is required";
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Create or update payment record
            if ($existing_payment) {
                $payment_query = "
                    UPDATE adoption_payments 
                    SET payment_method = ?, payment_status = 'completed', 
                        card_last_four = ?, transaction_id = ?, payment_date = NOW()
                    WHERE payment_id = ?
                ";
                $card_last_four = $payment_method === 'card' ? substr($card_number, -4) : null;
                $transaction_id = 'TXN_' . time() . '_' . $application_id;
                
                $stmt = $db->prepare($payment_query);
                $stmt->execute(array($payment_method, $card_last_four, $transaction_id, $existing_payment['payment_id']));
                $payment_id = $existing_payment['payment_id'];
            } else {
                $payment_query = "
                    INSERT INTO adoption_payments (application_id, listing_id, payer_id, amount, 
                                                 payment_method, payment_status, card_last_four, 
                                                 transaction_id, payment_date)
                    VALUES (?, ?, ?, ?, ?, 'completed', ?, ?, NOW())
                ";
                $card_last_four = $payment_method === 'card' ? substr($card_number, -4) : null;
                $transaction_id = 'TXN_' . time() . '_' . $application_id;
                
                $stmt = $db->prepare($payment_query);
                $stmt->execute(array(
                    $application_id, $application['listing_id'], $user_id, 
                    $application['adoption_fee'], $payment_method, $card_last_four, $transaction_id
                ));
                $payment_id = $db->lastInsertId();
            }
            
            // Update listing status to adopted
            $update_listing = "UPDATE adoption_listings SET status = 'adopted' WHERE listing_id = ?";
            $stmt = $db->prepare($update_listing);
            $stmt->execute(array($application['listing_id']));
            
            $db->commit();
            
            // Redirect to success page
            header("Location: adoption-payment-success.php?payment_id=" . $payment_id);
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "An error occurred while processing your payment. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adoption Fee Payment - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .pet-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            background: #f8f9fa;
        }
        .pet-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
        }
        .payment-section {
            border: 2px solid #007bff;
            border-radius: 10px;
            padding: 20px;
            background: #f8f9ff;
        }
        .fee-display {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        .fee-amount {
            font-size: 2.5rem;
            font-weight: bold;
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

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="browse.php">Browse Adoptions</a></li>
                        <li class="breadcrumb-item"><a href="my-applications.php">My Applications</a></li>
                        <li class="breadcrumb-item active">Payment</li>
                    </ol>
                </nav>
                
                <h2><i class="fas fa-credit-card me-2"></i>Adoption Fee Payment</h2>
                <p class="text-muted mb-4">Complete your adoption by paying the adoption fee</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Pet Information -->
                <div class="pet-card mb-4">
                    <div class="row align-items-center">
                        <div class="col-md-3 text-center">
                            <?php if (!empty($application['listing_image'])): ?>
                                <img src="../../uploads/adoption/<?php echo htmlspecialchars($application['listing_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($application['pet_name']); ?>" 
                                     class="pet-image">
                            <?php else: ?>
                                <div class="pet-image bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-paw fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-9">
                            <h4><i class="fas fa-heart me-2 text-danger"></i><?php echo htmlspecialchars($application['pet_name']); ?></h4>
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Species:</strong> <?php echo ucfirst(htmlspecialchars($application['species'])); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Breed:</strong> <?php echo htmlspecialchars($application['breed'] ?? 'Mixed'); ?>
                                </div>
                                <div class="col-md-4">
                                    <strong>Age:</strong> <?php echo htmlspecialchars($application['age']); ?> years
                                </div>
                            </div>
                            <div class="mt-2">
                                <strong>Shelter:</strong> <?php echo htmlspecialchars($application['shelter_name']); ?>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($application['shelter_email']); ?>
                                    <?php if (!empty($application['shelter_phone'])): ?>
                                        | <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($application['shelter_phone']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Adoption Fee -->
                <div class="fee-display">
                    <h5><i class="fas fa-dollar-sign me-2"></i>Adoption Fee</h5>
                    <div class="fee-amount">$<?php echo number_format($application['adoption_fee'], 2); ?></div>
                    <small>This fee helps cover medical care, vaccinations, and shelter operations</small>
                </div>

                <!-- Payment Form -->
                <form method="POST" id="paymentForm">
                    <div class="payment-section">
                        <h5><i class="fas fa-credit-card me-2"></i>Payment Information</h5>
                        
                        <div class="row mt-3">
                            <div class="col-12">
                                <label class="form-label">Payment Method *</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payment_card" value="card" checked>
                                    <label class="form-check-label" for="payment_card">
                                        <i class="fas fa-credit-card me-2"></i>Credit/Debit Card
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payment_paypal" value="paypal">
                                    <label class="form-check-label" for="payment_paypal">
                                        <i class="fab fa-paypal me-2"></i>PayPal
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payment_cash" value="cash">
                                    <label class="form-check-label" for="payment_cash">
                                        <i class="fas fa-money-bill me-2"></i>Cash (Pay at Shelter)
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div id="cardDetails" class="mt-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="card_name" class="form-label">Cardholder Name *</label>
                                    <input type="text" class="form-control" id="card_name" name="card_name" 
                                           value="<?php echo htmlspecialchars($user_profile['name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="card_number" class="form-label">Card Number *</label>
                                    <input type="text" class="form-control card-input" id="card_number" name="card_number" 
                                           placeholder="1234 5678 9012 3456" maxlength="19">
                                </div>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label for="card_expiry" class="form-label">Expiry Date *</label>
                                    <input type="text" class="form-control" id="card_expiry" name="card_expiry" 
                                           placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="col-md-6">
                                    <label for="card_cvv" class="form-label">CVV *</label>
                                    <input type="text" class="form-control" id="card_cvv" name="card_cvv" 
                                           placeholder="123" maxlength="4">
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="agreeTerms" required>
                                <label class="form-check-label" for="agreeTerms">
                                    I agree to the <a href="#" target="_blank">adoption terms and conditions</a> and understand that this fee is non-refundable.
                                </label>
                            </div>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-heart me-2"></i>Complete Adoption - $<?php echo number_format($application['adoption_fee'], 2); ?>
                            </button>
                            <a href="my-applications.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Applications
                            </a>
                        </div>

                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Your payment information is secure and encrypted
                            </small>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Format card number input
        document.getElementById('card_number').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
            e.target.value = formattedValue;
        });
        
        // Format expiry date input
        document.getElementById('card_expiry').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });
        
        // CVV input validation
        document.getElementById('card_cvv').addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
        
        // Payment method toggle
        document.querySelectorAll('input[name="payment_method"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const cardDetails = document.getElementById('cardDetails');
                if (this.value === 'card') {
                    cardDetails.style.display = 'block';
                    document.querySelectorAll('#cardDetails input').forEach(input => input.required = true);
                } else {
                    cardDetails.style.display = 'none';
                    document.querySelectorAll('#cardDetails input').forEach(input => input.required = false);
                }
            });
        });
    </script>
</body>
</html>

<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect to dashboard if already logged in
if (is_logged_in()) {
    header('Location: ' . get_dashboard_url(get_user_role()));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Complete Pet Care Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Loading Screen -->
    <div class="loading">
        <div class="spinner"></div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary ms-2" href="register.php">Get Started</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1>Complete Pet Care Management</h1>
                    <p class="lead">Manage your pet's health, book appointments, find adoption opportunities, and connect with veterinarians all in one place.</p>
                    <a href="register.php" class="btn-hero">Start Your Journey</a>
                </div>
                <div class="col-lg-6">
                    <div class="text-center">
                        <i class="fas fa-paw" style="font-size: 15rem; color: rgba(255,255,255,0.2);"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center mb-5">
                    <h2 class="display-4 mb-3">Comprehensive Pet Care Solutions</h2>
                    <p class="lead text-muted">Everything you need to keep your furry friends healthy and happy</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-user-md fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">For Pet Owners</h5>
                            <p class="card-text">Manage pet profiles, track health records, book appointments, and access a comprehensive product catalog.</p>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Pet profile management</li>
                                <li><i class="fas fa-check text-success me-2"></i>Health record tracking</li>
                                <li><i class="fas fa-check text-success me-2"></i>Appointment booking</li>
                                <li><i class="fas fa-check text-success me-2"></i>Vaccination reminders</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-stethoscope fa-3x text-success mb-3"></i>
                            <h5 class="card-title">For Veterinarians</h5>
                            <p class="card-text">Manage your practice, view patient histories, schedule appointments, and provide comprehensive care.</p>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Patient management</li>
                                <li><i class="fas fa-check text-success me-2"></i>Appointment scheduling</li>
                                <li><i class="fas fa-check text-success me-2"></i>Medical record keeping</li>
                                <li><i class="fas fa-check text-success me-2"></i>Treatment tracking</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-home fa-3x text-warning mb-3"></i>
                            <h5 class="card-title">For Animal Shelters</h5>
                            <p class="card-text">List adoptable pets, manage adoption applications, and connect with potential pet parents.</p>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Pet listing management</li>
                                <li><i class="fas fa-check text-success me-2"></i>Adoption applications</li>
                                <li><i class="fas fa-check text-success me-2"></i>Care status tracking</li>
                                <li><i class="fas fa-check text-success me-2"></i>Adopter communication</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-5 bg-light-custom">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <span class="stat-number">1000+</span>
                        <div class="stat-label">Happy Pet Owners</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <span class="stat-number">50+</span>
                        <div class="stat-label">Veterinarians</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <span class="stat-number">25+</span>
                        <div class="stat-label">Animal Shelters</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="stat-card">
                        <span class="stat-number">5000+</span>
                        <div class="stat-label">Pets Managed</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="display-5 mb-4">About FurShield</h2>
                    <p class="lead mb-4">FurShield is a comprehensive pet care management platform designed to connect pet owners, veterinarians, and animal shelters in one unified ecosystem.</p>
                    <p class="mb-4">Our mission is to make pet care more accessible, organized, and efficient. Whether you're a pet owner looking to track your furry friend's health, a veterinarian managing your practice, or a shelter helping pets find their forever homes, FurShield has the tools you need.</p>
                    <div class="row">
                        <div class="col-sm-6">
                            <h6><i class="fas fa-shield-alt text-primary me-2"></i>Secure & Safe</h6>
                            <p class="small text-muted">Your data is protected with enterprise-level security.</p>
                        </div>
                        <div class="col-sm-6">
                            <h6><i class="fas fa-mobile-alt text-primary me-2"></i>Mobile Friendly</h6>
                            <p class="small text-muted">Access your pet's information anywhere, anytime.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="text-center">
                        <i class="fas fa-heart fa-10x text-danger" style="opacity: 0.1;"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5 bg-light-custom">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="display-5 mb-4">Get In Touch</h2>
                    <p class="lead mb-5">Have questions? We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <form action="contact.php" method="POST" class="shadow-custom bg-white p-4 border-radius-custom">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="form-group">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary btn-lg">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?></h5>
                    <p class="text-muted">Complete pet care management platform connecting pet owners, veterinarians, and shelters.</p>
                </div>
                <div class="col-lg-2 mb-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="#features">Features</a></li>
                        <li><a href="#about">About</a></li>
                        <li><a href="#contact">Contact</a></li>
                        <li><a href="register.php">Register</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 mb-4">
                    <h6>Services</h6>
                    <ul class="list-unstyled">
                        <li><a href="#">Pet Management</a></li>
                        <li><a href="#">Appointments</a></li>
                        <li><a href="#">Adoption</a></li>
                        <li><a href="#">Products</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 mb-4">
                    <h6>Contact Info</h6>
                    <p class="text-muted mb-2">
                        <i class="fas fa-envelope me-2"></i><?php echo SITE_EMAIL; ?>
                    </p>
                    <p class="text-muted mb-2">
                        <i class="fas fa-phone me-2"></i>(555) 123-4567
                    </p>
                    <p class="text-muted">
                        <i class="fas fa-map-marker-alt me-2"></i>123 Pet Care Street, Animal City, AC 12345
                    </p>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-muted me-3"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-muted me-3"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-muted me-3"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-muted"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const siteUrl = '<?php echo SITE_URL; ?>';
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>

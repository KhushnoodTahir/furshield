-- FurShield Pet Care Management System Database Schema
-- Created: 2025-09-11

CREATE DATABASE IF NOT EXISTS furshield;
USE furshield;

-- Users table for all user types (owners, vets, shelters)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('owner', 'vet', 'shelter') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    profile_image VARCHAR(255),
    specialization VARCHAR(100), -- For vets
    license_number VARCHAR(50), -- For vets
    shelter_name VARCHAR(100), -- For shelters
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    reset_token VARCHAR(255) NULL,
    reset_token_expires TIMESTAMP NULL
);

-- Pets table
CREATE TABLE pets (
    pet_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    species VARCHAR(30) NOT NULL,
    breed VARCHAR(50),
    age INT,
    gender ENUM('male', 'female') NOT NULL,
    weight DECIMAL(5,2),
    color VARCHAR(30),
    microchip_id VARCHAR(50),
    profile_image VARCHAR(255),
    medical_notes TEXT,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Pet images gallery
CREATE TABLE pet_images (
    image_id INT AUTO_INCREMENT PRIMARY KEY,
    pet_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    image_type ENUM('profile', 'gallery', 'medical') DEFAULT 'gallery',
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pet_id) REFERENCES pets(pet_id) ON DELETE CASCADE
);

-- Health records
CREATE TABLE health_records (
    record_id INT AUTO_INCREMENT PRIMARY KEY,
    pet_id INT NOT NULL,
    vet_id INT,
    visit_date DATE NOT NULL,
    visit_type ENUM('checkup', 'vaccination', 'treatment', 'emergency', 'surgery') NOT NULL,
    diagnosis TEXT,
    treatment TEXT,
    medications TEXT,
    notes TEXT,
    next_visit_date DATE,
    document_path VARCHAR(255),
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pet_id) REFERENCES pets(pet_id) ON DELETE CASCADE,
    FOREIGN KEY (vet_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Vaccinations tracking
CREATE TABLE vaccinations (
    vaccination_id INT AUTO_INCREMENT PRIMARY KEY,
    pet_id INT NOT NULL,
    vaccine_name VARCHAR(100) NOT NULL,
    vaccination_date DATE NOT NULL,
    next_due_date DATE,
    vet_id INT,
    batch_number VARCHAR(50),
    notes TEXT,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pet_id) REFERENCES pets(pet_id) ON DELETE CASCADE,
    FOREIGN KEY (vet_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Appointments
CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    pet_id INT NOT NULL,
    owner_id INT NOT NULL,
    vet_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration INT DEFAULT 30, -- in minutes
    appointment_type ENUM('checkup', 'vaccination', 'consultation', 'surgery', 'emergency') NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'rescheduled') DEFAULT 'pending',
    reason TEXT,
    notes TEXT,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pet_id) REFERENCES pets(pet_id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (vet_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Products catalog
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category ENUM('food', 'toys', 'medicine', 'accessories', 'grooming', 'supplements') NOT NULL,
    brand VARCHAR(50),
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    product_image VARCHAR(255),
    is_prescription BOOLEAN DEFAULT FALSE,
    age_group ENUM('puppy', 'adult', 'senior', 'all') DEFAULT 'all',
    species ENUM('dog', 'cat', 'bird', 'fish', 'rabbit', 'all') DEFAULT 'all',
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Shopping cart
CREATE TABLE cart (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Adoption listings
CREATE TABLE adoption_listings (
    listing_id INT AUTO_INCREMENT PRIMARY KEY,
    shelter_id INT NOT NULL,
    pet_name VARCHAR(50) NOT NULL,
    species VARCHAR(30) NOT NULL,
    breed VARCHAR(50),
    age INT,
    gender ENUM('male', 'female') NOT NULL,
    size ENUM('small', 'medium', 'large') NOT NULL,
    color VARCHAR(30),
    description TEXT,
    medical_status TEXT,
    behavior_notes TEXT,
    adoption_fee DECIMAL(8,2),
    status ENUM('available', 'pending', 'adopted', 'hold') DEFAULT 'available',
    listing_image VARCHAR(255),
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shelter_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Adoption applications
CREATE TABLE adoption_applications (
    application_id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    applicant_id INT NOT NULL,
    application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected', 'withdrawn') DEFAULT 'pending',
    housing_type ENUM('house', 'apartment', 'condo', 'farm') NOT NULL,
    has_yard BOOLEAN DEFAULT FALSE,
    other_pets TEXT,
    experience TEXT,
    reason TEXT,
    references TEXT,
    notes TEXT,
    reviewed_date TIMESTAMP NULL,
    FOREIGN KEY (listing_id) REFERENCES adoption_listings(listing_id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Notifications system
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('appointment', 'vaccination', 'adoption', 'general') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Reviews and ratings
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    reviewer_id INT NOT NULL,
    reviewed_id INT NOT NULL, -- vet or shelter being reviewed
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    appointment_id INT NULL, -- if review is for a vet after appointment
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (reviewer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE SET NULL
);

-- Contact messages
CREATE TABLE contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_read BOOLEAN DEFAULT FALSE,
    admin_response TEXT NULL,
    response_date TIMESTAMP NULL
);

-- System settings
CREATE TABLE system_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    description TEXT,
    updated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('site_name', 'FurShield', 'Website name'),
('site_email', 'admin@furshield.com', 'Main contact email'),
('appointment_duration', '30', 'Default appointment duration in minutes'),
('max_file_size', '5242880', 'Maximum file upload size in bytes (5MB)'),
('allowed_file_types', 'jpg,jpeg,png,pdf,doc,docx', 'Allowed file extensions for uploads');

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_pets_owner ON pets(owner_id);
CREATE INDEX idx_appointments_date ON appointments(appointment_date);
CREATE INDEX idx_appointments_vet ON appointments(vet_id);
CREATE INDEX idx_health_records_pet ON health_records(pet_id);
CREATE INDEX idx_adoption_status ON adoption_listings(status);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

-- Sample data for testing
INSERT INTO users (name, email, password_hash, role, phone, address, city, state, zip_code, specialization, is_active, email_verified) VALUES
('Dr. Sarah Johnson', 'vet@furshield.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vet', '555-0101', '123 Vet Street', 'Petville', 'CA', '90210', 'Small Animal Medicine', TRUE, TRUE),
('John Smith', 'owner@furshield.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', '555-0102', '456 Pet Lane', 'Petville', 'CA', '90211', NULL, TRUE, TRUE),
('Happy Paws Shelter', 'shelter@furshield.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'shelter', '555-0103', '789 Shelter Ave', 'Petville', 'CA', '90212', NULL, TRUE, TRUE);

-- Sample pets
INSERT INTO pets (owner_id, name, species, breed, age, gender, weight, color) VALUES
(2, 'Buddy', 'Dog', 'Golden Retriever', 3, 'male', 65.5, 'Golden'),
(2, 'Whiskers', 'Cat', 'Persian', 2, 'female', 8.2, 'White');

-- Sample products
INSERT INTO products (name, category, brand, description, price, stock_quantity, species) VALUES
('Premium Dog Food', 'food', 'PetNutrition', 'High-quality dry dog food for adult dogs', 49.99, 100, 'dog'),
('Cat Toy Mouse', 'toys', 'FunPet', 'Interactive feather mouse toy for cats', 12.99, 50, 'cat'),
('Flea Prevention', 'medicine', 'VetCare', 'Monthly flea prevention treatment', 35.99, 25, 'all');

-- Sample adoption listings
INSERT INTO adoption_listings (shelter_id, pet_name, species, breed, age, gender, size, color, description, adoption_fee, status) VALUES
(3, 'Max', 'Dog', 'Labrador Mix', 2, 'male', 'large', 'Black', 'Friendly and energetic dog looking for a loving home', 150.00, 'available'),
(3, 'Luna', 'Cat', 'Domestic Shorthair', 1, 'female', 'small', 'Tabby', 'Sweet kitten who loves to play and cuddle', 75.00, 'available');

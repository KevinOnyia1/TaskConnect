-- Service Marketplace Database Schema
-- Copy this entire file and run it in phpMyAdmin or MySQL

CREATE DATABASE IF NOT EXISTS handyman_marketplace;
USE handyman_marketplace;

-- Users table (both customers and handymen)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('customer', 'handyman') NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Handyman profiles (extended info for handymen only)
CREATE TABLE handyman_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skills TEXT,
    bio TEXT,
    hourly_rate DECIMAL(10, 2) DEFAULT 0.00,
    rating DECIMAL(3, 2) DEFAULT 0.00,
    completed_jobs INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Services offered by handymen
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    handyman_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (handyman_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Job requests from customers
CREATE TABLE job_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    handyman_id INT NOT NULL,
    service_id INT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('pending', 'accepted', 'rejected', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (handyman_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
);

-- Insert sample handymen (password for all is: password)
INSERT INTO users (name, email, password, user_type) VALUES
('John Smith', 'john@handyman.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'handyman'),
('Sarah Johnson', 'sarah@handyman.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'handyman'),
('Mike Wilson', 'mike@handyman.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'handyman');

-- Insert handyman profiles
INSERT INTO handyman_profiles (user_id, skills, bio, hourly_rate, rating, completed_jobs) VALUES
(1, 'Plumbing, Electrical, General Repairs', 'Experienced handyman with 10+ years in home repairs. Licensed and insured.', 45.00, 4.8, 156),
(2, 'Cleaning, Organization, Deep Cleaning', 'Professional cleaner specializing in residential and office spaces.', 35.00, 4.9, 203),
(3, 'Carpentry, Furniture Assembly, Painting', 'Skilled carpenter and painter. Quality work guaranteed.', 50.00, 4.7, 89);

-- Insert sample services
INSERT INTO services (handyman_id, title, description) VALUES
(1, 'Emergency Plumbing Repair', 'Fast and reliable plumbing services for leaks, clogs, and installations.'),
(1, 'Electrical Troubleshooting', 'Licensed electrician available for wiring, outlets, and lighting issues.'),
(2, 'Deep House Cleaning', 'Thorough cleaning service including bathrooms, kitchen, and living areas.'),
(2, 'Office Cleaning Service', 'Professional office cleaning on schedule or one-time basis.'),
(3, 'Custom Carpentry Work', 'Build custom shelves, cabinets, and furniture to your specifications.'),
(3, 'Interior/Exterior Painting', 'Professional painting services with quality materials and clean finish.');
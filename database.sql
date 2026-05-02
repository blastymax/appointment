-- =============================================
-- Appointment Booking System - Database Setup
-- Run this in phpMyAdmin or MySQL CLI
-- =============================================

CREATE DATABASE IF NOT EXISTS appointment_booking;
USE appointment_booking;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    duration_minutes INT DEFAULT 30,
    price DECIMAL(10,2) DEFAULT 0.00,
    icon VARCHAR(50) DEFAULT '🩺'
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Sample services data
INSERT INTO services (name, description, duration_minutes, price, icon) VALUES
('General Consultation', 'General health check and consultation with a doctor', 30, 5000.00, '🩺'),
('Dental Checkup', 'Complete dental examination and cleaning', 45, 8000.00, '🦷'),
('Eye Examination', 'Full vision test and eye health assessment', 30, 6000.00, '👁️'),
('Blood Test', 'Complete blood count and basic metabolic panel', 15, 3500.00, '🩸'),
('Physiotherapy', 'Physical therapy session for pain and rehabilitation', 60, 12000.00, '💪'),
('Nutrition Counseling', 'Personalized diet and nutrition planning session', 45, 7000.00, '🥗');

-- Sample admin user (password: admin123)
INSERT INTO users (full_name, email, password, phone) VALUES
('Admin User', 'admin@booking.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+237600000000');

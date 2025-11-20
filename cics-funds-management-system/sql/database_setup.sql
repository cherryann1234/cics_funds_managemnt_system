-- Create database
CREATE DATABASE IF NOT EXISTS cics_funds_management;
USE cics_funds_management;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('Super Admin', 'Admin', 'Treasurer', 'Student Officer') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Collections table
CREATE TABLE collections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contributor_name VARCHAR(100) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    date DATE NOT NULL,
    description TEXT,
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Disbursements table
CREATE TABLE disbursements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    date DATE NOT NULL,
    purpose TEXT,
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Transactions table (for audit trail)
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    type ENUM('Collection', 'Disbursement') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'approved', 'completed') DEFAULT 'completed',
    reference_id INT NOT NULL,
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- System logs table
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user (password: 'admin')
INSERT INTO users (username, password, name, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@cics.edu', 'Super Admin'),
('treasurer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CICS Treasurer', 'treasurer@cics.edu', 'Treasurer'),
('javiercherryann4', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Cherry Ann Javier', 'javiercherryann4@gmail.com', 'Treasurer');

-- Insert sample collections data
INSERT INTO collections (contributor_name, amount, date, description, recorded_by) VALUES 
('John Doe', 500.00, '2023-10-15', 'Student Contribution for October', 1),
('Jane Smith', 500.00, '2023-10-14', 'Student Contribution for October', 1),
('Michael Johnson', 500.00, '2023-10-13', 'Student Contribution for October', 1),
('Sarah Wilson', 500.00, '2023-10-12', 'Student Contribution for October', 1),
('Robert Brown', 500.00, '2023-10-11', 'Student Contribution for October', 1);

-- Insert sample disbursements data
INSERT INTO disbursements (description, amount, date, purpose, recorded_by) VALUES 
('Seminar Materials and Handouts', 2500.00, '2023-10-12', 'Student Leadership Seminar', 1),
('Sports Equipment', 4250.00, '2023-10-05', 'Intramurals 2023', 1),
('Office Supplies', 1200.00, '2023-09-28', 'CICS Office Supplies', 1),
('Printing Materials', 800.00, '2023-09-20', 'Student IDs and Forms', 1),
('Event Food and Drinks', 3500.00, '2023-09-15', 'Welcome Party for Freshmen', 1);

-- Insert sample transactions data
INSERT INTO transactions (date, description, type, amount, status, reference_id, recorded_by) VALUES 
('2023-10-15', 'Student Contributions - October', 'Collection', 2500.00, 'completed', 1, 1),
('2023-10-12', 'Seminar Materials and Handouts', 'Disbursement', 2500.00, 'completed', 1, 1),
('2023-10-05', 'Sports Equipment for Intramurals', 'Disbursement', 4250.00, 'completed', 2, 1),
('2023-09-28', 'Office Supplies for CICS Office', 'Disbursement', 1200.00, 'completed', 3, 1),
('2023-09-20', 'Printing Materials for Student IDs', 'Disbursement', 800.00, 'completed', 4, 1);
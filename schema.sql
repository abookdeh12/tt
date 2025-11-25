-- BDE Gym Management System Database Schema

CREATE DATABASE IF NOT EXISTS bde_gym_system;
USE bde_gym_system;

-- Users table for admin, owner and staff accounts
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'owner', 'staff') DEFAULT 'staff',
    owner_id INT NULL,
    gym_name VARCHAR(100),
    theme_settings TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Staff permissions table
CREATE TABLE staff_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    dashboard_access BOOLEAN DEFAULT FALSE,
    clients_access BOOLEAN DEFAULT FALSE,
    gym_access BOOLEAN DEFAULT FALSE,
    pos_access BOOLEAN DEFAULT FALSE,
    reports_access BOOLEAN DEFAULT FALSE,
    packages_items_access BOOLEAN DEFAULT FALSE,
    social_media_access BOOLEAN DEFAULT FALSE,
    settings_access BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Clients table
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    family_name VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    referral VARCHAR(50),
    referral_other TEXT,
    note TEXT,
    status ENUM('active', 'expired', 'pending') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Packages table
CREATE TABLE packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    currency ENUM('USD', 'LBP') DEFAULT 'USD',
    duration_days INT NOT NULL,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Items table for POS
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Client memberships
CREATE TABLE memberships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    package_id INT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'expired') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id)
);

-- Package sales
CREATE TABLE package_sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    package_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    currency ENUM('USD', 'LBP') DEFAULT 'USD',
    sale_date DATE DEFAULT CURRENT_DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (package_id) REFERENCES packages(id)
);

-- POS sales
CREATE TABLE pos_sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    currency ENUM('USD', 'LBP') DEFAULT 'LBP',
    sale_date DATE DEFAULT CURRENT_DATE,
    refunded BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id)
);

-- POS sale items
CREATE TABLE pos_sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT,
    item_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES pos_sales(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id)
);

-- Attendance records
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    check_in_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    attendance_date DATE DEFAULT CURRENT_DATE,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Expenses tracking
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description TEXT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency ENUM('USD', 'LBP') DEFAULT 'USD',
    expense_date DATE DEFAULT CURRENT_DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Debts tracking
CREATE TABLE debts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    description TEXT,
    paid BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
-- Note: This is commented out. Use admin-setup.php to create your first admin account
-- INSERT INTO users (username, password, role) VALUES 
-- ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

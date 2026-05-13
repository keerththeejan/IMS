-- SLGTI Smart Inventory Management System Database Schema
-- Created: 2026-05-12
-- Version: 1.0.0

SET FOREIGN_KEY_CHECKS=0;
DROP DATABASE IF EXISTS slgti_ims;
CREATE DATABASE IF NOT EXISTS slgti_ims CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE slgti_ims;

-- =====================================================
-- 1. USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'officer', 'auditor', 'viewer') DEFAULT 'viewer',
    department VARCHAR(100),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    INDEX idx_role (role),
    INDEX idx_department (department),
    INDEX idx_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. CATEGORIES TABLE
-- =====================================================
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50),
    color VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. BUILDINGS TABLE
-- =====================================================
CREATE TABLE buildings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(20) UNIQUE,
    address TEXT,
    floor_count INT DEFAULT 1,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. ROOMS/LABS TABLE
-- =====================================================
CREATE TABLE rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    building_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE,
    room_type ENUM('lab', 'office', 'store', 'classroom', 'conference', 'other') DEFAULT 'office',
    floor_number INT,
    capacity INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_building (building_id),
    INDEX idx_active (is_active),
    FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. SUPPLIERS TABLE
-- =====================================================
CREATE TABLE suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    contact_person VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. ASSETS TABLE
-- =====================================================
CREATE TABLE assets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_id VARCHAR(50) UNIQUE NOT NULL,
    qr_code_id VARCHAR(100) UNIQUE,
    item_name VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    brand VARCHAR(100),
    model VARCHAR(100),
    serial_number VARCHAR(100) UNIQUE,
    barcode_value VARCHAR(100) UNIQUE,
    quantity INT DEFAULT 1,
    condition ENUM('new', 'good', 'fair', 'damaged', 'missing') DEFAULT 'good',
    status ENUM('active', 'in_use', 'damaged', 'missing', 'repair', 'disposed', 'surplus', 'deficiency') DEFAULT 'active',
    room_id INT,
    department VARCHAR(100),
    section_page_number VARCHAR(50),
    government_ledger_number VARCHAR(100),
    purchase_date DATE,
    warranty_date DATE,
    supplier_id INT,
    asset_value DECIMAL(12, 2),
    current_value DECIMAL(12, 2),
    assigned_person VARCHAR(100),
    remarks TEXT,
    asset_image VARCHAR(255),
    invoice_document VARCHAR(255),
    depreciation_rate DECIMAL(5, 2) DEFAULT 10.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_asset_id (asset_id),
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_room (room_id),
    INDEX idx_active (is_active),
    INDEX idx_serial (serial_number),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. QR_CODES TABLE
-- =====================================================
CREATE TABLE qr_codes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_id INT NOT NULL UNIQUE,
    qr_code_value VARCHAR(255) UNIQUE NOT NULL,
    qr_image_path VARCHAR(255),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    scanned_count INT DEFAULT 0,
    last_scanned TIMESTAMP NULL,
    created_by INT NOT NULL,
    INDEX idx_asset (asset_id),
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. QR_SCAN_HISTORY TABLE
-- =====================================================
CREATE TABLE qr_scan_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    qr_code_id INT NOT NULL,
    asset_id INT NOT NULL,
    scanned_by INT,
    scan_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    location_scanned VARCHAR(255),
    device_info VARCHAR(255),
    is_verified BOOLEAN DEFAULT FALSE,
    INDEX idx_asset (asset_id),
    INDEX idx_qr (qr_code_id),
    INDEX idx_scanned_by (scanned_by),
    INDEX idx_timestamp (scan_timestamp),
    FOREIGN KEY (qr_code_id) REFERENCES qr_codes(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8b. BARCODE LABELS & SCAN LOGS (tracking)
-- =====================================================
CREATE TABLE barcode_labels (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_id INT NOT NULL,
    symbology VARCHAR(20) NOT NULL DEFAULT 'CODE128',
    barcode_value VARCHAR(255) NOT NULL,
    image_path VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INT NULL,
    INDEX idx_barcode_asset (asset_id),
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE scan_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    scan_type ENUM('qr','barcode','manual','url','unknown') NOT NULL DEFAULT 'unknown',
    scanned_by INT NULL,
    device_type VARCHAR(50) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(512) NULL,
    raw_input VARCHAR(2000) NULL,
    scanned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_scan_logs_asset (asset_id),
    INDEX idx_scan_logs_time (scanned_at),
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. ASSET_MOVEMENTS TABLE
-- =====================================================
CREATE TABLE asset_movements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_id INT NOT NULL,
    from_room_id INT,
    to_room_id INT,
    movement_type ENUM('transfer', 'checkout', 'return', 'repair', 'disposal', 'borrow') DEFAULT 'transfer',
    moved_date DATE,
    moved_time TIME,
    old_status VARCHAR(50),
    new_status VARCHAR(50),
    old_assigned_person VARCHAR(100),
    new_assigned_person VARCHAR(100),
    reason TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_asset (asset_id),
    INDEX idx_date (moved_date),
    INDEX idx_type (movement_type),
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (from_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (to_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. ASSET_DEPRECIATION TABLE
-- =====================================================
CREATE TABLE asset_depreciation (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_id INT NOT NULL,
    depreciation_date DATE,
    purchase_value DECIMAL(12, 2),
    depreciation_rate DECIMAL(5, 2),
    depreciation_amount DECIMAL(12, 2),
    current_value DECIMAL(12, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_asset (asset_id),
    INDEX idx_date (depreciation_date),
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 11. SURVEYS TABLE (F.R.858)
-- =====================================================
CREATE TABLE surveys (
    id INT PRIMARY KEY AUTO_INCREMENT,
    survey_code VARCHAR(50) UNIQUE NOT NULL,
    survey_year INT NOT NULL,
    survey_date DATE,
    department VARCHAR(100),
    room_id INT,
    ledger_balance INT,
    actual_balance INT,
    surplus_count INT,
    deficiency_count INT,
    remarks TEXT,
    approval_status ENUM('pending', 'submitted', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT,
    approved_date TIMESTAMP NULL,
    digital_signature VARCHAR(255),
    pdf_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_year (survey_year),
    INDEX idx_status (approval_status),
    INDEX idx_room (room_id),
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 12. SURVEY_ITEMS TABLE
-- =====================================================
CREATE TABLE survey_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    survey_id INT NOT NULL,
    asset_id INT NOT NULL,
    status ENUM('found', 'missing', 'surplus', 'damaged') DEFAULT 'found',
    notes TEXT,
    verified_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_survey (survey_id),
    INDEX idx_asset (asset_id),
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 13. ACTIVITY_LOGS TABLE
-- =====================================================
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(100),
    record_type VARCHAR(100),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(50),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_timestamp (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 14. NOTIFICATIONS TABLE
-- =====================================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255),
    message TEXT,
    type ENUM('info', 'warning', 'error', 'success') DEFAULT 'info',
    related_module VARCHAR(100),
    related_record_id INT,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_timestamp (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 15. SYSTEM_SETTINGS TABLE
-- =====================================================
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value LONGTEXT,
    setting_type VARCHAR(50),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 16. DEPARTMENTS TABLE
-- =====================================================
CREATE TABLE departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(20) UNIQUE,
    head_name VARCHAR(100),
    head_email VARCHAR(100),
    head_phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    INDEX idx_active (is_active),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 17. BACKUP_LOG TABLE
-- =====================================================
CREATE TABLE backup_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    backup_file VARCHAR(255),
    backup_size INT,
    backup_type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 18. PASSWORD_RESET TABLE
-- =====================================================
CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(100) UNIQUE NOT NULL,
    expires_at TIMESTAMP,
    is_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_token (token),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 19. SURVEY_IMPORTS TABLE
-- =====================================================
CREATE TABLE survey_imports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    import_code VARCHAR(40) UNIQUE NOT NULL,
    source_file_name VARCHAR(255) NOT NULL,
    stored_file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(20) NOT NULL,
    raw_ocr_text LONGTEXT,
    extracted_rows INT DEFAULT 0,
    confidence_avg DECIMAL(5,2) DEFAULT 0,
    status ENUM('uploaded', 'processed', 'confirmed', 'failed') DEFAULT 'uploaded',
    error_message TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 20. SURVEY_ITEMS TABLE
-- =====================================================
CREATE TABLE survey_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    survey_import_id INT NOT NULL,
    row_no INT NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    section_page VARCHAR(60),
    ledger_balance INT DEFAULT 0,
    actual_balance INT DEFAULT 0,
    surplus INT DEFAULT 0,
    deficiency INT DEFAULT 0,
    remarks TEXT,
    category_name VARCHAR(100),
    suggested_status VARCHAR(40),
    is_duplicate BOOLEAN DEFAULT FALSE,
    duplicate_reason VARCHAR(255),
    confidence DECIMAL(5,2) DEFAULT 0,
    import_decision ENUM('pending', 'accepted', 'skipped') DEFAULT 'pending',
    created_asset_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_import (survey_import_id),
    INDEX idx_duplicate (is_duplicate),
    FOREIGN KEY (survey_import_id) REFERENCES survey_imports(id) ON DELETE CASCADE,
    FOREIGN KEY (created_asset_id) REFERENCES assets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 21. OCR_LOGS TABLE
-- =====================================================
CREATE TABLE ocr_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    survey_import_id INT NOT NULL,
    stage VARCHAR(80) NOT NULL,
    message TEXT,
    payload_json LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_import_stage (survey_import_id, stage),
    FOREIGN KEY (survey_import_id) REFERENCES survey_imports(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 22. ASSET_IMPORT_HISTORY TABLE
-- =====================================================
CREATE TABLE asset_import_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    survey_import_id INT NOT NULL,
    survey_item_id INT NOT NULL,
    asset_id INT NOT NULL,
    action VARCHAR(40) DEFAULT 'create_asset',
    action_note VARCHAR(255),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_import (survey_import_id),
    INDEX idx_asset (asset_id),
    FOREIGN KEY (survey_import_id) REFERENCES survey_imports(id) ON DELETE CASCADE,
    FOREIGN KEY (survey_item_id) REFERENCES survey_items(id) ON DELETE CASCADE,
    FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERT SAMPLE DATA
-- =====================================================

-- Super Admin User
INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, is_active, is_verified, created_by)
VALUES ('admin', 'admin@slgti.lk', '$2y$10$Y9pVV3qNqGZuHE8ZLzN2K.SQP6Q9.qZ4n6VwXVzQUXyVsXZZqd3rW', 'System', 'Administrator', 'super_admin', 'IT', '0771234567', TRUE, TRUE, 1);

-- Department Admin
INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, is_active, is_verified, created_by)
VALUES ('deptadmin', 'deptadmin@slgti.lk', '$2y$10$Y9pVV3qNqGZuHE8ZLzN2K.SQP6Q9.qZ4n6VwXVzQUXyVsXZZqd3rW', 'Department', 'Admin', 'admin', 'ICT', '0772234567', TRUE, TRUE, 1);

-- Inventory Officer
INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, is_active, is_verified, created_by)
VALUES ('officer', 'officer@slgti.lk', '$2y$10$Y9pVV3qNqGZuHE8ZLzN2K.SQP6Q9.qZ4n6VwXVzQUXyVsXZZqd3rW', 'Inventory', 'Officer', 'officer', 'ICT', '0773234567', TRUE, TRUE, 1);

-- Auditor
INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, is_active, is_verified, created_by)
VALUES ('auditor', 'auditor@slgti.lk', '$2y$10$Y9pVV3qNqGZuHE8ZLzN2K.SQP6Q9.qZ4n6VwXVzQUXyVsXZZqd3rW', 'Audit', 'Officer', 'auditor', 'ICT', '0774234567', TRUE, TRUE, 1);

-- Viewer
INSERT INTO users (username, email, password, first_name, last_name, role, department, phone, is_active, is_verified, created_by)
VALUES ('viewer', 'viewer@slgti.lk', '$2y$10$Y9pVV3qNqGZuHE8ZLzN2K.SQP6Q9.qZ4n6VwXVzQUXyVsXZZqd3rW', 'View', 'Only', 'viewer', 'ICT', '0775234567', TRUE, TRUE, 1);

-- Sample Categories
INSERT INTO categories (name, description, icon, color, is_active, created_by) VALUES 
('Networking Devices', 'Routers, switches, WiFi access points', 'wifi', '#3498db', TRUE, 1),
('Computers', 'Desktop computers, laptops, servers', 'monitor', '#e74c3c', TRUE, 1),
('Furniture', 'Desks, chairs, cabinets, shelves', 'home', '#f39c12', TRUE, 1),
('Electronics', 'Monitors, keyboards, mouse, UPS', 'laptop', '#9b59b6', TRUE, 1),
('Office Equipment', 'Printers, scanners, copiers', 'print', '#1abc9c', TRUE, 1),
('Tools', 'Hardware tools, diagnostic tools', 'wrench', '#34495e', TRUE, 1),
('Lab Equipment', 'Lab instruments, testing devices', 'flask', '#16a085', TRUE, 1),
('Security Devices', 'CCTV, fire extinguishers, alarms', 'shield', '#c0392b', TRUE, 1);

-- Sample Buildings
INSERT INTO buildings (name, code, address, floor_count, is_active, created_by) VALUES
('Main Building', 'MB', 'Sri Lanka German Training Institute, Colombo', 3, TRUE, 1),
('Lab Building', 'LB', 'ICT Laboratory Block', 2, TRUE, 1),
('Admin Building', 'AB', 'Administration Block', 1, TRUE, 1);

-- Sample Rooms
INSERT INTO rooms (building_id, name, code, room_type, floor_number, capacity, is_active, created_by) VALUES
(1, 'ICT Lab 1', 'LAB-01', 'lab', 1, 30, TRUE, 1),
(1, 'ICT Lab 2', 'LAB-02', 'lab', 1, 30, TRUE, 1),
(1, 'Conference Room', 'CONF-01', 'conference', 2, 20, TRUE, 1),
(1, 'Server Room', 'SERVER-01', 'other', 3, 5, TRUE, 1),
(2, 'Advanced Lab', 'ALAB-01', 'lab', 1, 25, TRUE, 1),
(3, 'Administration Office', 'ADMIN-01', 'office', 1, 15, TRUE, 1);

-- Sample Suppliers
INSERT INTO suppliers (name, contact_person, email, phone, address, city, postal_code, country, is_active, created_by) VALUES
('Tech Solutions Sri Lanka', 'Mr. Silva', 'contact@techsol.lk', '0112345678', 'Colombo Fort', 'Colombo', '00100', 'Sri Lanka', TRUE, 1),
('Digital Hardware', 'Ms. Perera', 'info@digihw.lk', '0112654321', 'Colombo City', 'Colombo', '00200', 'Sri Lanka', TRUE, 1),
('Office Supplies Ltd', 'Mr. De Silva', 'sales@officesupply.lk', '0114567890', 'Kiribathgoda', 'Colombo', '11600', 'Sri Lanka', TRUE, 1);

-- Sample Departments
INSERT INTO departments (name, code, head_name, head_email, head_phone, is_active, created_by) VALUES
('ICT Department', 'ICT', 'Mr. Jayasundara', 'ict.head@slgti.lk', '0771234567', TRUE, 1),
('Engineering Department', 'ENG', 'Mr. Wijesinghe', 'eng.head@slgti.lk', '0772234567', TRUE, 1),
('Administration', 'ADMIN', 'Ms. Fernando', 'admin.head@slgti.lk', '0773234567', TRUE, 1);

-- Sample System Settings
INSERT INTO system_settings (setting_key, setting_value, setting_type) VALUES
('app_name', 'SLGTI Smart Inventory Management System', 'string'),
('app_version', '1.0.0', 'string'),
('organization_name', 'Sri Lanka German Training Institute', 'string'),
('organization_logo', '/assets/images/logo.png', 'string'),
('currency_symbol', 'LKR', 'string'),
('date_format', 'Y-m-d', 'string'),
('theme', 'light', 'string'),
('session_timeout', '3600', 'number'),
('max_login_attempts', '5', 'number'),
('qr_code_prefix', 'SLGTI-', 'string'),
('enable_notifications', 'true', 'boolean'),
('enable_email', 'false', 'boolean');

SET FOREIGN_KEY_CHECKS=1;

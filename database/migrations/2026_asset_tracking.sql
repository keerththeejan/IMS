-- SLGTI IMS: Premium QR + Barcode tracking
-- Run once. If "Duplicate column" appears, skip the ALTER that failed.

SET NAMES utf8mb4;

ALTER TABLE assets
    ADD COLUMN barcode_value VARCHAR(100) NULL COMMENT 'Unique barcode payload (often same as asset_id)' AFTER serial_number;

UPDATE assets SET barcode_value = asset_id WHERE barcode_value IS NULL OR TRIM(barcode_value) = '';

CREATE UNIQUE INDEX idx_assets_barcode_value ON assets (barcode_value);

CREATE TABLE IF NOT EXISTS barcode_labels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_id INT NOT NULL,
    symbology VARCHAR(20) NOT NULL DEFAULT 'CODE128',
    barcode_value VARCHAR(255) NOT NULL,
    image_path VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INT NULL,
    INDEX idx_barcode_asset (asset_id),
    CONSTRAINT fk_barcode_labels_asset FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    CONSTRAINT fk_barcode_labels_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scan_logs (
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
    CONSTRAINT fk_scan_logs_asset FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
    CONSTRAINT fk_scan_logs_user FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

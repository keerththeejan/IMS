# SLGTI Smart Inventory Management System

**Version:** 1.0.0  
**Last Updated:** May 12, 2026  
**Organization:** Sri Lanka German Training Institute (SLGTI) - ICT Department

## 📋 Table of Contents

1. [Overview](#overview)
2. [System Requirements](#system-requirements)
3. [Installation](#installation)
4. [Configuration](#configuration)
5. [Database Setup](#database-setup)
6. [User Roles & Permissions](#user-roles--permissions)
7. [Features](#features)
8. [File Structure](#file-structure)
9. [API Documentation](#api-documentation)
10. [Troubleshooting](#troubleshooting)
11. [Support](#support)

## 🎯 Overview

SLGTI Smart Inventory Management System is an enterprise-grade web application designed to manage government property, ICT assets, lab equipment, furniture, networking devices, and office items with QR code support, audit tracking, and government survey report generation.

### Key Features
- ✅ Complete Asset Management (CRUD)
- ✅ QR Code Generation & Scanning
- ✅ Government F.R.858 Survey Reports
- ✅ Role-Based Access Control
- ✅ Asset Movement Tracking
- ✅ Activity Logging & Audit Trail
- ✅ Advanced Reporting (CSV, Excel, PDF)
- ✅ Dark/Light Mode
- ✅ Mobile Responsive Design
- ✅ Depreciation Calculation
- ✅ Multi-Department Support
- ✅ Secure Authentication

## 🖥️ System Requirements

### Minimum Requirements
- **Web Server:** Apache 2.4+ with mod_rewrite
- **PHP:** 8.0 or higher
- **MySQL:** 5.7 or higher (8.0 recommended)
- **RAM:** 2GB minimum
- **Disk Space:** 500MB minimum

### Required PHP Extensions
- PDO (PHP Data Objects)
- OpenSSL
- GD (for QR code generation)
- JSON
- CURL (for email notifications)

### Browser Support
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## 📦 Installation

### Step 1: Download Files

Download the SLGTI IMS package and extract it to your WAMP/LAMP web directory:
```bash
# Example for WAMP on Windows
# Extract to: C:\wamp64\www\ict\

# Example for LAMP on Linux
# Extract to: /var/www/html/ict/
```

### Step 2: Set Permissions (Linux/Mac)

```bash
chmod 755 /path/to/ict
chmod 755 /path/to/ict/uploads
chmod 755 /path/to/ict/qrcodes
chmod 755 /path/to/ict/logs
chmod 644 /path/to/ict/config/config.php
```

### Step 3: Create Database

1. Open MySQL/phpMyAdmin
2. Import the database schema:
   ```sql
   mysql -u root -p < /path/to/ict/database/schema.sql
   ```

Or manually:
- Create new database: `slgti_ims`
- Import `database/schema.sql` file

### Step 4: Configure Application

Edit `config/config.php` with your settings:

```php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'slgti_ims');

// Application URL
define('BASE_URL', 'http://yourdomain.com/ict/');

// Email Configuration (Optional)
define('MAIL_FROM', 'your-email@example.com');
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USER', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
```

### Step 5: Access Application

Open your browser and navigate to:
```
http://localhost/ict/
```

You will be redirected to login page.

## 🔐 Configuration

### Change Default Credentials

**Important:** Change demo passwords immediately in production!

Edit `/database/schema.sql` before initial setup, or use Admin Panel:
1. Login as admin
2. Go to Users Management
3. Edit each user and change password

### Enable HTTPS (Production)

Edit `config/config.php`:
```php
define('BASE_URL', 'https://yourdomain.com/ict/');

// In Session.php section:
'secure' => true,  // Enable for HTTPS only
```

### Configure Email Notifications

Update Gmail App Password:
1. Enable 2-Step Verification on Google Account
2. Generate App Password
3. Update in `config/config.php`:

```php
define('MAIL_USER', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
```

## 🗄️ Database Setup

### Database Structure

The system uses 18 optimized tables:

1. **users** - User accounts and authentication
2. **categories** - Asset categories
3. **buildings** - Building information
4. **rooms** - Rooms/Labs/Offices
5. **suppliers** - Supplier information
6. **assets** - Main asset inventory
7. **qr_codes** - QR code records
8. **qr_scan_history** - QR scan tracking
9. **asset_movements** - Asset transfer history
10. **asset_depreciation** - Depreciation records
11. **surveys** - F.R.858 survey forms
12. **survey_items** - Items in surveys
13. **activity_logs** - All system activities
14. **notifications** - User notifications
15. **system_settings** - Configuration settings
16. **departments** - Department information
17. **backup_log** - Backup records
18. **password_resets** - Password reset tokens

### Sample Data

The database comes with sample data:
- 5 demo users (different roles)
- 8 predefined categories
- 3 buildings with 6 rooms
- 3 suppliers
- 3 departments

### Backup & Restore

```bash
# Backup database
mysqldump -u root -p slgti_ims > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore database
mysql -u root -p slgti_ims < backup_20240512_140000.sql
```

## 👥 User Roles & Permissions

### Available Roles

| Role | Dashboard | Assets | QR Code | Survey | Reports | Users |
|------|-----------|--------|---------|--------|---------|-------|
| Super Admin | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Admin | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Officer | ✓ | Create/Edit | ✓ | - | View | - |
| Auditor | ✓ | View | View | ✓ | ✓ | - |
| Viewer | ✓ | View | - | - | View | - |

### Demo Accounts

```
Username: admin
Password: password
Role: Super Admin

Username: officer
Password: password
Role: Inventory Officer

Username: auditor
Password: password
Role: Auditor

Username: viewer
Password: password
Role: Staff Viewer
```

## ✨ Features Guide

### 1. Dashboard
- Real-time statistics
- Asset distribution charts
- Recent activities
- Quick actions
- System notifications

### 2. Asset Management
- Create/Edit/Delete assets
- Add asset images and documents
- Track asset history
- Calculate depreciation
- View asset details

### 3. QR Code System
- Auto-generate QR codes
- Bulk QR generation
- Printable stickers (A4, thermal)
- QR scanning support
- Scan history tracking

### 4. Asset Movements
- Record asset transfers
- Track location changes
- Maintenance history
- Return/Borrow tracking
- Movement timeline

### 5. Government Survey (F.R.858)
- Create annual surveys
- Verify assets
- Track surplus/deficiency
- Digital signatures
- Export compliance reports

### 6. Reporting
- Inventory reports
- Missing assets report
- Damage reports
- Depreciation analysis
- Value analysis
- Multi-format export (CSV, Excel, PDF)

### 7. User Management
- Create/Edit/Delete users
- Assign roles and permissions
- Change passwords
- Activity tracking
- Login history

## 📁 File Structure

```
ict/
├── app/                      # Core PHP classes
│   ├── Database.php         # Database connection
│   ├── Auth.php             # Authentication system
│   ├── Session.php          # Session management
│   ├── Asset.php            # Asset model
│   ├── QRCodeGenerator.php  # QR generation
│   └── ...
├── assets/                   # Frontend assets
│   ├── css/
│   │   ├── style.css       # Main styles
│   │   └── dashboard.css   # Dashboard specific
│   ├── js/
│   │   └── main.js         # Main JavaScript
│   ├── images/              # Images and logos
│   └── fonts/               # Custom fonts
├── config/                   # Configuration files
│   └── config.php           # Main configuration
├── database/                 # Database files
│   └── schema.sql           # Database schema
├── modules/                  # Feature modules
│   ├── auth/                # Authentication
│   ├── assets/              # Asset management
│   ├── dashboard/           # Dashboard
│   ├── qrcode/              # QR code management
│   ├── survey/              # Survey forms
│   ├── reports/             # Report generation
│   ├── locations/           # Location management
│   ├── categories/          # Category management
│   └── ...
├── api/                      # API endpoints
│   └── assets.php           # Assets API
├── uploads/                  # Upload directory
│   ├── assets/              # Asset images
│   ├── invoices/            # Invoice documents
│   └── reports/             # Generated reports
├── qrcodes/                  # QR code storage
├── logs/                     # Application logs
├── views/                    # Shared views
│   └── layout.php           # Main layout
├── helpers/                  # Helper classes
│   └── Helper.php           # Utility functions
├── index.php                # Entry point
└── README.md                # This file
```

## 🔌 API Documentation

### Assets API

Base URL: `/ict/api/assets.php`

#### List Assets
```
GET /api/assets.php?action=statistics
Response:
{
    "total_assets": 150,
    "active_assets": 120,
    "damaged": 15,
    "missing": 10
}
```

#### Search Assets
```
GET /api/assets.php?action=search&q=laptop
Response:
[
    {
        "id": 1,
        "asset_id": "ASSET-20240512-AB12",
        "item_name": "Dell Laptop",
        "serial_number": "SN12345678"
    }
]
```

#### Get Asset by QR
```
GET /api/assets.php?action=by_qr&qr=SLGTI-20240512-ABCDEF
Response:
{
    "success": true,
    "data": { ...asset details... }
}
```

#### Update Status
```
POST /api/assets.php?action=update_status
Body: { "id": 1, "status": "damaged" }
```

#### Export Assets
```
GET /api/assets.php?action=export&format=csv
Response: CSV file download
```

## 🔧 Troubleshooting

### Common Issues

**1. White Blank Page**
- Check PHP error logs
- Enable debug mode in config.php
- Verify database connection

**2. Database Connection Error**
- Verify DB credentials in config.php
- Ensure MySQL server is running
- Check database name

**3. Upload Not Working**
- Check folder permissions (755)
- Verify MAX_UPLOAD_SIZE setting
- Check PHP upload_max_filesize

**4. QR Code Not Generating**
- Ensure GD extension is enabled
- Check qrcodes folder permissions
- Verify internet connection (for API method)

**5. Email Not Sending**
- Verify SMTP settings
- Check Gmail App Password
- Verify firewall settings

### Enable Debug Mode

Edit `config/config.php`:
```php
define('APP_ENV', 'development');
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Check Logs

View application logs:
```bash
# View today's log
tail -f /path/to/ict/logs/$(date +%Y-%m-%d).log

# View errors
grep "ERROR" /path/to/ict/logs/2024-05-12.log
```

## 📞 Support

### Getting Help

1. **Documentation:** Check module-specific README files
2. **Logs:** Review error logs in `/logs/` directory
3. **Database:** Verify data integrity
4. **API Testing:** Use Postman or similar tools

### Common Commands

```bash
# Check PHP version
php -v

# Check MySQL connection
mysql -u root -p -e "SELECT 1"

# View error logs
tail -100 /var/log/apache2/error.log

# Check file permissions
ls -la /path/to/ict/uploads/

# Restart services
sudo service apache2 restart
sudo service mysql restart
```

## 📝 Changelog

### Version 1.0.0 (May 12, 2026)
- Initial release
- Core asset management
- QR code system
- F.R.858 survey module
- Advanced reporting
- Role-based access control
- Activity logging
- Dashboard with analytics
- Dark/light mode support

## 📄 License

This system is proprietary software for Sri Lanka German Training Institute (SLGTI).
All rights reserved. Unauthorized copying is strictly prohibited.

## 🤝 Credits

**Developed by:** Development Team  
**Organization:** Sri Lanka German Training Institute  
**Department:** ICT Department

---

**Last Updated:** May 12, 2026  
**For Support:** Contact ICT Department

# SLGTI IMS Installation & Setup Guide

**Version:** 1.0.0
**Date:** May 12, 2026
**Target User:** System Administrator

## Quick Setup Checklist

- [ ] Verify system requirements
- [ ] Extract application files
- [ ] Set folder permissions
- [ ] Create MySQL database
- [ ] Import database schema
- [ ] Configure application settings
- [ ] Test database connection
- [ ] Access application
- [ ] Change default passwords
- [ ] Create backup strategy
- [ ] Configure email (optional)
- [ ] Enable HTTPS (production)

---

## 1. System Requirements

### Minimum Specifications
```
Operating System:   Linux, Windows, or macOS
Web Server:        Apache 2.4+ (with mod_rewrite)
PHP Version:       8.0 or higher
MySQL Version:     5.7 or higher (8.0 recommended)
RAM:               2GB minimum
Disk Space:        500MB minimum
```

### Required PHP Extensions
```
✓ PDO (PHP Data Objects)
✓ PDO MySQL Driver
✓ OpenSSL
✓ GD (for QR codes)
✓ JSON
✓ CURL (optional, for email)
✓ MBSTRING
```

### Verify Your Setup

**Check PHP Version:**
```bash
php -v
# Output: PHP 8.0+ required
```

**Check Installed Extensions:**
```bash
php -m | grep -i pdo
php -m | grep -i gd
php -m | grep -i json
```

**Check MySQL:**
```bash
mysql -u root -p -e "SELECT VERSION();"
```

---

## 2. Installation Steps

### Step 1: Download and Extract

Download the SLGTI IMS package:

**For Windows (WAMP):**
```
Extract to: C:\wamp64\www\ict\
```

**For Linux (LAMP):**
```
Extract to: /var/www/html/ict/
```

**For macOS (MAMP):**
```
Extract to: /Applications/MAMP/htdocs/ict/
```

### Step 2: Set Folder Permissions (Linux/macOS)

```bash
cd /path/to/ict

# Set directory permissions
chmod 755 .
chmod 755 uploads
chmod 755 qrcodes
chmod 755 logs
chmod 755 assets

# Set file permissions
chmod 644 config/config.php
chmod 644 index.php
chmod 644 .htaccess

# Ensure writable folders for uploads
chown -R www-data:www-data uploads/
chown -R www-data:www-data qrcodes/
chown -R www-data:www-data logs/
```

### Step 3: Create MySQL Database

**Option A: Using phpMyAdmin (Easiest)**

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "New" database
3. Database name: `slgti_ims`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Create"
6. Select database `slgti_ims`
7. Click "Import"
8. Select file: `database/schema.sql`
9. Click "Import"

**Option B: Using MySQL Command Line**

```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE slgti_ims 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

# Import schema
USE slgti_ims;
SOURCE /path/to/ict/database/schema.sql;

# Verify tables created
SHOW TABLES;
# Should show 18 tables
```

**Option C: Using Command Line Direct**

```bash
mysql -u root -p slgti_ims < /path/to/ict/database/schema.sql
```

### Step 4: Configure Application

Edit `config/config.php`:

```php
<?php
// Database Configuration
define('DB_HOST', 'localhost');      // MySQL host
define('DB_USER', 'root');           // MySQL user
define('DB_PASS', 'password');       // MySQL password
define('DB_NAME', 'slgti_ims');      // Database name

// Application Settings
define('BASE_URL', 'http://localhost/ict/');  // Your URL
define('APP_NAME', 'SLGTI IMS');
define('APP_ENV', 'production');     // or 'development'

// Security
define('ENCRYPTION_KEY', 'your-secret-key-here');
define('SESSION_TIMEOUT', 3600);     // 1 hour in seconds

// Email Configuration (optional)
define('MAIL_FROM', 'your-email@slgti.edu.lk');
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USER', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
?>
```

### Step 5: Test Database Connection

Create a test file `test-connection.php`:

```php
<?php
require_once 'config/config.php';
require_once 'app/Database.php';

try {
    $db = Database::getInstance();
    echo "✓ Database connection successful!<br>";
    
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM users");
    echo "✓ Users in database: " . $result['count'] . "<br>";
    
    echo "<strong>Setup appears correct!</strong>";
} catch (Exception $e) {
    echo "✗ Connection failed: " . $e->getMessage();
}
?>
```

Access: `http://localhost/ict/test-connection.php`

### Step 6: Access Application

Navigate to: `http://localhost/ict/`

You should see the login page.

---

## 3. Default Credentials

The system comes with demo users for testing:

| Username | Password | Role | Purpose |
|----------|----------|------|---------|
| admin | password | Super Admin | Full system access |
| officer | password | Officer | Asset management |
| auditor | password | Auditor | Audit & survey |
| viewer | password | Viewer | Read-only access |

### ⚠️ CRITICAL: Change Passwords Immediately!

1. Login as admin
2. Navigate to: Settings → Users Management
3. Edit each user
4. Change password
5. Save changes

Or use SQL to reset:
```sql
UPDATE users 
SET password = '$2y$10$NI5w6aQzCcZoFLNh2eVCme4Hs5UlJ47wYnBW4LpTx7Yk8HZbqQB8O' 
WHERE username = 'admin';
-- Password is now: newpassword123
```

---

## 4. Post-Installation Configuration

### Configure Email Notifications

**Using Gmail:**

1. Go to Google Account: myaccount.google.com
2. Security → App passwords
3. Select App: Mail
4. Select Device: Windows Computer
5. Copy generated password
6. Update in `config/config.php`:

```php
define('MAIL_USER', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-16-char-app-password');
```

**Test Email:**
```php
// Create test-email.php
<?php
require_once 'helpers/Helper.php';

$sent = Helper::sendEmail(
    'admin@example.com',
    'Test Subject',
    'Test Message'
);

echo $sent ? 'Email sent!' : 'Email failed!';
?>
```

### Enable HTTPS (Production)

1. Obtain SSL certificate (Let's Encrypt, DigiCert, etc.)
2. Configure in Apache/Nginx
3. Update `config/config.php`:

```php
define('BASE_URL', 'https://yourdomain.com/ict/');

// In Session.php:
'secure' => true,      // HTTPS only
'httponly' => true,    // JS cannot access
'samesite' => 'Strict' // CSRF protection
```

### Create Backup Strategy

**Daily Backup Script:**

```bash
#!/bin/bash
# backup.sh - Run via cron: 0 2 * * * /path/to/backup.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/ict"
DB_NAME="slgti_ims"

mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u root -p'password' $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Backup files
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/html/ict/

# Keep only last 30 days
find $BACKUP_DIR -name "db_*.sql.gz" -mtime +30 -delete
find $BACKUP_DIR -name "files_*.tar.gz" -mtime +30 -delete

echo "Backup completed: $DATE"
```

**Restore from Backup:**
```bash
# Restore database
gunzip < backup_db_20240512.sql.gz | mysql -u root -p slgti_ims

# Restore files
tar -xzf backup_files_20240512.tar.gz -C /
```

---

## 5. Folder Structure Verification

After installation, verify this structure:

```
ict/
├── .htaccess              ✓ (rewrites)
├── index.php              ✓ (entry point)
├── config/
│   └── config.php         ✓ (configured)
├── database/
│   └── schema.sql         ✓ (imported)
├── app/
│   ├── Database.php       ✓
│   ├── Auth.php           ✓
│   └── ...                ✓ (10+ classes)
├── modules/               ✓ (8+ modules)
├── uploads/               ✓ (writable)
├── qrcodes/               ✓ (writable)
├── logs/                  ✓ (writable)
└── README.md              ✓
```

---

## 6. Testing Checklist

- [ ] **Login Page Loads**
  - URL: `http://localhost/ict/`
  - Should see login form

- [ ] **Database Connected**
  - Run test-connection.php
  - Should show success message

- [ ] **Login Works**
  - Use: admin / password
  - Should redirect to dashboard

- [ ] **Dashboard Displays**
  - Should show statistics and charts
  - No PHP errors in console

- [ ] **Asset Creation**
  - Navigate to Assets → Create
  - Fill form and save
  - Should redirect to asset list

- [ ] **Asset Viewing**
  - Navigate to Assets
  - Should list assets with pagination
  - Filters should work

- [ ] **File Upload**
  - Upload asset image
  - Should appear in uploads folder

- [ ] **QR Generation**
  - Navigate to QR Codes
  - Click generate
  - Should create QR code image

- [ ] **Reports Export**
  - Navigate to Reports
  - Export as CSV
  - Should download file

- [ ] **Users Management**
  - Navigate to Settings → Users
  - Should list all users
  - Able to edit users

---

## 7. Troubleshooting

### Problem: "Error establishing database connection"

**Solution:**
```bash
# Check MySQL is running
sudo service mysql status

# Verify credentials
mysql -u root -p -h localhost

# Check config.php database settings
cat config/config.php | grep DB_
```

### Problem: "Call to undefined function" errors

**Solution:**
```php
// Verify autoloader is loaded
// In index.php, check:
require_once 'config/config.php';
require_once 'helpers/Autoloader.php';

// Test autoloading:
$db = Database::getInstance();
echo "✓ Autoloader works";
```

### Problem: "Permission denied" on upload

**Solution:**
```bash
# Fix permissions
chmod 777 uploads/
chmod 777 qrcodes/
chmod 777 logs/

# Better: Use web server user
chown -R www-data:www-data uploads/
chown -R www-data:www-data qrcodes/
chown -R www-data:www-data logs/
```

### Problem: Assets page shows blank

**Solution:**
```php
// Check error logs
tail -50 logs/$(date +%Y-%m-%d).log

// Enable debug mode
define('APP_ENV', 'development');
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Problem: QR codes not generating

**Solution:**
```php
// Check GD extension
php -m | grep gd

// Test QR generation
$qr = new QRCodeGenerator();
$qr->createQRImage('TEST', 'test.png');

// Check qrcodes folder
chmod 755 qrcodes/
ls -la qrcodes/
```

---

## 8. Security Hardening

### 1. Change Application Secret Keys

```php
// In config.php
define('ENCRYPTION_KEY', 'generate-random-32-char-string');

// Generate secure key:
openssl rand -base64 32
```

### 2. Set Proper File Permissions

```bash
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod 755 uploads qrcodes logs
```

### 3. Disable File Listing

Ensure `.htaccess` contains:
```
Options -Indexes
```

### 4. Restrict Access to Config

```
<Files config.php>
    Order Allow,Deny
    Deny from all
</Files>
```

### 5. Set PHP Security Headers

Add to `.htaccess`:
```
Header set X-Frame-Options "SAMEORIGIN"
Header set X-Content-Type-Options "nosniff"
Header set X-XSS-Protection "1; mode=block"
```

### 6. Regular Updates

- Keep PHP updated
- Keep MySQL updated
- Monitor security alerts
- Regular security audits

---

## 9. Maintenance Tasks

### Weekly
- [ ] Check application logs
- [ ] Verify all users can login
- [ ] Test critical workflows
- [ ] Check disk space

### Monthly
- [ ] Backup verification (restore test)
- [ ] Performance review
- [ ] Security patches
- [ ] User access audit

### Quarterly
- [ ] Database optimization (OPTIMIZE TABLE)
- [ ] Cleanup old logs
- [ ] Review backup strategy
- [ ] Security assessment

### Annually
- [ ] Major PHP/MySQL updates
- [ ] Code review
- [ ] Disaster recovery drill
- [ ] Capacity planning

---

## 10. Performance Optimization

### Enable Query Caching (MySQL)

```sql
SET SESSION query_cache_type = ON;
SET SESSION query_cache_size = 268435456; -- 256MB
```

### PHP Optimization

```php
// In config.php
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 300);
ini_set('upload_max_filesize', '100M');
ini_set('post_max_size', '100M');
```

### Database Indexing

The schema already includes optimized indexes on:
- `assets.asset_id`
- `assets.status`
- `assets.category_id`
- `qr_codes.qr_code`
- `activity_logs.created_at`

### Monitor Performance

```bash
# Check slow queries
sudo tail -f /var/log/mysql/slow-query.log

# Monitor system resources
top
free -h
df -h
```

---

## 11. Support Resources

- **Documentation:** See `README.md`
- **Database Schema:** See `database/schema.sql`
- **Configuration:** Edit `config/config.php`
- **Error Logs:** Check `logs/` directory
- **API Endpoints:** See `api/` directory

---

**Setup Complete!** 🎉

Your SLGTI IMS system is now ready for production use. Start by creating users, adding asset categories, and importing your existing inventory.

For issues: Review logs, check configuration, verify permissions.

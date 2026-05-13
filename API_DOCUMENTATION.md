# SLGTI IMS API Documentation

**Version:** 1.0.0  
**Base URL:** `http://localhost/ict/api/`  
**Content-Type:** `application/json`

## Overview

The SLGTI Inventory Management System provides a RESTful API for programmatic access to system functions. All API endpoints require authentication and appropriate permissions.

## Authentication

### Session-Based Authentication

The API uses PHP sessions for authentication. You must be logged in via the web interface to access protected endpoints.

```php
// Example: Login via web
// 1. POST /ict/auth/login with credentials
// 2. Session cookie is automatically set
// 3. API requests include session cookie
```

### CSRF Token

For POST requests, include CSRF token:

```javascript
// Get CSRF token from form or session
const csrfToken = document.querySelector('[name="csrf_token"]').value;

// Include in request body
const data = {
    csrf_token: csrfToken,
    action: 'create',
    // ... other data
};
```

## API Endpoints

### Assets API (`/api/assets.php`)

#### 1. List Assets

**Endpoint:** `GET /api/assets.php`

**Parameters:**
- `action` (required): `list`
- `page` (optional): Page number (default: 1)
- `limit` (optional): Items per page (default: 20)
- `search` (optional): Search term
- `category` (optional): Category ID filter
- `status` (optional): Status filter
- `condition` (optional): Condition filter

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "asset_id": "ASSET-20240512-AB01",
            "item_name": "Dell Laptop",
            "serial_number": "SN123456",
            "status": "active",
            "condition": "good",
            "category_id": 2,
            "location": "Lab-A-01",
            "purchase_date": "2024-01-15",
            "purchase_value": 85000.00,
            "current_value": 78900.00
        }
    ],
    "pagination": {
        "current_page": 1,
        "total_pages": 5,
        "total_items": 95,
        "per_page": 20
    }
}
```

---

#### 2. Get Asset Details

**Endpoint:** `GET /api/assets.php?action=get&id=1`

**Parameters:**
- `action` (required): `get`
- `id` (required): Asset ID

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "asset_id": "ASSET-20240512-AB01",
        "item_name": "Dell Laptop",
        "description": "Business laptop",
        "category_id": 2,
        "category_name": "IT Equipment",
        "serial_number": "SN123456",
        "model": "Dell Latitude 5440",
        "manufacturer": "Dell",
        "building_id": 1,
        "room_id": 5,
        "department_id": 2,
        "location_description": "Lab-A-01",
        "purchase_date": "2024-01-15",
        "purchase_value": 85000.00,
        "depreciation_rate": 0.15,
        "current_value": 78900.00,
        "supplier_id": 1,
        "invoice_number": "INV-2024-001",
        "status": "active",
        "condition": "good",
        "qr_code": "SLGTI-20240512-ABCDEF",
        "image_path": "/uploads/assets/asset-1.jpg",
        "created_at": "2024-05-12 10:30:00",
        "updated_at": "2024-05-12 10:30:00",
        "history": [
            {
                "date": "2024-05-12 10:30:00",
                "action": "created",
                "user": "admin",
                "details": "Asset created"
            }
        ]
    }
}
```

---

#### 3. Search Assets

**Endpoint:** `GET /api/assets.php?action=search&q=laptop`

**Parameters:**
- `action` (required): `search`
- `q` (required): Search query
- `limit` (optional): Results limit (default: 20)

**Response:**
```json
{
    "success": true,
    "results": [
        {
            "id": 1,
            "asset_id": "ASSET-20240512-AB01",
            "item_name": "Dell Laptop",
            "serial_number": "SN123456",
            "location": "Lab-A-01"
        },
        {
            "id": 5,
            "asset_id": "ASSET-20240512-AB05",
            "item_name": "HP Laptop",
            "serial_number": "SN789012",
            "location": "Office-B-03"
        }
    ]
}
```

---

#### 4. Get Asset by QR Code

**Endpoint:** `GET /api/assets.php?action=by_qr&qr=SLGTI-20240512-ABCDEF`

**Parameters:**
- `action` (required): `by_qr`
- `qr` (required): QR code value

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "asset_id": "ASSET-20240512-AB01",
        "item_name": "Dell Laptop",
        "status": "active",
        "location": "Lab-A-01",
        "scans_count": 15,
        "last_scan": "2024-05-12 14:22:00"
    }
}
```

---

#### 5. Create Asset

**Endpoint:** `POST /api/assets.php`

**Parameters:**
```json
{
    "action": "create",
    "csrf_token": "token_here",
    "item_name": "New Dell Laptop",
    "description": "Business laptop",
    "category_id": 2,
    "serial_number": "SN999999",
    "model": "Dell Latitude 5440",
    "manufacturer": "Dell",
    "room_id": 5,
    "department_id": 2,
    "purchase_date": "2024-05-12",
    "purchase_value": 85000,
    "depreciation_rate": 0.15,
    "supplier_id": 1,
    "invoice_number": "INV-2024-100",
    "status": "active",
    "condition": "good"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Asset created successfully",
    "asset_id": 102,
    "qr_code": "SLGTI-20240512-NEWCD",
    "redirect": "/ict/assets/view/102"
}
```

---

#### 6. Update Asset

**Endpoint:** `POST /api/assets.php`

**Parameters:**
```json
{
    "action": "update",
    "csrf_token": "token_here",
    "id": 1,
    "item_name": "Updated Laptop",
    "status": "active",
    "condition": "fair"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Asset updated successfully"
}
```

---

#### 7. Update Asset Status

**Endpoint:** `POST /api/assets.php`

**Parameters:**
```json
{
    "action": "update_status",
    "csrf_token": "token_here",
    "id": 1,
    "status": "damaged",
    "reason": "Screen damage"
}
```

**Status Options:** `active`, `inactive`, `damaged`, `maintenance`, `disposed`, `missing`

**Response:**
```json
{
    "success": true,
    "message": "Asset status updated to damaged"
}
```

---

#### 8. Get Statistics

**Endpoint:** `GET /api/assets.php?action=statistics`

**Parameters:**
- `action` (required): `statistics`

**Response:**
```json
{
    "success": true,
    "data": {
        "total_assets": 150,
        "active_assets": 120,
        "inactive_assets": 10,
        "damaged_assets": 12,
        "missing_assets": 5,
        "total_value": 5000000,
        "categories": 8,
        "by_status": {
            "active": 120,
            "inactive": 10,
            "damaged": 12,
            "missing": 5,
            "maintenance": 3,
            "disposed": 0
        },
        "by_condition": {
            "excellent": 45,
            "good": 80,
            "fair": 20,
            "poor": 5
        }
    }
}
```

---

#### 9. Export Assets

**Endpoint:** `GET /api/assets.php?action=export&format=csv`

**Parameters:**
- `action` (required): `export`
- `format` (optional): `csv`, `excel`, `pdf` (default: csv)
- `category` (optional): Filter by category
- `status` (optional): Filter by status

**Response:** File download (CSV/Excel/PDF)

---

#### 10. Delete Asset

**Endpoint:** `POST /api/assets.php`

**Parameters:**
```json
{
    "action": "delete",
    "csrf_token": "token_here",
    "id": 1,
    "reason": "Asset no longer needed"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Asset deleted successfully"
}
```

---

### QR Code API (`/api/qrcodes.php`)

#### 1. Record QR Scan

**Endpoint:** `POST /api/qrcodes.php`

**Parameters:**
```json
{
    "action": "scan",
    "csrf_token": "token_here",
    "qr_code": "SLGTI-20240512-ABCDEF",
    "location": "Lab-A-01",
    "notes": "Regular inventory check"
}
```

**Response:**
```json
{
    "success": true,
    "message": "QR scan recorded",
    "asset": {
        "id": 1,
        "item_name": "Dell Laptop",
        "status": "active"
    }
}
```

---

#### 2. Get Scan History

**Endpoint:** `GET /api/qrcodes.php?action=history&qr=SLGTI-20240512-ABCDEF`

**Parameters:**
- `action` (required): `history`
- `qr` (required): QR code value
- `limit` (optional): Limit results (default: 50)

**Response:**
```json
{
    "success": true,
    "scans": [
        {
            "scan_id": 1,
            "asset_id": 1,
            "scan_date": "2024-05-12 14:22:00",
            "user": "admin",
            "location": "Lab-A-01",
            "notes": "Regular check"
        }
    ]
}
```

---

### Reports API (`/api/reports.php`)

#### 1. Generate Report

**Endpoint:** `GET /api/reports.php?action=generate&type=inventory&format=csv`

**Parameters:**
- `action` (required): `generate`
- `type` (required): `inventory`, `missing`, `damaged`, `fr858`, `depreciation`
- `format` (optional): `csv`, `excel`, `pdf` (default: csv)
- `from_date` (optional): Start date (YYYY-MM-DD)
- `to_date` (optional): End date (YYYY-MM-DD)

**Response:** File download

---

## Error Responses

### 401 - Unauthorized

```json
{
    "success": false,
    "error": "Authentication required",
    "code": "UNAUTHORIZED"
}
```

### 403 - Forbidden

```json
{
    "success": false,
    "error": "You do not have permission for this action",
    "code": "FORBIDDEN"
}
```

### 400 - Bad Request

```json
{
    "success": false,
    "error": "Invalid parameters",
    "code": "BAD_REQUEST",
    "details": {
        "id": "ID is required"
    }
}
```

### 404 - Not Found

```json
{
    "success": false,
    "error": "Resource not found",
    "code": "NOT_FOUND"
}
```

### 500 - Server Error

```json
{
    "success": false,
    "error": "An error occurred while processing your request",
    "code": "SERVER_ERROR"
}
```

---

## Rate Limiting

Currently no rate limiting is enforced. For production, consider implementing:

```php
// Pseudo-code for rate limiting
$limit = 100; // requests
$window = 3600; // per hour
$key = $_SESSION['user_id'];

if (cache_get("rate:{$key}") > $limit) {
    http_response_code(429);
    json_response(['error' => 'Too many requests']);
}
```

---

## Pagination

All list endpoints support pagination:

```json
{
    "pagination": {
        "current_page": 1,
        "per_page": 20,
        "total_items": 150,
        "total_pages": 8,
        "has_next": true,
        "has_previous": false
    }
}
```

---

## Examples

### JavaScript - List Assets

```javascript
async function listAssets() {
    const response = await fetch('/ict/api/assets.php?action=list&page=1');
    const data = await response.json();
    
    if (data.success) {
        console.log('Assets:', data.data);
    } else {
        console.error('Error:', data.error);
    }
}
```

### JavaScript - Create Asset

```javascript
async function createAsset() {
    const formData = new FormData();
    formData.append('action', 'create');
    formData.append('csrf_token', getCsrfToken());
    formData.append('item_name', 'New Asset');
    formData.append('category_id', 2);
    
    const response = await fetch('/ict/api/assets.php', {
        method: 'POST',
        body: formData
    });
    
    const data = await response.json();
    return data;
}
```

### cURL - Get Statistics

```bash
curl -X GET "http://localhost/ict/api/assets.php?action=statistics" \
  -H "Cookie: PHPSESSID=YOUR_SESSION_ID"
```

### cURL - Create Asset

```bash
curl -X POST "http://localhost/ict/api/assets.php" \
  -d "action=create&csrf_token=TOKEN&item_name=Laptop&category_id=2" \
  -H "Cookie: PHPSESSID=YOUR_SESSION_ID"
```

---

## Changelog

### Version 1.0.0 (May 12, 2026)
- Initial API release
- Assets CRUD operations
- QR code scanning
- Report generation
- Statistics endpoint

---

**For Support:** Contact ICT Department or refer to main README.md

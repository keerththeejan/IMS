<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Autoloader.php';

Session::start();
if (!Session::isLoggedIn()) {
    Response::error('Unauthorized', null, 401);
}

$auth = new Auth();
if (!$auth->hasPermission('categories.manage')) {
    Response::error('Permission denied', null, 403);
}

$db = Database::getInstance();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function sanitizeCategoryInput(array $input): array {
    return [
        'name' => trim((string)($input['name'] ?? '')),
        'description' => trim((string)($input['description'] ?? '')),
        'icon' => trim((string)($input['icon'] ?? 'fa-box')),
        'color' => trim((string)($input['color'] ?? '#667eea')),
        'is_active' => (int)($input['is_active'] ?? 1),
        'parent_category_id' => !empty($input['parent_category_id']) ? (int)$input['parent_category_id'] : null
    ];
}

if ($action === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    $row = $db->fetchOne("SELECT * FROM categories WHERE id = ?", [$id]);
    if (!$row) {
        Response::error('Category not found', null, 404);
    }
    Response::success('Category loaded', $row);
}

if ($action === 'create' || $action === 'update') {
    if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        Response::error('Invalid CSRF token', null, 400);
    }

    $in = sanitizeCategoryInput($_POST);
    if ($in['name'] === '') {
        Response::error('Category name is required', null, 422);
    }
    if (!preg_match('/^#[A-Fa-f0-9]{6}$/', $in['color'])) {
        Response::error('Invalid color value', null, 422);
    }

    $id = (int)($_POST['id'] ?? 0);
    $dup = $db->fetchOne(
        "SELECT id FROM categories WHERE LOWER(name)=LOWER(?) " . ($id ? "AND id <> ?" : "") . " LIMIT 1",
        $id ? [$in['name'], $id] : [$in['name']]
    );
    if ($dup) {
        Response::error('Category name already exists', null, 409);
    }

    $payload = [
        'name' => $in['name'],
        'description' => $in['description'] ?: null,
        'icon' => $in['icon'] ?: 'fa-box',
        'color' => $in['color'],
        'is_active' => $in['is_active'] ? 1 : 0
    ];

    if ($action === 'create') {
        $payload['created_by'] = Session::getUser()['id'] ?? 1;
        $newId = $db->insert('categories', $payload);
        Response::success('Category created successfully', ['id' => $newId], 201);
    }

    if ($id <= 0) {
        Response::error('Invalid category id', null, 422);
    }
    $db->update('categories', $payload, 'id = ?', [$id]);
    Response::success('Category updated successfully', ['id' => $id]);
}

if ($action === 'delete') {
    if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        Response::error('Invalid CSRF token', null, 400);
    }
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        Response::error('Invalid category id', null, 422);
    }
    $assetCount = (int)$db->fetchColumn("SELECT COUNT(*) FROM assets WHERE category_id = ? AND is_active = 1", [$id]);
    if ($assetCount > 0) {
        Response::error('Cannot delete category with active assets', null, 409);
    }
    $db->update('categories', ['is_active' => 0], 'id = ?', [$id]);
    Response::success('Category deleted successfully');
}

if ($action === 'export_csv') {
    $rows = $db->fetchAll(
        "SELECT c.name, c.description, c.icon, c.color, c.is_active, c.created_at, COUNT(a.id) AS asset_count
         FROM categories c
         LEFT JOIN assets a ON a.category_id = c.id AND a.is_active = 1
         GROUP BY c.id
         ORDER BY c.created_at DESC"
    );
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=\"categories_' . date('Ymd_His') . '.csv\"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Name','Description','Icon','Color','Status','Created At','Asset Count']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['name'],
            $r['description'],
            $r['icon'],
            $r['color'],
            ((int)$r['is_active'] === 1 ? 'Active' : 'Inactive'),
            $r['created_at'],
            $r['asset_count']
        ]);
    }
    fclose($out);
    exit;
}

Response::error('Invalid action', null, 400);

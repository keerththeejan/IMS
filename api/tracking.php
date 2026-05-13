<?php
/**
 * Asset tracking API (resolve scans, export logs).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Autoloader.php';

Session::start();
if (!Session::isLoggedIn()) {
    Response::error('Unauthorized', null, 401);
}

$auth = new Auth();
if (!$auth->hasPermission('assets.view')) {
    Response::error('Permission denied', null, 403);
}

$db = Database::getInstance();
$svc = new AssetTrackingService();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'resolve':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', null, 405);
        }
        if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', null, 400);
        }
        $raw = trim((string)($_POST['raw'] ?? ''));
        if ($raw === '') {
            Response::error('raw is required', null, 422);
        }
        $device = trim((string)($_POST['device_type'] ?? 'web'));
        $stype = trim((string)($_POST['scan_type'] ?? 'manual'));
        if (!in_array($stype, ['qr', 'barcode', 'manual'], true)) {
            $stype = 'manual';
        }
        $res = $svc->resolveAndLog($raw, $stype, $device);
        if (!$res['success']) {
            Response::error($res['message'] ?? 'Not found', null, 404);
        }
        Response::success('OK', $res['data']);
        break;

    case 'scan_logs':
        if (!$auth->hasPermission('reports.view')) {
            Response::error('Permission denied', null, 403);
        }
        $limit = min(500, max(10, (int)($_GET['limit'] ?? 100)));
        $rows = $db->fetchAll(
            "SELECT sl.*, a.asset_id, a.item_name, u.username
             FROM scan_logs sl
             INNER JOIN assets a ON a.id = sl.asset_id
             LEFT JOIN users u ON u.id = sl.scanned_by
             ORDER BY sl.scanned_at DESC
             LIMIT {$limit}"
        );
        Response::success('Scan logs', $rows);
        break;

    case 'export_csv':
        if (!$auth->hasPermission('reports.view')) {
            Response::error('Permission denied', null, 403);
        }
        $rows = $db->fetchAll(
            'SELECT sl.id, sl.asset_id, a.asset_id AS asset_tag, a.item_name, sl.scan_type, sl.scanned_by,
                    u.username, sl.device_type, sl.ip_address, sl.scanned_at
             FROM scan_logs sl
             INNER JOIN assets a ON a.id = sl.asset_id
             LEFT JOIN users u ON u.id = sl.scanned_by
             ORDER BY sl.scanned_at DESC
             LIMIT 5000'
        );
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="scan_logs_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        if (!empty($rows)) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
        }
        fclose($out);
        exit;

    default:
        Response::error('Invalid action', null, 400);
}

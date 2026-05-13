<?php
/**
 * Assets API Endpoint
 * Handles AJAX requests for asset operations
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Autoloader.php';

Session::start();

// Check authentication
if (!Session::isLoggedIn()) {
    Response::error('Unauthorized', null, 401);
}

$auth = new Auth();
$user = $auth->getCurrentUser();
$asset = new Asset();
$db = Database::getInstance();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'delete':
        if (!$auth->hasPermission('assets.delete')) {
            Response::error('Permission denied');
        }
        $id = $_GET['id'] ?? 0;
        $result = $asset->delete($id);
        if ($result['success']) {
            Response::success('Asset deleted successfully');
        } else {
            Response::error($result['message']);
        }
        break;

    case 'update_status':
        if (!$auth->hasPermission('assets.edit')) {
            Response::error('Permission denied');
        }
        $id = $_POST['id'] ?? 0;
        $status = $_POST['status'] ?? '';
        $result = $asset->updateStatus($id, $status);
        if ($result['success']) {
            Response::success('Status updated');
        } else {
            Response::error($result['message']);
        }
        break;

    case 'search':
        $query = $_GET['q'] ?? '';
        if (strlen($query) < 2) {
            Response::json([]);
        }
        $results = $asset->search($query);
        Response::json($results);
        break;

    case 'by_qr':
        $qr = $_GET['qr'] ?? '';
        $result = $asset->getByQRCode($qr);
        if ($result) {
            Response::success('Asset found', $result);
        } else {
            Response::error('Asset not found', null, 404);
        }
        break;

    case 'statistics':
        $stats = $asset->getStatistics();
        Response::success('Statistics retrieved', $stats);
        break;

    case 'export':
        $format = $_GET['format'] ?? 'csv';
        $filters = [];
        
        $assets = $db->fetchAll(
            "SELECT a.*, c.name as category_name, r.name as room_name, s.name as supplier_name
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN rooms r ON a.room_id = r.id
            LEFT JOIN suppliers s ON a.supplier_id = s.id
            WHERE a.is_active = 1
            ORDER BY a.created_at DESC"
        );

        if ($format === 'csv') {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="assets_' . date('Y-m-d-H-i-s') . '.csv"');

            $output = fopen('php://output', 'w');
            fputcsv($output, array_keys($assets[0] ?? []));

            foreach ($assets as $asset) {
                fputcsv($output, $asset);
            }
            fclose($output);
            exit;
        } elseif ($format === 'excel') {
            // TODO: Implement Excel export using PhpSpreadsheet
            Response::error('Excel export coming soon');
        } elseif ($format === 'pdf') {
            // TODO: Implement PDF export using TCPDF
            Response::error('PDF export coming soon');
        }
        break;

    default:
        Response::error('Invalid action', null, 400);
}

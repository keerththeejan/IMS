<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Autoloader.php';

Session::start();
if (!Session::isLoggedIn()) {
    Response::error('Unauthorized', null, 401);
}

$auth = new Auth();
if (
    !$auth->hasPermission('qrcode.generate') &&
    !$auth->hasPermission('qrcode.scan')
) {
    Response::error('Permission denied', null, 403);
}

$db = Database::getInstance();
$qr = new QRCodeGenerator();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'generate':
        if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', null, 400);
        }
        $assetIds = $_POST['asset_ids'] ?? [];
        if (!is_array($assetIds) || empty($assetIds)) {
            Response::error('No assets selected', null, 422);
        }
        $result = $qr->generateBulk(array_map('intval', $assetIds));
        if (!$result['success']) {
            Response::error($result['message'], null, 500);
        }
        Response::success('QR codes generated successfully', $result['results']);
        break;

    case 'generate_all':
        if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', null, 400);
        }
        $rows = $db->fetchAll(
            "SELECT a.id
             FROM assets a
             LEFT JOIN qr_codes qc ON qc.asset_id = a.id
             WHERE a.is_active = 1 AND qc.id IS NULL"
        );
        $assetIds = array_map(static fn($r) => (int)$r['id'], $rows);
        if (empty($assetIds)) {
            Response::success('All assets already have QR codes', []);
        }
        $result = $qr->generateBulk($assetIds);
        if (!$result['success']) {
            Response::error($result['message'], null, 500);
        }
        Response::success('Generated all missing QR codes', $result['results']);
        break;

    case 'details':
        $qrId = (int)($_GET['qr_id'] ?? 0);
        if ($qrId <= 0) {
            Response::error('Invalid QR id', null, 422);
        }
        $details = $qr->getQRDetails($qrId);
        if (!$details) {
            Response::error('QR not found', null, 404);
        }
        Response::success('QR details loaded', $details);
        break;

    case 'history':
        $qrId = (int)($_GET['qr_id'] ?? 0);
        if ($qrId <= 0) {
            Response::error('Invalid QR id', null, 422);
        }
        $history = $qr->getScanHistory($qrId, 100);
        Response::success('Scan history loaded', $history);
        break;

    case 'scan':
        $qrValue = trim((string)($_POST['qr_value'] ?? ''));
        if ($qrValue === '') {
            Response::error('QR value is required', null, 422);
        }
        $row = $db->fetchOne(
            "SELECT qc.id AS qr_id, qc.asset_id AS asset_pk, a.*
             FROM qr_codes qc
             JOIN assets a ON a.id = qc.asset_id
             WHERE qc.qr_code_value = ?",
            [$qrValue]
        );
        if (!$row) {
            Response::error('QR code not found', null, 404);
        }
        $qr->recordScan((int)$row['qr_id'], (int)$row['asset_pk']);
        Response::success('Asset found', $row);
        break;

    case 'sticker':
        $assetPk = (int)($_GET['asset_id'] ?? 0);
        if ($assetPk <= 0) {
            Response::error('Invalid asset id', null, 422);
        }
        $html = $qr->generateSticker($assetPk);
        if (!$html) {
            Response::error('Sticker not found', null, 404);
        }
        header('Content-Type: text/html; charset=UTF-8');
        echo $html;
        exit;

    case 'download_all':
        $items = $db->fetchAll("SELECT qr_image_path FROM qr_codes WHERE qr_image_path IS NOT NULL");
        Response::success('Download all prepared', $items);
        break;

    default:
        Response::error('Invalid action', null, 400);
}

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
        if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', null, 400);
        }
        $raw = trim((string)($_POST['qr_value'] ?? $_POST['raw'] ?? ''));
        if ($raw === '') {
            Response::error('QR value is required', null, 422);
        }
        $svc = new AssetTrackingService();
        $device = trim((string)($_POST['device_type'] ?? 'web'));
        $res = $svc->resolveAndLog($raw, 'qr', $device);
        if (!$res['success']) {
            Response::error($res['message'] ?? 'Not found', null, 404);
        }
        Response::success('Asset found', $res['data']['asset'] ?? $res['data']);
        break;

    case 'regenerate_qr_image':
        if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', null, 400);
        }
        if (!$auth->hasPermission('qrcode.generate')) {
            Response::error('Permission denied', null, 403);
        }
        $assetPk = (int)($_POST['asset_id'] ?? 0);
        if ($assetPk <= 0) {
            Response::error('Invalid asset id', null, 422);
        }
        $qrLib = new QRCodeGenerator();
        $out = $qrLib->regeneratePayloadImage($assetPk);
        if (!$out['success']) {
            Response::error($out['message'] ?? 'Failed', null, 422);
        }
        Response::success('QR image refreshed', $out);
        break;

    case 'barcode_generate':
        if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', null, 400);
        }
        if (!$auth->hasPermission('qrcode.generate')) {
            Response::error('Permission denied', null, 403);
        }
        $assetPk = (int)($_POST['asset_id'] ?? 0);
        if ($assetPk <= 0) {
            Response::error('Invalid asset id', null, 422);
        }
        $bg = new BarcodeGenerator();
        $out = $bg->ensureForAsset($assetPk);
        if (!$out['success']) {
            Response::error($out['message'] ?? 'Failed', null, 500);
        }
        Response::success('Barcode generated', $out);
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

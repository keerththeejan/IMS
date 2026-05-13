<?php
/**
 * Signed public asset view (no login) — opened from QR URL.
 */
Session::start();

$assetPk = (int)(defined('TRACK_GUEST_ASSET_ID') ? TRACK_GUEST_ASSET_ID : 0);
$token = defined('TRACK_GUEST_TOKEN') ? (string)TRACK_GUEST_TOKEN : '';

if ($assetPk <= 0 || $token === '') {
    http_response_code(400);
    echo 'Invalid link.';
    exit;
}

$db = Database::getInstance();
$row = $db->fetchOne(
    'SELECT id, asset_id FROM assets WHERE id = ? AND is_active = 1',
    [$assetPk]
);

if (!$row || !Helper::trackingVerify($assetPk, (string)$row['asset_id'], $token)) {
    http_response_code(403);
    echo 'Invalid or expired link.';
    exit;
}

$svc = new AssetTrackingService();
$asset = $svc->getAssetDetailForDisplay($assetPk);
if (!$asset) {
    http_response_code(404);
    echo 'Asset not found.';
    exit;
}

$isPublic = true;
$pageTitle = htmlspecialchars((string)$asset['item_name']) . ' · SLGTI IMS';
include ROOT_PATH . '/modules/track/views/guest_layout.php';

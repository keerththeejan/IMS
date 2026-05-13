<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Autoloader.php';

Session::start();
if (!Session::isLoggedIn()) {
    Response::error('Unauthorized', null, 401);
}

$auth = new Auth();
if (!$auth->hasPermission('survey.manage')) {
    Response::error('Permission denied', null, 403);
}

$service = new OCRImportService();
$action = $_GET['action'] ?? '';
$userId = (int)(Session::getUser()['id'] ?? 1);

switch ($action) {
    case 'upload':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', null, 405);
        }
        $result = $service->processUpload($_FILES['survey_file'] ?? [], $userId);
        if ($result['success']) {
            Response::success('OCR processed', $result);
        }
        Response::error($result['message'] ?? 'Failed');
        break;

    case 'preview':
        $importId = (int)($_GET['import_id'] ?? 0);
        $import = $service->getImport($importId);
        if (!$import) {
            Response::error('Import not found', null, 404);
        }
        $rows = $service->getImportRows($importId);
        Response::success('Preview loaded', ['import' => $import, 'rows' => $rows]);
        break;

    case 'confirm':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method not allowed', null, 405);
        }
        $importId = (int)($_POST['import_id'] ?? 0);
        $rows = json_decode($_POST['rows_json'] ?? '[]', true);
        if (!is_array($rows)) {
            $rows = [];
        }
        $result = $service->confirmImport($importId, $userId, $rows);
        if ($result['success']) {
            Response::success('Import confirmed', $result);
        }
        Response::error($result['message'] ?? 'Failed');
        break;

    default:
        Response::error('Invalid action', null, 400);
}

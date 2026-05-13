<?php

class ImportController {
    private Auth $auth;
    private OCRImportService $service;

    public function __construct() {
        $this->auth = new Auth();
        $this->service = new OCRImportService();
    }

    public function index(): void {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }
        if (!$this->auth->hasPermission('survey.manage')) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();
        $module = 'survey';
        $error = '';
        $success = Session::get('success');
        Session::remove('success');
        $import = null;
        $rows = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
            if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid CSRF token.';
            } else {
                $result = $this->service->processUpload($_FILES['survey_file'] ?? [], (int)($user['id'] ?? 1));
                if ($result['success']) {
                    Response::redirect(BASE_URL . 'survey/import/' . $result['import_id']);
                }
                $error = $result['message'] ?? 'Upload failed';
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm') {
            if (!Session::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                $error = 'Invalid CSRF token.';
            } else {
                $importId = (int)($_POST['import_id'] ?? 0);
                $editableRows = json_decode($_POST['rows_json'] ?? '[]', true);
                if (!is_array($editableRows)) {
                    $editableRows = [];
                }
                $result = $this->service->confirmImport($importId, (int)($user['id'] ?? 1), $editableRows);
                if ($result['success']) {
                    Session::set('success', "Imported successfully. Created {$result['created']} assets, skipped {$result['skipped']}.");
                    Response::redirect(BASE_URL . 'survey/import/' . $importId);
                }
                $error = $result['message'] ?? 'Confirm import failed';
            }
        }

        $importId = (int)($_GET['import_id'] ?? ($_GET['id'] ?? 0));
        if ($importId > 0) {
            $import = $this->service->getImport($importId);
            if ($import) {
                $rows = $this->service->getImportRows($importId);
            }
        }

        $csrfToken = Session::generateCSRFToken();
        $viewFile = __DIR__ . '/views/import.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new ImportController();
$controller->index();

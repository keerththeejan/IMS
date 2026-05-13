<?php
/**
 * Survey Module (F.R.858) Controller
 */

class IndexController {
    private $db;
    private $auth;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }

    public function index() {
        if (!$this->auth->isAuthenticated()) {
            Response::redirect(BASE_URL . 'auth/login');
        }

        if (
            !$this->auth->hasPermission('survey.manage') &&
            !$this->auth->hasPermission('survey.create') &&
            !$this->auth->hasPermission('survey.verify')
        ) {
            Response::redirect(BASE_URL . 'dashboard');
        }

        $user = $this->auth->getCurrentUser();

        // Get surveys
        $page = $_GET['page'] ?? 1;
        $page = max(1, intval($page));
        $perPage = 20;

        $totalSurveys = $this->db->count('surveys');
        $offset = ($page - 1) * $perPage;

        $surveys = $this->db->fetchAll(
            "SELECT s.*, r.name as room_name, u.first_name, u.last_name
            FROM surveys s
            LEFT JOIN rooms r ON s.room_id = r.id
            LEFT JOIN users u ON s.created_by = u.id
            ORDER BY s.survey_date DESC
            LIMIT ? OFFSET ?",
            [$perPage, $offset]
        );

        $pagination = Helper::createPagination($totalSurveys, $page, $perPage);

        $csrfToken = Session::generateCSRFToken();

        $module = 'survey';
        $viewFile = __DIR__ . '/views/index.php';
        include ROOT_PATH . '/views/layout.php';
    }
}

$controller = new IndexController();
$controller->index();

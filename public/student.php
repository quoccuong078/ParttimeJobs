<?php
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/controllers/StudentController.php';

// Chỉ sinh viên được truy cập
AuthMiddleware::requireRole('student');

$controller = new StudentController();
$action = $_GET['action'] ?? 'index';
switch ($action) {
    case 'index':
        $controller->index();
        break;
    default:
        $controller->index();
}

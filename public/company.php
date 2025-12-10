<?php
// public/company.php

session_start();

// Load autoload nếu bạn dùng composer (khuyên dùng)
// require_once __DIR__ . '/../vendor/autoload.php';

// Nếu chưa dùng composer → load thủ công
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/controllers/CompanyController.php';

// === BẢO VỆ TRUY CẬP ===
AuthMiddleware::requireRole(['company', 'employer']);

// === KHỞI TẠO CONTROLLER ===
$controller = new CompanyController();

// === LẤY ACTION & ID TỪ URL ===
$action = $_GET['action'] ?? 'index';
$id     = $_GET['id'] ?? null; // có thể là null → sẽ xử lý trong controller

// === ROUTING SẠCH SẼ & AN TOÀN ===
switch ($action) {
    case 'index':
    case 'dashboard':
    case 'jobs':
        $controller->index();
        break;

    case 'create':
        $controller->create();
        break;

    case 'store':
        $controller->store();
        break;

    case 'edit':
        if (!$id || !is_numeric($id)) {
            $_SESSION['error'] = "Tin tuyển dụng không hợp lệ!";
            header("Location: company.php");
            exit;
        }
        $controller->edit((int)$id);
        break;

    case 'update':
        if (!$id || !is_numeric($id)) {
            $_SESSION['error'] = "Cập nhật thất bại!";
            header("Location: company.php");
            exit;
        }
        $controller->update((int)$id);
        break;

    case 'delete':
        if (!$id || !is_numeric($id)) {
            $_SESSION['error'] = "Xóa thất bại!";
            header("Location: company.php");
            exit;
        }
        $controller->delete((int)$id);
        break;

    case 'applicants':
        if (!$id || !is_numeric($id)) {
            $_SESSION['error'] = "Không tìm thấy công việc!";
            header("Location: company.php");
            exit;
        }
        $controller->applicants((int)$id);
        break;

    default:
        // Nếu action lạ → về dashboard
        $controller->index();
        break;
}

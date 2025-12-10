<?php

require_once __DIR__ . '/../app/controllers/AdminController.php';

$controller = new AdminController();
$action = $_GET['action'] ?? 'index';
$param = $_GET['id'] ?? null;

switch ($action) {
    case 'index':
    case 'dashboard':
        $controller->index();
        break;

    case 'users':
        $controller->users();
        break;
    case 'users/edit':
        $controller->editUser($param);
        break;
    case 'users/update':
        $controller->updateUser($param);
        break;
    case 'users/delete':
        $controller->deleteUser($param);
        break;

    case 'jobs':
        $controller->jobs();
        break;
    case 'jobs/approve':
        $controller->approveJob($param);
        break;
    case 'jobs/reject':
        $controller->rejectJob($param);
        break;
    case 'jobs/delete':
        $controller->deleteJob($param);
        break;

    case 'categories':
        $controller->categories();
        break;
    case 'categories/store':
        $controller->storeCategory();
        break;
    case 'categories/delete':
        $controller->deleteCategory($param);
        break;

    default:
        $controller->index();
}

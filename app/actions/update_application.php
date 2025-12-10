<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/Database.php';
$pdo = Database::getInstance();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'employer') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit;
}

$app_id = $_POST['application_id'] ?? 0;
$status = $_POST['status'] ?? '';

if (!$app_id || !in_array($status, ['approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
    $stmt->execute([$status, $app_id]);
    echo json_encode(['success' => true, 'message' => 'Cập nhật thành công']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống']);
}

<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/Database.php';

header('Content-Type: application/json');

// Chỉ chấp nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$pdo = Database::getInstance();

// Lấy dữ liệu từ form
$job_id = intval($_POST['job_id'] ?? 0);
$student_name = trim($_POST['student_name'] ?? '');
$student_phone = trim($_POST['student_phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate dữ liệu
if (!$job_id || !$student_name || !$student_phone) {
    echo json_encode([
        'success' => false,
        'message' => 'Vui lòng điền đầy đủ họ tên và số điện thoại.'
    ]);
    exit;
}

// Validate số điện thoại
if (!preg_match('/^0\d{9,10}$/', $student_phone)) {
    echo json_encode([
        'success' => false,
        'message' => 'Số điện thoại không hợp lệ.'
    ]);
    exit;
}

// Validate email
if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Email không hợp lệ.'
    ]);
    exit;
}

try {
    // Kiểm tra job
    $checkJob = $pdo->prepare("SELECT id, status FROM jobs WHERE id = ?");
    $checkJob->execute([$job_id]);
    $job = $checkJob->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        echo json_encode(['success' => false, 'message' => 'Công việc không tồn tại.']);
        exit;
    }

    if ($job['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Công việc này đã đóng nhận hồ sơ.']);
        exit;
    }

    $student_id = $_SESSION['user']['id'] ?? null;

    if ($student_id) {
        // User đã đăng nhập
        $checkApplied = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND student_id = ?");
        $checkApplied->execute([$job_id, $student_id]);

        if ($checkApplied->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Bạn đã ứng tuyển công việc này rồi!']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO applications (job_id, student_id, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$job_id, $student_id, $message]);
    } else {
        // Guest
        $checkGuestApplied = $pdo->prepare("SELECT id FROM guest_applications WHERE job_id = ? AND student_phone = ?");
        $checkGuestApplied->execute([$job_id, $student_phone]);

        if ($checkGuestApplied->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Số điện thoại này đã ứng tuyển công việc này rồi!']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO guest_applications (job_id, student_name, student_phone, email, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$job_id, $student_name, $student_phone, $email, $message]);
    }

    // Tăng số lượng ứng viên
    $pdo->prepare("UPDATE jobs SET applicants_count = applicants_count + 1 WHERE id = ?")->execute([$job_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Ứng tuyển thành công! Nhà tuyển dụng sẽ liên hệ với bạn sớm.'
    ]);
} catch (PDOException $e) {
    error_log("Apply job error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống, vui lòng thử lại sau.']);
}

// KHÔNG CÓ CODE GÌ THÊM Ở ĐÂY!
// XÓA HẾT PHẦN --- LOAD TRANG HTML BÌNH THƯỜNG ---
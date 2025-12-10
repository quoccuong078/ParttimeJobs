<?php
require_once __DIR__ . '/../config/database.php';


session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $pdo = Database::getInstance();

    // Tìm user theo email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'] ?? '',
            'role' => $user['role'] ?? 'student'
        ];

        // Điều hướng theo role
        switch ($user['role']) {
            case 'admin':
                header("Location: /parttimejob_v2/Admin.php");
                break;
            case 'company':
            case 'employer':
                header("Location: /parttimejob_v2/public/company.php");
                break;
            case 'student':
            default:
                header("Location: /parttimejob_v2/public/index.php");
                break;
        }
        exit;
    } else {
        $_SESSION['error'] = "Sai email hoặc mật khẩu!";
        header("Location: /parttimejob_v2/public/login.php");
        exit;
    }
}

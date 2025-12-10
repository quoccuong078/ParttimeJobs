<?php
session_start();
require_once '../config/Database.php';

if ($_POST) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'] // student / employer / admin
        ];

        // CHUYỂN HƯỚNG THEO ROLE
        switch ($user['role']) {
            case 'admin':
                header("Location: /parttimejob_v2/public/admin");
                break;
            case 'employer': // hoặc 'company'
                header("Location: /parttimejob_v2/public/company");
                break;
            case 'student':
            default:
                header("Location: /parttimejob_v2/public/");
                break;
        }
        exit;
    } else {
        $_SESSION['error'] = "Email hoặc mật khẩu sai!";
        header("Location: /parttimejob_v2/public/login.php");
        exit;
    }
}

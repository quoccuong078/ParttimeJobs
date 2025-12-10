<?php
class AuthMiddleware
{
    public static function requireLogin()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user'])) {
            $_SESSION['error'] = "Vui lòng đăng nhập!";
            header("Location: /parttimejob_v2/public/login.php");
            exit;
        }
    }

    public static function requireRole($allowed_roles = [])
    {
        self::requireLogin();

        $user_role = $_SESSION['user']['role'] ?? 'student';

        if (!is_array($allowed_roles)) {
            $allowed_roles = [$allowed_roles];
        }

        // Hỗ trợ cả 'company' và 'employer'
        $normalized_role = $user_role === 'employer' ? 'company' : $user_role;

        if (!in_array($normalized_role, $allowed_roles)) {
            $_SESSION['error'] = "Bạn không có quyền truy cập!";
            header("Location: /parttimejob_v2/public/index.php");
            exit;
        }
    }
}

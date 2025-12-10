<?php
// app/views/layouts/company_main.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$title       = $title ?? "PartTimeJob - Quản lý tuyển dụng";
$current_page = $current_page ?? "company_dashboard";
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($title) ?></title>

    <!-- FIX ĐƯỜNG DẪN CSS – DÙNG ../ ĐỂ LÊN 1 CẤP TỪ /public -->
    <!-- Trong <head> của company_main.php -->
    <link rel="stylesheet" href="../app/assets/css/company-panel.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="../app/assets/css/navbar.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="../app/assets/css/company.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    <style>
        .main-content {
            min-height: 80vh;
            padding: 20px 0;
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <div class="container">
            <div class="logo">
                <a href="/parttimejob_v2/public/">
                    <h1>PartTime<span style="color:#00c853;">Job</span></h1>
                </a>
            </div>

            <nav class="nav-links">
                <a href="/parttimejob_v2/public/">Trang chủ</a>
                <a href="/parttimejob_v2/public/jobs.php">Việc làm</a>
                <a href="/parttimejob_v2/public/companies.php">Doanh nghiệp</a>
                <a href="/parttimejob_v2/public/support.php">Hỗ trợ</a>
            </nav>

            <div class="auth-section">
                <div class="user-menu">
                    <span class="user-name">
                        <i class="fas fa-user-circle"></i>
                        Xin chào, <strong><?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Doanh nghiệp') ?></strong>
                    </span>
                    <a href="/parttimejob_v2/public/company.php" class="btn-small active">Quản lý</a>
                    <a href="/parttimejob_v2/app/actions/logout.php" class="btn-logout">Đăng xuất</a>
                </div>
            </div>

            <div class="mobile-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <!-- MOBILE MENU -->
    <div class="mobile-menu">
        <div class="mobile-menu-header">
            <span class="close-menu">×</span>
        </div>
        <nav class="mobile-nav">
            <a href="/parttimejob_v2/public/company.php">Quản lý tuyển dụng</a>
            <a href="/parttimejob_v2/app/actions/logout.php">Đăng xuất</a>
        </nav>
    </div>

    <!-- NỘI DUNG CHÍNH -->
    <main class="main-content">
        <div class="container">
            <?= $content ?>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <p>© 2025 PartTimeJob.vn – Việc làm bán thời gian cho sinh viên</p>
        </div>
    </footer>

    <!-- JS Mobile Menu -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.querySelector('.mobile-toggle');
            const menu = document.querySelector('.mobile-menu');
            const close = document.querySelector('.close-menu');

            if (toggle) toggle.addEventListener('click', () => menu.classList.add('active'));
            if (close) close.addEventListener('click', () => menu.classList.remove('active'));
        });
    </script>
</body>

</html>
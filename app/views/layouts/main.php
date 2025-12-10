<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $title ?? 'PartTimeJob' ?></title>

    <!-- CSS -->
    <link rel="stylesheet" href="/parttimejob_v2/app/assets/css/main.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="/parttimejob_v2/app/assets/css/navbar.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    <?php if (isset($is_job_detail) && $is_job_detail): ?>
        <link rel="stylesheet" href="/parttimejob_v2/app/assets/css/job_detail.css?v=<?= time() ?>" />
    <?php endif; ?>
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
                <a href="/parttimejob_v2/public/" class="<?= ($current_page ?? '') === 'home' ? 'active' : '' ?>">Trang chủ</a>
                <a href="/parttimejob_v2/public/jobs.php" class="<?= ($current_page ?? '') === 'jobs' ? 'active' : '' ?>">Việc làm</a>
                <a href="/parttimejob_v2/public/companies.php" class="<?= ($current_page ?? '') === 'companies' ? 'active' : '' ?>">Doanh nghiệp</a>
                <a href="/parttimejob_v2/public/support.php" class="<?= ($current_page ?? '') === 'support' ? 'active' : '' ?>">Hỗ trợ</a>
            </nav>

            <div class="auth-section">
                <?php if (isset($_SESSION['user'])): ?>
                    <div class="user-menu">
                        <span class="user-name">
                            <i class="fas fa-user-circle"></i>
                            Xin chào, <strong><?= htmlspecialchars($_SESSION['user']['full_name']) ?></strong>
                        </span>

                        <?php if (in_array($_SESSION['user']['role'], ['company', 'employer'])): ?>
                            <a href="/parttimejob_v2/public/company" class="btn-small">Quản lý</a>
                        <?php elseif ($_SESSION['user']['role'] === 'admin'): ?>
                            <a href="/parttimejob_v2/public/admin" class="btn-small">Quản trị</a>
                        <?php endif; ?>

                        <a href="/parttimejob_v2/app/actions/logout.php" class="btn-logout">Đăng xuất</a>
                    </div>
                <?php else: ?>
                    <a href="/parttimejob_v2/public/login.php" class="btn-outline">Đăng nhập</a>
                    <a href="/parttimejob_v2/public/register.php" class="btn-primary">Đăng ký</a>
                <?php endif; ?>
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
            <a href="/parttimejob_v2/public/">Trang chủ</a>
            <a href="/parttimejob_v2/public/jobs.php">Việc làm</a>
            <?php if (isset($_SESSION['user'])): ?>
                <?php if (in_array($_SESSION['user']['role'], ['company', 'employer'])): ?>
                    <a href="/parttimejob_v2/public/company">Quản lý tuyển dụng</a>
                <?php elseif ($_SESSION['user']['role'] === 'admin'): ?>
                    <a href="/parttimejob_v2/public/admin">Quản trị</a>
                <?php endif; ?>
                <a href="/parttimejob_v2/app/actions/logout.php">Đăng xuất</a>
            <?php else: ?>
                <a href="/parttimejob_v2/public/login.php">Đăng nhập</a>
                <a href="/parttimejob_v2/public/register.php">Đăng ký</a>
            <?php endif; ?>
        </nav>
    </div>

    <!-- NỘI DUNG -->
    <main class="main-content">
        <?= $content ?? '' ?>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 PartTimeJob.vn – Việc làm bán thời gian cho sinh viên</p>
        </div>
    </footer>

    <!-- JS -->
    <script>
        document.querySelector('.mobile-toggle').addEventListener('click', () => {
            document.querySelector('.mobile-menu').classList.add('active');
        });
        document.querySelector('.close-menu').addEventListener('click', () => {
            document.querySelector('.mobile-menu').classList.remove('active');
        });
    </script>
</body>

</html>
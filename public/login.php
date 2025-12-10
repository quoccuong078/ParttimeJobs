<?php
session_start();

// Nếu đã đăng nhập → về trang chủ
if (isset($_SESSION['user'])) {
    header("Location: /parttimejob_v2/public/");
    exit;
}

$title = "Đăng nhập - PartTimeJob";
$current_page = 'login';
$is_auth_page = true;

ob_start();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đăng nhập - PartTimeJob</title>
    <link rel="stylesheet" href="/parttimejob_v2/app/assets/css/auth.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>

    <div class="auth-container">
        <div class="auth-logo">
            <h1>PartTime<span style="color:#00c853;">Job</span></h1>
        </div>

        <h2 class="auth-title">Đăng nhập</h2>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- FORM CHỈNH SỬA: TRỎ ĐÚNG login_action.php -->
        <form method="POST" action="/parttimejob_v2/app/actions/login_action.php" class="auth-form" id="loginForm">
            <div class="form-group">
                <i class="fas fa-envelope input-icon"></i>
                <input type="email" name="email" placeholder="Email của bạn" required />
            </div>

            <div class="form-group">
                <i class="fas fa-lock input-icon"></i>
                <input type="password" name="password" placeholder="Mật khẩu" required />
            </div>

            <button type="submit">
                <span class="btn-text">Đăng nhập</span>
                <div class="spinner"></div>
            </button>
        </form>

        <div class="auth-links">
            <a href="/parttimejob_v2/public/register.php">Chưa có tài khoản? Đăng ký ngay</a>
        </div>

        <div class="auth-footer">
            <p>© 2025 PartTimeJob.vn – Việc làm bán thời gian cho sinh viên</p>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = this.querySelector('button');
            const text = btn.querySelector('.btn-text');
            const spinner = btn.querySelector('.spinner');
            text.style.display = 'none';
            spinner.style.display = 'inline-block';
            btn.disabled = true;
        });
    </script>

</body>

</html>
<?php
$content = ob_get_clean();
include '../app/views/layouts/auth.php'; // Dùng layout riêng cho auth
?>
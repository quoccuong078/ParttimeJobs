<?php
session_start();
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đăng ký - PartTimeJob</title>
    <link rel="stylesheet" href="/parttimejob_v2/app/assets/css/register.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>

    <div class="form-container">
        <h2>Đăng ký tài khoản</h2>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" action="/parttimejob_v2/app/actions/register_action.php" id="registerForm">
            <div class="form-group">
                <i class="fas fa-user input-icon"></i>
                <label>Họ và tên</label>
                <input type="text" name="name" placeholder="Nguyễn Văn A" required />
            </div>

            <div class="form-group">
                <i class="fas fa-envelope input-icon"></i>
                <label>Email</label>
                <input type="email" name="email" placeholder="you@example.com" required />
            </div>

            <div class="form-group">
                <i class="fas fa-lock input-icon"></i>
                <label>Mật khẩu</label>
                <input type="password" name="password" placeholder="••••••••" required />
            </div>

            <div class="form-group">
                <i class="fas fa-user-tag input-icon"></i>
                <label>Vai trò</label>
                <select name="role" required>
                    <option value="student">Sinh viên</option>
                    <option value="company">Doanh nghiệp</option>
                </select>
            </div>

            <button type="submit">
                <span class="btn-text">Đăng ký ngay</span>
                <div class="spinner"></div>
            </button>
        </form>

        <div class="auth-footer">
            <p>Đã có tài khoản? <a href="/parttimejob_v2/public/login.php">Đăng nhập</a></p>
        </div>
    </div>

    <script>
        document.getElementById('registerForm').addEventListener('submit', function() {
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
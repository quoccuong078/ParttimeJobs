<!DOCTYPE html>
<html>

<head>
    <title>Đăng nhập</title>
    <link rel="stylesheet" href="/parttimejob_v2/app/assets/css/auth.css">
</head>

<body>
    <h2>Đăng nhập</h2>
    <form method="POST" action="/parttimejob_mvc/public/auth/login">
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="password" name="password" placeholder="Mật khẩu" required><br>
        <button type="submit">Đăng nhập</button>
    </form>
</body>

</html>
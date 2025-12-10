<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PartTimeJob Admin</title>
    <link href="app/assets/css/admin.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <div class="admin-container">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>PartTimeJob <span>Admin</span></h2>
            </div>
            <ul class="sidebar-menu">
                <li><a href="?action=dashboard"><i class="fa-solid fa-chart-line"></i> Thống kê</a></li>
                <li><a href="?action=users"><i class="fa-solid fa-users"></i> Quản lý người dùng</a></li>
                <li><a href="?action=jobs"><i class="fa-solid fa-briefcase"></i> Quản lý tin tuyển dụng</a></li>
                <li><a href="?action=categories"><i class="fa-solid fa-tags"></i> Quản lý danh mục</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <div class="main">
            <!-- NAVBAR -->
            <nav class="navbar">
                <div class="navbar-left">
                    <i class="fa-solid fa-bars" id="menu-toggle"></i>
                </div>
                <div class="navbar-right">
                    <div class="profile">
                        <i class="fa-solid fa-user-circle"></i>
                        <span>Hồ sơ</span>
                        <i class="fa-solid fa-caret-down"></i>
                    </div>
                </div>
            </nav>

            <!-- CONTENT PLACEHOLDER -->
            <main class="content">
                <!-- Nội dung trang sẽ được load tại đây -->
            </main>
        </div>
    </div>

    <script>
        // Toggle sidebar khi bấm icon menu
        const toggle = document.getElementById('menu-toggle');
        const sidebar = document.querySelector('.sidebar');
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
        });
    </script>
</body>

</html>
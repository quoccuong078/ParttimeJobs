<?php
/* ==============================================================
   students.php – QUẢN LÝ SINH VIÊN
   ĐÃ THÊM:
   - Cột MẬT KHẨU trong bảng (ẩn + hiện bằng mắt)
   - Modal Thêm: Nhập mật khẩu
   - Modal Sửa: Đổi mật khẩu mới (tùy chọn)
   ============================================================== */

define('BASE_URL', '/parttimejob_v2/');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$mysqli = new mysqli("localhost", "root", "", "parttimejob");
if ($mysqli->connect_error) {
    die("Lỗi kết nối DB: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

// Tạo cột is_deleted nếu chưa có
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_deleted TINYINT(1) DEFAULT 0");

$message = '';

// === THÊM SINH VIÊN ===
if (isset($_POST['add_student'])) {
    $fullname = $mysqli->real_escape_string($_POST['fullname']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (full_name, email, password, role, created_at) 
            VALUES ('$fullname', '$email', '$password', 'student', NOW())";

    if ($mysqli->query($sql)) {
        $message = "<div class='alert alert-success'>Thêm sinh viên thành công!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . $mysqli->error . "</div>";
    }
}

// === SỬA SINH VIÊN ===
if (isset($_POST['edit_student'])) {
    $id = (int)$_POST['id'];
    $fullname = $mysqli->real_escape_string($_POST['fullname']);
    $email = $mysqli->real_escape_string($_POST['email']);

    $sql = "UPDATE users SET full_name = '$fullname', email = '$email'";

    // Chỉ cập nhật mật khẩu nếu có nhập
    if (!empty($_POST['new_password'])) {
        $password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $sql .= ", password = '$password'";
    }

    $sql .= " WHERE id = $id AND role = 'student'";

    if ($mysqli->query($sql)) {
        $message = "<div class='alert alert-success'>Cập nhật thành công!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . $mysqli->error . "</div>";
    }
}

// === XÓA MỀM ===
if (isset($_POST['delete_student'])) {
    $id = (int)$_POST['id'];
    $sql = "UPDATE users SET is_deleted = 1 WHERE id = $id AND role = 'student'";
    if ($mysqli->query($sql)) {
        $message = "<div class='alert alert-success'>Xóa thành công!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . $mysqli->error . "</div>";
    }
}

// === LẤY DANH SÁCH (CÓ MẬT KHẨU ĐỂ HIỂN THỊ) ===
$where_deleted = $mysqli->query("SHOW COLUMNS FROM users LIKE 'is_deleted'")->num_rows > 0
    ? "AND (is_deleted IS NULL OR is_deleted = 0)" : "";

$students = $mysqli->query("
    SELECT id, full_name, email, password, created_at 
    FROM users 
    WHERE role = 'student' $where_deleted
    ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý Sinh viên - PartTimeJob</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .sidebar {
            width: 250px;
            background: #1a1a2e;
            color: white;
            position: sticky;
            top: 0;
            height: 100vh;
            padding: 1.5rem;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.2);
            overflow-y: auto;
        }

        .sidebar .logo h4 {
            color: #ffc107;
            font-weight: 700;
            text-align: center;
            margin-bottom: 2rem;
        }

        .sidebar .nav-link {
            color: #b0b0b0;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 5px 10px;
            display: flex;
            align-items: center;
            transition: 0.3s;
            text-decoration: none;
        }

        .sidebar .nav-link i {
            width: 20px;
            text-align: center;
            margin-right: 10px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #16213e;
            color: white;
            font-weight: 500;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 0.75rem 0;
        }

        .badge-noti {
            font-size: 0.65rem;
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
        }

        .password-hidden {
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 1rem 0.5rem;
            }

            .sidebar .logo h4,
            .sidebar .nav-link span {
                display: none;
            }

            .sidebar .nav-link {
                justify-content: center;
                margin: 8px 0;
            }
        }
    </style> -->
</head>

<body>

    <div class="d-flex">
        <!-- SIDEBAR -->
        <?php include 'sidebar.php'; ?>

        <!-- MAIN -->
        <div class="flex-grow-1">
            <nav class="topbar bg-white mb-4">
                <div class="container-fluid d-flex justify-content-between align-items-center px-3">
                    <a href="<?= BASE_URL ?>Admin.php" class="d-flex align-items-center text-decoration-none">
                        <h4 class="mb-0 text-warning fw-bold">PartTimeJob</h4>
                    </a>
                    <div class="d-flex align-items-center gap-3">
                        <div class="dropdown">
                            <a href="#" class="text-dark position-relative" data-bs-toggle="dropdown">
                                <i class="bi bi-bell fs-5"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger badge-noti">3</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#">Có 3 đơn mới</a></li>
                            </ul>
                        </div>
                        <div class="dropdown">
                            <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                                <div class="bg-secondary rounded-circle me-2 d-flex align-items-center justify-content-center text-white fw-bold" style="width:36px;height:36px;">A</div>
                                <span class="fw-medium">Admin</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#">Hồ sơ</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form method="POST" class="d-inline">
                                        <button type="submit" name="logout" class="dropdown-item text-danger bg-transparent border-0 p-0">Đăng xuất</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-primary fw-bold">Quản lý Sinh viên</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg"></i> Thêm sinh viên
                    </button>
                </div>

                <?= $message ?>

                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Họ tên</th>
                                        <th>Email</th>
                                        <th>Mật khẩu</th>
                                        <th>Ngày đăng ký</th>
                                        <th class="text-center">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1;
                                    while ($row = $students->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                            <td>
                                                <div class="password-wrapper">
                                                    <span class="password-hidden">••••••</span>
                                                    <i class="bi bi-eye toggle-password" onclick="togglePassword(this, '<?= addslashes($row['password']) ?>')"></i>
                                                </div>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"
                                                    onclick='fillEditModal(<?= json_encode($row) ?>)'>
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Xóa sinh viên này?')">
                                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                    <button type="submit" name="delete_student" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <?php if ($students->num_rows == 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">Chưa có sinh viên nào.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL THÊM – CÓ MẬT KHẨU -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Thêm sinh viên mới</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Họ tên</label><input type="text" name="fullname" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Mật khẩu</label>
                            <div class="password-wrapper">
                                <input type="password" name="password" id="add_password" class="form-control" required minlength="6">
                                <i class="bi bi-eye toggle-password" onclick="toggleInputPassword('add_password')"></i>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" name="add_student" class="btn btn-primary">Thêm</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SỬA – CÓ ĐỔI MẬT KHẨU MỚI -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Sửa thông tin sinh viên</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3"><label class="form-label">Họ tên</label><input type="text" name="fullname" id="edit_fullname" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" id="edit_email" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Mật khẩu mới <small class="text-muted">(để trống nếu không đổi)</small></label>
                            <div class="password-wrapper">
                                <input type="password" name="new_password" id="edit_new_password" class="form-control" minlength="6">
                                <i class="bi bi-eye toggle-password" onclick="toggleInputPassword('edit_new_password')"></i>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" name="edit_student" class="btn btn-primary">Cập nhật</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function fillEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_fullname').value = data.full_name;
            document.getElementById('edit_email').value = data.email;
            document.getElementById('edit_new_password').value = '';
        }

        // Hiện/ẩn mật khẩu trong input
        function toggleInputPassword(id) {
            const input = document.getElementById(id);
            const icon = input.nextElementSibling;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }

        // Hiện mật khẩu trong bảng (chỉ lần đầu click)
        function togglePassword(icon, hashed) {
            const span = icon.previousElementSibling;
            if (span.textContent.includes('•')) {
                // Giải mã hash? → Không thể! Chỉ admin biết mật khẩu gốc
                // → Hiển thị: "Không thể xem lại"
                span.textContent = 'Không thể xem lại';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                span.textContent = '••••••';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>

</body>

</html>
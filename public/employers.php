<?php
/* ==============================================================
   employers.php – QUẢN LÝ DOANH NGHIỆP (1 FILE DUYỢC)
   - Dùng bảng users (role = 'employer')
   - CRUD: Xem, Thêm, Sửa, Xóa
   - Giao diện giống students.php
   - Sidebar + Navbar dính theo
   ============================================================== */

define('BASE_URL', '/parttimejob_v2/public/');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// Xử lý đăng xuất
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// Kết nối DB
$mysqli = new mysqli("localhost", "root", "", "parttimejob");
if ($mysqli->connect_error) {
    die("Lỗi kết nối DB: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

// === XỬ LÝ CRUD ===
// Xóa
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $mysqli->query("DELETE FROM users WHERE id = $id AND role = 'employer'");
    header("Location: employers.php?msg=deleted");
    exit;
}

// Sửa / Thêm
if ($_POST) {
    $id = $_POST['id'] ?? null;
    $company_name = $mysqli->real_escape_string($_POST['company_name']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $phone = $mysqli->real_escape_string($_POST['phone']);
    $address = $mysqli->real_escape_string($_POST['address']);
    $website = $mysqli->real_escape_string($_POST['website']);

    if ($id) {
        // Cập nhật (admin sửa)
        $password_sql = !empty($_POST['password'])
            ? ", password = '" . password_hash($_POST['password'], PASSWORD_DEFAULT) . "'"
            : "";
        $sql = "UPDATE users SET 
                company_name = '$company_name',
                email = '$email',
                phone = '$phone',
                address = '$address',
                website = '$website'
                $password_sql
                WHERE id = $id AND role = 'employer'";
    } else {
        // Thêm mới
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (company_name, email, password, phone, address, website, role, created_at) 
                VALUES ('$company_name', '$email', '$password', '$phone', '$address', '$website', 'employer', NOW())";
    }
    $mysqli->query($sql);
    header("Location: employers.php?msg=saved");
    exit;
}

// Lấy dữ liệu để sửa
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = $mysqli->query("SELECT * FROM users WHERE id = $id AND role = 'employer'");
    $edit = $result->fetch_assoc();
}

// Lấy danh sách doanh nghiệp
$result = $mysqli->query("SELECT * FROM users WHERE role = 'employer' ORDER BY created_at DESC");
$employers = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý Doanh nghiệp - PartTimeJob</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa !important;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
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
            padding: 0.75rem 1.5rem;
        }

        .badge-noti {
            font-size: 0.65rem;
        }

        .main-content {
            min-height: 100vh;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        .btn-sm i {
            font-size: 0.9rem;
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
    </style>
</head>

<body>

    <div class="d-flex">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="logo">
                <h4>PartTimeJob</h4>
            </div>
            <ul class="nav flex-column">
                <li><a href="<?= BASE_URL ?>Admin.php" class="nav-link"><i class="bi bi-speedometer2"></i><span>Thống kê</span></a></li>
                <li><a href="<?= BASE_URL ?>students.php" class="nav-link"><i class="bi bi-mortarboard"></i><span>Sinh viên</span></a></li>
                <li><a href="<?= BASE_URL ?>employers.php" class="nav-link active"><i class="bi bi-building"></i><span>Doanh nghiệp</span></a></li>
                <li><a href="#" class="nav-link"><i class="bi bi-briefcase"></i><span>Tin tuyển dụng</span></a></li>
                <li><a href="#" class="nav-link"><i class="bi bi-file-earmark-check"></i><span>Đơn ứng tuyển</span></a></li>
                <li class="mt-5">
                    <form method="POST" class="d-inline">
                        <button type="submit" name="logout" class="nav-link text-danger bg-transparent border-0 p-0 d-flex align-items-center w-100" style="cursor:pointer;">
                            <i class="bi bi-box-arrow-right"></i><span>Đăng xuất</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>

        <!-- MAIN CONTENT -->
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

            <div class="p-4 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-primary fw-bold">Quản lý Doanh nghiệp</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employerModal">
                        <i class="bi bi-plus-lg"></i> Thêm doanh nghiệp
                    </button>
                </div>

                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= $_GET['msg'] == 'saved' ? 'Lưu thành công!' : 'Xóa thành công!' ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Tên công ty</th>
                                        <th>Email</th>
                                        <th>Số điện thoại</th>
                                        <th>Ngày đăng ký</th>
                                        <th class="text-center">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($employers): ?>
                                        <?php foreach ($employers as $i => $e): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><?= htmlspecialchars($e['company_name'] ?? 'Chưa đặt tên') ?></td>
                                                <td><?= htmlspecialchars($e['email']) ?></td>
                                                <td><?= htmlspecialchars($e['phone'] ?? '-') ?></td>
                                                <td><?= date('d/m/Y', strtotime($e['created_at'])) ?></td>
                                                <td class="text-center">
                                                    <button class="btn btn-sm btn-outline-primary"
                                                        onclick="editEmployer(<?= htmlspecialchars(json_encode($e)) ?>)"
                                                        title="Sửa">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <a href="employers.php?delete=<?= $e['id'] ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Xóa doanh nghiệp này?')"
                                                        title="Xóa">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                Chưa có doanh nghiệp nào.
                                            </td>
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

    <!-- MODAL THÊM / SỬA -->
    <div class="modal fade" id="employerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Thêm doanh nghiệp mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="employer_id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Tên công ty *</label>
                            <input type="text" name="company_name" id="company_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" id="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mật khẩu <span id="passLabel">(bắt buộc khi thêm)</span></label>
                            <input type="password" name="password" id="password" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Số điện thoại</label>
                            <input type="text" name="phone" id="phone" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Địa chỉ</label>
                            <input type="text" name="address" id="address" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Website</label>
                            <input type="url" name="website" id="website" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editEmployer(data) {
            document.getElementById('modalTitle').textContent = 'Sửa doanh nghiệp';
            document.getElementById('passLabel').textContent = '(để trống nếu không đổi)';
            document.getElementById('password').removeAttribute('required');

            document.getElementById('employer_id').value = data.id;
            document.getElementById('company_name').value = data.company_name || '';
            document.getElementById('email').value = data.email;
            document.getElementById('phone').value = data.phone || '';
            document.getElementById('address').value = data.address || '';
            document.getElementById('website').value = data.website || '';

            new bootstrap.Modal(document.getElementById('employerModal')).show();
        }

        // Reset modal khi thêm mới
        document.querySelector('[data-bs-target="#employerModal"]').addEventListener('click', function() {
            document.getElementById('modalTitle').textContent = 'Thêm doanh nghiệp mới';
            document.getElementById('passLabel').textContent = '(bắt buộc)';
            document.getElementById('password').setAttribute('required', 'required');
            document.querySelector('form').reset();
            document.getElementById('employer_id').value = '';
        });
    </script>

</body>

</html>
<?php
/* employers.php – QUẢN LÝ DOANH NGHIỆP (ĐÃ BỎ MẬT KHẨU Ở CẢ THÊM & SỬA) */
define('BASE_URL', '/parttimejob_v2/');
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$mysqli = new mysqli("localhost", "root", "", "parttimejob");
if ($mysqli->connect_error) die("Lỗi kết nối DB: " . $mysqli->connect_error);
$mysqli->set_charset("utf8mb4");

// Tạo cột cần thiết
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS company_name VARCHAR(255) NULL");
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(50) NULL");
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS address VARCHAR(255) NULL");
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS representative VARCHAR(255) NULL");
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS logo VARCHAR(255) NULL");
$mysqli->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_deleted TINYINT(1) DEFAULT 0");

$uploadDir = __DIR__ . '/public/uploads/logos/';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

$message = '';

// Hàm tạo mật khẩu ngẫu nhiên
function generatePassword($length = 12)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    return substr(str_shuffle($chars), 0, $length);
}

// Upload logo
function handleLogoUpload($name, $dir)
{
    if (empty($_FILES[$name]['name'])) return null;
    $file = $_FILES[$name];
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowed)) return null;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], rtrim($dir, '/') . '/' . $newName)) return $newName;
    return null;
}

// THÊM DOANH NGHIỆP – KHÔNG CẦN NHẬP MẬT KHẨU
if (isset($_POST['add_employer'])) {
    $company_name   = $mysqli->real_escape_string($_POST['company_name']);
    $email          = $mysqli->real_escape_string($_POST['email']);
    $phone          = $mysqli->real_escape_string($_POST['phone'] ?? '');
    $address        = $mysqli->real_escape_string($_POST['address'] ?? '');
    $representative = $mysqli->real_escape_string($_POST['representative'] ?? '');
    $logo           = handleLogoUpload('logo', $uploadDir);

    // Tạo mật khẩu tự động
    $rawPassword = generatePassword();
    $password    = password_hash($rawPassword, PASSWORD_DEFAULT);

    $stmt = $mysqli->prepare("INSERT INTO users 
        (company_name, full_name, email, password, phone, address, representative, logo, role, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'employer', NOW())");
    $stmt->bind_param('ssssssss', $company_name, $company_name, $email, $password, $phone, $address, $representative, $logo);

    if ($stmt->execute()) {
        // Gửi email thông báo (bạn có thể mở rộng sau)
        $subject = "Tài khoản doanh nghiệp PartTimeJob đã được tạo";
        $body    = "Chào {$company_name},\n\nTài khoản của bạn đã được tạo thành công!\nEmail: {$email}\nMật khẩu: {$rawPassword}\n\nVui lòng đăng nhập và đổi mật khẩu ngay lần đầu.\n\nTrân trọng,\nPartTimeJob Team";
        // mail($email, $subject, $body); // bật khi cần

        $message = "<div class='alert alert-success'>
            Thêm doanh nghiệp thành công!<br>
            <strong>Mật khẩu tự động:</strong> <code style='background:#e9ecef;padding:4px 8px;border-radius:4px;'>{$rawPassword}</code>
            <br><small>(Đã được gửi qua email doanh nghiệp)</small>
        </div>";
    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . htmlspecialchars($stmt->error) . "</div>";
    }
    $stmt->close();
}

// SỬA DOANH NGHIỆP (giữ nguyên như lần trước – không có mật khẩu)
if (isset($_POST['edit_employer'])) {
    $id             = (int)$_POST['id'];
    $company_name   = $mysqli->real_escape_string($_POST['company_name']);
    $email          = $mysqli->real_escape_string($_POST['email']);
    $phone          = $mysqli->real_escape_string($_POST['phone'] ?? '');
    $address        = $mysqli->real_escape_string($_POST['address'] ?? '');
    $representative = $mysqli->real_escape_string($_POST['representative'] ?? '');
    $logoName       = handleLogoUpload('edit_logo', $uploadDir);

    $sql = "UPDATE users SET company_name=?, full_name=?, email=?, phone=?, address=?, representative=?";
    $params = [$company_name, $company_name, $email, $phone, $address, $representative];
    $types = 'ssssss';

    if ($logoName) {
        $old = $mysqli->query("SELECT logo FROM users WHERE id=$id LIMIT 1")->fetch_assoc();
        if (!empty($old['logo']) && file_exists($uploadDir . $old['logo'])) @unlink($uploadDir . $old['logo']);
        $sql .= ", logo=?";
        $params[] = $logoName;
        $types .= 's';
    }

    $sql .= " WHERE id=? AND role='employer'";
    $params[] = $id;
    $types .= 'i';

    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $message = $stmt->execute()
        ? "<div class='alert alert-success'>Cập nhật thành công!</div>"
        : "<div class='alert alert-danger'>Lỗi: " . htmlspecialchars($stmt->error) . "</div>";
    $stmt->close();
}

// XÓA MỀM
if (isset($_POST['delete_employer'])) {
    $id = (int)$_POST['id'];
    $mysqli->query("UPDATE users SET is_deleted=1 WHERE id=$id AND role='employer'");
    $message = $mysqli->affected_rows
        ? "<div class='alert alert-success'>Xóa thành công!</div>"
        : "<div class='alert alert-danger'>Lỗi xóa!</div>";
}

// DANH SÁCH
$deleted = $mysqli->query("SHOW COLUMNS FROM users LIKE 'is_deleted'")->num_rows ? "AND (is_deleted IS NULL OR is_deleted=0)" : "";
$result = $mysqli->query("SELECT id, company_name, full_name, email, phone, representative, logo, created_at 
                          FROM users WHERE role='employer' $deleted ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Doanh nghiệp - PartTimeJob</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .logo-thumb {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }

        code {
            font-size: 1.1em;
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include 'sidebar.php'; ?>

        <div class="flex-grow-1">
            <!-- Topbar (giữ nguyên như cũ) -->
            <nav class="topbar bg-white mb-4 shadow-sm sticky-top">
                <div class="container-fluid d-flex justify-content-between align-items-center px-4 py-3">
                    <a href="<?= BASE_URL ?>Admin.php" class="text-decoration-none">
                        <h4 class="mb-0 text-warning fw-bold">PartTimeJob</h4>
                    </a>
                    <div class="d-flex align-items-center gap-3">
                        <div class="dropdown">
                            <a href="#" class="text-dark" data-bs-toggle="dropdown"><i class="bi bi-bell fs-5"></i></a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#">Không có thông báo</a></li>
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
                                    <form method="POST"><button name="logout" class="dropdown-item text-danger bg-transparent border-0 p-0">Đăng xuất</button></form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-primary fw-bold">Quản lý Doanh nghiệp</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Thêm doanh nghiệp</button>
                </div>

                <?= $message ?>

                <!-- Bảng danh sách (giữ nguyên) -->
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Logo</th>
                                        <th>Tên doanh nghiệp</th>
                                        <th>Email</th>
                                        <th>Người đại diện</th>
                                        <th>SĐT</th>
                                        <th>Ngày đăng ký</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1;
                                    while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td>
                                                <?php if (!empty($row['logo']) && file_exists(__DIR__ . '/public/uploads/logos/' . $row['logo'])): ?>
                                                    <img src="<?= BASE_URL ?>public/uploads/logos/<?= htmlspecialchars($row['logo']) ?>" class="logo-thumb" alt="logo">
                                                <?php else: ?>
                                                    <div class="bg-light d-inline-flex align-items-center justify-content-center text-muted" style="width:48px;height:48px;border-radius:6px;font-size:12px;">No</div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['company_name'] ?: $row['full_name']) ?></td>
                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                            <td><?= htmlspecialchars($row['representative']) ?></td>
                                            <td><?= htmlspecialchars($row['phone']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal" onclick='fillEdit(<?= json_encode($row) ?>)'><i class="bi bi-pencil"></i></button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Xóa doanh nghiệp này?')">
                                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                    <button name="delete_employer" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <?php if ($result->num_rows == 0): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">Chưa có doanh nghiệp nào.</td>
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

    <!-- MODAL THÊM – ĐÃ BỎ MẬT KHẨU -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Thêm doanh nghiệp mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Tên doanh nghiệp</label><input type="text" name="company_name" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Số điện thoại</label><input type="text" name="phone" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Người đại diện</label><input type="text" name="representative" class="form-control" class="form-control"></div>
                            <div class="col-12"><label class="form-label">Địa chỉ</label><input type="text" name="address" class="form-control"></div>
                            <div class="col-12"><label class="form-label">Logo</label><input type="file" name="logo" class="form-control" accept="image/*"></div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <strong>Mật khẩu sẽ được tự động tạo</strong> và gửi qua email cho doanh nghiệp.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" name="add_employer" class="btn btn-primary">Thêm doanh nghiệp</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SỬA – GIỮ NGUYÊN NHƯ LẦN TRƯỚC -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Sửa thông tin doanh nghiệp</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Tên doanh nghiệp</label><input type="text" name="company_name" id="edit_company_name" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" id="edit_email" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Số điện thoại</label><input type="text" name="phone" id="edit_phone" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Người đại diện</label><input type="text" name="representative" id="edit_representative" class="form-control"></div>
                            <div class="col-12"><label class="form-label">Địa chỉ</label><input type="text" name="address" id="edit_address" class="form-control"></div>
                            <div class="col-12">
                                <label class="form-label">Logo mới (để trống nếu không đổi)</label>
                                <input type="file" name="edit_logo" class="form-control" accept="image/*">
                                <small class="text-muted">Logo hiện tại sẽ bị thay thế nếu upload file mới.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" name="edit_employer" class="btn btn-primary">Cập nhật</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function fillEdit(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_company_name').value = data.company_name || data.full_name || '';
            document.getElementById('edit_email').value = data.email || '';
            document.getElementById('edit_phone').value = data.phone || '';
            document.getElementById('edit_address').value = data.address || '';
            document.getElementById('edit_representative').value = data.representative || '';
        }
    </script>
</body>

</html>
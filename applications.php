<?php
ob_start();
define('BASE_URL', '/parttimejob_v2/');
if (session_status() === PHP_SESSION_NONE) session_start();

$mysqli = new mysqli("localhost", "root", "", "parttimejob");
if ($mysqli->connect_error) die("Lỗi kết nối DB");
$mysqli->set_charset("utf8mb4");

// === LOGOUT ===
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: " . BASE_URL . "login.php");
    exit;
}

// === XÓA (cả 2 loại) ===
if (isset($_POST['delete_app'])) {
    $id = (int)$_POST['id'];
    $type = $_POST['type'] ?? 'user'; // 'user' hoặc 'guest'

    if ($type === 'guest') {
        $stmt = $mysqli->prepare("DELETE FROM guest_applications WHERE id = ?");
    } else {
        $stmt = $mysqli->prepare("DELETE FROM applications WHERE id = ?");
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $_SESSION['success'] = "Xóa thành công!";
    header("Location: applications.php" . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
    exit;
}

// === CẬP NHẬT ===
if (isset($_POST['edit_application'])) {
    $id = (int)$_POST['id'];
    $type = $_POST['type'] ?? 'user';
    $status = $_POST['status'];
    $student_name = trim($_POST['student_name'] ?? '');
    $student_phone = trim($_POST['student_phone'] ?? '');

    if ($type === 'guest') {
        $upd = $mysqli->prepare("UPDATE guest_applications SET status = ?, student_name = ?, student_phone = ? WHERE id = ?");
        $upd->bind_param("sssi", $status, $student_name, $student_phone, $id);
    } else {
        // User applications không có cột student_name/phone, chỉ update status
        $upd = $mysqli->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $upd->bind_param("si", $status, $id);
    }

    $upd->execute() ? $_SESSION['success'] = "Cập nhật thành công!" : $_SESSION['error'] = "Lỗi!";
    $upd->close();

    header("Location: applications.php" . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
    exit;
}

// === TÌM KIẾM ===
$searchCondition = "";
if (!empty($_GET['q'])) {
    $q = $mysqli->real_escape_string($_GET['q']);
    $searchCondition = " AND (
        student_name LIKE '%$q%' OR 
        student_phone LIKE '%$q%' OR 
        job_title LIKE '%$q%'
    )";
}

// === UNION 2 BẢNG ===
$sql = "
    SELECT 
        'user' as type,
        a.id,
        a.status,
        a.created_at,
        u.full_name as student_name,
        '' as student_phone,
        j.title as job_title
    FROM applications a
    LEFT JOIN users u ON u.id = a.student_id
    LEFT JOIN jobs j ON j.id = a.job_id
    WHERE 1=1 $searchCondition
    
    UNION ALL
    
    SELECT 
        'guest' as type,
        ga.id,
        COALESCE(ga.status, 'pending') as status,
        ga.created_at,
        ga.student_name,
        ga.student_phone,
        j.title as job_title
    FROM guest_applications ga
    LEFT JOIN jobs j ON j.id = ga.job_id
    WHERE 1=1 $searchCondition
    
    ORDER BY created_at DESC
";

$applications = $mysqli->query($sql);
if (!$applications) die("Lỗi SQL: " . $mysqli->error);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý đơn ứng tuyển - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .badge {
            font-size: 0.9em;
            padding: 0.5em 0.8em;
        }

        th {
            font-weight: 600;
        }

        .text-italic {
            font-style: italic;
            color: #6c757d;
        }

        .guest-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
        }

        .user-badge {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <?php include 'sidebar.php'; ?>
        <div class="flex-grow-1">
            <!-- Topbar -->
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
                                    <form method="POST"><button name="logout" class="dropdown-item text-danger bg-transparent border-0 w-100 text-start">Đăng xuất</button></form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="p-4">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?= $_SESSION['error'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?= $_SESSION['success'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-primary fw-bold">Quản lý đơn ứng tuyển</h2>
                    <form class="d-flex gap-2" style="width: 400px;">
                        <input type="text" name="q" class="form-control" placeholder="Tìm tên, SĐT, vị trí..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                        <button type="submit" class="btn btn-primary">Tìm</button>
                        <?php if (!empty($_GET['q'])): ?><a href="applications.php" class="btn btn-outline-secondary">Xóa lọc</a><?php endif; ?>
                    </form>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Loại</th>
                                        <th>Họ tên</th>
                                        <th>SĐT</th>
                                        <th>Vị trí</th>
                                        <th>Ngày nộp</th>
                                        <th>Trạng thái</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($app = $applications->fetch_assoc()): ?>
                                        <?php
                                        $st = $app['status'] ?? 'pending';
                                        $color = $st === 'approved' ? 'success' : ($st === 'rejected' ? 'danger' : 'secondary');
                                        $text  = $st === 'approved' ? 'Đã duyệt' : ($st === 'rejected' ? 'Từ chối' : 'Chờ duyệt');
                                        $isGuest = $app['type'] === 'guest';
                                        ?>
                                        <tr>
                                            <td class="text-center fw-bold"><?= $app['id'] ?></td>
                                            <td>
                                                <?php if ($isGuest): ?>
                                                    <span class="guest-badge">Guest</span>
                                                <?php else: ?>
                                                    <span class="user-badge">User</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($app['student_name'] ?: 'N/A') ?></strong>
                                            </td>
                                            <td><?= htmlspecialchars($app['student_phone'] ?: 'N/A') ?></td>
                                            <td><?= htmlspecialchars($app['job_title'] ?: 'Chưa rõ') ?></td>
                                            <td><?= date("d/m/Y H:i", strtotime($app['created_at'])) ?></td>
                                            <td class="text-center"><span class="badge bg-<?= $color ?>"><?= $text ?></span></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $app['id'] ?>_<?= $app['type'] ?>">Sửa</button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Xóa vĩnh viễn?')">
                                                    <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                                    <input type="hidden" name="type" value="<?= $app['type'] ?>">
                                                    <button name="delete_app" class="btn btn-sm btn-outline-danger">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>

                                        <!-- MODAL SỬA -->
                                        <div class="modal fade" id="editModal<?= $app['id'] ?>_<?= $app['type'] ?>">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <form method="POST">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-primary text-white">
                                                            <h5 class="modal-title">Sửa đơn #<?= $app['id'] ?> (<?= $isGuest ? 'Guest' : 'User' ?>)</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                                            <input type="hidden" name="type" value="<?= $app['type'] ?>">

                                                            <?php if ($isGuest): ?>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">Họ tên</label>
                                                                    <input type="text" name="student_name" class="form-control" value="<?= htmlspecialchars($app['student_name']) ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">Số điện thoại</label>
                                                                    <input type="text" name="student_phone" class="form-control" value="<?= htmlspecialchars($app['student_phone']) ?>" required>
                                                                </div>
                                                            <?php else: ?>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">Họ tên</label>
                                                                    <input type="text" class="form-control" value="<?= htmlspecialchars($app['student_name']) ?>" disabled>
                                                                    <small class="text-muted">Không thể sửa (dữ liệu từ tài khoản)</small>
                                                                </div>
                                                            <?php endif; ?>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Vị trí</label>
                                                                <input type="text" class="form-control" value="<?= htmlspecialchars($app['job_title']) ?>" disabled>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Trạng thái</label>
                                                                <select name="status" class="form-select">
                                                                    <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                                                                    <option value="approved" <?= $st === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
                                                                    <option value="rejected" <?= $st === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                            <button type="submit" name="edit_application" class="btn btn-primary">Lưu thay đổi</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>

                                    <?php if ($applications->num_rows === 0): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-5 text-muted">Không có đơn ứng tuyển nào.</td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>

<?php
$applications->free();
$mysqli->close();
ob_end_flush();
?>
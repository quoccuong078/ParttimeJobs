    <?php
    define('BASE_URL', '/parttimejob_v2/');
    session_start();

    $mysqli = new mysqli("localhost", "root", "", "parttimejob");
    if ($mysqli->connect_error) die("Lỗi kết nối DB");
    $mysqli->set_charset("utf8mb4");

    // === XỬ LÝ AJAX ===
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');

        if (isset($_POST['action'])) {
            $id = (int)$_POST['id'];

            switch ($_POST['action']) {
                case 'update':
                    $title       = trim($_POST['title']);
                    $salary      = trim($_POST['salary']);
                    $job_type    = trim($_POST['job_type']);
                    $location    = trim($_POST['location']);
                    $description = trim($_POST['description']);
                    $status      = $_POST['status'];

                    $stmt = $mysqli->prepare("UPDATE jobs SET title=?, salary=?, job_type=?, location=?, description=?, status=? WHERE id=?");
                    $stmt->bind_param("ssssssi", $title, $salary, $job_type, $location, $description, $status, $id);
                    $success = $stmt->execute();

                    echo json_encode([
                        'success' => $success,
                        'status' => $status,
                        'status_text' => $status === 'pending' ? 'Chờ duyệt' : ($status === 'approved' ? 'Đã duyệt' : 'Bị từ chối')
                    ]);
                    exit;

                case 'approve':
                    $mysqli->query("UPDATE jobs SET status='approved' WHERE id=$id");
                    echo json_encode(['success' => true, 'status' => 'approved', 'status_text' => 'Đã duyệt']);
                    exit;

                case 'reject':
                    $mysqli->query("UPDATE jobs SET status='rejected' WHERE id=$id");
                    echo json_encode(['success' => true, 'status' => 'rejected', 'status_text' => 'Bị từ chối']);
                    exit;

                case 'delete':
                    $mysqli->query("DELETE FROM jobs WHERE id=$id");
                    echo json_encode(['success' => true]);
                    exit;
            }
        }
        echo json_encode(['success' => false]);
        exit;
    }

    // === LOAD DANH SÁCH ===
    $search = trim($_GET['s'] ?? '');
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 10;
    $offset = ($page - 1) * $limit;

    $where = "WHERE 1=1";
    if ($search !== '') {
        $searchEsc = $mysqli->real_escape_string($search);
        $where .= " AND (j.title LIKE '%$searchEsc%' OR u.company_name LIKE '%$searchEsc%' OR j.salary LIKE '%$searchEsc%')";
    }

    $total = $mysqli->query("SELECT COUNT(*) FROM jobs j LEFT JOIN users u ON j.employer_id = u.id $where")->fetch_row()[0];
    $totalPages = ceil($total / $limit);

    $result = $mysqli->query("
        SELECT j.*, COALESCE(u.company_name, 'Doanh nghiệp') as company_name, u.logo 
        FROM jobs j LEFT JOIN users u ON j.employer_id = u.id 
        $where 
        ORDER BY j.created_at DESC 
        LIMIT $limit OFFSET $offset
    ");
    ?>

    <!DOCTYPE html>
    <html lang="vi">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Quản lý Tin tuyển dụng</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
        <style>
            body {
                background: #f8f9fa;
                font-family: 'Segoe UI', sans-serif
            }

            .status-pending {
                background: #fff3cd;
                color: #856404
            }

            .status-approved {
                background: #d4edda;
                color: #155724
            }

            .status-rejected {
                background: #f8d7da;
                color: #721c24
            }

            .status-pending,
            .status-approved,
            .status-rejected {
                padding: 6px 12px;
                border-radius: 4px;
                font-size: 0.9em
            }

            .logo-sm {
                width: 40px;
                height: 40px;
                object-fit: cover;
                border-radius: 50%;
                border: 2px solid #eee
            }
        </style>
    </head>

    <body>
        <div class="d-flex">
            <?php include 'sidebar.php'; ?>
            <div class="flex-grow-1 p-4">
                <h2 class="text-primary fw-bold mb-4">Quản lý Tin tuyển dụng</h2>
                <!-- THÊM ĐOẠN NÀY NGAY SAU <h2> VÀ TRƯỚC <div id="alert"> -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <form method="get" class="d-flex gap-2">
                            <input type="text" name="s" class="form-control" placeholder="Tìm tin: vị trí, lương, công ty..."
                                value="<?= htmlspecialchars($search) ?>" style="width: 350px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Tìm kiếm
                            </button>
                            <?php if ($search !== ''): ?>
                                <a href="?" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle"></i> Xóa bộ lọc
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="text-muted">
                        Tổng: <strong><?= $total ?></strong> tin tuyển dụng
                    </div>
                </div>

                <div id="alert" class="mb-3"></div>
                <div id="alert"></div>

                <div class="card shadow">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Công ty</th>
                                    <th>Vị trí</th>
                                    <th>Lương</th>
                                    <!-- <th>Loại</th> -->
                                    <th>Địa điểm</th>
                                    <!-- <th>Trạng thái</th> -->
                                    <th>Ngày đăng</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows == 0): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">Chưa có tin nào</td>
                                    </tr>
                                    <?php else: $i = $offset + 1;
                                    while ($job = $result->fetch_assoc()): ?>
                                        <tr data-id="<?= $job['id'] ?>">
                                            <td><?= $i++ ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if (!empty($job['logo'])): ?>
                                                        <img src="<?= BASE_URL ?>public/uploads/logos/<?= htmlspecialchars($job['logo']) ?>" class="logo-sm" alt="">
                                                    <?php else: ?>
                                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-muted" style="width:40px;height:40px;font-size:12px;">No</div>
                                                    <?php endif; ?>
                                                    <strong><?= htmlspecialchars($job['company_name']) ?></strong>
                                                </div>
                                            </td>
                                            <td class="title"><?= htmlspecialchars($job['title']) ?></td>
                                            <td class="salary"><?= htmlspecialchars($job['salary'] ?: 'Thỏa thuận') ?></td>
                                            <!-- <td class="job_type"><?= htmlspecialchars($job['job_type'] ?: '-') ?></td> -->
                                            <td class="location"><?= htmlspecialchars($job['location'] ?: '-') ?></td>
                                            <!-- <td>
                                                <span class="status status-<?= $job['status'] ?? 'pending' ?>" id="status-<?= $job['id'] ?>">
                                                    <?= $job['status'] === 'pending' ? 'Chờ duyệt' : ($job['status'] === 'approved' ? 'Đã duyệt' : 'Bị từ chối') ?>
                                                </span>
                                            </td> -->
                                            <td><?= date('d/m/Y', strtotime($job['created_at'])) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#edit<?= $job['id'] ?>">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                <?php if ($job['status'] === 'pending'): ?>
                                                    <button onclick="action(<?= $job['id'] ?>, 'approve')" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                                                    <button onclick="action(<?= $job['id'] ?>, 'reject')" class="btn btn-sm btn-warning"><i class="bi bi-x-lg"></i></button>
                                                <?php endif; ?>

                                                <button onclick="action(<?= $job['id'] ?>, 'delete')" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                        <!-- MODAL SỬA - PHIÊN BẢN ĐẸP NHẤT, CÓ LABEL ĐỦ, GỌN GÀNG -->
                                        <div class="modal fade" id="edit<?= $job['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Sửa tin tuyển dụng</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form class="edit-form">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="update">
                                                            <input type="hidden" name="id" value="<?= $job['id'] ?>">

                                                            <div class="row g-3">
                                                                <div class="col-12">
                                                                    <label class="form-label fw-bold text-primary">Tiêu đề tin <span class="text-danger">*</span></label>
                                                                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($job['title']) ?>" required>
                                                                </div>

                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">Mức lương</label>
                                                                    <input type="text" name="salary" class="form-control" value="<?= htmlspecialchars($job['salary']) ?>" placeholder="VD: 150k/buổi, 5-7 triệu...">
                                                                </div>
                                                                <!-- 
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">Loại công việc</label>
                                                                    <input type="text" name="job_type" class="form-control" value="<?= htmlspecialchars($job['job_type']) ?>" placeholder="VD: Part-time, Gia sư, Phục vụ...">
                                                                </div> -->

                                                                <div class="col-12">
                                                                    <label class="form-label fw-bold">Địa điểm làm việc</label>
                                                                    <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($job['location']) ?>" placeholder="VD: Quận 1, TP.HCM">
                                                                </div>

                                                                <div class="col-12">
                                                                    <label class="form-label fw-bold">Mô tả công việc</label>
                                                                    <textarea name="description" class="form-control" rows="6" placeholder="Yêu cầu, phúc lợi, thời gian làm việc..."><?= htmlspecialchars($job['description']) ?></textarea>
                                                                </div>

                                                                <!-- <div class="col-md-6">
                                                                    <label class="form-label fw-bold">Trạng thái</label>
                                                                    <select name="status" class="form-select">
                                                                        <option value="pending" <?= $job['status'] === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                                                                        <option value="approved" <?= $job['status'] === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
                                                                        <option value="rejected" <?= $job['status'] === 'rejected' ? 'selected' : '' ?>>Bị từ chối</option>
                                                                    </select>
                                                                </div> -->

                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">Ngày đăng</label>
                                                                    <input type="text" class="form-control" value="<?= date('d/m/Y H:i', strtotime($job['created_at'])) ?>" disabled>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                <i class="bi bi-x-lg"></i> Hủy
                                                            </button>
                                                            <button type="submit" class="btn btn-primary btn-lg">
                                                                <i class="bi bi-check2"></i> Lưu thay đổi
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                <?php endwhile;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            function showAlert(msg, type = 'success') {
                document.getElementById('alert').innerHTML = `<div class="alert alert-${type} alert-dismissible fade show"><button type="button" class="btn-close" data-bs-dismiss="alert"></button>${msg}</div>`;
            }

            document.querySelectorAll('.edit-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const data = new FormData(this);
                    fetch('', {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: data
                        })
                        .then(r => r.json())
                        .then(res => {
                            if (res.success) {
                                const row = document.querySelector(`tr[data-id="${data.get('id')}"]`);
                                row.querySelector('.title').textContent = data.get('title');
                                row.querySelector('.salary').textContent = data.get('salary') || 'Thỏa thuận';
                                // row.querySelector('.job_type').textContent = data.get('job_type') || '-';
                                // row.querySelector('.location').textContent = data.get('location') || '-';
                                const span = row.querySelector(`#status-${data.get('id')}`);
                                span.className = `status status-${res.status}`;
                                span.textContent = res.status_text;
                                bootstrap.Modal.getInstance(this.closest('.modal')).hide();
                                showAlert('Cập nhật thành công!');
                            }
                        });
                });
            });

            function action(id, act) {
                if (!confirm(act === 'delete' ? 'Xóa vĩnh viễn?' : (act === 'approve' ? 'Duyệt tin này?' : 'Từ chối tin này?'))) return;

                fetch('', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: `action=${act}&id=${id}`
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            if (act === 'delete') {
                                document.querySelector(`tr[data-id="${id}"]`).remove();
                                showAlert('Đã xóa tin!');
                            } else {
                                const span = document.getElementById('status-' + id);
                                span.className = `status status-${res.status}`;
                                span.textContent = res.status_text;
                                showAlert(act === 'approve' ? 'Đã duyệt!' : 'Đã từ chối!');
                            }
                        }
                    });
            }
        </script>
    </body>

    </html>
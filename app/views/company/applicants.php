

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách ứng viên</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        /* Bảng ứng viên */
        .applicant-table {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid #e0e0e0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .applicant-table thead {
            background: linear-gradient(90deg, #667eea, #764ba2);
            color: white;
            text-transform: uppercase;
            font-size: 14px;
        }

        .applicant-table thead th {
            padding: 15px 20px;
        }

        .applicant-table tbody td {
            padding: 12px 20px;
            font-size: 14px;
            color: #555;
        }

        .applicant-table tbody tr:hover {
            background: #f0f4ff;
            transform: translateX(5px);
        }

        /* Badge trạng thái */
        .badge-status {
            padding: 5px 12px;
            font-size: 13px;
            font-weight: 500;
            border-radius: 12px;
            color: white;
            display: inline-block;
            text-align: center;
        }

        .badge-success {
            background-color: #28a745;
        }

        .badge-danger {
            background-color: #dc3545;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }

        /* Hành động */
        .action-btn {
            margin-right: 5px;
            font-size: 14px;
        }

        .action-btn:hover {
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .applicant-table thead {
                display: none;
            }

            .applicant-table tbody td {
                display: block;
                text-align: right;
                position: relative;
                padding-left: 50%;
            }

            .applicant-table tbody td::before {
                content: attr(data-label);
                position: absolute;
                left: 20px;
                width: 45%;
                font-weight: bold;
                text-align: left;
                color: #333;
            }
        }

        h2.text-primary {
            font-weight: 600;
        }

        a.btn-outline-secondary {
            transition: all 0.2s;
        }

        a.btn-outline-secondary:hover {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
        }
    </style>
</head>

<body>
    <div class="container mt-5">
        <h2 class="text-primary mb-4">
            Ứng viên: <strong class="text-success"><?= htmlspecialchars($job['title']) ?></strong>
        </h2>
        <a href="company.php" class="btn btn-outline-secondary mb-3">Quay lại</a>

        <?php if (empty($applications)): ?>
            <div class="text-center py-5 bg-light rounded-3">
                <i class="fas fa-inbox fa-5x text-muted mb-3"></i>
                <h4 class="text-muted">Chưa có ứng viên nào</h4>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover applicant-table">
                    <thead>
                        <tr>
                            <th>Họ tên</th>
                            <th>Email</th>
                            <th>SĐT</th>
                            <th>Ngày nộp</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $a): ?>
                            <tr>
                                <td data-label="Họ tên"><strong><?= htmlspecialchars($a['student_name']) ?></strong></td>
                                <td data-label="Email"><?= htmlspecialchars($a['student_email']) ?></td>
                                <td data-label="SĐT"><?= htmlspecialchars($a['student_phone'] ?? 'Chưa cung cấp') ?></td>
                                <td data-label="Ngày nộp"><?= date('d/m/Y H:i', strtotime($a['applied_at'])) ?></td>
                                <td data-label="Trạng thái">
                                    <span class="badge-status <?= $a['status'] == 'approved' ? 'badge-success' : ($a['status'] == 'rejected' ? 'badge-danger' : 'badge-warning') ?>">
                                        <?= $a['status'] == 'approved' ? 'Đã duyệt' : ($a['status'] == 'rejected' ? 'Từ chối' : 'Chờ duyệt') ?>
                                    </span>
                                </td>
                                <td data-label="Hành động">
                                    <!-- Nút sửa mở modal -->
                                    <button class="btn btn-sm btn-primary action-btn" data-bs-toggle="modal" data-bs-target="#editModal"
                                        data-id="<?= $a['id'] ?>" data-name="<?= htmlspecialchars($a['student_name']) ?>" data-status="<?= $a['status'] ?>">
                                        <i class="fas fa-edit"></i> Sửa
                                    </button>
                                    <a href="delete_application.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-danger action-btn" onclick="return confirm('Bạn có chắc muốn xóa ứng viên này?')">
                                        <i class="fas fa-trash"></i> Xóa
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal sửa trạng thái -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Sửa trạng thái ứng viên</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="application_id" id="modal-application-id">
                    <div class="mb-3">
                        <label class="form-label">Họ tên</label>
                        <input type="text" class="form-control" id="modal-student-name" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trạng thái</label>
                        <select class="form-select" name="status" id="modal-status">
                            <option value="pending">Chờ duyệt</option>
                            <option value="approved">Đã duyệt</option>
                            <option value="rejected">Từ chối</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Khi mở modal, điền thông tin ứng viên
        var editModal = document.getElementById('editModal');
        editModal.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            var name = button.getAttribute('data-name');
            var status = button.getAttribute('data-status');

            document.getElementById('modal-application-id').value = id;
            document.getElementById('modal-student-name').value = name;
            document.getElementById('modal-status').value = status;
        });
    </script>
</body>

</html>
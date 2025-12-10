<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa tin tuyển dụng</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .create-form {
            max-width: 1000px;
            margin: 0 auto;
        }

        .form-card {
            background: white;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .form-header {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
            padding: 4rem 2rem;
            text-align: center;
        }

        .form-header h3 {
            font-size: 2.6rem;
            font-weight: 900;
            margin: 0;
            text-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        }

        .form-header small {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .form-body {
            padding: 4rem 3.5rem;
            background: #fff5f8;
        }

        .form-label {
            font-weight: 700;
            color: #444;
            margin-bottom: 0.8rem;
        }

        .form-control,
        .form-select {
            border-radius: 18px !important;
            border: 2px solid #e0e0e0;
            padding: 1rem 1.6rem !important;
            font-size: 1.1rem;
            transition: all 0.3s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: 2px solid #f5576c !important;
            box-shadow: 0 0 0 0.4rem rgba(245, 87, 108, 0.25) !important;
        }

        .btn-lg {
            border-radius: 18px;
            padding: 1rem 3.5rem;
            font-weight: 700;
            font-size: 1.15rem;
        }
    </style>
</head>

<body>

    <div class="container mt-5 create-form">
        <div class="form-card">
            <div class="form-header">
                <h3>Sửa Tin Tuyển Dụng</h3>
                <small>Cập nhật thông tin chính xác để thu hút ứng viên tốt hơn</small>
            </div>

            <div class="form-body">
                <form method="POST" action="/parttimejob_v2/public/company.php?action=update&id=<?= $job['id'] ?>">

                    <div class="row g-4">

                        <!-- Tiêu đề -->
                        <div class="col-12">
                            <label class="form-label">Tiêu đề công việc *</label>
                            <input type="text" name="title" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($job['title']) ?>" required>
                        </div>

                        <!-- Loại công việc + Địa điểm -->
                        <!-- <div class="col-md-6">
                            <label class="form-label">Loại công việc *</label>
                            <select name="category_id" class="form-select form-select-lg" required>
                                <option value="">-- Chọn danh mục --</option>
                                <?php
                                $cats = $this->db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
                                foreach ($cats as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($job['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div> -->

                        <div class="col-md-6">
                            <label class="form-label">Địa điểm làm việc *</label>
                            <input type="text" name="location" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($job['location'] ?? '') ?>"
                                placeholder="Quận 7, TP.HCM" required>
                        </div>

                        <!-- Mức lương + Thời gian -->
                        <div class="col-md-6">
                            <label class="form-label">Mức lương *</label>
                            <input type="text" name="salary" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($job['salary']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Thời gian làm việc *</label>
                            <input type="text" name="work_time" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($job['work_time']) ?>" required>
                        </div>

                        <!-- Mô tả -->
                        <div class="col-12">
                            <label class="form-label">Mô tả chi tiết công việc *</label>
                            <textarea name="description" rows="9" class="form-control" required><?= htmlspecialchars($job['description']) ?></textarea>
                        </div>

                        <!-- Liên hệ -->
                        <div class="col-md-6">
                            <label class="form-label">Email liên hệ *</label>
                            <input type="email" name="contact_email" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($job['contact_email']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Số điện thoại liên hệ</label>
                            <input type="text" name="phone" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($job['phone'] ?? '') ?>">
                        </div>

                    </div>

                    <div class="text-end mt-5">
                        <a href="/parttimejob_v2/public/company.php" class="btn btn-secondary btn-lg px-5">
                            Hủy bỏ
                        </a>
                        <button type="submit" class="btn btn-success btn-lg px-5 shadow-lg">
                            Cập nhật tin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>

</html>
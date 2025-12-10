<?php
function formatSalary($salary)
{
    $salary = trim($salary);
    if (empty($salary) || preg_match('/thoả|thỏa|cạnh|negotiable/i', $salary)) {
        return '<span class="salary-negotiate">Thoả thuận</span>';
    }
    if (preg_match('/[-–to đến tới]/u', $salary)) {
        preg_match_all('/\d+/', $salary, $m);
        if (count($m[0]) >= 2) {
            $from = (int)$m[0][0];
            $to = (int)end($m[0]);
            return $from >= 1000000
                ? '<span class="salary-range">' . number_format($from / 1000) . ' - ' . number_format($to / 1000) . 'k</span>'
                : '<span class="salary-range">' . number_format($from) . ' - ' . number_format($to) . 'đ</span>';
        }
    }
    $num = (int)preg_replace('/\D/', '', $salary);
    if ($num >= 1000000) return '<span class="salary-big">' . number_format($num / 1000000, 1) . ' triệu</span>';
    if ($num >= 1000) return '<span class="salary-normal">' . number_format($num / 1000) . 'k</span>';
    return '<span class="salary-normal">' . number_format($num) . 'đ</span>';
}
?>

<style>
    .job-card {
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .12);
        transition: .4s ease;
        background: #fff;
        height: 100%;
    }

    .job-card:hover {
        transform: translateY(-12px);
        box-shadow: 0 25px 50px rgba(0, 0, 0, .2);
    }

    .card-body {
        padding: 1.8rem;
    }

    .card-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #667eea;
        margin-bottom: .8rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .salary-normal {
        font-size: 1.5rem;
        font-weight: 800;
        color: #00c853;
    }

    .salary-big {
        font-size: 1.5rem;
        font-weight: 800;
        color: #ff5252;
    }

    .salary-range {
        font-size: 1.5rem;
        font-weight: 800;
        color: #ff8c00;
    }

    .salary-negotiate {
        font-size: 1.5rem;
        font-weight: 700;
        color: #9c27b0;
    }

    .badge {
        padding: .5em 1em;
        border-radius: 50px;
        font-weight: 600;
    }
</style>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary fw-bold">Tin tuyển dụng của tôi</h2>
        <a href="company.php?action=create" class="btn btn-success shadow px-4 py-2">
            <i class="fas fa-plus-circle"></i> Đăng tin mới
        </a>
    </div>

    <!-- Thông báo thành công (ĐÃ SỬA LỖI) -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <!-- Thông báo lỗi (nếu có) -->
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Danh sách việc làm -->
    <?php if (empty($jobs)): ?>
        <div class="text-center py-5 bg-light rounded-4 p-5 my-5">
            <i class="fas fa-briefcase fa-5x text-muted mb-4"></i>
            <h4 class="text-muted">Chưa có tin tuyển dụng nào</h4>
            <p class="text-muted mb-4">Hãy đăng tin đầu tiên để thu hút ứng viên ngay hôm nay!</p>
            <a href="company.php?action=create" class="btn btn-primary btn-lg px-5">
                Đăng tin đầu tiên
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($jobs as $job): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card job-card h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($job['title']) ?></h5>

                            <div class="mb-3 fs-4">
                                <?= formatSalary($job['salary']) ?>
                            </div>

                            <p class="text-muted small mb-3">
                                <i class="fas fa-clock"></i> <?= htmlspecialchars($job['work_time'] ?? 'Linh hoạt') ?>
                            </p>

                            <div class="d-flex gap-2 mb-4">
                                <span class="badge bg-info text-white">
                                    <i class="fas fa-users"></i> <?= $job['total_applicants'] ?> ứng viên
                                </span>
                                <span class="badge bg-<?= $job['status'] == 'active' ? 'success' : 'secondary' ?>">
                                    <?= $job['status'] == 'active' ? 'Đang tuyển' : 'Đã đóng' ?>
                                </span>
                            </div>

                            <div class="mt-auto d-grid gap-2 d-md-flex">
                                <a href="company.php?action=applicants&id=<?= $job['id'] ?>"
                                    class="btn btn-outline-primary btn-sm flex-fill">
                                    Xem ứng viên
                                </a>
                                <a href="company.php?action=edit&id=<?= $job['id'] ?>"
                                    class="btn btn-outline-warning btn-sm flex-fill">
                                    Sửa
                                </a>
                                <form method="POST" action="company.php?action=delete&id=<?= $job['id'] ?>"
                                    onsubmit="return confirm('Ẩn tin tuyển dụng này?')" class="d-inline">
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                        Ẩn tin
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
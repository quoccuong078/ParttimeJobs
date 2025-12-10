<?php
session_start();
require_once '../app/config/autoload.php';
require_once '../app/middleware/AuthMiddleware.php';

$title = "Tất cả việc làm bán thời gian - PartTimeJob";
$current_page = 'jobs';

$pdo = Database::getInstance();

// === TÌM KIẾM & LỌC ===
$keyword     = trim($_GET['keyword'] ?? '');
$location    = trim($_GET['location'] ?? '');
$category    = $_GET['category'] ?? '';
$salary_min  = $_GET['salary_min'] ?? '';
$salary_max  = $_GET['salary_max'] ?? '';

$page        = max(1, (int)($_GET['page'] ?? 1));
$per_page    = 12;
$offset      = ($page - 1) * $per_page;

// === XÂY DỰNG ĐIỀU KIỆN (HIỆN TẤT CẢ TIN ĐÃ ACTIVE HOẶC PENDING) ===
$where  = ["j.status IN ('active', 'pending')"];  // ← QUAN TRỌNG: cho hiện tin đang chờ duyệt
$params = [];

if ($keyword) {
    $where[] = "(j.title LIKE ? OR j.description LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}
if ($location) {
    $where[] = "(j.location LIKE ? OR j.work_time LIKE ?)";
    $params[] = "%$location%";
    $params[] = "%$location%";
}
if ($category) {
    $where[] = "j.category_id = ?";
    $params[] = $category;
}
if ($salary_min !== '') {
    $where[] = "j.salary >= ?";
    $params[] = $salary_min;
}
if ($salary_max !== '') {
    $where[] = "j.salary <= ?";
    $params[] = $salary_max;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// === LẤY DANH MỤC ===
$categories = $pdo->query("
    SELECT c.id, c.name, c.icon, COUNT(j.id) as job_count
    FROM categories c
    LEFT JOIN jobs j ON c.id = j.category_id AND j.status IN ('active', 'pending')
    GROUP BY c.id
    ORDER BY c.name
")->fetchAll();

// === ĐẾM TỔNG SỐ TIN ===
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM jobs j $where_clause");
$count_stmt->execute($params);
$total_jobs = $count_stmt->fetchColumn();
$total_pages = max(1, ceil($total_jobs / $per_page));

// === LẤY DANH SÁCH VIỆC LÀM ===
$stmt = $pdo->prepare("
    SELECT j.*, c.name as category_name, c.icon as category_icon
    FROM jobs j
    LEFT JOIN categories c ON j.category_id = c.id
    $where_clause
    ORDER BY j.created_at DESC
    LIMIT ? OFFSET ?
");
$params[] = $per_page;
$params[] = $offset;
$stmt->execute($params);
$jobs = $stmt->fetchAll();

ob_start();
?>
<style>
    /* Bootstrap cơ bản */
    @import url('https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css');

    /* Font Awesome */
    @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css');

    /* Custom CSS */
    .hover-shadow:hover {
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        transition: 0.3s;
    }

    .transition {
        transition: 0.3s;
    }

    form .form-control,
    form .form-select {
        height: 45px;
    }

    .card-footer .btn {
        font-weight: 500;
    }
</style>

<!-- BANNER -->
<section class="bg-success text-white py-5 mb-5 text-center">
    <div class="container">
        <h1 class="display-5 fw-bold">Tìm việc làm bán thời gian nhanh chóng</h1>
        <p class="lead">Hiện có <strong><?= number_format($total_jobs) ?></strong> việc làm đang tuyển</p>
    </div>
</section>

<div class="container">
    <!-- FORM TÌM KIẾM -->
    <form method="GET" class="row g-3 mb-5 shadow-sm p-4 bg-white rounded">
        <div class="col-md-3">
            <input type="text" name="keyword" class="form-control" placeholder="Tên công việc..." value="<?= htmlspecialchars($keyword) ?>">
        </div>
        <div class="col-md-3">
            <input type="text" name="location" class="form-control" placeholder="Quận/Huyện, TP.HCM..." value="<?= htmlspecialchars($location) ?>">
        </div>
        <div class="col-md-2">
            <select name="category" class="form-select">
                <option value="">Tất cả ngành</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?> (<?= $cat['job_count'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <input type="number" name="salary_min" class="form-control" placeholder="Lương từ (k)">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-success w-100">Tìm việc</button>
        </div>
    </form>

    <!-- DANH SÁCH VIỆC LÀM -->
    <?php if (empty($jobs)): ?>
        <div class="text-center py-5">
            <h3 class="text-muted">Không tìm thấy việc làm nào</h3>
            <p>Hãy thử thay đổi bộ lọc hoặc quay lại sau nhé!</p>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($jobs as $job): ?>
                <div class="col">
                    <div class="card h-100 shadow-sm hover-shadow transition">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas <?= htmlspecialchars($job['category_icon'] ?? 'fa-briefcase') ?> text-success me-2 fs-4"></i>
                                <small class="text-muted"><?= htmlspecialchars($job['category_name'] ?? 'Khác') ?></small>
                            </div>
                            <h5 class="card-title">
                                <a href="/parttimejob_v2/public/job_detail.php?id=<?= $job['id'] ?>" class="text-decoration-none text-dark">
                                    <?= htmlspecialchars($job['title']) ?>
                                </a>
                            </h5>
                            <p class="text-success fw-bold fs-5 mb-2"><?= htmlspecialchars($job['salary']) ?: 'Thoả thuận' ?></p>
                            <p class="text-muted small">
                                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['location'] ?: 'TP.HCM') ?>
                            </p>
                            <div class="mt-auto">
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> Đăng <?= date('d/m/Y', strtotime($job['created_at'])) ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0">
                            <a href="/parttimejob_v2/public/job_detail.php?id=<?= $job['id'] ?>" class="btn btn-outline-success w-100">
                                Xem chi tiết
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- PHÂN TRANG -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>&<?= http_build_query(array_merge($_GET, ['page' => null])) ?>">Trước</a></li>
                    <?php endif; ?>
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(array_merge($_GET, ['page' => null])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>&<?= http_build_query(array_merge($_GET, ['page' => null])) ?>">Sau</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
include '../app/views/layouts/main.php';
?>
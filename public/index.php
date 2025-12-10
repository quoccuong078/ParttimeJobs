<?php
session_start();
require_once '../app/config/autoload.php';
require_once '../app/middleware/AuthMiddleware.php';

$title = "PartTimeJob - Tìm việc bán thời gian cho sinh viên";
$current_page = 'home';

$pdo = Database::getInstance();

// === PHÂN QUYỀN: CHUYỂN HƯỚNG THEO ROLE ===
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    $current_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    echo "User: " . htmlspecialchars($_SESSION['user']['id']) . ", Role: " . htmlspecialchars($role) . "\n";
    // Admin → chỉ được vào /admin
    if ($role === 'admin' && !str_starts_with($current_path, '/parttimejob_v2/public/admin')) {
        header("Location: /parttimejob_v2/public/admin");
        exit;
    }

    // Company (hoặc employer) → chỉ được vào /company
    if (
        in_array($role, ['company', 'employer']) &&
        !str_starts_with($current_path, '/parttimejob_v2/public/company') &&
        $current_path !== '/parttimejob_v2/public/'
    ) {
        header("Location: /parttimejob_v2/public/company");
        exit;
    }

    // Student → không được vào admin hoặc company
    if (
        $role === 'student' &&
        (str_starts_with($current_path, '/parttimejob_v2/public/admin') ||
            str_starts_with($current_path, '/parttimejob_v2/public/company'))
    ) {
        header("Location: /parttimejob_v2/public/");
        exit;
    }
}

// === LẤY DỮ LIỆU ===
$latest_jobs = $pdo->query("
    SELECT id, title, salary, work_time, contact_email, created_at 
    FROM jobs 
    WHERE status = 'active' 
    ORDER BY created_at DESC 
    LIMIT 6
")->fetchAll();

$categories = $pdo->query("
    SELECT c.id, c.name, c.icon, COUNT(j.id) as job_count
    FROM categories c
    LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'active'
    GROUP BY c.id
    HAVING job_count > 0
    ORDER BY job_count DESC
    LIMIT 8
")->fetchAll();

$total_jobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status='active'")->fetchColumn();

ob_start();
?>

<!-- HERO -->
<div class="hero">
    <div class="container">
        <h1>Tìm việc làm <span class="highlight">bán thời gian</span> cho <span class="highlight">sinh viên</span></h1>
        <p>Hàng nghìn công việc linh hoạt – Phù hợp lịch học – Thu nhập ổn định</p>

        <form class="search-bar" action="/parttimejob_v2/public/jobs.php" method="GET">
            <div class="search-input">
                <i class="fas fa-briefcase"></i>
                <input type="text" name="keyword" placeholder="Tên công việc (VD: phục vụ, gia sư...)" />
            </div>
            <div class="search-input">
                <i class="fas fa-map-marker-alt"></i>
                <input type="text" name="location" placeholder="Địa điểm (VD: Hà Nội, TP.HCM)" />
            </div>
            <button type="submit" class="btn-search">
                <i class="fas fa-search"></i> Tìm kiếm
            </button>
        </form>

        <div class="stats">
            <div class="stat-item">
                <strong><?= number_format($total_jobs) ?></strong>
                <span>Việc làm đang tuyển</span>
            </div>
            <div class="stat-item">
                <strong>500+</strong>
                <span>Sinh viên đã ứng tuyển</span>
            </div>
            <div class="stat-item">
                <strong>24/7</strong>
                <span>Hỗ trợ nhanh</span>
            </div>
        </div>
    </div>
</div>

<!-- DANH MỤC -->
<?php if ($categories): ?>
    <section class="category-compact">
        <div class="container">
            <div class="section-header">
                <h2>Danh mục việc làm phổ biến</h2>
                <a href="/parttimejob_v2/public/jobs.php" class="view-all">Xem tất cả</a>
            </div>
            <div class="category-slider">
                <?php foreach ($categories as $cat): ?>
                    <a href="/parttimejob_v2/public/jobs.php?category=<?= $cat['id'] ?>" class="cat-item">
                        <i class="fas <?= htmlspecialchars($cat['icon']) ?>"></i>
                        <span><?= htmlspecialchars($cat['name']) ?></span>
                        <small><?= $cat['job_count'] ?> việc</small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- VIỆC LÀM MỚI NHẤT -->
<section class="latest-jobs">
    <div class="container">
        <div class="section-header">
            <h2>Việc làm mới nhất</h2>
            <a href="/parttimejob_v2/public/jobs.php" class="view-all">Xem tất cả</a>
        </div>

        <?php if (empty($latest_jobs)): ?>
            <p class="no-jobs">Chưa có việc làm nào được đăng.</p>
        <?php else: ?>
            <div class="job-grid">
                <?php foreach ($latest_jobs as $job): ?>
                    <div class="job-card">
                        <div class="job-header">
                            <h3 class="job-title">
                                <a href="/parttimejob_v2/public/job_detail.php?id=<?= $job['id'] ?>">
                                    <?= htmlspecialchars($job['title']) ?>
                                </a>
                            </h3>
                        </div>
                        <div class="job-body">
                            <div class="job-info-row">
                                <span class="job-salary">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <?= htmlspecialchars($job['salary']) ?>
                                </span>
                                <span class="job-time">
                                    <i class="fas fa-clock"></i>
                                    <?= htmlspecialchars($job['work_time']) ?>
                                </span>
                            </div>
                            <div class="job-contact">
                                <i class="fas fa-envelope"></i>
                                <?= htmlspecialchars($job['contact_email']) ?>
                            </div>
                        </div>
                        <div class="job-footer">
                            <span class="job-date">
                                <?= date('d/m', strtotime($job['created_at'])) ?>
                            </span>
                            <a href="/parttimejob_v2/public/job_detail.php?id=<?= $job['id'] ?>" class="btn-apply">
                                Xem chi tiết
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- CHÀO MỪNG -->
<section class="welcome-section">
    <div class="container">
        <h2>Chào mừng đến PartTimeJob!</h2>
        <p>
            Website tuyển dụng <strong>việc làm bán thời gian dành riêng cho sinh viên</strong>.<br>
            Tìm việc nhanh – Lịch học linh hoạt – Thu nhập ổn định – Hỗ trợ 24/7.
        </p>
    </div>
</section>

<?php
$content = ob_get_clean();
include '../app/views/layouts/main.php';
?>
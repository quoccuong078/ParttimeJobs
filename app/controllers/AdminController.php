<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../config/Database.php';

class AdminController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        AuthMiddleware::requireRole('admin');
    }

    /* ==================== DASHBOARD ==================== */
    public function index()
    {

        // Tổng người dùng
        $total_users = (int)$this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();

        // Tổng tin tuyển dụng
        $total_jobs = (int)$this->db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();

        // Ứng tuyển trong 7 ngày qua
        $weekly_applications = (int)$this->db->query("
        SELECT COUNT(*) FROM applications 
        WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ")->fetchColumn();

        // Trung bình ứng tuyển / tuần (28 ngày gần nhất)
        $total_last_28_days = (int)$this->db->query("
        SELECT COUNT(*) FROM applications 
        WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 28 DAY)
    ")->fetchColumn();

        $avg_applications_per_week = $total_last_28_days > 0 ? round($total_last_28_days / 4, 1) : 0;

        $stats = [
            'total_users' => $total_users,
            'total_jobs'  => $total_jobs,
            'weekly_applications' => $weekly_applications,
            'avg_applications_per_week' => $avg_applications_per_week
        ];

        $title = "Thống kê";
        $current_page = 'admin_dashboard';

        ob_start();
        include __DIR__ . '/../views/admin/dashboard.php';
        $content = ob_get_clean();
        include __DIR__ . '/../views/layouts/admin.php';
    }
    /* ==================== QUẢN LÝ USERS ==================== */
    public function users()
    {
        $search = trim($_GET['search'] ?? '');
        $role_filter = $_GET['role'] ?? '';

        $sql = "SELECT id, full_name, email, role, created_at FROM users WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (full_name LIKE ? OR email LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if (in_array($role_filter, ['admin', 'company', 'employer', 'student'])) {
            $sql .= " AND role = ?";
            $params[] = $role_filter;
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "Quản lý người dùng";
        $current_page = 'admin_users';

        ob_start();
        include __DIR__ . '/../views/admin/users.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/admin.php';
    }

    public function editUser($user_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['error'] = "Không tìm thấy người dùng!";
            header("Location: /parttimejob_v2/public/admin/users");
            exit;
        }

        $title = "Sửa người dùng";
        $current_page = 'admin_users';

        ob_start();
        include __DIR__ . '/../views/admin/edit_user.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/admin.php';
    }

    public function updateUser($user_id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /parttimejob_v2/public/admin/users");
            exit;
        }

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'student';

        if (empty($full_name) || empty($email)) {
            $_SESSION['error'] = "Vui lòng điền đầy đủ!";
            header("Location: /parttimejob_v2/public/admin/users/edit/{$user_id}");
            exit;
        }

        // Kiểm tra email trùng (trừ user hiện tại)
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email đã được sử dụng!";
            header("Location: /parttimejob_v2/public/admin/users/edit/{$user_id}");
            exit;
        }

        $stmt = $this->db->prepare("UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?");
        $stmt->execute([$full_name, $email, $role, $user_id]);

        $_SESSION['success'] = "Cập nhật thành công!";
        header("Location: /parttimejob_v2/public/admin/users");
        exit;
    }

    public function deleteUser($user_id)
    {
        // Không cho xóa chính mình
        if ($user_id == $_SESSION['user']['id']) {
            $_SESSION['error'] = "Không thể xóa chính mình!";
            header("Location: /parttimejob_v2/public/admin/users");
            exit;
        }

        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);

        $_SESSION['success'] = "Xóa người dùng thành công!";
        header("Location: /parttimejob_v2/public/admin/users");
        exit;
    }

    /* ==================== QUẢN LÝ JOBS ==================== */
    public function jobs()
    {
        $status = $_GET['status'] ?? '';

        $sql = "
            SELECT j.*, u.full_name AS company_name, c.name AS category_name
            FROM jobs j
            JOIN users u ON j.company_id = u.id
            LEFT JOIN categories c ON j.category_id = c.id
            WHERE 1=1
        ";
        $params = [];

        if (in_array($status, ['active', 'pending', 'rejected'])) {
            $sql .= " AND j.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY j.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "Quản lý tin tuyển dụng";
        $current_page = 'admin_jobs';

        ob_start();
        include __DIR__ . '/../views/admin/jobs.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/admin.php';
    }

    public function approveJob($job_id)
    {
        $this->updateJobStatus($job_id, 'active');
    }

    public function rejectJob($job_id)
    {
        $this->updateJobStatus($job_id, 'rejected');
    }

    private function updateJobStatus($job_id, $status)
    {
        $stmt = $this->db->prepare("UPDATE jobs SET status = ? WHERE id = ?");
        $stmt->execute([$status, $job_id]);

        $_SESSION['success'] = "Cập nhật trạng thái thành công!";
        header("Location: /parttimejob_v2/public/admin/jobs");
        exit;
    }

    public function deleteJob($job_id)
    {
        $stmt = $this->db->prepare("DELETE FROM jobs WHERE id = ?");
        $stmt->execute([$job_id]);

        $_SESSION['success'] = "Xóa tin thành công!";
        header("Location: /parttimejob_v2/public/admin/jobs");
        exit;
    }

    /* ==================== QUẢN LÝ DANH MỤC ==================== */
    public function categories()
    {
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "Quản lý danh mục";
        $current_page = 'admin_categories';

        ob_start();
        include __DIR__ . '/../views/admin/categories.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/admin.php';
    }

    public function storeCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            if (empty($name)) {
                $_SESSION['error'] = "Tên danh mục không được để trống!";
            } else {
                $stmt = $this->db->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
                $_SESSION['success'] = "Thêm danh mục thành công!";
            }
        }
        header("Location: /parttimejob_v2/public/admin/categories");
        exit;
    }

    public function deleteCategory($cat_id)
    {
        // Kiểm tra có job dùng không
        $count = $this->db->prepare("SELECT COUNT(*) FROM jobs WHERE category_id = ?")->execute([$cat_id]);
        if ($count > 0) {
            $_SESSION['error'] = "Không thể xóa danh mục đang có tin tuyển dụng!";
        } else {
            $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$cat_id]);
            $_SESSION['success'] = "Xóa danh mục thành công!";
        }
        header("Location: /parttimejob_v2/public/admin/categories");
        exit;
    }
}

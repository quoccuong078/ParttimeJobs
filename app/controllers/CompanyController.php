<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../config/Database.php';

class CompanyController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        AuthMiddleware::requireRole(['company', 'employer']);
    }

    /* ==================== HELPER ==================== */
    private function getCompanyId(): int
    {
        return (int)$_SESSION['user']['id'];
    }

    public function index()
    {
        $company_id = $this->getCompanyId();

        // ✅ QUERY MỚI - ĐẾM CẢ applications VÀ guest_applications
        $stmt = $this->db->prepare("
            SELECT 
                j.*,
                (
                    COALESCE(
                        (SELECT COUNT(*) FROM applications WHERE job_id = j.id), 
                        0
                    ) + 
                    COALESCE(
                        (SELECT COUNT(*) FROM guest_applications WHERE job_id = j.id), 
                        0
                    )
                ) AS total_applicants
            FROM jobs j
            WHERE (j.is_deleted IS NULL OR j.is_deleted = 0)
              AND j.company_id = ?
            ORDER BY j.created_at DESC
        ");
        $stmt->execute([$company_id]);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "Quản lý tuyển dụng - " . htmlspecialchars($_SESSION['user']['full_name'] ?? 'Công ty');
        $current_page = 'company_dashboard';

        ob_start();
        include __DIR__ . '/../views/company/dashboard.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/main.php';
    }

    /* ==================== CREATE JOB ==================== */
    public function create()
    {
        $title = "Đăng tin tuyển dụng";
        $current_page = 'company_create';

        $categories = $this->db->query("SELECT id, name FROM categories ORDER BY name")
            ->fetchAll(PDO::FETCH_ASSOC);

        ob_start();
        include __DIR__ . '/../views/company/create.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/main.php';
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /parttimejob_v2/public/company.php");
            exit;
        }

        $company_id = $this->getCompanyId();

        $title         = trim($_POST['title'] ?? '');
        $salary        = trim($_POST['salary'] ?? '');
        $work_time     = trim($_POST['work_time'] ?? '');
        $location      = trim($_POST['location'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $category_id   = $_POST['category_id'] ?? null;

        if (empty($title) || empty($salary) || empty($description) || empty($contact_email)) {
            $_SESSION['error'] = "Vui lòng điền đầy đủ các trường bắt buộc!";
            header("Location: /parttimejob_v2/public/company.php?action=create");
            exit;
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO jobs 
                (company_id, title, salary, work_time, location, description, contact_email, phone, category_id, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");

            $stmt->execute([
                $company_id,
                $title,
                $salary,
                $work_time,
                $location,
                $description,
                $contact_email,
                $phone,
                $category_id
            ]);

            $_SESSION['success'] = "Đăng tin thành công!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Lỗi khi đăng tin. Vui lòng thử lại.";
        }

        header("Location: /parttimejob_v2/public/company.php");
        exit;
    }

    /* ==================== EDIT JOB ==================== */
    public function edit($job_id)
    {
        $company_id = $this->getCompanyId();

        $stmt = $this->db->prepare("
            SELECT * FROM jobs 
            WHERE id = ? AND company_id = ? 
              AND (is_deleted IS NULL OR is_deleted = 0)
        ");
        $stmt->execute([$job_id, $company_id]);
        $job = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$job) {
            $_SESSION['error'] = "Tin tuyển dụng không tồn tại hoặc đã bị ẩn!";
            header("Location: /parttimejob_v2/public/company.php");
            exit;
        }

        $categories = $this->db->query("SELECT id, name FROM categories ORDER BY name")
            ->fetchAll(PDO::FETCH_ASSOC);

        $title = "Sửa tin tuyển dụng";
        $current_page = 'company_edit';

        ob_start();
        include __DIR__ . '/../views/company/edit.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/main.php';
    }

    public function update($job_id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /parttimejob_v2/public/company.php");
            exit;
        }

        $company_id = $this->getCompanyId();

        $title         = trim($_POST['title'] ?? '');
        $salary        = trim($_POST['salary'] ?? '');
        $work_time     = trim($_POST['work_time'] ?? '');
        $location      = trim($_POST['location'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $category_id   = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;

        if (empty($title) || empty($salary) || empty($work_time) || empty($location) || empty($description) || empty($contact_email) || empty($category_id)) {
            $_SESSION['error'] = "Vui lòng điền đầy đủ tất cả các trường!";
            header("Location: /parttimejob_v2/public/company.php?action=edit&id={$job_id}");
            exit;
        }

        try {
            $stmt = $this->db->prepare("
                UPDATE jobs SET
                    title         = ?,
                    salary        = ?,
                    work_time     = ?,
                    location      = ?,
                    description   = ?,
                    contact_email = ?,
                    phone         = ?,
                    category_id   = ?
                WHERE id = ? AND company_id = ? 
                  AND (is_deleted IS NULL OR is_deleted = 0)
            ");

            $stmt->execute([
                $title,
                $salary,
                $work_time,
                $location,
                $description,
                $contact_email,
                $phone,
                $category_id,
                $job_id,
                $company_id
            ]);

            $_SESSION['success'] = "Cập nhật tin tuyển dụng thành công!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Lỗi khi cập nhật: " . $e->getMessage();
        }

        header("Location: /parttimejob_v2/public/company.php");
        exit;
    }

    /* ==================== DELETE JOB (SOFT DELETE) ==================== */
    public function delete($job_id)
    {
        $company_id = $this->getCompanyId();

        try {
            $stmt = $this->db->prepare("
                UPDATE jobs 
                SET is_deleted = 1, deleted_at = NOW()
                WHERE id = ? AND company_id = ? 
                  AND (is_deleted IS NULL OR is_deleted = 0)
            ");
            $stmt->execute([$job_id, $company_id]);

            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Đã ẩn tin tuyển dụng thành công!";
            } else {
                $_SESSION['error'] = "Không tìm thấy tin hoặc đã bị ẩn trước đó!";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Lỗi khi ẩn tin tuyển dụng.";
        }

        header("Location: /parttimejob_v2/public/company.php");
        exit;
    }

    /* ==================== APPLICANTS (ĐÃ SỬA - UNION 2 BẢNG) ==================== */
    public function applicants($job_id)
    {
        $company_id = $this->getCompanyId();

        // Kiểm tra quyền sở hữu job
        $stmt = $this->db->prepare("SELECT * FROM jobs WHERE id = ? AND company_id = ?");
        $stmt->execute([$job_id, $company_id]);
        $job = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$job) {
            $_SESSION['error'] = "Công việc không tồn tại hoặc bạn không có quyền truy cập!";
            header("Location: /parttimejob_v2/public/company.php");
            exit;
        }

        // ✅ UNION cả 2 bảng applications và guest_applications
        $stmt = $this->db->prepare("
            SELECT 
                'user' as type,
                a.id,
                a.status,
                a.message,
                a.created_at as applied_at,
                u.full_name as student_name,
                u.email as student_email,
                u.phone as student_phone
            FROM applications a
            LEFT JOIN users u ON u.id = a.student_id
            WHERE a.job_id = ?
            
            UNION ALL
            
            SELECT 
                'guest' as type,
                ga.id,
                COALESCE(ga.status, 'pending') as status,
                ga.message,
                ga.created_at as applied_at,
                ga.student_name,
                ga.email as student_email,
                ga.student_phone
            FROM guest_applications ga
            WHERE ga.job_id = ?
            
            ORDER BY applied_at DESC
        ");
        $stmt->execute([$job_id, $job_id]);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Load view
        $title = "Danh sách ứng viên - " . htmlspecialchars($job['title']);
        $current_page = 'company_applicants';

        ob_start();
        include __DIR__ . '/../views/company/applicants.php';
        $content = ob_get_clean();

        include __DIR__ . '/../views/layouts/main.php';
    }

    /* ==================== JOBS LIST (for routing) ==================== */
    public function jobs()
    {
        $this->index();
    }

    public function showApplicants()
    {
        $job_id = $_GET['id'] ?? 0;
        $this->applicants($job_id);
    }
}

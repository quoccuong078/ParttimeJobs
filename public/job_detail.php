<?php
require_once __DIR__ . '/../app/config/session.php';   // session_start() ở đây
require_once __DIR__ . '/../app/config/Database.php';
$pdo = Database::getInstance();

$id = $_GET['id'] ?? 0;
if (!is_numeric($id) || $id <= 0) die("ID không hợp lệ!");

$stmt = $pdo->prepare("SELECT j.*, c.name as category_name FROM jobs j LEFT JOIN categories c ON j.category_id = c.id WHERE j.id = ?");
$stmt->execute([$id]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) die("Không tìm thấy công việc!");

$title = $job['title'] . " - PartTimeJob";
ob_start();
?>

<div class="job-detail-wrapper">
    <div class="container">
        <div class="job-detail-card">
            <h1 class="job-title"><?= htmlspecialchars($job['title']) ?></h1>

            <div class="job-info-grid">
                <div class="info-item"><strong>Lương:</strong> <span class="salary-highlight"><?= htmlspecialchars($job['salary'] ?: 'Thoả thuận') ?></span></div>
                <div class="info-item"><strong>Ca làm:</strong> <?= htmlspecialchars($job['work_time'] ?: 'Linh hoạt') ?></div>
            </div>

            <div class="contact-section">
                <div class="contact-item">Email: <?= htmlspecialchars($job['contact_email']) ?></div>
                <?php if (!empty($job['phone'])): ?>
                    <div class="contact-item">Phone: <?= htmlspecialchars($job['phone']) ?></div>
                <?php endif; ?>
            </div>

            <hr class="separator">
            <h3>Mô tả công việc</h3>
            <div class="job-description"><?= nl2br(htmlspecialchars($job['description'] ?: 'Không có mô tả chi tiết.')) ?></div>

            <div class="action-buttons text-center mt-4">
                <button type="button" class="btn-apply-big" onclick="openApplyModal()">
                    Ứng tuyển ngay
                </button>
            </div>
            <div class="text-center mt-3">
                <i class="fas fa-users" style="color: #00c853;"></i>
                <span style="font-size: 1.1rem; font-weight: 600; color: #333;">
                    Đã có <strong style="color: #00c853; font-size: 1.3rem;"><?= $job['applicants_count'] ?? 0 ?></strong> người ứng tuyển
                </span>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ỨNG TUYỂN -->
<div id="applyModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Ứng tuyển: <?= htmlspecialchars($job['title']) ?></h2>
            <span class="modal-close" onclick="closeApplyModal()">×</span>
        </div>

        <form id="applyForm">
            <input type="hidden" name="job_id" value="<?= $job['id'] ?>">

            <div class="form-group">
                <label>Họ và tên <span class="required">*</span></label>
                <input type="text" name="student_name" required placeholder="Nguyễn Văn A">
            </div>

            <div class="form-group">
                <label>Số điện thoại <span class="required">*</span></label>
                <input type="tel" name="student_phone" required placeholder="0123456789">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="you@example.com">
            </div>

            <div class="form-group">
                <label>Lời nhắn</label>
                <textarea name="message" rows="4" placeholder="Giới thiệu ngắn gọn về bản thân..."></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit">Gửi hồ sơ</button>
                <button type="button" class="btn-cancel" onclick="closeApplyModal()">Hủy</button>
            </div>
        </form>

        <div id="applyResult"></div>
    </div>
</div>

<style>
    /* Giữ nguyên CSS đẹp như bạn đã có */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.7);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
    }

    .modal-content {
        background: white;
        width: 90%;
        max-width: 500px;
        border-radius: 20px;
        overflow: hidden;
        animation: modalShow .4s ease;
    }

    @keyframes modalShow {
        from {
            transform: scale(0.8);
            opacity: 0
        }

        to {
            transform: scale(1);
            opacity: 1
        }
    }

    .modal-header {
        background: linear-gradient(135deg, #00c853, #00a843);
        color: white;
        padding: 20px;
        text-align: center;
        position: relative;
    }

    .modal-close {
        position: absolute;
        top: 15px;
        right: 20px;
        font-size: 28px;
        cursor: pointer;
    }

    #applyForm {
        padding: 30px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .required {
        color: #e74c3c;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        font-size: 1rem;
        transition: all .3s;
    }

    .form-group input:focus,
    .form-group textarea:focus {
        border-color: #00c853;
        box-shadow: 0 0 0 3px rgba(0, 200, 83, .1);
        outline: none;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }

    .btn-submit {
        flex: 1;
        background: #00c853;
        color: white;
        border: none;
        padding: 14px;
        border-radius: 12px;
        font-size: 1.1rem;
        cursor: pointer;
    }

    .btn-cancel {
        background: #eee;
        color: #333;
        border: none;
        padding: 14px 20px;
        border-radius: 12px;
        cursor: pointer;
    }

    .alert {
        padding: 15px;
        border-radius: 12px;
        margin-top: 20px;
        font-weight: 500;
    }

    .alert.success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert.error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .btn-apply-big {
        background: linear-gradient(135deg, #00c853, #00a843);
        color: white;
        padding: 18px 40px;
        font-size: 1.3rem;
        font-weight: 700;
        border: none;
        border-radius: 50px;
        cursor: pointer;
        box-shadow: 0 8px 25px rgba(0, 200, 83, .4);
        transition: all .3s;
    }

    .btn-apply-big:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(0, 200, 83, .5);
    }
</style>

<script>
    function openApplyModal() {
        document.getElementById('applyModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeApplyModal() {
        document.getElementById('applyModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    document.getElementById('applyForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const resultDiv = document.getElementById('applyResult');

        fetch('/parttimejob_v2/app/actions/apply_job.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    resultDiv.innerHTML = `<div class="alert success">Ứng tuyển thành công! Chúng tôi sẽ liên hệ sớm.</div>`;
                    setTimeout(() => closeApplyModal(), 2000);
                } else {
                    resultDiv.innerHTML = `<div class="alert error">${res.message}</div>`;
                }
            })
            .catch(() => {
                resultDiv.innerHTML = `<div class="alert error">Lỗi hệ thống, vui lòng thử lại.</div>`;
            });
    });
</script>

<?php
$content = ob_get_clean();
include '../app/views/layouts/main.php';
?>
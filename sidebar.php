<!-- sidebar.php -->
<div class="sidebar">
    <div class="logo">
        <h4 style="color: #ffc107; font-weight: 700; text-align: center; margin-bottom: 2rem;">PartTimeJob</h4>
    </div>

    <ul class="nav flex-column">
        <?php $current = basename($_SERVER['PHP_SELF']); ?>

        <li>
            <a href="<?= BASE_URL ?>Admin.php"
                class="nav-link <?= $current == 'Admin.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Thống kê</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>students.php"
                class="nav-link <?= $current == 'students.php' ? 'active' : '' ?>">
                <i class="bi bi-mortarboard"></i>
                <span>Sinh viên</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>employers.php"
                class="nav-link <?= $current == 'employers.php' ? 'active' : '' ?>">
                <i class="bi bi-building"></i>
                <span>Doanh nghiệp</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>jobs.php" class="nav-link <?= $current == 'jobs.php' ? 'active' : '' ?>">
                <i class="bi bi-briefcase"></i>
                <span>Tin tuyển dụng</span>
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>applications.php" class="nav-link <?= $current == 'applications.php' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-person"></i>
                <span>Đơn ứng tuyển</span>
            </a>
        </li>

        <!-- ĐĂNG XUẤT MÀU ĐỎ ĐẬM, ĐẸP NHƯ BAN ĐẦU -->
        <li class="mt-5">
            <form method="POST" class="d-inline">
                <button type="submit" name="logout" class="logout-btn">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Đăng xuất</span>
                </button>
            </form>
        </li>
    </ul>
</div>

<style>
    /* ===============================
   SIDEBAR MỚI – ADMIN PANEL
   =============================== */

    .sidebar {
        width: 250px;
        background: #111827;
        /* xanh đen hiện đại */
        color: #e5e7eb;
        position: sticky;
        top: 0;
        height: 100vh;
        padding: 1.5rem 1rem;
        box-shadow: 3px 0 10px rgba(0, 0, 0, 0.2);
        overflow-y: auto;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    /* LOGO */
    .sidebar .logo h4 {
        text-align: center;
        font-weight: 700;
        color: #fbbf24;
        /* vàng đậm */
        letter-spacing: 0.5px;
        margin-bottom: 2rem;
    }

    /* NAV ITEMS */
    .sidebar .nav-link {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #9ca3af !important;
        /* xám nhạt */
        padding: 12px 14px;
        margin: 5px 4px;
        border-radius: 10px;
        transition: 0.25s ease;
        text-decoration: none !important;
        font-size: 1rem;
        font-weight: 500;
    }

    /* ICON */
    .sidebar .nav-link i {
        font-size: 1.25rem;
        width: 24px;
        text-align: center;
    }

    /* HOVER */
    .sidebar .nav-link:hover {
        background: #1f2937;
        color: #fff !important;
        transform: translateX(5px);
    }

    /* ACTIVE */
    .sidebar .nav-link.active {
        background: #374151 !important;
        color: #fff !important;
        font-weight: 600;
        border-left: 4px solid #fbbf24;
    }

    /* ---- ĐĂNG XUẤT ---- */

    .logout-btn {
        background: none;
        border: none;
        color: #ef4444 !important;
        /* đỏ cảnh báo */
        padding: 12px 15px;
        margin: 15px 4px 5px 4px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: 0.25s ease;
        width: calc(100% - 10px);
    }

    .logout-btn i {
        font-size: 1.25rem;
    }

    .logout-btn:hover {
        background: rgba(239, 68, 68, 0.15);
        color: #dc2626 !important;
        transform: translateX(5px);
    }

    /* ============================
   RESPONSIVE
   ============================ */
    @media (max-width: 768px) {
        .sidebar {
            width: 75px;
            padding: 1rem 0.4rem;
        }

        .sidebar .nav-link span,
        .sidebar .logo h4,
        .logout-btn span {
            display: none;
        }

        .sidebar .nav-link,
        .logout-btn {
            justify-content: center;
        }
    }
</style>
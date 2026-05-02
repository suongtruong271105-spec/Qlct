<?php
// 1. Lấy tên file hiện tại (ví dụ: thuchireal.php)
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    /* CSS CHO FOOTER */
    /* Nếu các biến var(--...) chưa được khai báo ở trang cha, ta khai báo lại ở đây để dự phòng */
    .bottom-navbar {
        --primary-color: #db7093;
        --secondary-color: #e68fa7;
        --card-background: rgba(255, 255, 255, 0.95);
        --text-color: #333;
        --light-text-color: #888;
        --border-color: #f0d9e2;
        --sidebar-width: 80px; 

        position: fixed;
        bottom: 0;
        left: var(--sidebar-width); /* Chừa chỗ cho sidebar trái */
        right: 0;
        background-color: var(--card-background);
        box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.05);
        display: flex;
        justify-content: space-around;
        padding: 10px 0;
        border-top: 1px solid var(--border-color);
        z-index: 999;
        backdrop-filter: blur(10px);
    }

    .nav-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        color: var(--light-text-color);
        font-size: 0.8rem;
        font-weight: 600;
        transition: all 0.3s ease;
        position: relative;
        font-family: 'Quicksand', sans-serif; /* Đảm bảo font chữ */
    }

    .nav-item i {
        font-size: 1.4rem;
        margin-bottom: 4px;
        transition: transform 0.2s;
    }

    /* Hiệu ứng khi Active (Đang chọn) */
    .nav-item.active {
        color: var(--primary-color);
    }
    
    .nav-item.active i {
        transform: translateY(-3px); /* Nảy nhẹ lên */
    }

    /* Dấu chấm nhỏ dưới chân icon khi active */
    .nav-item.active::after {
        content: '';
        position: absolute;
        bottom: -5px;
        width: 5px;
        height: 5px;
        background-color: var(--primary-color);
        border-radius: 50%;
    }

    .nav-item:hover {
        color: var(--secondary-color);
    }

    /* Responsive: Trên Mobile thì Footer tràn hết màn hình */
    @media (max-width: 768px) {
        .bottom-navbar {
            left: 0;
        }
    }
</style>

<nav class="bottom-navbar">
    <a href="transaction.php" class="nav-item <?php echo ($current_page == 'transaction.php') ? 'active' : ''; ?>">
        <i class="fas fa-calendar-alt"></i> <span>Lịch</span>
    </a>

    <a href="ngansach.php" class="nav-item <?php echo ($current_page == 'ngansach.php') ? 'active' : ''; ?>">
        <i class="fas fa-wallet"></i> <span>Ngân sách</span>
    </a>

    <a href="no.php" class="nav-item <?php echo ($current_page == 'no.php') ? 'active' : ''; ?>">
        <i class="fas fa-file-invoice-dollar"></i> <span>Khoản nợ</span>
    </a>

    <a href="thuchireal.php" class="nav-item <?php echo ($current_page == 'thuchireal.php') ? 'active' : ''; ?>">
        <i class="fas fa-plus-circle"></i> <span>Thêm mới</span>
    </a>

    <a href="Report.php" class="nav-item <?php echo ($current_page == 'Report.php') ? 'active' : ''; ?>">
        <i class="fas fa-chart-pie"></i> <span>Báo cáo</span>
    </a>

    <a href="tietkiem.php" class="nav-item <?php echo ($current_page == 'tietkiem.php') ? 'active' : ''; ?>"> 
        <i class="fas fa-piggy-bank"></i> <span>Tiết kiệm</span>
    </a>
</nav>
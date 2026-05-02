<?php
    include_once __DIR__ ."/DAO/SaveGoalDAO.php";
    include_once __DIR__ ."/DAO/ReportDAO.php";

    session_start();

    // Kiểm tra đăng nhập
    if(!isset($_SESSION['NguoiDungID'])){
        header("Location: dangnhap.php");
        exit();
    }

    $saveGoalDAO = new SaveGoalDAO();
    $reportDAO = new ReportDAO();

    $user_id = $_SESSION['NguoiDungID'];

    // 2. XỬ LÝ: THÊM MỤC TIÊU MỚI
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_goal') {
        $ten = $_POST['ten_muc_tieu'];
        $dich = $_POST['so_tien_dich'];
        $ngay_bd = date('Y-m-d'); 
        $ngay_kt = $_POST['ngay_ket_thuc'];
        
        // Insert vào DB (Bảng muctieutietkiem đã có cột TenMucTieu)
        $addAction = $saveGoalDAO->addNewSaveGoal($user_id, $ten, $dich, $ngay_bd, $ngay_kt);
        
        if($addAction) {
            echo "<script>alert('Thêm mục tiêu thành công!'); window.location.href='tietkiem.php';</script>";
        } else {
            echo "<script>alert('Lỗi: Không thể thêm mục tiêu.');</script>";
        }
    }


    // 3. XỬ LÝ: NẠP TIỀN (GỬI TIẾT KIỆM)
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'deposit') {
        $id = $_POST['goal_id'];
        $amount = $_POST['deposit_amount'];

        // --- BẮT ĐẦU: KIỂM TRA SỐ DƯ ---
        
        // B1: Tính Tổng Thu
        $tongThu = (float)$reportDAO->showIncomeChart($user_id);

        // B2: Tính Tổng Chi
        $tongChi = (float)$reportDAO->showExpenseChart($user_id);

        // B3: Tính Số dư khả dụng
        $soDuKhaDung = $tongThu - $tongChi;

        // B4: So sánh
        if ($amount > $soDuKhaDung) {
            $msg = "Thất bại! Số dư hiện tại (" . number_format($soDuKhaDung) . " đ) không đủ để gửi khoản này.";
            echo "<script>alert('$msg'); window.location.href='tietkiem.php';</script>";
            exit(); // Dừng ngay lập tức, không cho chạy code update bên dưới
        }
        // --- KẾT THÚC: KIỂM TRA SỐ DƯ ---

        // Nếu đủ tiền thì tiếp tục cộng tiền vào mục tiêu
        $sqlUpdate = $saveGoalDAO->addMoney($id, $amount);

        // Kiểm tra hoàn thành
        $check = $saveGoalDAO->showSaveProcess($id);
        if ($check['SoTienHienTai'] >= $check['MucTieuSoTien']) {
            $saveStatus = $saveGoalDAO->changeStatusSaveGoal($id);
            if ($saveStatus) {
                echo "<script>alert('Chúc mừng! Bạn đã hoàn thành mục tiêu.'); window.location.href='tietkiem.php';</script>";
            }
        } else {
            echo "<script>alert('Đã gửi thêm tiền thành công!'); window.location.href='tietkiem.php';</script>";
        }
    }

    // 4. LẤY DỮ LIỆU HIỂN THỊ
    $ds_muc_tieu = $saveGoalDAO->getListSaveGoal($user_id);

    $goals_data = [];
    $tong_tich_luy = 0;
    $so_luong_dang_chay = 0;

    if ($ds_muc_tieu) {
        while ($row = $ds_muc_tieu->fetch_assoc()) {
            $goals_data[] = $row;
            $tong_tich_luy += $row['SoTienHienTai'];
            if ($row['TrangThai'] == 'Dang dien ra') {
                $so_luong_dang_chay++;
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tiết kiệm - Mymeowney</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS\tietkiem.css">
        <link rel="stylesheet" href="CSS\quanlithu.css">
    
    <style>
        /* Backdrop (nền đen mờ) mặc định ẩn */
        .modal-backdrop {
            display: none; /* QUAN TRỌNG: Ẩn đi khi chưa bấm */
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5); z-index: 9999;
            justify-content: center; align-items: center;
        }

        /* Hộp thoại nội dung */
        .modal-content {
            background: #fff; padding: 30px; border-radius: 20px;
            width: 90%; max-width: 450px; position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: slideUp 0.3s ease;
        }
        @keyframes slideUp { from {transform: translateY(20px); opacity: 0;} to {transform: translateY(0); opacity: 1;} }

        /* Style cho form đẹp hơn */
        .modal-content h3 { color: #db7093; text-align: center; margin-bottom: 20px; }
        .close-btn { position: absolute; top: 10px; right: 15px; font-size: 24px; cursor: pointer; color: #aaa; }
        .close-btn:hover { color: #db7093; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 10px; }
        .save-modal-btn { 
            width: 100%; padding: 12px; background: #db7093; color: white; 
            border: none; border-radius: 25px; font-weight: bold; cursor: pointer; 
        }
        .save-modal-btn:hover { background: #c76585; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="container">
        <div class="header">
            <div class="header-main">
                <h1 class="main-title">Mục tiêu tiết kiệm</h1>
                <button class="add-goal-btn save-btn" onclick="document.getElementById('addGoalModal').style.display='flex'">
                    <i class="fas fa-plus"></i> Thêm mục tiêu mới
                </button>
            </div>
        </div>
        
        <div class="main-content">
            <div class="overview-section">
                <h2>📈 Tổng quan Tiết kiệm</h2>
                <div class="overview-grid">
                    <div class="overview-card total-card">
                        <p>Tổng số tiền đã tích lũy</p>
                        <strong class="total-amount"><?= number_format($tong_tich_luy, 0, ',', '.') ?> ₫</strong>
                    </div>
                    <div class="overview-card goals-count-card">
                        <p>Mục tiêu đang hoạt động</p>
                        <strong class="goals-count"><?= $so_luong_dang_chay ?> mục tiêu</strong>
                    </div>
                </div>
            </div>

            <div class="goals-list-section">
                <h2>🎯 Danh sách Mục tiêu</h2>
                
                <?php if (empty($goals_data)): ?>
                    <p style="text-align: center; color: #888; margin-top: 20px;">Bạn chưa có mục tiêu nào.</p>
                <?php else: ?>
                    <?php foreach ($goals_data as $goal): 
                        // Tính % hoàn thành
                        $target = $goal['MucTieuSoTien'];
                        $current = $goal['SoTienHienTai'];
                        $percent = ($target > 0) ? ($current / $target) * 100 : 0;
                        $percent_display = ($percent > 100) ? 100 : round($percent);
                        
                        // Xử lý hiển thị trạng thái
                        $status_class = '';
                        $is_complete = ($goal['TrangThai'] == 'Hoan thanh');
                        
                        if ($is_complete) $status_class = 'complete';
                        elseif ($percent >= 80) $status_class = 'near-complete';

                        // Xử lý ngày tháng
                        $date_now = new DateTime();
                        $date_end = new DateTime($goal['NgayKetThuc']);
                        $diff = $date_now->diff($date_end);
                        $days_left = $diff->format('%r%a');
                        
                        $text_date = ($days_left >= 0) ? "Còn $days_left ngày" : "Trễ " . abs($days_left) . " ngày";
                        if($is_complete) $text_date = "Đã hoàn thành";
                    ?>

                    <div class="goal-card <?= $status_class ?>">
                        <div class="goal-header">
                            <span class="goal-icon"><i class="fas fa-piggy-bank"></i></span> 
                            <h3 class="goal-title"><?= $goal['TenMucTieu'] ?></h3>
                        </div>
                        
                        <div class="progress-info">
                            <span class="current-amount"><?= number_format($current, 0, ',', '.') ?> ₫</span> / 
                            <?= number_format($target, 0, ',', '.') ?> ₫
                        </div>
                        
                        <div class="progress-bar-container">
                            <div class="progress-bar" style="width: <?= $percent_display ?>%;"></div>
                        </div>
                        
                        <div class="progress-footer">
                            <span class="progress-percent">
                                <?= $is_complete ? '<i class="fas fa-check-circle"></i> HOÀN THÀNH!' : $percent_display . '% Đã đạt' ?>
                            </span>
                            <span class="due-date"><?= $text_date ?> (<?= date('d/m/Y', strtotime($goal['NgayKetThuc'])) ?>)</span>
                        </div>

                        <?php if (!$is_complete): ?>
                            <button class="deposit-btn" onclick="openDepositModal(<?= $goal['MucTieuID'] ?>, '<?= $goal['TenMucTieu'] ?>')">Gửi thêm</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="addGoalModal" class="modal-backdrop">
        <div class="modal-content">
            <span class="close-btn" onclick="document.getElementById('addGoalModal').style.display='none'">&times;</span>
            <h3>✨ Tạo Mục Tiêu Mới</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_goal">
                <div class="form-group">
                    <label>Tên mục tiêu</label>
                    <input type="text" name="ten_muc_tieu" required placeholder="Ví dụ: Mua iPhone 16">
                </div>
                <div class="form-group">
                    <label>Số tiền cần (VNĐ)</label>
                    <input type="number" name="so_tien_dich" required placeholder="Ví dụ: 25000000">
                </div>
                <div class="form-group">
                    <label>Hạn chót</label>
                    <input type="date" name="ngay_ket_thuc" required>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="save-modal-btn">Tạo Mục Tiêu</button>
                </div>
            </form>
        </div>
    </div>

    <div id="depositModal" class="modal-backdrop">
        <div class="modal-content">
            <span class="close-btn" onclick="document.getElementById('depositModal').style.display='none'">&times;</span>
            <h3>💰 Gửi Tiết Kiệm</h3>
            <p style="text-align: center; margin-bottom: 15px;">Vào quỹ: <strong id="deposit_name" style="color: #db7093"></strong></p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="deposit">
                <input type="hidden" name="goal_id" id="deposit_id">
                <div class="form-group">
                    <label>Số tiền gửi thêm (VNĐ)</label>
                    <input type="number" name="deposit_amount" required placeholder="Nhập số tiền...">
                </div>
                <div class="modal-actions">
                    <button type="submit" class="save-modal-btn">Xác nhận gửi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openDepositModal(id, name) {
            document.getElementById('deposit_id').value = id;
            document.getElementById('deposit_name').innerText = name;
            document.getElementById('depositModal').style.display = 'flex';
        }
        
        // Đóng modal khi click ra ngoài
        window.onclick = function(e) {
            if (e.target.classList.contains('modal-backdrop')) {
                e.target.style.display = 'none';
            }
        }
    </script>
        <?php  include 'footer.php' ?>
</body>
</html>


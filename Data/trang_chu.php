<?php
session_start();

// Kiểm tra đăng nhập
if(!isset($_SESSION['NguoiDungID'])){
    header("Location: dangnhap.php");
    exit();
}

include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();

$user_id = $_SESSION['NguoiDungID'];
$current_month = date('Y-m'); // VD: '2025-12'
$previous_month = date('Y-m', strtotime('-1 month')); 

// Hàm format tiền tệ
function format_currency($amount) {
    return number_format(abs($amount), 0, ',', '.') . ' ₫';
}

// Lấy thông tin người dùng (HoTen)
$user = ['HoTen' => 'Người dùng'];
$sql_user = "SELECT HoTen FROM nguoidung WHERE NguoiDungID = ?";
$stmt_user = $conn->prepare($sql_user);
if ($stmt_user) {
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if ($result_user->num_rows > 0) {
        $user = $result_user->fetch_assoc();
    }
    $stmt_user->close();
}

// ==========================================================
// 1. TỔNG HỢP TÀI CHÍNH
// * Số dư hiện tại (Toàn bộ Thu - Chi)
// * Thu/Chi tháng hiện tại
// ==========================================================

$current_balance = 0;
$total_income_current_month = 0;
$total_expense_current_month = 0;
$total_income_previous_month = 0;
$total_expense_previous_month = 0;

// Tính tổng Thu và Chi toàn bộ lịch sử để có Số dư hiện tại
$sql_balance = "
    SELECT 
        SUM(CASE WHEN D.Loai = 'Thu' THEN G.SoTien ELSE 0 END) AS TotalIncome,
        SUM(CASE WHEN D.Loai = 'Chi' THEN G.SoTien ELSE 0 END) AS TotalExpense
    FROM 
        giaodich G
    JOIN 
        danhmuc D ON G.DanhMucID = D.DanhMucID
    WHERE 
        G.NguoiDungID = ?
";
$stmt_balance = $conn->prepare($sql_balance);
if ($stmt_balance) {
    $stmt_balance->bind_param("i", $user_id);
    $stmt_balance->execute();
    $result_balance = $stmt_balance->get_result();
    $row_balance = $result_balance->fetch_assoc();
    $current_balance = $row_balance['TotalIncome'] - $row_balance['TotalExpense'];
    $stmt_balance->close();
}

// Lấy Thu/Chi tháng hiện tại và tháng trước để tính phần trăm thay đổi
$sql_monthly_summary = "
    SELECT 
        SUM(CASE WHEN D.Loai = 'Thu' AND DATE_FORMAT(G.Ngay, '%Y-%m') = ? THEN G.SoTien ELSE 0 END) AS IncomeCurrent,
        SUM(CASE WHEN D.Loai = 'Chi' AND DATE_FORMAT(G.Ngay, '%Y-%m') = ? THEN G.SoTien ELSE 0 END) AS ExpenseCurrent,
        SUM(CASE WHEN D.Loai = 'Thu' AND DATE_FORMAT(G.Ngay, '%Y-%m') = ? THEN G.SoTien ELSE 0 END) AS IncomePrevious,
        SUM(CASE WHEN D.Loai = 'Chi' AND DATE_FORMAT(G.Ngay, '%Y-%m') = ? THEN G.SoTien ELSE 0 END) AS ExpensePrevious
    FROM 
        giaodich G
    JOIN 
        danhmuc D ON G.DanhMucID = D.DanhMucID
    WHERE 
        G.NguoiDungID = ?
";
$stmt_summary = $conn->prepare($sql_monthly_summary);
if ($stmt_summary) {
    $stmt_summary->bind_param("ssssi", $current_month, $current_month, $previous_month, $previous_month, $user_id);
    $stmt_summary->execute();
    $result_summary = $stmt_summary->get_result();
    $row_summary = $result_summary->fetch_assoc();
    
    $total_income_current_month = $row_summary['IncomeCurrent'] ?? 0;
    $total_expense_current_month = $row_summary['ExpenseCurrent'] ?? 0;
    $total_income_previous_month = $row_summary['IncomePrevious'] ?? 0;
    $total_expense_previous_month = $row_summary['ExpensePrevious'] ?? 0;
    
    $stmt_summary->close();
}

// Tính phần trăm thay đổi số dư (Tăng/Giảm)
$net_current = $total_income_current_month - $total_expense_current_month;
$net_previous = $total_income_previous_month - $total_expense_previous_month;
$balance_change_percent = 0;
$balance_status_icon = 'fas fa-equals';

if ($net_previous != 0) {
    $balance_change_percent = (($net_current - $net_previous) / abs($net_previous)) * 100;
} elseif ($net_current > 0) {
     $balance_change_percent = 100; // Tăng đáng kể so với tháng trước (0)
} elseif ($net_current < 0) {
     $balance_change_percent = -100; // Giảm đáng kể so với tháng trước (0)
}

if ($balance_change_percent > 0) {
    $balance_status_icon = 'fas fa-arrow-up';
} elseif ($balance_change_percent < 0) {
    $balance_status_icon = 'fas fa-arrow-down';
}


// ==========================================================
// 2. MỤC TIÊU TIẾT KIỆM NHANH
// ==========================================================

$saving_goal = null;
$progress_percent = 0;

$sql_goal = "
    SELECT 
        MucTieuSoTien, 
        SoTienHienTai
    FROM 
        muctieutietkiem 
    WHERE 
        NguoiDungID = ? AND TrangThai = 'Dang dien ra'
    ORDER BY 
        NgayKetThuc ASC 
    LIMIT 1
";
$stmt_goal = $conn->prepare($sql_goal);
if ($stmt_goal) {
    $stmt_goal->bind_param("i", $user_id);
    $stmt_goal->execute();
    $result_goal = $stmt_goal->get_result();
    $saving_goal = $result_goal->fetch_assoc();
    
    if ($saving_goal && $saving_goal['MucTieuSoTien'] > 0) {
        $progress_percent = min(100, round(($saving_goal['SoTienHienTai'] / $saving_goal['MucTieuSoTien']) * 100));
    }
    $stmt_goal->close();
}


// ==========================================================
// 3. LỊCH SỬ GIAO DỊCH GẦN ĐÂY
// ==========================================================

$recent_transactions = [];
$sql_trans = "
    SELECT 
        G.GhiChu, 
        G.SoTien, 
        D.Loai, 
        D.Ten
    FROM 
        giaodich G
    JOIN 
        danhmuc D ON G.DanhMucID = D.DanhMucID
    WHERE 
        G.NguoiDungID = ?
    ORDER BY 
        G.Ngay DESC, G.GiaoDichID DESC
    LIMIT 5
";
$stmt_trans = $conn->prepare($sql_trans);
if ($stmt_trans) {
    $stmt_trans->bind_param("i", $user_id);
    $stmt_trans->execute();
    $result_trans = $stmt_trans->get_result();
    while ($row = $result_trans->fetch_assoc()) {
        $recent_transactions[] = $row;
    }
    $stmt_trans->close();
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang Chủ - Mymeowney</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
/* CSS TỐI THIỂU CHO HIỂN THỊ */
body { font-family: 'Quicksand', sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; }
.container { padding: 20px; max-width: 900px; margin: 0 auto; }
.main-content { margin-top: 20px; }
h1, h2 { color: #333; }

/* Top Section */
.top-section-grid { display: grid; grid-template-columns: 1fr; gap: 20px; margin-bottom: 20px; }
@media (min-width: 768px) { .top-section-grid { grid-template-columns: 2fr 1fr; } .summary-horizontal-stack { display: flex; gap: 20px; } }
.balance-card { background: linear-gradient(45deg, #db7093 0%, #e68fa7 100%); color: white; padding: 25px; border-radius: 15px; box-shadow: 0 8px 15px rgba(219, 112, 147, 0.4); }
.balance-label { margin: 0 0 5px 0; font-size: 0.9rem; font-weight: 500; }
.current-balance { font-size: 2.2rem; margin: 0; font-weight: 700; }
.monthly-status { margin-top: 10px; font-size: 0.9rem; font-weight: 600; }

/* Summary Horizontal Stack */
.summary-horizontal-stack { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.summary-card { padding: 15px; border-radius: 12px; box-shadow: 0 4px 8px rgba(0,0,0,0.05); text-align: center; }
.summary-card.income { background-color: #e8f5e9; border: 1px solid #c8e6c9; color: #4CAF50; }
.summary-card.expense { background-color: #ffebee; border: 1px solid #ffcdd2; color: #F44336; }
.summary-card .icon { font-size: 1.2rem; margin-bottom: 5px; }
.summary-card p { margin: 0; font-size: 0.8rem; }
.summary-card .amount { font-size: 1.1rem; font-weight: 700; }

/* Bottom Section */
.bottom-section-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
@media (min-width: 768px) { .bottom-section-grid { grid-template-columns: 1fr 1fr; } }

/* Saving Progress Card */
.saving-progress-card { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
.saving-progress-card h2 { font-size: 1.2rem; margin-top: 0; }
.progress-details { display: flex; justify-content: space-between; margin-bottom: 5px; font-weight: 600; }
.progress-bar-container { background-color: #eee; border-radius: 10px; height: 10px; overflow: hidden; margin-bottom: 10px; }
.progress-bar { height: 100%; background-color: #4CAF50; transition: width 0.5s; }
.progress-link { display: block; text-align: right; font-size: 0.9rem; color: #db7093; text-decoration: none; font-weight: 600; }

/* Recent Transactions */
.recent-transactions { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
.recent-transactions h2 { font-size: 1.2rem; margin-top: 0; margin-bottom: 15px; }

/* Transaction Item */
.transaction-item { display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee; }
.transaction-item:last-child { border-bottom: none; }
.trans-icon { font-size: 1.1rem; margin-right: 15px; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; color: white; }
.transaction-item.income .trans-icon { background-color: #81c784; }
.transaction-item.expense .trans-icon { background-color: #e57373; }
.trans-details { flex-grow: 1; }
.trans-note { margin: 0; font-weight: 600; }
.trans-category { font-size: 0.8rem; color: #999; }
.trans-amount { font-weight: 700; font-size: 1rem; }
.transaction-item.income .trans-amount { color: #4CAF50; }
.transaction-item.expense .trans-amount { color: #F44336; }
.view-all-link { display: block; text-align: center; margin-top: 15px; font-weight: 600; color: #db7093; text-decoration: none; }

/* Navbar */
.bottom-navbar { position: fixed; bottom: 0; left: 0; right: 0; display: flex; justify-content: space-around; background-color: white; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); padding: 10px 0; }
.nav-item { color: #999; text-decoration: none; text-align: center; padding: 5px; display: flex; flex-direction: column; align-items: center; }
.nav-item.active { color: #db7093; }
.nav-item i { font-size: 1.4rem; }
.nav-item span { font-size: 0.75rem; margin-top: 3px; font-weight: 600; }
    </style>
</head>
<body>

    <div class="container">
        
        <h1 class="page-function-title">Tổng quan Tài chính</h1>

        <div class="main-content">
            
            <div class="top-section-grid">
                <div class="balance-card">
                    <p class="balance-label">Số dư hiện tại của **<?php echo htmlspecialchars($user['HoTen']); ?>**</p>
                    <strong class="current-balance"><?php echo format_currency($current_balance); ?></strong>
                    <p class="monthly-status">
                        <i class="<?php echo $balance_status_icon; ?>"></i> 
                        <?php echo number_format(abs($balance_change_percent), 1) . '%'; ?> 
                        <?php if ($balance_change_percent > 0): ?>Tăng so với tháng trước<?php elseif ($balance_change_percent < 0): ?>Giảm so với tháng trước<?php else: ?>Giữ nguyên so với tháng trước<?php endif; ?>
                    </p>
                </div>

                <div class="summary-horizontal-stack">
                    <div class="summary-card income">
                        <i class="fas fa-arrow-up icon"></i>
                        <p>Tổng Thu tháng này</p>
                        <strong class="amount">+ <?php echo format_currency($total_income_current_month); ?></strong>
                    </div>
                    <div class="summary-card expense">
                        <i class="fas fa-arrow-down icon"></i>
                        <p>Tổng Chi tháng này</p>
                        <strong class="amount">- <?php echo format_currency($total_expense_current_month); ?></strong>
                    </div>
                </div>
            </div>

            <div class="bottom-section-grid">
                <div class="saving-progress-card">
                    <h2>🎯 Mục tiêu Tiết kiệm Nhanh</h2>
                    <?php if ($saving_goal): ?>
                        <div class="progress-details">
                            <p class="goal-name">
                                Đã đạt: <?php echo format_currency($saving_goal['SoTienHienTai']); ?> / <?php echo format_currency($saving_goal['MucTieuSoTien']); ?>
                            </p>
                            <span class="progress-text"><?php echo $progress_percent; ?>% Đã đạt</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%;"></div>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #999;">Chưa có mục tiêu tiết kiệm nào đang diễn ra.</p>
                    <?php endif; ?>
                    <a href="tietkiem.html" class="progress-link">Xem tất cả mục tiêu <i class="fas fa-external-link-alt"></i></a>
                </div>

                <div class="recent-transactions">
                    <h2>Lịch sử Giao dịch Gần đây</h2>
                    
                    <?php if (empty($recent_transactions)): ?>
                        <p style="text-align: center; color: #999;">Không có giao dịch gần đây.</p>
                    <?php else: ?>
                        <?php foreach ($recent_transactions as $trans): 
                            $is_income = $trans['Loai'] == 'Thu';
                            $class = $is_income ? 'income' : 'expense';
                            $icon_class = $is_income ? 'fas fa-arrow-up' : 'fas fa-arrow-down';
                        ?>
                        <div class="transaction-item <?php echo $class; ?>">
                            <span class="trans-icon"><i class="<?php echo $icon_class; ?>"></i></span>
                            <div class="trans-details">
                                <p class="trans-note"><?php echo htmlspecialchars($trans['GhiChu']); ?></p>
                                <span class="trans-category"><?php echo htmlspecialchars($trans['Ten']); ?></span>
                            </div>
                            <span class="trans-amount">
                                <?php echo ($is_income ? '+ ' : '- ') . format_currency($trans['SoTien']); ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <a href="lich.html" class="view-all-link">Xem tất cả giao dịch</a>
                </div>
            </div>
            
        </div>
    </div>

<?php
// Tùy chọn: Chèn các file khác nếu tồn tại
if (file_exists(__DIR__ . '/sidebar.php')) include "sidebar.php";
if (file_exists(__DIR__ . '/footer.php')) include "footer.php";
?>

</body>
</html>
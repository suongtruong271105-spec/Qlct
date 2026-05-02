<?php
// FILE: reminders.php (Trang thông báo riêng)

// ===============================================
// PHẦN 1: THIẾT LẬP VÀ LOGIC XỬ LÝ DỮ LIỆU (PHP)
// ===============================================

include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();

session_start();
$userId = isset($_SESSION['NguoiDungID']) ? (int)$_SESSION['NguoiDungID'] : 1;

if (!$conn) {
    die("Lỗi: Không thể kết nối database.");
}

function formatCurrency($amount) {
    return number_format((float)$amount, 0, ',', '.') . 'đ';
}

// ============================================================
// 1. LOGIC: LẤY DANH SÁCH NỢ SẮP ĐẾN HẠN (NGÀY MAI)
// ============================================================
$sqlUpcoming = "
    SELECT KhoanNoID, SoTien, DoiTac, NgayDenHan
    FROM KhoanNo
    WHERE NguoiDungID = ? 
    AND TrangThai <> 'Da tra' 
    AND NgayDenHan = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
";

$upcomingDebts = [];
$stmt = $conn->prepare($sqlUpcoming);
if ($stmt) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $upcomingDebts[] = $r;
    }
    $stmt->close(); // Đóng statement 1
}

// ============================================================
// 2. LOGIC: KIỂM TRA VƯỢT HẠN MỨC CHI TIÊU
// ============================================================
$thang = date('m');
$nam = date('Y');
$ds_qua_han = []; // Mảng này chỉ chứa TÊN danh mục (String)

$sqlBudget = "SELECT h.HanMucID, d.Ten AS DanhMuc, h.SoTienHanMuc,
                IFNULL(SUM(g.SoTien),0) AS DaChi
        FROM hanmuc h
        JOIN danhmuc d ON h.DanhMucID = d.DanhMucID
        LEFT JOIN giaodich g 
               ON h.DanhMucID = g.DanhMucID 
               AND g.NguoiDungID = h.NguoiDungID
               AND MONTH(g.Ngay) = ? AND YEAR(g.Ngay) = ?
        WHERE h.NguoiDungID = ?
        GROUP BY h.HanMucID, d.Ten, h.SoTienHanMuc";

$stmt2 = $conn->prepare($sqlBudget);
if ($stmt2) {
    $stmt2->bind_param("iii", $thang, $nam, $userId);
    $stmt2->execute();
    $resultBudget = $stmt2->get_result();

    while($row = $resultBudget->fetch_assoc()){
        // Nếu đã chi lớn hơn hạn mức (và hạn mức > 0)
        if ($row['SoTienHanMuc'] > 0 && $row['DaChi'] > $row['SoTienHanMuc']) {
            // Chỉ lưu TÊN danh mục vào mảng
            $ds_qua_han[] = $row['DanhMuc'];
        }
    }
    $stmt2->close();
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Thông Báo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #ffe4ec; }
        
        
        /* CSS cho phần Cảnh Báo Hạn Mức (theo class bạn đặt) */
        .alert-box {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }
        .danger-alert {
            color:  #c62828;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .danger-alert i {
            font-size: 24px;
            margin-right: 15px;
        }

        /* CSS cho phần Nhắc Nợ */
        .alert-custom { padding: 20px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .alert-warning-custom { background-color: #fff3cd; border-color: #ffeeba; color: #856404; }
        .list-group-item { background-color: #fff; }
    </style>
</head>
<body>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="m-0">🔔 Thông Báo</h4>
        <a href="thuchireal.php" class="btn btn-secondary btn-sm">← Quay lại</a>
    </div>

   <?php if (!empty($ds_qua_han)): ?>
    <div class="alert-box danger-alert">
        <i class="fas fa-exclamation-triangle"></i>
        <span>
            <strong>Cảnh báo chi tiêu:</strong> 
            Bạn đã vượt quá hạn mức cho: 
            <strong><?= implode(', ', $ds_qua_han) ?></strong>.
            Hãy điều chỉnh lại nhé!
        </span>
    </div>
    <?php endif; ?>


    <?php if (empty($upcomingDebts)): ?>
        <div class="alert alert-success alert-custom">
            <h5 class="alert-heading">🎉 Tuyệt vời!</h5>
            <p>Không có khoản nợ nào sắp đến hạn vào ngày mai. Bạn đang quản lý tài chính rất tốt!</p>
        </div>
    <?php else: ?>
        <div class="alert alert-warning alert-custom alert-warning-custom">
        <p>Có <?= count($upcomingDebts) ?> khoản nợ cần thanh toán vào ngày mai (<?= date('d/m/Y', strtotime('+1 day')) ?>). Vui lòng kiểm tra và xử lý ngay!</p>
        </div>

        <ul class="list-group mt-3">
            <?php foreach ($upcomingDebts as $debt): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold"><?= htmlspecialchars($debt['DoiTac']) ?></span>
                        <div class="small text-muted">Đến hạn: <?= htmlspecialchars($debt['NgayDenHan']) ?></div>
                    </div>
                    <div class="text-end">
                        <span class="fw-bold text-danger"><?= formatCurrency($debt['SoTien']) ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php endif; ?>

</div>
</body>
</html>
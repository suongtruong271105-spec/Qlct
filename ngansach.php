<?php
 session_start();
  if (!isset($_SESSION['NguoiDungID'])){
    header('Location: Login.php');
    exit;
  }

include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();
$nguoidung_id = $_SESSION['NguoiDungID'];

// Giả sử user hiện tại lấy từ session
$thang = date('m'); // tháng hiện tại
$nam = date('Y');   // năm hiện tại

// Lấy hạn mức + tổng chi tiêu trong tháng hiện tại
$sql = "SELECT h.HanMucID, d.Ten AS DanhMuc, d.icon AS Icon, h.SoTienHanMuc,
               IFNULL(SUM(g.SoTien),0) AS DaChi
        FROM hanmuc h
        JOIN danhmuc d ON h.DanhMucID = d.DanhMucID
        LEFT JOIN giaodich g 
               ON h.DanhMucID = g.DanhMucID 
               AND g.NguoiDungID = h.NguoiDungID
               AND MONTH(g.Ngay) = ? AND YEAR(g.Ngay) = ?
        WHERE h.NguoiDungID = ?
        GROUP BY h.HanMucID, d.Ten, d.icon, h.SoTienHanMuc";

$stmt = $db->getConnection()->prepare($sql);
$stmt->bind_param("iii", $thang, $nam, $nguoidung_id);
$stmt->execute();
$result = $stmt->get_result();

$budgets = [];
$totalHanMuc = 0;
$totalDaChi = 0;



while($row = $result->fetch_assoc()){
    $percent = $row['DaChi'] / $row['SoTienHanMuc'] * 100;
    $row['percent'] = min(100, $percent); // max 100%
    
    if($percent > 100){
        $row['class'] = 'danger';
       
    } elseif($percent >= 70){
        $row['class'] = 'warning';
    } else {
        $row['class'] = 'safe';
    }

    $budgets[] = $row;

    $totalHanMuc += $row['SoTienHanMuc'];
    $totalDaChi += $row['DaChi'];
}

$stmt->close();

// Tính % tổng ngân sách
$totalPercent = $totalHanMuc ? round($totalDaChi / $totalHanMuc * 100) : 0;

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ngân sách - Mymeowney</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/ngansach.css"> 
    <style>
        .modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(219, 112, 147, 0.25);
    backdrop-filter: blur(3px);
    justify-content: center;
    align-items: center;
    z-index: 2000;
}

/* ========== MODAL BOX ========== */
.modal-content {
    background: #fff;
    width: 520px;
    max-height: 80vh;
    overflow-y: auto;
    padding: 25px 30px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    animation: popIn 0.25s ease-out;
}

.modal-content h2 {
    color: #db7093;
    margin-bottom: 20px;
    text-align: center;
    font-size: 24px;
}

/* ========== TABLE ========== */
.edit-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.edit-table th {
    background: #db7093;
    color: white;
    padding: 10px;
    border-radius: 6px 6px 0 0;
    font-size: 15px;
}

.edit-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #f2c1d1;
}

/* Input số */
.edit-table input[type="number"] {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #db7093;
    border-radius: 8px;
    outline: none;
    transition: 0.25s;
}

.edit-table input[type="number"]:focus {
    border-color: #c75d82;
    box-shadow: 0 0 6px rgba(219, 112, 147, 0.5);
}

/* Checkbox */
.edit-table input[type="checkbox"] {
    transform: scale(1.3);
    accent-color: #db7093;
}

/* ========== BUTTONS ========== */
.save-btn,
.close-btn {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    font-weight: bold;
    cursor: pointer;
    font-size: 15px;
    margin-right: 10px;
    transition: 0.25s;
}

/* Nút Lưu */
.save-btn {
    background: #db7093;
    color: white;
}

.save-btn:hover {
    background: #c75d82;
}

/* Nút Hủy */
.close-btn {
    background: #f2f2f2;
    color: #555;
}

.close-btn:hover {
    background: #e5e5e5;
}

/* ========== ANIMATION ========== */
@keyframes popIn {
    from {
        opacity: 0;
        transform: scale(0.93);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}



    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="container">
    
    <div class="header">
        <div class="header-main header-with-logo">
            <div class="main-header-logo-container">
                <span class="main-logo-text">Mymeowney</span>
            </div>
            <a href="hanmuc.php" class="quick-action-btn add-budget-btn">
                 <i class="fas fa-plus"></i> Hạn mức mới
            </a>
        </div>
    </div>
    
    <h1 class="page-function-title">Ngân sách Tháng <?= $thang ?> 📝</h1>

    <div class="main-content">
        
        <div class="budget-overview-card">
             <p class="budget-label">Ngân sách đặt ra</p>
    <strong class="total-amount"><?= number_format($totalHanMuc) ?> ₫</strong>
            <p class="budget-label">Ngân sách còn lại</p>
            <strong class="remaining-amount"><?= number_format($totalHanMuc - $totalDaChi) ?> ₫</strong>
            <p class="budget-status">
                Đã chi tiêu <?= $totalPercent ?>% tổng hạn mức
            </p>
             <a href="#" class="edit-budget-btn">
                     <i class="fas fa-pencil-alt"></i> Chỉnh sửa Hạn mức
                </a>
        </div>
<!-- Popup Chỉnh sửa Hạn mức -->
<div id="editBudgetModal" class="modal">
    <div class="modal-content">
        <h2>Chỉnh sửa hạn mức</h2>

        <form method="POST" action="edit_hanmuc.php">
            <table class="edit-table">
                <tr>
                    <th>Danh mục</th>
                    <th>Hạn mức</th>
                    <th>Xóa</th>
                </tr>

                <?php foreach($budgets as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['DanhMuc']) ?></td>
                    <td><input type="number" name="hanmuc[<?= $b['HanMucID'] ?>]" 
                               value="<?= $b['SoTienHanMuc'] ?>" required>
                    </td>
                    <td style="text-align:center;">
                        <input type="checkbox" name="delete[]" value="<?= $b['HanMucID'] ?>">
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <button type="submit" class="save-btn">Lưu thay đổi</button>
            <button type="button" class="close-btn" onclick="closeEditModal()">Hủy</button>
        </form>
    </div>
</div>


        <div class="budget-list-section">
            <h2>Hạn mức Chi tiêu Cá nhân</h2>
            
            <?php foreach($budgets as $b): ?>
            <div class="budget-item <?= $b['class'] ?>">
                <span class="category-icon"><i class="fas <?= $b['Icon'] ?>"></i></span>
                <div class="budget-details">
                    <p class="category-name"><?= htmlspecialchars($b['DanhMuc']) ?></p>
                    <span class="spent-status">
                        Đã chi <?= number_format($b['DaChi']) ?> ₫ / <?= number_format($b['SoTienHanMuc']) ?> ₫
                    </span>
                </div>
                <div class="progress-info">
                    <span class="progress-percent"><?= round($b['percent']) ?>%</span>
                    <div class="progress-bar-container">
                        <div class="progress-bar" style="width: <?= $b['percent'] ?>%;"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

        </div>
        
    </div>
</div>
<script>
const modal = document.getElementById("editBudgetModal");
const editBtn = document.querySelector(".edit-budget-btn");

editBtn.addEventListener("click", function (e) {
    e.preventDefault();
    modal.style.display = "flex";
});

function closeEditModal() {
    modal.style.display = "none";
}
</script>


<?php include 'footer.php'; ?>

</body>
</html>

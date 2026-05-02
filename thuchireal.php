<?php
session_start(); // <--- DÒNG QUAN TRỌNG NHẤT: Khởi động session

// Kiểm tra: Nếu chưa đăng nhập (chưa có session id) thì đuổi về trang login
if (!isset($_SESSION['NguoiDungID'])) {
    header("Location: dangnhap.php"); 
    exit();
}
include_once 'Connect/database.php';

$db=new Database();
$thu="select *from danhmuc where loai='Thu'";
$chi="select *from danhmuc where loai='Chi'";
$ds_chi = $db->select($chi); 
$ds_thu = $db->select($thu); 

// ----------------------------------------------------
// KHAI BÁO BIẾN CHUNG
// ----------------------------------------------------
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'chi';
date_default_timezone_set("Asia/Ho_Chi_Minh");

// Thiết lập biến cho giao diện
$main_title = ($tab == 'chi') ? 'Thêm Chi Tiêu' : 'Thêm Thu Nhập';
$save_button_text = ($tab == 'chi') ? 'Nhập khoản chi' : 'Nhập khoản thu';
$amount_label = ($tab == 'chi') ? 'Số tiền chi' : 'Số tiền thu';




if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // START: CHUYỂN ĐỔI ĐỊNH DẠNG NGÀY TỪ DD/MM/YYYY SANG YYYY-MM-DD
    $ngay_raw = isset($_POST['ngay']) ? $_POST['ngay'] : '';
    $parts = explode('/', $ngay_raw);
    if (count($parts) == 3) {
        $ngay = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
    } else {
        $ngay = $ngay_raw;
    }
    // END: CHUYỂN ĐỔI

     $ghichu = isset($_POST['ghichu']) ? $_POST['ghichu'] : ''; 
     $sotien = isset($_POST['sotien']) ? $_POST['sotien'] : '';
    $danhmuc_id = isset($_POST['danhmuc_id']) ? $_POST['danhmuc_id'] : ''; 
     

        // ----------------------------------------------------
        // XỬ LÝ LƯU GIAO DỊCH (FORM CHÍNH)
        // ----------------------------------------------------
        
      
        if(empty($sotien) || empty($danhmuc_id)) 
        { echo "<script>alert('Vui lòng nhập đầy đủ dữ liệu!');</script>"; exit; } 
        
        $sqlLoai = "SELECT Loai FROM danhmuc WHERE DanhMucID = $danhmuc_id";
        $resultLoai = $db->select($sqlLoai);
        if($resultLoai) {
            $rowLoai = $resultLoai->fetch_assoc(); 
            $loai = $rowLoai['Loai']; 
        } else { 
            $loai = 'Chi'; 
        } 
        
      
        $nguoidung_id = $_SESSION['NguoiDungID']; 
 

    $sqlInsert = "INSERT INTO giaodich (NguoiDungID, DanhMucID, SoTien, Ngay, GhiChu) 
                  VALUES ($nguoidung_id, $danhmuc_id, $sotien, '$ngay', '$ghichu')";
        if($db->insert($sqlInsert)) 
        { echo "<script>alert('Lưu giao dịch thành công!'); 
        window.location.href='thuchireal.php?tab=$tab';</script>"; }
         else { echo "Lỗi: "; } 
    }

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý thu chi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"> 

 <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="CSS\thuchireal.css"> 
    <style>
        
        
        /* Cải thiện hiển thị Icon trong Category Grid (Form chính) */
        .category-label .icon {
            font-size: 1.8rem; 
            color: var(--primary-color);
            margin-bottom: 8px; 
            font-family: 'Font Awesome 5 Free', 'Font Awesome 6 Free', sans-serif; 
            font-weight: 900; 
        }

        
    </style>
</head>
<body>
    <?php include 'sidebar.php' ; ?>
    <div class="container">
        
    <form method="post" action="" class="formchi">

        <div class="tab">
            <a href="?tab=chi" class="<?= $tab=='chi'?'active':'' ?>">Tiền Chi</a>
            <a href="?tab=thu" class="<?= $tab=='thu'?'active':'' ?>">Tiền Thu</a>
        </div>

    <?php if ($tab=='chi'): ?>
                <label>Ngày</label>
                <input type="text" name="ngay" value="<?= date('d/m/Y'); ?>">

                <label>Ghi chú</label>
                <textarea name="ghichu" placeholder="Nhập ghi chú..."></textarea>

                <label>Tiền chi</label>
                <div style="position: relative;">
                    <input type="text" name="sotien" placeholder="0" style="padding-right: 25px;">
                    <span style="position: absolute; right: 10px; top: 10px; color: #555; font-weight: bold;">₫</span>
                </div>

                <div class="category-header">
                    <label>Danh mục</label>
                   
                </div>
            
            <div class="category-section">
        <div class="category-grid">
            <?php 
            if ($ds_chi) { $ds_chi->data_seek(0); } 
            while ($row = $ds_chi->fetch_assoc()): 
            ?>
                <div class="category-item">
                    
                    <input type="radio" name="danhmuc_id" 
        id="chi-<?= $row['DanhMucID']; ?>"
        value="<?= $row['DanhMucID']; ?>"
        required>

                    <label for="chi-<?= $row['DanhMucID']; ?>" class="category-label">
                        <i class="fas <?= $row['icon']; ?> icon"></i>
                        <span><?= $row['Ten']; ?></span>
                    </label>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    <div class="action-buttons">
                    <button type="submit" class="save-btn expense-save-btn">
                        Nhập khoản chi
                    </button>
                </div>
            
    <?php endif; ?>

    <?php if ($tab=='thu'): ?>
    <label>Ngày</label>
                <input type="text" name="ngay" value="<?= date('d/m/Y'); ?>">

                <label>Ghi chú</label>
            <textarea name="ghichu" placeholder="Nhập ghi chú..."></textarea>
                <label>Tiền thu</label>
            <div style="position: relative;">
                <input type="text" name="sotien" placeholder="0" style="padding-right: 25px;">
                <span style="position: absolute; right: 10px; top: 10px; color: #555; font-weight: bold;">₫</span>
            </div>
                
                <div class="category-header">
                    <label>Danh mục</label>
                    
                </div>
    <div class="category-section">
        <div class="category-grid">
            <?php 
            if ($ds_thu) { $ds_thu->data_seek(0); }
            while ($row = $ds_thu->fetch_assoc()): 
            ?>
                <div class="category-item">
                    <input type="radio" name="danhmuc_id" 
        id="thu-<?= $row['DanhMucID']; ?>"
        value="<?= $row['DanhMucID']; ?>"
        required>

                    
                    <label for="thu-<?= $row['DanhMucID']; ?>" class="category-label">
                        <i class="fas <?= $row['icon']; ?> icon"></i>
                        <span><?= $row['Ten']; ?></span>
                    </label>
                </div>
            <?php endwhile; ?>
        </div>
    </div>


            <div class="action-buttons">
                    <button type="submit" class="save-btn expense-save-btn">
                        Nhập khoản thu 
                    </button>
                </div>
    
    <?php endif; ?>
    </form>
    </div>
    
   
   
    <?php  include 'footer.php' ?>
</body>
</html>
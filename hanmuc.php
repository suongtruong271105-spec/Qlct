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
// Lấy danh mục loại 'Chi'
$sql_danhmuc = "SELECT * FROM danhmuc WHERE loai='Chi'";
$ds_dm = $db->select($sql_danhmuc);

// Xử lý form khi submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $danhmuc_id = intval($_POST['danhmuc_id']);
    $sotien = floatval($_POST['sotien']);
    $thang = str_pad(intval($_POST['thang']), 2, '0', STR_PAD_LEFT); // luôn 2 chữ số
    $nam = intval($_POST['nam']);
    $thoigian = $nam . '-' . $thang; // tạo dạng YYYY-MM

    // Giả sử người dùng hiện tại ID = 1, bạn có thể thay bằng session
    // $nguoidung_id = 1;

    // Kiểm tra dữ liệu cơ bản
    if ($danhmuc_id <= 0 || $sotien <= 0) {
        echo "<p style='color:red'>Vui lòng nhập đầy đủ thông tin hợp lệ!</p>";
    } else {
    // Chuẩn bị câu lệnh INSERT
  
            $sql = "INSERT INTO hanmuc (NguoiDungID, DanhMucID, SoTienHanMuc, Thang) 
        VALUES (?, ?, ?, ?)";

    
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->bind_param("iids", $nguoidung_id, $danhmuc_id, $sotien, $thoigian);
header("Location: ngansach.php");
    if (!$stmt->execute()) {
        // Chỉ hiển thị lỗi nếu có
        echo "<p style='color:red'>Lỗi: " . $stmt->error . "</p>";
    }

    $stmt->close();
}

}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Thêm hạn mức</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="CSS\hanmuc.css">
</head>
<body>

<h2>Thêm Hạn Mức Chi</h2>

<form method="POST" action="">
    
    <label>Danh mục</label>
    <select name="danhmuc_id" required>
        <option value="">-- Chọn danh mục --</option>
        <?php
        // Reset result pointer vì đã fetch trước đó
        $ds_dm->data_seek(0);
        while($row = $ds_dm->fetch_assoc()): ?>
            <option value="<?= $row['DanhMucID'] ?>">
                <?= $row['Ten'] ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label>Số tiền hạn mức</label>
    <input type="text" name="sotien" required placeholder="VD: 3000000">

    <label>Tháng</label>
    <input type="number" name="thang" value="<?= date('m') ?>" min="1" max="12">

    <label>Năm</label>
    <input type="number" name="nam" value="<?= date('Y') ?>" min="2000" max="2100">

    <button type="submit">Lưu Hạn Mức</button>

</form>

</body>
</html>

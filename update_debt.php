<?php
// FILE: update_debt.php (Hoàn nguyên: Chỉ cập nhật trạng thái, không xóa)
include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();

session_start();
$userId = (int)($_SESSION['NguoiDungID'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['KhoanNoID'])) {
    
    $khoanNoID = intval($_POST['KhoanNoID']);
    $soTien = floatval($_POST['SoTien']);
    $doiTac = $_POST['DoiTac'];
    $ngayBatDau = $_POST['NgayBatDau'];
    $ngayDenHan = $_POST['NgayDenHan'];
    $trangThai = $_POST['TrangThai'];
    
    $validStatuses = ['Chua tra', 'Da tra', 'Tre han'];
    if (!in_array($trangThai, $validStatuses)) {
        header("Location: edit_debt.php?id=" . $khoanNoID . "&error=invalidstatus");
        exit();
    }

    // Thực hiện UPDATE trạng thái và thông tin khác
    $sqlUpdate = "UPDATE KhoanNo 
                  SET SoTien = ?, DoiTac = ?, NgayBatDau = ?, NgayDenHan = ?, TrangThai = ?
                  WHERE KhoanNoID = ? AND NguoiDungID = ?";

    $stmt = $conn->prepare($sqlUpdate);
    
    if ($stmt) {
        $stmt->bind_param("dssssii", $soTien, $doiTac, $ngayBatDau, $ngayDenHan, $trangThai, $khoanNoID, $userId);
        
        if ($stmt->execute()) {
            header("Location: no.php?success=updated");
            exit();
        }
    }
    
    error_log("Operation failed on debt ID " . $khoanNoID . ": " . $conn->error);
    header("Location: no.php?error=operationfail");
    exit();
}

header("Location: no.php");
exit();
?>
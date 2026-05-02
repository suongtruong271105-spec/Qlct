<?php
include 'Connect/database.php';
$db = new Database();
$conn = $db->getConnection();

$updateList = $_POST['hanmuc'] ?? [];
$deleteList = $_POST['delete'] ?? [];

// 1. XÓA HẠN MỨC
if (!empty($deleteList)) {
    $ids = implode(",", array_map('intval', $deleteList));
    $conn->query("DELETE FROM hanmuc WHERE HanMucID IN ($ids)");
}

// 2. CẬP NHẬT HẠN MỨC
$stmt = $conn->prepare("UPDATE hanmuc SET SoTienHanMuc = ? WHERE HanMucID = ?");

foreach ($updateList as $id => $soTien) {
    // bỏ qua những mục đã xóa
    if (in_array($id, $deleteList)) continue;

    $stmt->bind_param("ii", $soTien, $id);
    $stmt->execute();
}

$stmt->close();

header("Location: ngansach.php?updated=1");
exit;
?>

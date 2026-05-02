<?php
session_start();
session_unset(); // xóa tất cả session
session_destroy(); // hủy session
header("Location: dangnhap.php"); // chuyển về trang đăng nhập
exit();
?>

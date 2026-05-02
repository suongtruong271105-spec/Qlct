<?php
session_start();
include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password']; 

    if (empty($email) || empty($password)) {
        echo "<script>alert('Vui lòng nhập đầy đủ Email và Mật khẩu!');</script>";
    } else {

        // 1. Sửa Truy vấn Database: THÊM VaiTro vào SELECT
        $sql = "SELECT NguoiDungID, HoTen, Email, MatKhauHash, VaiTro FROM nguoidung WHERE Email = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt === false) {
            die("Lỗi chuẩn bị câu lệnh: " . $conn->error);
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 0) {
            echo "<script>alert('Email không tồn tại!');</script>";
        } else {

            $row = $result->fetch_assoc();
            $hashed_password = $row['MatKhauHash']; 
            $login_success = false;

            // ==========================================================
            // LOGIC KIỂM TRA MẬT KHẨU
            // ... (Logic này giữ nguyên)
            if (password_verify($password, $hashed_password)) {
                $login_success = true;
            } 
            elseif (
                strpos($hashed_password, 'hash') === 0 &&
                $password == $hashed_password 
            ) {
                $login_success = true;
            }
            // ==========================================================


            if ($login_success) {

                // Đăng nhập thành công: Lưu Session và chuyển hướng
                $_SESSION['NguoiDungID'] = $row['NguoiDungID'];
                $_SESSION['HoTen'] = $row['HoTen'];
                $_SESSION['Email'] = $row['Email'];
                
                // 2. LƯU BIẾN VAI TRÒ VÀO SESSION
                $_SESSION['VaiTro'] = $row['VaiTro'];

                echo "<script>
                        alert('Đăng nhập thành công!');
                        window.location='thuchireal.php';
                      </script>";
                $stmt->close();
                exit();

            } else {
                echo "<script>alert('Sai mật khẩu!');</script>";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập - Mymeowney</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
/* Giữ nguyên CSS */
body {
    margin: 0;
    font-family: 'Quicksand', sans-serif;
    background: linear-gradient(135deg, #fce4ec, #f8bbd0);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    overflow: hidden;
    position: relative;
}
.container {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    padding: 40px 30px;
    border-radius: 25px;
    width: 100%;
    max-width: 400px;
    text-align: center;
}
input {
    width: calc(100% - 24px);
    padding: 14px 12px;
    margin: 12px 0;
    border: none;
    border-radius: 15px;
    background: #fff0f5;
}
button {
    width: 100%;
    padding: 15px;
    margin-top: 25px;
    background: linear-gradient(45deg, #db7093, #e68fa7);
    color: white;
    border: none;
    border-radius: 15px;
    font-size: 1.1rem;
    cursor: pointer;
}
.password-container {
    position: relative;
}
.password-container input {
    width: calc(100% - 40px);
}
.toggle-password {
    position: absolute;
    top: 50%;
    right: 15px;
    cursor: pointer;
}
  </style>
</head>
<body>

  <div class="container">
    <h1>Đăng nhập</h1>

    <form action="" method="POST">
      <input type="email" name="email" placeholder="Email" required>

      <div class="password-container">
        <input type="password" name="password" id="passwordInput" placeholder="Mật khẩu" required>
        <span class="toggle-password" onclick="togglePasswordVisibility()">
          <i class="fas fa-eye"></i>
        </span>
      </div>

      <button type="submit">Đăng nhập</button>
    </form>

    <p>Chưa có tài khoản? <a href="dangky.php">Đăng ký</a></p>
  </div>

<script>
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('passwordInput');
    const toggleIcon = document.querySelector('.toggle-password i');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

</body>
</html>
<?php
include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);

    // Kiểm tra mật khẩu xác nhận
    if ($password !== $confirm) {
        echo "<script>alert('Mật khẩu xác nhận không trùng khớp'); history.back();</script>";
        exit();
    }

    // ==============================
    // KIỂM TRA MẬT KHẨU MẠNH
    // ==============================
    $uppercase    = preg_match('@[A-Z]@', $password);
    $lowercase    = preg_match('@[a-z]@', $password);
    $number       = preg_match('@[0-9]@', $password);
    $specialChars = preg_match('@[^\w]@', $password);

    if (!$uppercase || !$lowercase || !$number || !$specialChars || strlen($password) < 8) {
        echo "<script>
                alert('Mật khẩu phải có ít nhất 8 ký tự, gồm chữ HOA, chữ thường, số và ký tự đặc biệt!');
                history.back();
              </script>";
        exit();
    }

    // Kiểm tra email tồn tại
    $check = $conn->query("SELECT * FROM nguoidung WHERE Email='$email'");
    if ($check && $check->num_rows > 0) {
        echo "<script>alert('Email đã tồn tại!'); history.back();</script>";
        exit();
    }

    // Hash mật khẩu
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // Lưu vào database
    $sql = "INSERT INTO nguoidung (HoTen, Email, MatKhauHash)
            VALUES ('$fullname', '$email', '$hashed')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>
                alert('Đăng ký thành công!');
                window.location='dangnhap.php';
              </script>";
        exit();
    } else {
        echo "<script>alert('Lỗi SQL: " . $conn->error . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng ký - MyBudget</title>
  <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
body {
    margin: 0;
    font-family: 'Quicksand', sans-serif;
    background: linear-gradient(135deg, #fce4ec, #f8bbd0);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.container {
    background: rgba(255, 255, 255, 0.9);
    padding: 40px 30px;
    border-radius: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    width: 90%;
    max-width: 400px;
    text-align: center;
}

h1 {
    margin-bottom: 25px;
    color: #db7093;
    font-size: 2rem;
}

/* Giữ nguyên input ban đầu của bạn */
input {
    width: calc(100% - 20px);
    padding: 14px 10px;
    margin: 12px 0;
    border: none;
    border-radius: 12px;
    background: #fff0f5;
    transition: 0.3s;
}

input:focus {
    background: #ffe6f2;
    box-shadow: 0 0 0 2px #db7093;
    outline: none;
}

/* Nhóm dành riêng cho ô có icon mắt */
.input-group {
    position: relative;
}

.eye-btn {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 18px;
    color: #db7093;
}

button {
    width: 100%;
    padding: 15px;
    background: linear-gradient(45deg, #db7093, #e68fa7);
    color: white;
    border: none;
    border-radius: 15px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
}

button:hover {
    opacity: .9;
}

p {
    margin-top: 15px;
    color: #666;
}

a {
    color: #db7093;
    font-weight: 600;
    text-decoration: none;
}
</style>
</head>

<body>
  <div class="container">
    <h1>Đăng ký tài khoản</h1>

    <form action="" method="POST">

      <!-- Giữ nguyên input họ tên & email -->
      <input type="text" name="fullname" placeholder="Họ tên" required>
      <input type="email" name="email" placeholder="Email" required>

      <!-- Thêm mắt vào mật khẩu -->
      <div class="input-group">
        <input type="password" name="password" id="password" placeholder="Mật khẩu" required>
        <span class="eye-btn" onclick="togglePass('password', this)">👁</span>
      </div>

      <div class="input-group">
        <input type="password" name="confirm" id="confirm" placeholder="Xác nhận mật khẩu" required>
        <span class="eye-btn" onclick="togglePass('confirm', this)">👁</span>
      </div>

      <button type="submit">Đăng ký</button>
    </form>

    <p>Đã có tài khoản? <a href="dangnhap.php">Đăng nhập</a></p>
  </div>

<script>
function togglePass(id, el) {
    const input = document.getElementById(id);
    if (input.type === "password") {
        input.type = "text";
        el.textContent = "🙈";
    } else {
        input.type = "password";
        el.textContent = "👁";
    }
}
</script>

</body>
</html>

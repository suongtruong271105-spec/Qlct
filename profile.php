<?php
session_start();
require_once 'Connect/database.php';

// Khởi tạo và kết nối
$db = new Database();
$conn = $db->getConnection(); 

if (!isset($_SESSION['NguoiDungID'])) {
    header("Location: dangnhap.php");
    exit();
}

$nguoidung_id = $_SESSION['NguoiDungID'];
$message = "";

// --- XỬ LÝ CẬP NHẬT ---
if (isset($_POST['btn_save'])) {
    $ho_ten = trim($_POST['ho_ten']);
    $email = trim($_POST['email']);
    $pass_old = $_POST['pass_old'];
    $pass_new = $_POST['pass_new'];

    // 1. Cập nhật thông tin cơ bản trước
    $sql = "UPDATE nguoidung SET HoTen = ?, Email = ? WHERE NguoiDungID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $ho_ten, $email, $nguoidung_id);
    
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>Đã lưu thông tin!</div>";
        $_SESSION['HoTen'] = $ho_ten;

        // 2. Nếu có nhập mật khẩu mới thì xử lý tiếp
        if (!empty($pass_new)) {
            // Lấy mật khẩu cũ trong DB ra check
            $sql_check = "SELECT MatKhauHash FROM nguoidung WHERE NguoiDungID = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("i", $nguoidung_id);
            $stmt_check->execute();
            $user_current = $stmt_check->get_result()->fetch_assoc();
            
            $db_pass = $user_current['MatKhauHash'];
            $check_ok = false;

            // --- ĐOẠN SỬA: Kiểm tra 2 trường hợp ---
            if (password_verify($pass_old, $db_pass)) {
                $check_ok = true; // Trường hợp 1: Mật khẩu trong DB là mã hóa chuẩn
            } elseif ($pass_old === $db_pass) {
                $check_ok = true; // Trường hợp 2: Mật khẩu trong DB là chữ thường (giống login.php)
            }
            // ----------------------------------------

            if ($check_ok) {
                // Mật khẩu cũ đúng -> Mã hóa mật khẩu MỚI thật an toàn
                $new_hash = password_hash($pass_new, PASSWORD_DEFAULT);
                
                $sql_pass = "UPDATE nguoidung SET MatKhauHash = ? WHERE NguoiDungID = ?";
                $stmt_pass = $conn->prepare($sql_pass);
                $stmt_pass->bind_param("si", $new_hash, $nguoidung_id);
                
                if ($stmt_pass->execute()) {
                    $message .= "<div class='alert alert-success'>Đổi mật khẩu thành công!</div>";
                }
            } else {
                $message .= "<div class='alert alert-danger'>Mật khẩu cũ không đúng.</div>";
            }
        }
       



    } else {
        $message = "<div class='alert alert-danger'>Lỗi: " . $stmt->error . "</div>";
    }
}

// Lấy thông tin hiển thị
$sql_get = "SELECT * FROM nguoidung WHERE NguoiDungID = ?";
$stmt = $conn->prepare($sql_get);
$stmt->bind_param("i", $nguoidung_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$vai_tro_text = ($user['VaiTro'] == 1) ? "Quản trị viên" : "Thành viên";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ Sơ Cá Nhân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="CSS\profile.css">
 
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-5">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="fas fa-heart me-2"></i>My Profile</a>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text text-white me-3 d-none d-md-block">Xin chào, <?php echo htmlspecialchars($user['HoTen']); ?></span>
            <a class="btn btn-light btn-sm text-custom fw-bold" href="thuchireal.php">Trang chủ</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        
        <div class="col-md-4 mb-4">
            <div class="card profile-card h-100">
                <div class="avatar-box">
                    <div class="avatar-icon-wrapper">
                        <i class="fas fa-user"></i>
                    </div>
                    <h5 class="mt-3 fw-bold"><?php echo htmlspecialchars($user['HoTen']); ?></h5>
                    <span class="badge badge-role mt-1"><?php echo $vai_tro_text; ?></span>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item border-0 ps-0">
                            <i class="fas fa-id-card me-2 text-custom"></i> 
                            <span class="text-muted">ID:</span> #<?php echo $user['NguoiDungID']; ?>
                        </li>
                        <li class="list-group-item border-0 ps-0">
                            <i class="fas fa-envelope me-2 text-custom"></i> 
                            <span class="text-muted">Email:</span> <?php echo htmlspecialchars($user['Email']); ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="card profile-card h-100">
                <div class="card-header bg-white py-3 border-bottom-0">
                    <h4 class="mb-0 text-custom fw-bold"><i class="fas fa-user-edit me-2"></i>Chỉnh sửa thông tin</h4>
                </div>
                <div class="card-body p-4 pt-0">
                    
                    <?php if ($message) echo $message; ?>

                    <form method="POST" action="">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-bold text-muted">Họ và tên</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-custom"><i class="fas fa-user"></i></span>
                                    <input type="text" name="ho_ten" class="form-control border-start-0 ps-0" value="<?php echo htmlspecialchars($user['HoTen']); ?>" required>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold text-muted">Email (Tài khoản)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-custom"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control border-start-0 ps-0" value="<?php echo htmlspecialchars($user['Email']); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3 mt-4 p-3 rounded border border-light bg-light">
                            <button class="btn btn-outline-secondary btn-sm mb-2 w-100 text-start" type="button" data-bs-toggle="collapse" data-bs-target="#doiMatKhauArea">
                                <i class="fas fa-key me-2"></i> Muốn đổi mật khẩu? Nhấn vào đây
                            </button>
                            
                            <div class="collapse" id="doiMatKhauArea">
                                <div class="mt-3">
                                    <label class="form-label text-muted small">Mật khẩu cũ</label>
                                    <input type="password" name="pass_old" class="form-control mb-2" placeholder="Nhập mật khẩu hiện tại để xác nhận">
                                    
                                    <label class="form-label text-muted small">Mật khẩu mới</label>
                                    <input type="password" name="pass_new" class="form-control" placeholder="Nhập mật khẩu mới">
                                </div>
                            </div>
                        </div>
                        </div>

                        <div class="mt-4 text-end">
                            <button type="submit" name="btn_save" class="btn btn-primary px-5 shadow-sm">
                                <i class="fas fa-save me-2"></i> Lưu thay đổi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
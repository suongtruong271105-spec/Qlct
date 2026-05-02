<?php
// FILE: admin_blog.php - Chỉ còn chức năng SỬA và XÓA

// 1. Cấu hình & Bảo mật
session_start();
// Yêu cầu: Phải đăng nhập và phải là Admin (VaiTro = 1)
if (!isset($_SESSION['NguoiDungID']) || ($_SESSION['VaiTro'] ?? 0) != 1) {
    header("Location: dangnhap.php");
    exit();
}

// 2. Kết nối Database
include "Connect/database.php";
$db = new Database();
$conn = $db->getConnection();

if (!$conn) {
    die("❌ Lỗi: Không thể kết nối database.");
}

// Định nghĩa BlogID đang được chỉnh sửa (nếu có)
$editBlogID = (int)($_GET['edit_id'] ?? 0);
$currentEditPost = null; // Biến lưu dữ liệu bài viết đang sửa

// Hàm tiện ích: Định dạng ngày tháng
function format_date($date) {
    return date('d/m/Y', strtotime($date));
}

// Hàm tiện ích để thực thi Prepared Statements
function execute_prepared_statement($conn, $sql, $params, $types) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param($types, ...$params); 
    $stmt->execute();
    return $stmt;
}


// ===========================================
// 4. XỬ LÝ CRUD (CHỈ SỬA VÀ XÓA)
// ===========================================

// --- XỬ LÝ XÓA (Sử dụng GET và Confirmation) ---
if (isset($_GET['delete_id'])) {
    $blogID = (int)$_GET['delete_id'];
    
    $sqlDelete = "DELETE FROM blog WHERE BlogID = ?";
    $stmt = execute_prepared_statement($conn, $sqlDelete, [$blogID], "i");

    if ($stmt && $stmt->affected_rows > 0) {
        $message = "Xóa bài viết thành công!";
    } else {
        $message = "Lỗi: Không thể xóa bài viết.";
    }
    header("Location: admin_blog.php?msg=" . urlencode($message));
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- XỬ LÝ SỬA (UPDATE) ---
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $blogID = $_POST['edit_blog_id'];
        $tieuDe = trim($_POST['edit_tieu_de']);
        $noiDung = $_POST['edit_noi_dung'];
        
        $sqlUpdate = "UPDATE blog SET TieuDe = ?, NoiDung = ? WHERE BlogID = ?";
        
        $stmt = execute_prepared_statement($conn, $sqlUpdate, [$tieuDe, $noiDung, $blogID], "ssi");
        
        if ($stmt && $stmt->affected_rows > 0) {
            $message = "Cập nhật bài viết thành công!";
        } else {
            $message = "Lỗi: Không có thay đổi hoặc BlogID không hợp lệ.";
        }
    }
    // Gửi lại trang sau khi POST
    header("Location: admin_blog.php?msg=" . urlencode($message));
    exit();
}

// 3. Lấy dữ liệu Blog
$sqlBlog = "
    SELECT b.BlogID, b.TieuDe, b.NoiDung, b.NgayDang, n.HoTen AS TacGia
    FROM blog b
    JOIN nguoidung n ON b.NguoiDungID = n.NguoiDungID
    ORDER BY b.NgayDang DESC
";
$stmt = $conn->prepare($sqlBlog);
$stmt->execute();
$result = $stmt->get_result();
$blogs = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();


// Lấy dữ liệu bài viết đang sửa (Nếu editBlogID > 0)
if ($editBlogID > 0) {
    $sqlEdit = "SELECT BlogID, TieuDe, NoiDung FROM blog WHERE BlogID = ?";
    $stmtEdit = $conn->prepare($sqlEdit);
    $stmtEdit->bind_param("i", $editBlogID);
    $stmtEdit->execute();
    $resEdit = $stmtEdit->get_result();
    $currentEditPost = $resEdit->fetch_assoc();
    $stmtEdit->close();
    
    // Nếu không tìm thấy bài viết, xóa tham số edit_id khỏi URL
    if (!$currentEditPost) {
        header("Location: admin_blog.php?msg=" . urlencode("Lỗi: Bài viết cần sửa không tồn tại."));
        exit();
    }
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Quản lý Blog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            background-color: #fce4ec; 
            font-family: 'Quicksand', sans-serif;
            padding-left: 80px; /* Bù trừ cho sidebar */
        }
        .admin-header {
            background-color: #db7093;
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .action-btn {
            background-color: white;
            color: #db7093;
            border: 1px solid #db7093;
            transition: all 0.2s;
        }
        .action-btn:hover {
            background-color: #fff1f5;
            color: #db7093;
        }
        .table th {
            background-color: #e68fa7;
            color: white;
        }
        .card { margin-bottom: 20px; }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="container mt-4">
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_GET['msg']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="admin-header">
            <h2><i class="fas fa-book-open me-2"></i> Quản lý Blog</h2>
        </div>

        <?php if ($editBlogID > 0 && $currentEditPost): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2"></i> Chỉnh Sửa Bài viết ID: <?= $editBlogID ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" action="admin_blog.php">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="edit_blog_id" value="<?= $editBlogID ?>">
                        <div class="mb-3">
                            <label for="edit_tieu_de" class="form-label">Tiêu đề</label>
                            <input type="text" name="edit_tieu_de" id="edit_tieu_de" class="form-control" required value="<?= htmlspecialchars($currentEditPost['TieuDe']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="edit_noi_dung" class="form-label">Nội dung</label>
                            <textarea name="edit_noi_dung" id="edit_noi_dung" rows="10" class="form-control" required><?= htmlspecialchars($currentEditPost['NoiDung']) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success"><i class="fas fa-check me-2"></i> Lưu Thay Đổi</button>
                        <a href="admin_blog.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i> Hủy</a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">
                Chọn một bài viết dưới đây để chỉnh sửa hoặc xóa.
            </div>
        <?php endif; ?>
        
        <?php if (empty($blogs)): ?>
            <div class="alert alert-info text-center">Chưa có bài viết nào được đăng.</div>
        <?php else: ?>
        <h4 class="mb-3"><i class="fas fa-list-alt me-2"></i> Danh sách Bài viết</h4>
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tiêu đề</th>
                            <th>Tác giả</th>
                            <th>Ngày đăng</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blogs as $blog): ?>
                        <tr>
                            <td><?= htmlspecialchars($blog['BlogID']) ?></td>
                            <td><?= htmlspecialchars($blog['TieuDe']) ?></td>
                            <td><?= htmlspecialchars($blog['TacGia']) ?></td>
                            <td><?= format_date($blog['NgayDang']) ?></td>
                            <td>
                                <a href="admin_blog.php?edit_id=<?= $blog['BlogID'] ?>" class="btn btn-sm btn-info text-white me-2" title="Chỉnh sửa">
                                    <i class="fas fa-edit"></i> Sửa
                                </a>
                                <a href="javascript:void(0)" onclick="confirmDelete(<?= $blog['BlogID'] ?>, '<?= htmlspecialchars(addslashes($blog['TieuDe'])) ?>')" 
                                    class="btn btn-sm btn-danger" title="Xóa">
                                    <i class="fas fa-trash-alt"></i> Xóa
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // HÀM XÓA (DELETE) - Dùng JavaScript cơ bản
        function confirmDelete(id, title) {
            // Loại bỏ các ký tự thoát (slashes) đã thêm để hiển thị đúng tiêu đề
            const cleanTitle = title.replace(/\\'/g, "'").replace(/\\"/g, '"');
            if (confirm(`Bạn có chắc chắn muốn xóa bài viết "${cleanTitle}" không?`)) {
                // Chuyển hướng về trang hiện tại với tham số delete_id
                window.location.href = `admin_blog.php?delete_id=${id}`;
            }
        }
    </script>
</body>
</html>
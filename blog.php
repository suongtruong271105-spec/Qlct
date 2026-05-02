<?php
// FILE: blog.php

session_start();
include_once 'Connect/database.php';

$db = new Database();
$conn = $db->getConnection(); 

// 1. BẢO MẬT & PHÂN QUYỀN
$current_user_id = (int)($_SESSION['NguoiDungID'] ?? 0); 
$isAdmin = (isset($_SESSION['VaiTro']) && $_SESSION['VaiTro'] == 1); 

// Chặn truy cập nếu chưa đăng nhập
if ($current_user_id == 0) {
    header("Location: dangnhap.php");
    exit();
}

// Hàm tiện ích để thực thi Prepared Statements
function execute_prepared_statement($conn, $sql, $params, $types) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param($types, ...$params); 
    $stmt->execute();
    return $stmt;
}

// Hàm TỰ SINH NỘI DUNG MẪU
function generate_blog_content($title) {
    return "Đây là nội dung bài viết mẫu được tự động tạo dựa trên tiêu đề: '" . htmlspecialchars($title) . "'. Bạn hãy chỉnh sửa để thêm thông tin chi tiết về chủ đề này, như các bước quản lý chi tiêu hoặc mẹo tiết kiệm tiền.";
}


// --- XỬ LÝ POST (THÊM, XÓA, SỬA BÀI VIẾT) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- XỬ LÝ DELETE (Chỉ cho phép tác giả hoặc Admin ở backend) ---
    if (isset($_POST['delete_blog_id'])) {
        $blogID = $_POST['delete_blog_id'];
        
        // Điều kiện xóa: CHỈ CHO PHÉP TÁC GIẢ
        $sqlDelete = "DELETE FROM blog WHERE BlogID = ? AND NguoiDungID = ?";
        $stmt = execute_prepared_statement($conn, $sqlDelete, [$blogID, $current_user_id], "ii"); 

        if ($stmt && $stmt->affected_rows > 0) { 
            echo "<script>alert('Xóa bài viết thành công!'); window.location.href='blog.php';</script>";
        } else {
            echo "<script>alert('Lỗi: Không thể xóa bài viết. (Bạn không phải là tác giả)');</script>";
        }
    }
    
    // --- XỬ LÝ THÊM BÀI VIẾT MỚI ---
    if (isset($_POST['tieu_de_moi'])) {
        $tieuDe = trim($_POST['tieu_de_moi']);
        $inputNoiDung = $_POST['noi_dung_moi']; 
        
        $noiDung = empty($inputNoiDung) ? generate_blog_content($tieuDe) : $inputNoiDung;
        $ngayDang = date('Y-m-d'); 
        
        if (empty($tieuDe)) {
            echo "<script>alert('Vui lòng nhập Tiêu đề!');</script>";
        } else {
            $sqlInsert = "INSERT INTO blog (NguoiDungID, TieuDe, NoiDung, NgayDang) 
                          VALUES (?, ?, ?, ?)";
            
            $stmt = execute_prepared_statement($conn, $sqlInsert, [$current_user_id, $tieuDe, $noiDung, $ngayDang], "isss");

            if($stmt) {
                echo "<script>alert('Đăng bài viết mới thành công!'); window.location.href='blog.php';</script>";
            } else {
                error_log("Blog Insert Error: " . $conn->error);
                echo "<script>alert('Lỗi: Không thể đăng bài viết.');</script>";
            }
        }
    }
    
    // --- XỬ LÝ SỬA BÀI VIẾT (UPDATE) ---
    if (isset($_POST['edit_blog_id'])) {
        $blogID = $_POST['edit_blog_id'];
        $tieuDe = trim($_POST['edit_tieu_de']);
        $noiDung = $_POST['edit_noi_dung'];
        
        if (empty($tieuDe) || empty($noiDung)) {
            echo "<script>alert('Vui lòng nhập đầy đủ Tiêu đề và Nội dung!');</script>";
        } else {
            // Điều kiện UPDATE: CHỈ CHO PHÉP TÁC GIẢ
            $sqlUpdate = "UPDATE blog SET TieuDe = ?, NoiDung = ? WHERE BlogID = ? AND NguoiDungID = ?";
            
            $stmt = execute_prepared_statement($conn, $sqlUpdate, [$tieuDe, $noiDung, $blogID, $current_user_id], "ssii");
            
            if ($stmt && $stmt->affected_rows > 0) {
                echo "<script>alert('Cập nhật bài viết thành công!'); window.location.href='blog.php';</script>";
            } else {
                echo "<script>alert('Lỗi: Không thể cập nhật bài viết. (Bạn không phải là tác giả hoặc nội dung không thay đổi)');</script>";
            }
        }
    }
}


// --- TRUY VẤN DỮ LIỆU BLOG ĐỘNG (ĐÃ SỬA LỖI COLUMN) ---
$sqlBlog = "SELECT 
                b.BlogID, b.TieuDe, b.NoiDung, b.NgayDang,
                n.HoTen AS TenTacGia, n.NguoiDungID
            FROM blog b
            JOIN nguoidung n ON b.NguoiDungID = n.NguoiDungID
            ORDER BY b.NgayDang DESC";

$ds_bai_viet = $db->select($sqlBlog); 

$featured_post = false;
$other_posts = [];

if ($ds_bai_viet) {
    $posts = [];
    while ($row = $ds_bai_viet->fetch_assoc()) {
        $posts[] = $row;
    }
    
    if (!empty($posts)) {
        $featured_post = array_shift($posts);
        $other_posts = $posts;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Blog Tài chính</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="quanlithu.css"> 
    <link rel="stylesheet" href="CSS/blog.css"> 
   <style>
        :root {
            --primary-color: #db7093; 
            --secondary-color: #e68fa7; 
            --border-color: #f0d9e2;
            --light-text-color: #555;
            --sidebar-width: 80px; 
        }

        .container {
            padding-left: var(--sidebar-width); 
            padding-bottom: 70px; /* Chừa chỗ cho Footer/Bottom-Navbar */
            min-height: 100vh;

        }

        @media (max-width: 768px) {
            .container {
                padding-left: 20px; /* Hủy bỏ padding 80px khi sidebar thu gọn/ẩn */
                padding-right: 20px;
                padding-top: 20px;
            }
        }
        .modal-backdrop {
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5); z-index: 1000;
            display: none; 
        }
        .modal-content {
            background: #fff; padding: 30px; border-radius: 15px;
            width: 90%; max-width: 600px; 
            position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .modal-content h3 { color: var(--primary-color); margin-bottom: 20px; }
        .modal-content .close-btn { 
            position: absolute; top: 10px; right: 15px; 
            font-size: 1.5rem; cursor: pointer; color: #aaa; 
        }
        /* Style cho input/textarea trong modal */
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 5px; font-weight: 600; color: var(--light-text-color); }
        .input-group input, .input-group textarea {
            width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px;
            box-sizing: border-box; font-family: 'Quicksand', sans-serif;
        }
        .action-buttons { text-align: right; }
        .save-btn { background: var(--primary-color); color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; }
        .edit-btn { background: #1976d2; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; margin-right: 8px; }
        .delete-btn { background: #f88; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; float: right; }
        .post-card.featured { border-left: 6px solid var(--secondary-color); }
    </style>
</head>
<body>
    <?php
    if (file_exists(__DIR__ . '/sidebar.php')) include "sidebar.php";
?>
    <div class="container">
        
        <div class="header">
            <div class="header-main">
                <h1 class="main-title">Blog Tài chính 📰</h1>
                <button onclick="document.getElementById('addPostModal').style.display='block'" class="search-btn" style="margin-top: 15px; background: var(--primary-color);">
                    <i class="fas fa-plus"></i> Thêm Bài viết
                </button>
            </div>
        </div>
        
        <div class="main-content blog-layout">
            
            <main class="main-posts">
                
                <?php if ($featured_post): ?>
                <article class="post-card featured">
                    <div class="post-body" style="width:100%; padding:25px;">
                        <h2><?= htmlspecialchars($featured_post['TieuDe']) ?></h2>
                        <p class="post-full-content" style="white-space: pre-wrap; color:var(--text-color);"><?= htmlspecialchars($featured_post['NoiDung']) ?></p>
                        <div class="post-meta">
                            <span><i class="fas fa-user-edit"></i> Tác giả: <?= htmlspecialchars($featured_post['TenTacGia']) ?></span>
                            <span><i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($featured_post['NgayDang'])) ?></span>
                        </div>
                        
                        <?php 
                        // CHỈ KIỂM TRA TÁC GIẢ (Frontend hiển thị)
                        $canEditDelete = ($featured_post['NguoiDungID'] == $current_user_id); 
                        if ($canEditDelete): 
                        ?>
                         <div style="margin-top: 10px; text-align: right;">
                             <button onclick="openEditModal(<?= $featured_post['BlogID'] ?>, '<?= htmlspecialchars($featured_post['TieuDe']) ?>', `<?= htmlspecialchars($featured_post['NoiDung']) ?>`)" 
                                     class="edit-btn">
                                 <i class="fas fa-edit"></i> Sửa
                             </button>
                             <button onclick="confirmDelete(<?= $featured_post['BlogID'] ?>, '<?= htmlspecialchars($featured_post['TieuDe']) ?>')" 
                                     class="delete-btn">
                                 <i class="fas fa-trash-alt"></i> Xóa
                             </button>
                         </div>
                         <?php endif; ?>
                    </div>
                </article>
                <?php endif; ?>
                
                <h3 style="margin-top: 40px; margin-bottom: 20px; color: var(--primary-color);">Các bài viết khác</h3>
                
                <?php foreach ($other_posts as $post): ?>
                <article class="post-card">
                    <div class="post-body">
                        <h3><?= htmlspecialchars($post['TieuDe']) ?></h3>
                        <p class="post-full-content" style="white-space: pre-wrap; color:var(--text-color);"><?= htmlspecialchars($post['NoiDung']) ?></p>
                        <div class="post-meta">
                            <span><i class="fas fa-user-edit"></i> Tác giả: <?= htmlspecialchars($post['TenTacGia']) ?></span>
                            <span><i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($post['NgayDang'])) ?></span>
                        </div>
                        
                        <?php 
                        // CHỈ KIỂM TRA TÁC GIẢ (Frontend hiển thị)
                        $canEditDelete = ($post['NguoiDungID'] == $current_user_id);
                        if ($canEditDelete): 
                        ?>
                         <div style="margin-top: 10px; text-align: right;">
                             <button onclick="openEditModal(<?= $post['BlogID'] ?>, '<?= htmlspecialchars($post['TieuDe']) ?>', `<?= htmlspecialchars($post['NoiDung']) ?>`)" 
                                     class="edit-btn">
                                 <i class="fas fa-edit"></i> Sửa
                             </button>
                             <button onclick="confirmDelete(<?= $post['BlogID'] ?>, '<?= htmlspecialchars($post['TieuDe']) ?>')" 
                                     class="delete-btn">
                                 <i class="fas fa-trash-alt"></i> Xóa
                             </button>
                         </div>
                         <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
                
                <?php if (!$featured_post && empty($other_posts)): ?>
                    <p style="padding: 20px;">Chưa có bài viết nào được đăng. Hãy là người đầu tiên!</p>
                <?php endif; ?>

            </main>
            </div>
    </div>

    <div id="addPostModal" class="modal-backdrop">
        <div class="modal-content">
            <span class="close-btn" onclick="document.getElementById('addPostModal').style.display='none'">&times;</span>
            <h3><i class="fas fa-plus-circle"></i> Đăng Bài viết Mới</h3>
            
            <form method="post" action="">
                <div class="input-group">
                    <label for="tieu_de">Tiêu đề</label>
                    <input type="text" name="tieu_de_moi" id="tieu_de" required placeholder="Nhập tiêu đề bài viết...">
                </div>

                <div class="input-group">
                    <label for="noi_dung">Nội dung</label>
                    <textarea name="noi_dung_moi" id="noi_dung" rows="8" placeholder="Nhập nội dung bài viết chi tiết... (Sẽ tự động sinh nếu bỏ trống)"></textarea>
                </div>
                
                <div class="action-buttons" style="margin-top: 20px;">
                    <button type="submit" class="save-btn">
                        <i class="fas fa-paper-plane"></i> Đăng Bài viết
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="editPostModal" class="modal-backdrop">
        <div class="modal-content">
            <span class="close-btn" onclick="document.getElementById('editPostModal').style.display='none'">&times;</span>
            <h3><i class="fas fa-edit"></i> Chỉnh Sửa Bài viết</h3>
            
            <form method="post" action="">
                <input type="hidden" name="edit_blog_id" id="edit_blog_id">
                <div class="input-group">
                    <label for="edit_tieu_de">Tiêu đề</label>
                    <input type="text" name="edit_tieu_de" id="edit_tieu_de" required>
                </div>

                <div class="input-group">
                    <label for="edit_noi_dung">Nội dung</label>
                    <textarea name="edit_noi_dung" id="edit_noi_dung" rows="10" required></textarea>
                </div>

                <div class="action-buttons" style="margin-top: 20px;">
                    <button type="submit" class="save-btn">
                        <i class="fas fa-check"></i> Lưu Thay Đổi
                    </button>
                </div>
            </form>
        </div>
    </div>


    <script>
        function confirmDelete(id, title) {
            if (confirm(`Bạn có chắc chắn muốn xóa bài viết "${title}" không? Thao tác này không thể hoàn tác.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_blog_id';
                input.value = id;

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function openEditModal(id, title, content) {
            document.getElementById('edit_blog_id').value = id;
            document.getElementById('edit_tieu_de').value = title;
            document.getElementById('edit_noi_dung').value = content;
            
            document.getElementById('editPostModal').style.display = 'block';
        }
    </script>
<?php
// Tùy chọn: Chèn các file khác nếu tồn tại
if (file_exists(__DIR__ . '/footer.php')) include "footer.php";
?>
</body>
</html>
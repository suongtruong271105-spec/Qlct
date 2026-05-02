    <?php
    // Bắt đầu session nếu chưa được bắt đầu (cho trường hợp file này được include/gọi riêng lẻ)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Giả định: 'VaiTro' (Role) đã được đặt trong session khi đăng nhập (VaiTro = 1 là Admin).
    // Nếu bạn chưa lưu VaiTro vào session, cần sửa lại logic đăng nhập.
    $isAdmin = (isset($_SESSION['VaiTro']) && $_SESSION['VaiTro'] == 1);
    ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
        :root {
            --primary-color: #db7093;
            --secondary-color: #e68fa7;
            --background-color: #fdf2f7;
            --card-background: rgba(255, 255, 255, 0.85);
            --text-color: #333;
            --light-text-color: #555;
            --border-color: #f0d9e2;
            --shadow-color: rgba(219, 112, 147, 0.15);
            --glow-color: rgba(219, 112, 147, 0.3);
            --sidebar-width: 80px;
            /* Chiều rộng của thanh công cụ bên trái */
        }

        .side-toolbar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: var(--sidebar-width);
            background-color: var(--card-background);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            /* Sắp xếp các mục theo chiều dọc */
            align-items: center;
            justify-content: space-between;
            /* Đẩy logo lên trên và các icon xuống dưới */
            padding: 20px 0;
            z-index: 100;
        }

        .logo-link {
            color: var(--primary-color);
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.2rem;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            letter-spacing: 4px;
            text-transform: uppercase;
        }

        .logo-link:hover {
            letter-spacing: 6px;
            color: var(--secondary-color);
        }

        .side-toolbar-bottom {
            display: flex;
            flex-direction: column;
            gap: 15px;
            /* Khoảng cách giữa các icon */
        }

        .action-icon {
            font-size: 1.5rem;
            color: var(--light-text-color);
            text-decoration: none;
            padding: 10px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .action-icon:hover {
            color: var(--primary-color);
            background-color: #f8e1ee;
            transform: scale(1.1);
        }
    </style>
</head>

<body>

    <nav class="side-toolbar">
        <a href="thuchireal.php" class="logo-link">
            Mymeowney
        </a>

        <div class="side-toolbar-bottom">
            
            <?php if ($isAdmin): ?>
            <a href="admin_blog.php" class="action-icon" title="Trang quản trị">
                <i class="fas fa-user-shield"></i>
            </a>
            <?php endif; ?>

            <a href="blog.php" class="action-icon" title="Blog">
                <i class="fas fa-book-open"></i>
            </a>
            <a href="reminders.php" class="action-icon" title="Thông báo">
                <i class="fas fa-bell"></i>
            </a>
            <a href="profile.php" class="action-icon" title="Tài khoản">
                <i class="fas fa-user"></i>
            </a>
            <a href="dangxuat.php" class="action-icon" title="Đăng xuất">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </nav>
</body>

</html>
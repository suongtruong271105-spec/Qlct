<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MyBudget - Chào mừng</title>
  <style>
    /* ===== NỀN ĐỘNG ===== */
    body {
      margin: 0;
      font-family: "Segoe UI", sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      background: linear-gradient(-45deg, #ffe0eb, #ffc1d6, #ffb6c1, #ff4d6d);
      background-size: 400% 400%;
      animation: gradientBG 10s ease infinite;
      overflow-x: hidden;
      color: #333;
    }

    @keyframes gradientBG {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    header {
      width: 100%;
      padding: 20px;
      text-align: center;
      color: white;
      font-size: 1.8rem;
      font-weight: bold;
      letter-spacing: 1px;
    }

    /* ===== HERO ===== */
    .hero {
      text-align: center;
      margin-top: 30px;
      animation: fadeIn 1.5s ease;
    }

    .hero img {
      width: 200px;
      margin-bottom: 20px;
      animation: float 3s ease-in-out infinite;
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-15px); }
    }

    .typing {
      font-size: 1.6rem;
      color: #fff;
      font-weight: bold;
      border-right: 3px solid white;
      white-space: nowrap;
      overflow: hidden;
      width: 0;
      animation: typing 4s steps(30, end) forwards, blink 0.7s infinite;
    }

    @keyframes typing {
      from { width: 0; }
      to { width: 100%; }
    }

    @keyframes blink {
      50% { border-color: transparent; }
    }

    .hero p {
      margin-top: 15px;
      font-size: 1rem;
      color: #fdfdfd;
      animation: fadeInUp 2s ease;
    }

    /* ===== FEATURES ===== */
    .features {
      margin: 40px auto;
      width: 90%;
      max-width: 800px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
    }

    .feature {
      background: rgba(255, 255, 255, 0.85);
      padding: 20px;
      border-radius: 15px;
      text-align: center;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      transition: transform 0.3s, box-shadow 0.3s;
      animation: fadeInUp 1.5s ease forwards;
      opacity: 0;
    }

    .feature:nth-child(1) { animation-delay: 0.5s; }
    .feature:nth-child(2) { animation-delay: 1s; }
    .feature:nth-child(3) { animation-delay: 1.5s; }
    .feature:nth-child(4) { animation-delay: 2s; }

    @keyframes fadeInUp {
      from { transform: translateY(30px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }

    .feature:hover {
      transform: translateY(-10px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }

    .feature span {
      font-size: 2rem;
      display: block;
      margin-bottom: 10px;
      color: #ff4d6d;
    }

    /* ===== BUTTONS ===== */
    .buttons {
      margin: 30px 0;
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
      justify-content: center;
    }

    .btn {
      padding: 14px 24px;
      border-radius: 12px;
      border: none;
      font-size: 1.1rem;
      cursor: pointer;
      transition: 0.3s;
      position: relative;
      overflow: hidden;
    }

    .btn-login {
      background: #ff4d6d;
      color: white;
      box-shadow: 0 0 15px #ff4d6d;
    }

    .btn-login:hover {
      box-shadow: 0 0 25px #ff1e44, 0 0 50px #ff1e44;
      transform: scale(1.05);
    }

    .btn-register {
      background: white;
      color: #ff4d6d;
      border: 2px solid #ff4d6d;
    }

    .btn-register:hover {
      background: #ffe4ec;
      box-shadow: 0 0 20px #ff9ab1;
      transform: scale(1.05);
    }

    footer {
      margin: 30px 0 20px;
      font-size: 0.9rem;
      color: white;
    }

    /* Animation chung */
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
  </style>
</head>
<body>
  <header>🌸 Mymeowney 🌸</header>

  <section class="hero">
    <img src="https://cdn-icons-png.flaticon.com/512/3314/3314469.png" alt="Money Icon">
    <div class="typing">Xin chào 👋, chào mừng bạn đến với Mymeowney!</div>
    <p>Ứng dụng giúp bạn quản lý chi tiêu thông minh và dễ dàng.</p>
  </section>

  <section class="features">
    <div class="feature"><span>💰</span>Theo dõi chi tiêu & thu nhập hằng ngày</div>
    <div class="feature"><span>📊</span>Báo cáo trực quan theo tuần/tháng</div>
    <div class="feature"><span>🎯</span>Đặt mục tiêu tiết kiệm hiệu quả</div>
    <div class="feature"><span>🔒</span>Dữ liệu của bạn luôn an toàn</div>
  </section>

  <div class="buttons">
    <button class="btn btn-login" onclick="location.href='dangnhap.php'">🚪 Đăng nhập</button>
    <button class="btn btn-register" onclick="location.href='dangky.php'">📝 Đăng ký</button>
  </div>

  <footer>© 2025 MyBudget. All rights reserved.</footer>
</body>
</html>

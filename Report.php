<?php 
  include_once __DIR__ ."/DAO/ReportDAO.php";

  session_start();
  if (!isset($_SESSION['NguoiDungID'])){
    header('Location: dangnhap.php');
    exit;
  }

  $reportDAO = new ReportDAO();

  $NguoiDungID = $_SESSION['NguoiDungID'];
  // $NguoiDungID = 1;

  $tongThu = (float)$reportDAO->showIncomeChart($NguoiDungID);
  $tongChi = (float)$reportDAO->showExpenseChart($NguoiDungID);
  $tongTietKiem = (float)$reportDAO->showSaveChart($NguoiDungID);

  $soDu = $tongThu - $tongChi - $tongTietKiem;

  $monthData = $reportDAO->getMonthReport($NguoiDungID);
  
  $thuThang = array_fill(0, 12, 0);
  $chiThang = array_fill(0, 12, 0);

  if ($monthData){
    while ($row = $monthData->fetch_assoc()){
      $monthIndex = (int)$row['Thang'] - 1;
      $amount = (float)$row['TongTien'];

      if ($row['Loai'] == 'Thu'){
        $thuThang[$monthIndex] += $amount;
      }
      elseif ($row['Loai'] == 'Chi'){
        $chiThang[$monthIndex] += $amount;
      }
    }
  }
  $tietKiemThang = [];
  for ($i = 0; $i < 12; $i++){
    $tietKiemThang[] = $thuThang[$i] - $chiThang[$i];
  }

  $currentYear = date('Y');
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <link rel="stylesheet" href="./CSS/Report.css">
  <title>Báo cáo Thu Chi Tiết Kiệm</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="body-page">
    <div class="side-bar">
      <?php include 'sidebar.php'; ?>
    </div>
    <div class="charts">
      <!-- 🧍 Profile & Balance box -->
      <div class="profile-box">
        <img src="https://cdn-icons-png.flaticon.com/512/4140/4140048.png" alt="User Avatar">
        <h3>Xin chào!</h3>
        <p>Số dư hiện tại</p>
        <div class="balance" id="balance">0 VNĐ</div>
        <p>Số tiền đã tiết kiệm</p>
        <div class="balance" id="save">0 VNĐ</div>
      </div>
  
      <!-- 🍩 Pie chart -->
      <div class="chart-box">
        <h3>Tỷ lệ Thu - Chi - Tiết kiệm</h3>
        <canvas id="pieChart"></canvas>
      </div>
  
      <!-- 📊 Bar chart -->
      <div class="chart-box">
        <h3>Thống kê theo tháng</h3>
        <canvas id="barChart"></canvas>
      </div>
    </div>
  
    <!-- 📅 Table -->
    <table>
      <thead>
        <tr>
          <th>Tháng</th>
          <th>Thu nhập (VNĐ)</th>
          <th>Chi tiêu (VNĐ)</th>
          <!-- <th>Tiết kiệm (VNĐ)</th> -->
        </tr>
      </thead>
      <tbody id="reportTable"></tbody>
    </table>
  <?php include 'footer.php' ?>
</div>
  <script>
    // ===================== DỮ LIỆU =====================
    const thuThang = <?php echo json_encode($thuThang); ?>;
    const chiThang = <?php echo json_encode($chiThang); ?>;
    const tietKiemThang = <?php echo json_encode($tietKiemThang); ?>;
    const thangLabel = ['1','2','3','4','5','6','7','8','9','10','11','12'];

    // Tổng
    const tongThu = <?php echo json_encode($tongThu); ?>;
    const tongChi = <?php echo json_encode($tongChi); ?>;
    const tongTietKiem = <?php echo json_encode($tongTietKiem); ?>;
    const soDu = <?php echo $soDu; ?>;

    // Gán vào ô balance
    document.getElementById('balance').textContent = soDu.toLocaleString('vi-VN') + ' VNĐ';
    document.getElementById('save').textContent = tongTietKiem.toLocaleString('vi-VN') + ' VNĐ';

    // ===================== BIỂU ĐỒ TRÒN =====================
    new Chart(document.getElementById('pieChart'), {
      type: 'pie',
      data: {
        labels: ['Thu nhập', 'Chi tiêu', 'Tiết kiệm'],
        datasets: [{
          data: [tongThu, tongChi, tongTietKiem],
          backgroundColor: ['#ff4d6d', '#ff9ab1', '#ffd166'],
          borderColor: '#ffffff',
          borderWidth: 2,
          hoverOffset: 10
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: ctx => `${ctx.label}: ${ctx.parsed.toLocaleString('vi-VN')} VNĐ`
            }
          }
        }
      }
    });

    // ===================== BIỂU ĐỒ CỘT =====================
    new Chart(document.getElementById('barChart'), {
      type: 'bar',
      data: {
        labels: thangLabel.map(t => 'T' + t),
        datasets: [
          { label: 'Thu nhập', data: thuThang, backgroundColor: '#ff4d6d' },
          { label: 'Chi tiêu', data: chiThang, backgroundColor: '#ff9ab1' },
          
        ]
      },
      options: {
        responsive: true,
        scales: {
          y: {
            beginAtZero: true,
            title: { display: true, text: 'Số tiền (VNĐ)' }
          }
        },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: ctx => `${ctx.dataset.label}: ${ctx.parsed.y.toLocaleString('vi-VN')} VNĐ`
            }
          }
        }
      }
    });

    // ===================== BẢNG THỐNG KÊ =====================
    const tableBody = document.getElementById('reportTable');
    thangLabel.forEach((t, i) => {
      const row = `
        <tr>
          <td>${t}</td>
          <td>${thuThang[i].toLocaleString('vi-VN')}</td>
          <td>${chiThang[i].toLocaleString('vi-VN')}</td>
        </tr>`;
      tableBody.insertAdjacentHTML('beforeend', row);
    });
  </script>

</body>
</html>

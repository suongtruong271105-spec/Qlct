<?php
include "Connect/database.php";
  include_once "DAO/TransactionDAO.php";

$db = new Database();
$conn = $db->getConnection();
$dao = new TransactionDAO($db, $conn); 


const DATE_FORMAT_DB = '%Y-%m';
const DATE_FORMAT_PHP_CAL = 'd M';
const USER_DEFAULT_ID = 1;

session_start();
if(!isset($_SESSION['NguoiDungID'])){
    header("Location: dangnhap.php");
    exit();
}
$userId = (int)($_SESSION['NguoiDungID'] ?? USER_DEFAULT_ID);
$year = intval($_GET['year'] ?? date("Y"));
$monthNum = intval($_GET['month'] ?? date("n"));
$month = sprintf("%04d-%02d", $year, $monthNum);

// Lấy ID giao dịch cần sửa (nếu có)
$editGiaoDichID = (int)($_GET['edit_id'] ?? 0);
$currentEditTx = null; // Dữ liệu giao dịch đang sửa

if (!$conn) {
    die("❌ Lỗi: Không thể kết nối database.");
}

// Hàm tiện ích: Định dạng tiền tệ
function format_money($amount) {
    return number_format((float)$amount, 0, ',', '.') . 'đ';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $msg = "Đã xảy ra lỗi không xác định.";
    
    // --- XỬ LÝ XÓA GIAO DỊCH ---
    if (isset($_POST['delete_transaction_id'])) {
        $giaoDichID = (int)$_POST['delete_transaction_id'];
        
        if ($dao->deleteGiaoDich($giaoDichID, $userId)) { // GỌI DAO
            $msg = "Xóa giao dịch thành công!";
        } else {
            $msg = "Lỗi: Không thể xóa giao dịch hoặc bạn không có quyền.";
        }
    }
    
    // --- XỬ LÝ SỬA GIAO DỊCH ---
    elseif (isset($_POST['edit_GiaoDichID'])) {
        $giaoDichID = (int)$_POST['edit_GiaoDichID'];
        $danhMucID = (int)$_POST['edit_DanhMucID'];
        // Làm sạch số tiền
        $soTien = floatval(str_replace('.', '', $_POST['edit_SoTien'])); 
        $ngay = $_POST['edit_Ngay'];
        $ghiChu = trim($_POST['edit_GhiChu']);
        
        if ($dao->updateGiaoDich($giaoDichID, $userId, $danhMucID, $soTien, $ngay, $ghiChu)) { // GỌI DAO
             $msg = "Cập nhật giao dịch thành công!";
        } else {
            $msg = "Lỗi: Không thể cập nhật giao dịch hoặc bạn không có quyền.";
        }
    }

    // Chuyển hướng về trang hiện tại (không kèm edit_id)
    $redirectUrl = "transaction.php?month={$monthNum}&year={$year}";
    if (isset($msg)) {
        $redirectUrl .= "&msg=" . urlencode($msg);
    }
    header("Location: " . $redirectUrl);
    exit();
}

// 4.1. LẤY TẤT CẢ DANH MỤC
$categories = $dao->getAllCategories(); // GỌI DAO

// 4.2. LẤY DỮ LIỆU CỦA GIAO DỊCH ĐANG SỬA (nếu có editGiaoDichID)
if ($editGiaoDichID > 0) {
    $currentEditTx = $dao->getGiaoDichById($editGiaoDichID, $userId); // GỌI DAO
        
    // Nếu không tìm thấy, loại bỏ ID sửa khỏi URL
    if (!$currentEditTx) {
        header("Location: transaction.php?month={$monthNum}&year={$year}&msg=" . urlencode("Giao dịch không tồn tại hoặc bạn không có quyền sửa."));
        exit();
    }
}

// 4.3. Tính tổng thu và chi trong tháng
$totals = $dao->getMonthlyTotals($month, $userId); // GỌI DAO
$income = $totals['income'];
$expense = $totals['expense'];
$balance = $income - $expense; 


// 4.4. Lấy chi tiết giao dịch trong tháng và nhóm theo ngày
$transactions = $dao->getMonthlyTransactions($month, $userId); // GỌI DAO

// 5. Chuẩn bị dữ liệu cho lịch (Calendar Utility Data) (Giữ nguyên)
// ... (Phần logic tính toán ngày tháng) ...
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $monthNum, $year);
$firstDayOfMonth = date("N", strtotime("$year-$monthNum-01"));

$prevM = $monthNum - 1; $prevY = $year;
if ($prevM == 0) { $prevM = 12; $prevY = $year - 1; }
$nextM = $monthNum + 1; $nextY = $year;
if ($nextM == 13) { $nextM = 1; $nextY = $year + 1; }

$currentDay = date('j');
$currentMonth = date('n');
$currentYear = date('Y');
$weekdayNames = ['CN','T2','T3','T4','T5','T6','T7'];

?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Lịch chi tiêu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body { 
        background-color: #ffe4ec; 
        font-family: 'Quicksand', sans-serif; /* Áp dụng font Quicksand */
        padding-bottom: 70px; /* Thêm padding-bottom để footer không che nội dung */
    }
    .calendar { background: #fff; border-radius: 10px; padding: 12px; }
    .income { color: #1976d2; font-weight: 700; }
    .expense { color: #e53935; font-weight: 700; }
    .balance { color: palevioletred; font-weight: 700; }
    /* calendar-title */
    .calendar-title { display:flex; align-items:center; justify-content:space-between; gap:12px; background:linear-gradient(90deg,#ffd7e6 0%,#fff1f8 100%); border-radius:12px; box-shadow:0 4px 12px rgba(216,27,96,0.06); margin-bottom:12px; padding: 10px 15px; }
    .calendar-title .month { font-weight:700; color:#d81b60; font-size:1.15rem; }
    .calendar-title .range { font-size:0.9rem; color:#d81b60; }
    .btn-arrow { background:#fff8; border:1px solid rgba(0,0,0,0.04); width:36px;height:36px;border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; color:#d81b60; border: none; }
    .btn-arrow:hover { background: #fff; }
    /* calendar grid like sample */
    .cal-wrap { background:#fff; padding:10px; border-radius:12px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
    .cal-head { background:#d81b60; color:#fff; border-radius:8px 8px 0 0; display:grid; grid-template-columns:repeat(7,1fr); text-align:center; font-weight:700; padding:8px 6px; }
    .cal-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:8px; padding:12px; }
    .cal-cell { background:#fff; border-radius:8px; min-height:84px; padding:8px; border:1px solid #f0f0f0; position:relative; display:flex; flex-direction:column; align-items:flex-start; }
    .cal-cell.empty { background:#fbfbfb; border:1px dashed #f0f0f0; color:#aaa; }
    .cal-daynum { font-size:1.05rem; font-weight:700; color:#0b8043; }
    .cal-daynum.weekend { color:#d81b60; }
    .cal-lunar { font-size:0.72rem; color:#999; margin-top:4px; }
    .cal-dot { position:absolute; right:8px; top:10px; width:8px; height:8px; background:#e53935; border-radius:50%; box-shadow:0 0 0 3px rgba(229,57,53,0.06); }
    .cal-today { position:absolute; left:8px; top:8px; width:28px; height:28px; border-radius:50%; border:2px solid #0b8043; display:flex; align-items:center; justify-content:center; color:#0b8043; background:#fff; font-weight:700; }
    .cal-entry { margin-top:auto; width:100%; display:flex; gap:6px; align-items:center; font-size:0.82rem; }
    .small-entry { font-size:0.85rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .icon { font-size:14px; margin-right:6px; } /* Chỉnh Font Awesome icon size */
    @media (max-width:575px) { .cal-cell { min-height:78px; padding:6px; } .cal-daynum { font-size:0.98rem; } .calendar-title { flex-direction:column; text-align:center; } }
  </style>
</head>
<body>
<div class="container mt-4 mb-5">
  
  <form method="get" class="mb-3 d-flex gap-2 align-items-center justify-content-center">
    <select name="month" class="form-select w-auto">
      <?php for($m=1;$m<=12;$m++): ?>
        <option value="<?= $m ?>" <?= $m==$monthNum ? 'selected' : '' ?>>Tháng <?= $m ?></option>
      <?php endfor; ?>
    </select>
    <select name="year" class="form-select w-auto">
      <?php for($y=$currentYear-3;$y<=$currentYear+1;$y++): ?>
        <option value="<?= $y ?>" <?= $y==$year ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <button type="submit" class="btn btn-primary">Xem</button>
  </form>

  <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-info mt-3"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <?php if ($currentEditTx): ?>
  <div class="card p-3 mb-4 border-info">
      <h5 class="card-title text-info"><i class="fas fa-edit me-2"></i> Sửa Giao dịch ID: <?= $editGiaoDichID ?></h5>
      <form method="post" action="transaction.php?month=<?= $monthNum ?>&year=<?= $year ?>">
          <input type="hidden" name="edit_GiaoDichID" value="<?= $editGiaoDichID ?>">
          
          <div class="row g-2">
              <div class="col-md-6 mb-2">
                <label for="edit_DanhMucID" class="form-label small">Danh mục</label>
                <select name="edit_DanhMucID" id="edit_DanhMucID" class="form-select form-select-sm" required>
                  <option value="">Chọn danh mục</option>
                  <?php
                  $currentLoai = '';
                  foreach ($categories as $cat) {
                      if ($cat['Loai'] != $currentLoai) {
                          if ($currentLoai != '') echo '</optgroup>';
                          echo '<optgroup label="--- '.$cat['Loai'].' ---">';
                          $currentLoai = $cat['Loai'];
                      }
                      $selected = ($cat['DanhMucID'] == $currentEditTx['DanhMucID']) ? 'selected' : '';
                      echo "<option value='{$cat['DanhMucID']}' {$selected}>{$cat['Ten']}</option>";
                  }
                  if ($currentLoai != '') echo '</optgroup>';
                  ?>
                </select>
              </div>
              
              <div class="col-md-6 mb-2">
                <label for="edit_SoTien" class="form-label small">Số tiền (VNĐ)</label>
                <input type="number" name="edit_SoTien" id="edit_SoTien" class="form-control form-control-sm" required value="<?= (int)$currentEditTx['SoTien'] ?>">
              </div>
              
              <div class="col-md-6 mb-2">
                <label for="edit_Ngay" class="form-label small">Ngày</label>
                <input type="date" name="edit_Ngay" id="edit_Ngay" class="form-control form-control-sm" required value="<?= date('Y-m-d', strtotime($currentEditTx['Ngay'])) ?>">
              </div>
              
              <div class="col-md-6 mb-2">
                <label for="edit_GhiChu" class="form-label small">Ghi chú (Tùy chọn)</label>
                <input type="text" name="edit_GhiChu" id="edit_GhiChu" class="form-control form-control-sm" value="<?= htmlspecialchars($currentEditTx['GhiChu']) ?>">
              </div>
          </div>

          <div class="d-flex justify-content-end mt-3">
              <button type="submit" class="btn btn-success btn-sm me-2"><i class="fas fa-save"></i> Lưu Thay Đổi</button>
              <a href="transaction.php?month=<?= $monthNum ?>&year=<?= $year ?>" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Hủy</a>
          </div>
      </form>
  </div>
  <?php endif; ?>


  <div class="calendar mb-3">
    <div class="row gx-2">
      <div class="col text-center">
        <div class="small text-muted">Thu nhập</div>
        <div class="income"><?= format_money($income) ?></div>
      </div>
      <div class="col text-center">
        <div class="small text-muted">Chi tiêu</div>
        <div class="expense"><?= format_money($expense) ?></div>
      </div>
      <div class="col text-center">
        <div class="small text-muted">Tổng</div>
        <div class="balance"><?= ($balance>=0?'+':'').format_money($balance) ?></div>
      </div>
    </div>
  </div>

  <div class="calendar-title">
    <div>
      <form method="get" class="d-inline m-0 p-0">
        <input type="hidden" name="month" value="<?= $prevM ?>">
        <input type="hidden" name="year" value="<?= $prevY ?>">
        <button type="submit" class="btn-arrow" title="Tháng trước">&laquo;</button>
      </form>
    </div>

    <div class="text-center">
      <div class="month"><?= sprintf("%02d", $monthNum) ?>/<?= $year ?></div>
      <div class="range">01/<?= sprintf("%02d", $monthNum) ?> – <?= $daysInMonth ?>/<?= sprintf("%02d", $monthNum) ?></div>
    </div>

    <div>
      <form method="get" class="d-inline m-0 p-0">
        <input type="hidden" name="month" value="<?= $nextM ?>">
        <input type="hidden" name="year" value="<?= $nextY ?>">
        <button type="submit" class="btn-arrow" title="Tháng sau">&raquo;</button>
      </form>
    </div>
  </div>

  <div class="cal-wrap mb-4">
    <div class="cal-head">
      <div class="wd">Thứ hai</div>
      <div class="wd">Thứ ba</div>
      <div class="wd">Thứ tư</div>
      <div class="wd">Thứ năm</div>
      <div class="wd">Thứ sáu</div>
      <div class="wd">Thứ bảy</div>
      <div class="wd">Chủ nhật</div>
    </div>

    <div class="cal-grid">
      <?php
      // ... (Vẽ ô lịch giữ nguyên) ...
      $startBlanks = $firstDayOfMonth - 1;
      for ($i = 0; $i < $startBlanks; $i++): ?>
        <div class="cal-cell empty"></div>
      <?php endfor;

      for ($d = 1; $d <= $daysInMonth; $d++):
        $isToday = ($d == $currentDay && $monthNum == $currentMonth && $year == $currentYear);
        $weekdayIndex = date('N', strtotime("$year-$monthNum-".sprintf('%02d',$d)));
        $isWeekend = ($weekdayIndex == 6 || $weekdayIndex == 7);
        $hasTx = !empty($transactions[$d]);
        $dateForDisplay = strtotime("$year-$monthNum-$d");
      ?>
        <div class="cal-cell">
          <?php if ($isToday): ?>
            <div class="cal-today"><?= $d ?></div>
          <?php else: ?>
            <div class="cal-daynum <?= $isWeekend ? 'weekend' : '' ?>"><?= $d ?></div>
          <?php endif; ?>

          <div class="cal-lunar"><?= date(DATE_FORMAT_PHP_CAL, $dateForDisplay) ?></div>

          <?php if ($hasTx): ?>
            <div class="cal-dot" title="<?= count($transactions[$d]) ?> giao dịch"></div>
            <?php
              $cnt = 0;
              foreach ($transactions[$d] as $tx) {
                if ($cnt++ >= 2) break;
                $cls = ($tx['TypeTrans'] === 'Chi') ? 'expense' : 'income';
                $sign = ($tx['TypeTrans'] === 'Chi') ? '-' : '+';
                $label = htmlspecialchars($tx['CategoryName']);
                $amt = format_money((float)$tx['SoTien']);
                $iconClass = htmlspecialchars($tx['DisplayIconClass']); 
                
                echo "<div class='cal-entry'><div class='{$cls}' style='font-size:0.85rem;'><i class='icon {$iconClass}'></i> $label</div><div class='amt {$cls}'>$sign{$amt}</div></div>";
              }
              if (count($transactions[$d]) > 2) {
                echo "<div class='cal-entry' style='font-size:0.78rem;color:#777;'><div>...".(count($transactions[$d]) - 2)." thêm</div></div>";
              }
            ?>
          <?php else: ?>
            <div style="height:18px;"></div>
          <?php endif; ?>
        </div>
      <?php endfor;

      $totalCells = $startBlanks + $daysInMonth;
      $endBlanks = ($totalCells % 7) ? (7 - ($totalCells % 7)) : 0;
      for ($i = 0; $i < $endBlanks; $i++): ?>
        <div class="cal-cell empty"></div>
      <?php endfor; ?>
    </div>
  </div>

  <h5 class="mt-4">Chi tiết giao dịch</h5>
  <?php
  // Sắp xếp lại theo ngày
  ksort($transactions);
  
  if (empty($transactions)) {
      echo '<div class="text-muted">Không có giao dịch trong tháng này.</div>';
  } else {
      foreach ($transactions as $day => $list) {
          $dateStr = sprintf("%02d/%02d/%d", $day, $monthNum, $year);
          $weekday = $weekdayNames[date('w', strtotime("$year-$monthNum-$day"))]; 
          
          echo "<div class='mt-2'><b>".htmlspecialchars($dateStr)." (".htmlspecialchars($weekday).")</b></div>";
          
          foreach ($list as $t) {
              $cls = ($t['TypeTrans'] === 'Chi') ? 'expense' : 'income';
              $iconClass = htmlspecialchars($t['DisplayIconClass']); 
              
              echo "<div class='d-flex justify-content-between align-items-center border-bottom py-2'>";
              echo "<div style='flex:1;'>";
              echo "<div><span class='icon'><i class='{$iconClass}'></i></span><span>".htmlspecialchars($t['CategoryName'])."</span></div>";
              if (!empty($t['GhiChu'])) {
                  echo "<div style='font-size:0.85rem;color:#999;margin-top:4px;'>".htmlspecialchars($t['GhiChu'])."</div>";
              }
              echo "</div>";
              
              // KHỐI HÀNH ĐỘNG VÀ SỐ TIỀN (ĐÃ ĐƠN GIẢN HÓA)
              echo "<div class='d-flex align-items-center'>";
              
              // Nút Sửa (Chuyển hướng về trang Sửa qua URL)
              echo "<a 
                        href='transaction.php?month={$monthNum}&year={$year}&edit_id={$t['GiaoDichID']}'
                        class='btn btn-sm btn-outline-info me-2' 
                        title='Sửa giao dịch' 
                        style='--bs-btn-padding-y: .25rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem;'>
                        <i class='fas fa-edit'></i>
                    </a>";
              
              // Nút Xóa (Dùng JavaScript đơn giản để POST form)
              echo "<button 
                        onclick='confirmDelete({$t['GiaoDichID']}, \"".htmlspecialchars($t['CategoryName'], ENT_QUOTES)."\")'
                        class='btn btn-sm btn-outline-danger me-3' 
                        title='Xóa giao dịch' 
                        style='--bs-btn-padding-y: .25rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem;'>
                        <i class='fas fa-trash-alt'></i>
                    </button>";
              
              // Số Tiền
              echo "<div class='{$cls}' style='white-space:nowrap;'>".format_money((float)$t['SoTien'])."</div>";
              echo "</div>"; // End Hành động và Số tiền
              echo "</div>"; // End d-flex justify-content-between
          }
      }
  }
  ?>

</div>

<script>
    // Hàm xác nhận và xóa (sử dụng Form POST ẩn, không cần Modal phức tạp)
    function confirmDelete(id, category) {
        if (confirm(`Bạn có chắc chắn muốn xóa giao dịch không?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'transaction.php?month=<?= $monthNum ?>&year=<?= $year ?>';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete_transaction_id';
            input.value = id;

            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

<?php
// Tùy chọn: Chèn các file khác nếu tồn tại
if (file_exists(__DIR__ . '/sidebar.php')) include "sidebar.php";
if (file_exists(__DIR__ . '/footer.php')) include "footer.php";
?>
</body>
</html>
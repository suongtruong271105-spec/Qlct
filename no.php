<?php

include "Connect/database.php";
include_once "DAO/DebtDAO.php"; 

$db = new Database(); 
$conn = $db->getConnection(); 
$dao = new DebtDAO($db, $conn); 

session_start();
if(!isset($_SESSION['NguoiDungID'])){
    header("Location: dangnhap.php");
    exit();
}
if (!$conn) {
    die("❌ Lỗi: Không thể kết nối database.");
}
$userId = isset($_SESSION['NguoiDungID']) ? (int)$_SESSION['NguoiDungID'] : 1;

$message = ''; 

// Hàm hỗ trợ định dạng tiền tệ
function formatCurrency($amount) {
    return number_format((float)$amount, 0, ',', '.') . 'đ';
}

// Lấy ID khoản nợ cần sửa (nếu có)
$editKhoanNoID = (int)($_GET['edit_id'] ?? 0);
$currentEditDebt = null; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $msg = "Đã xảy ra lỗi không xác định.";

    // A. XỬ LÝ XÓA KHOẢN NỢ
    if ($action === 'delete' && isset($_POST['KhoanNoID'])) {
        $khoanNoID = intval($_POST['KhoanNoID']);
        if ($dao->deleteDebt($khoanNoID, $userId)) { 
            $msg = "✅ Xóa khoản nợ thành công!";
        } else {
            $msg = "Lỗi khi xóa: Khoản nợ không tồn tại hoặc bạn không có quyền.";
        }
    }
    
    // B. XỬ LÝ THÊM KHOẢN NỢ
    elseif ($action === 'add') {
        $soTien = filter_input(INPUT_POST, 'SoTien', FILTER_VALIDATE_FLOAT);
        $doiTac = trim($_POST['DoiTac']);
        $ngayBatDau = $_POST['NgayBatDau'];
        $ngayDenHan = $_POST['NgayDenHan'];
        $trangThai = 'Chua tra'; 

        if (!$soTien || $soTien <= 0) {
             $msg = "Lỗi: Số tiền không hợp lệ hoặc thiếu.";
        } elseif (empty($doiTac) || empty($ngayBatDau) || empty($ngayDenHan)) {
             $msg = "Lỗi: Vui lòng nhập đầy đủ các trường bắt buộc.";
        } else {
            if ($dao->addDebt($userId, $soTien, $doiTac, $ngayBatDau, $ngayDenHan, $trangThai)) { 
                $msg = "✅ Thêm khoản nợ **" . htmlspecialchars($doiTac) . "** thành công!";
            } else {
                $msg = "Lỗi khi thêm khoản nợ.";
            }
        }
    }

    // C. XỬ LÝ SỬA KHOẢN NỢ
    elseif ($action === 'update' && isset($_POST['KhoanNoID'])) {
        $khoanNoID = intval($_POST['KhoanNoID']);
        $soTien = filter_input(INPUT_POST, 'SoTien', FILTER_VALIDATE_FLOAT);
        $doiTac = trim($_POST['DoiTac']);
        $ngayBatDau = $_POST['NgayBatDau'];
        $ngayDenHan = $_POST['NgayDenHan'];
        $trangThai = $_POST['TrangThai']; 

         if (!$soTien || $soTien <= 0 || empty($doiTac) || empty($ngayBatDau) || empty($ngayDenHan)) {
            $msg = "Lỗi: Dữ liệu sửa không hợp lệ hoặc thiếu.";
        } else {
            if ($dao->updateDebt($khoanNoID, $userId, $soTien, $doiTac, $ngayBatDau, $ngayDenHan, $trangThai)) { 
                $msg = "✅ Cập nhật khoản nợ **" . htmlspecialchars($doiTac) . "** thành công!";
            } else {
                $msg = "Lỗi khi cập nhật khoản nợ.";
            }
        }
    }
    
    // Chuyển hướng về trang hiện tại
    $redirectUrl = "no.php";
    if (!empty($msg)) {
        $redirectUrl .= "?msg=" . urlencode(strip_tags($msg));
    }
    header("Location: " . $redirectUrl);
    exit();
}
// Lấy dữ liệu đang sửa (nếu có)
if ($editKhoanNoID > 0) {
    $currentEditDebt = $dao->getDebtById($editKhoanNoID, $userId); 
    
    if (!$currentEditDebt) {
        header("Location: no.php?msg=" . urlencode("Khoản nợ không tồn tại hoặc bạn không có quyền sửa."));
        exit();
    }
}
// Truy vấn TỔNG KẾT
$summaryData = $dao->getDebtSummary($userId); 
$totalSummary = [
    'owed' => (float)$summaryData['total_owed'], 
    'overdue' => (float)$summaryData['total_overdue'], 
    'due_30' => (float)$summaryData['total_due_30'],
];

// Truy vấn DANH SÁCH
$debts = $dao->getDebtList($userId); 

?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Khoản nợ - Quản Lý Chi Tiêu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    body { background: #ffe4ec; }
    .panel { background: #fff; border-radius: 10px; padding: 14px; margin-bottom: 12px; box-shadow: 0 2px 4px rgba(0,0,0,.05); }
    .big-num { font-size: 1.6rem; font-weight: 700; color: #d81b60; }
    .small-muted { color: #6c757d; font-size: .9rem; }
    .status-pill { padding: 4px 8px; border-radius: 999px; font-size: .85rem; color:#fff; }
    .st-unpaid { background:#ff7043; } 
    .st-paid { background:#43a047; }   
    .st-late { background:#d32f2f; }   
    .btn-notify { background-color: #ff9800; border-color: #ff9800; color: #fff; font-weight: bold; }
    .btn-notify:hover { background-color: #e68900; border-color: #e68900; color: #fff; }
    .text-danger { color: #d32f2f !important; }
    .text-warning { color: #ff9800 !important; }
  </style>
</head>
<body>
<div class="container mt-4 mb-5">
    
  <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-info mt-3"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>
    
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="m-0">💸 Khoản nợ của tôi</h4>
    

  </div>

  <div class="row g-2 mb-3">
    <div class="col-md-4">
      <div class="panel text-center">
        <div class="small-muted">Tổng Nợ Cần Thanh Toán</div>
        <div class="big-num"><?= formatCurrency($totalSummary['owed']) ?></div>
      </div>
    </div>
    
    <div class="col-md-4">
      <div class="panel text-center">
        <div class="small-muted">Quá Hạn (Đã Đến Ngày)</div>
        <div class="big-num text-danger"><?= formatCurrency($totalSummary['overdue']) ?></div>
      </div>
    </div>
    
    <div class="col-md-4">
      <div class="panel text-center">
        <div class="small-muted">Sắp Đến Hạn (30 Ngày Tới)</div>
        <div class="big-num text-warning"><?= formatCurrency($totalSummary['due_30']) ?></div>
      </div>
    </div>
  </div>
  
  
  <?php if ($currentEditDebt): ?>
  <div class="card p-4 mb-4 border-info">
      <h5 class="card-title text-info mb-3"><i class="fas fa-edit me-2"></i> Sửa Khoản Nợ: <?= htmlspecialchars($currentEditDebt['DoiTac']) ?></h5>
      <form method="post" action="no.php">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="KhoanNoID" value="<?= $currentEditDebt['KhoanNoID'] ?>">
          
          <div class="row g-3">
              <div class="col-md-6">
                <label for="edit_soTien" class="form-label small">Số Tiền</label>
                <input type="number" step="0.01" class="form-control" id="edit_soTien" name="SoTien" value="<?= htmlspecialchars($currentEditDebt['SoTien']) ?>" required>
              </div>
              <div class="col-md-6">
                <label for="edit_doiTac" class="form-label small">Đối Tác</label>
                <input type="text" class="form-control" id="edit_doiTac" name="DoiTac" value="<?= htmlspecialchars($currentEditDebt['DoiTac']) ?>" required>
              </div>
              <div class="col-md-6">
                <label for="edit_ngayBatDau" class="form-label small">Ngày Bắt Đầu</label>
                <input type="date" class="form-control" id="edit_ngayBatDau" name="NgayBatDau" value="<?= htmlspecialchars($currentEditDebt['NgayBatDau']) ?>" required>
              </div>
              <div class="col-md-6">
                <label for="edit_ngayDenHan" class="form-label small">Ngày Đến Hạn</label>
                <input type="date" class="form-control" id="edit_ngayDenHan" name="NgayDenHan" value="<?= htmlspecialchars($currentEditDebt['NgayDenHan']) ?>" required>
              </div>
              <div class="col-md-6">
                <label for="edit_trangThai" class="form-label small">Trạng Thái</label>
                <select class="form-select" id="edit_trangThai" name="TrangThai" required>
                    <option value="Chua tra" <?= $currentEditDebt['TrangThai'] == 'Chua tra' ? 'selected' : '' ?>>Chưa trả</option>
                    <option value="Da tra" <?= $currentEditDebt['TrangThai'] == 'Da tra' ? 'selected' : '' ?>>Đã trả</option>
                </select>
              </div>
          </div>
          
          <div class="d-flex justify-content-end mt-4">
              <button type="submit" class="btn btn-success me-2"><i class="fas fa-save"></i> Lưu Thay Đổi</button>
              <a href="no.php" class="btn btn-secondary"><i class="fas fa-times"></i> Hủy</a>
          </div>
      </form>
  </div>
  <?php endif; ?>
  <div class="panel mb-4">
    <h5 class="mb-3">Danh sách khoản nợ</h5>
    
    <?php if (empty($debts)): ?>
      <div class="text-center text-muted p-3">Chưa có khoản nợ nào. 🎉</div>
    <?php else: ?>
      <div class="list-group">
        <?php foreach ($debts as $debt): ?>
          
          <div class="list-group-item debt-row d-flex justify-content-between align-items-center">
            
            <div>
              <div class="fw-bold"><?= htmlspecialchars($debt['DoiTac']) ?></div>
              <div class="small-muted">
                Bắt đầu: <?= htmlspecialchars($debt['NgayBatDau']) ?> 
                • Đến hạn: **<?= htmlspecialchars($debt['NgayDenHan']) ?>**
              </div>
            </div>
            
            <div class="text-end">
              <div class="fw-bold mb-1"><?= formatCurrency($debt['SoTien']) ?></div>
              <div class="mt-1">
                <span class="status-pill <?= $debt['pill_class'] ?>">
                  <?= htmlspecialchars($debt['display_status']) ?>
                </span>
              </div>
              
              <div class="mt-2 d-flex gap-2 justify-content-end">
                
                <a href="no.php?edit_id=<?= $debt['KhoanNoID'] ?>" class="btn btn-sm btn-outline-secondary" title="Sửa">📝 Sửa</a>
                
                <button 
                    onclick="confirmDelete(<?= $debt['KhoanNoID'] ?>, '<?= htmlspecialchars($debt['DoiTac'], ENT_QUOTES) ?>')"
                    class='btn btn-sm btn-outline-danger' title='Xóa'>
                    🗑️ Xóa
                </button>
              </div>
            </div>
            
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  
  <a id="addDebtFormAnchor"></a>
  <div class="panel mt-4">
    <h5 class="mb-3">➕ Thêm Khoản Nợ Mới</h5>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="add_so_tien" class="form-label small">💰 Số Tiền Nợ (*)</label>
                <input type="number" step="0.01" class="form-control" id="add_so_tien" name="SoTien" required>
            </div>
            <div class="col-md-6">
                <label for="add_doi_tac" class="form-label small">🤝 Đối Tác/Người Cho Vay (*)</label>
                <input type="text" class="form-control" id="add_doi_tac" name="DoiTac" required>
            </div>
            <div class="col-md-6">
                <label for="add_ngay_bat_dau" class="form-label small">🗓️ Ngày Bắt Đầu (*)</label>
                <input type="date" class="form-control" id="add_ngay_bat_dau" name="NgayBatDau" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
                <label for="add_ngay_den_han" class="form-label small">⏰ Ngày Đến Hạn (*)</label>
                <input type="date" class="form-control" id="add_ngay_den_han" name="NgayDenHan" required>
            </div>
        </div>
        <p class="text-muted small mt-3">Trạng thái sẽ mặc định là **"Chưa trả"**.</p>
        
        <button type="submit" class="btn btn-primary w-100 mt-3">Lưu Khoản Nợ</button>
    </form>
  </div>
  </div>

<script>
    // Hàm xác nhận và xóa (sử dụng Form POST ẩn)
    function confirmDelete(id, partner) {
        if (confirm(`Bạn có chắc chắn muốn xóa khoản nợ với "${partner}" (ID: ${id}) không?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'no.php'; 
            
            // Action type
            let actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            form.appendChild(actionInput);
            
            // ID khoản nợ
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'KhoanNoID';
            idInput.value = id;

            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

<?php
if (file_exists(__DIR__ . '/sidebar.php')) include "sidebar.php";
if (file_exists(__DIR__ . '/footer.php')) include "footer.php";
?>
</body>
</html>
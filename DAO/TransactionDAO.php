<?php


class TransactionDAO {
    private $db;
    private $conn;

    public function __construct($dbInstance, $dbConnection) {
        $this->db = $dbInstance;
        $this->conn = $dbConnection;
    }

    public function deleteGiaoDich($giaoDichID, $userId): bool {
        $sqlDelete = "DELETE FROM GiaoDich WHERE GiaoDichID = $giaoDichID AND NguoiDungID = $userId";
        $result = $this->db->delete($sqlDelete); 
        
        if ($result) {
             return $this->conn->affected_rows > 0;
        }
        return false;
    }

    // 2. Cập nhật giao dịch
    public function updateGiaoDich($giaoDichID, $userId, $danhMucID, $soTien, $ngay, $ghiChu): bool {
        $sqlUpdate = "UPDATE GiaoDich SET 
                      DanhMucID = $danhMucID, SoTien = $soTien, Ngay = '$ngay', GhiChu = '$ghiChu' 
                      WHERE GiaoDichID = $giaoDichID AND NguoiDungID = $userId";
        $result = $this->db->update($sqlUpdate);
        return $result !== false;
    }
    

    // 3. Lấy tất cả danh mục
    public function getAllCategories(): array {
        $sqlCategories = "SELECT DanhMucID, Ten, Loai FROM DanhMuc ORDER BY Loai, Ten";
        $resCategories = $this->db->select($sqlCategories);
        $categories = [];
        if ($resCategories) {
            while ($row = $resCategories->fetch_assoc()) {
                $categories[] = $row;
            }
        }
        return $categories;
    }

    // 4. Lấy chi tiết giao dịch đang sửa
    public function getGiaoDichById($giaoDichID, $userId): ?array {
        $sqlEditTx = "SELECT GiaoDichID, DanhMucID, SoTien, Ngay, GhiChu FROM GiaoDich 
                      WHERE GiaoDichID = $giaoDichID AND NguoiDungID = $userId";
        $result = $this->db->select($sqlEditTx);
        
        if ($result) {
             return $result->fetch_assoc();
        }
        return null;
    }

    // 5. Tính tổng thu và chi trong tháng
    public function getMonthlyTotals($month, $userId): array {
        $sqlTotals = "
            SELECT
              SUM(CASE WHEN dm.Loai = 'Thu' THEN gd.SoTien ELSE 0 END) AS income,
              SUM(CASE WHEN dm.Loai = 'Chi' THEN gd.SoTien ELSE 0 END) AS expense
            FROM GiaoDich gd
            JOIN DanhMuc dm ON gd.DanhMucID = dm.DanhMucID
            WHERE DATE_FORMAT(gd.Ngay, '%Y-%m') = '$month' AND gd.NguoiDungID = $userId
        ";
        $result = $this->db->select($sqlTotals);
        
        $income = $expense = 0;
        if ($result && $row = $result->fetch_assoc()) {
            $income = (float)($row['income'] ?? 0);
            $expense = (float)($row['expense'] ?? 0);
        }
        return ['income' => $income, 'expense' => $expense];
    }
    
    // 6. Lấy chi tiết giao dịch trong tháng
    public function getMonthlyTransactions($month, $userId): array {
        $sqlTx = "
            SELECT gd.GiaoDichID, gd.DanhMucID,
                   IFNULL(gd.SoTien,0) AS SoTien, IFNULL(gd.Ngay,'1970-01-01') AS Ngay,IFNULL(gd.GhiChu,'') AS GhiChu,
                   IFNULL(dm.Loai,'') AS Loai,IFNULL(dm.Ten,'') AS Ten,IFNULL(dm.Icon,'') AS Icon 
            FROM GiaoDich gd
            JOIN DanhMuc dm ON gd.DanhMucID = dm.DanhMucID
            WHERE DATE_FORMAT(gd.Ngay, '%Y-%m') = '$month' AND gd.NguoiDungID = $userId
            ORDER BY gd.Ngay ASC, gd.GiaoDichID ASC
        ";
        $transactions = [];
        $result = $this->db->select($sqlTx);

        if ($result) {
            while ($r = $result->fetch_assoc()) {
                $day = (int)date("j", strtotime($r['Ngay']));
                $r['CategoryName'] = $r['Ten'];
                $r['TypeTrans'] = ($r['Loai'] === 'Chi') ? 'Chi' : 'Thu';
                $r['DisplayIconClass'] = $r['Icon']; 
                $transactions[$day][] = $r;
            }
        }
        return $transactions;
    }

}
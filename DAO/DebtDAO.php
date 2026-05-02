<?php
// FILE: DAO/DebtDAO.php

class DebtDAO {
    private $db;
    private $conn;

    public function __construct($database, $connection) {
        $this->db = $database; // Lớp Database
        $this->conn = $connection; // Kết nối mysqli
    }


    // CREATE (Thêm Khoản Nợ) - Dễ bị SQL Injection
    public function addDebt($userId, $soTien, $doiTac, $ngayBatDau, $ngayDenHan, $trangThai) {

        
        $sql = "
            INSERT INTO KhoanNo (NguoiDungID, SoTien, DoiTac, NgayBatDau, NgayDenHan, TrangThai)
            VALUES ({$userId}, {$soTien}, '{$doiTac}', '{$ngayBatDau}', '{$ngayDenHan}', '{$trangThai}')
        ";

        return $this->db->insert($sql); 
    }

    // READ (Lấy chi tiết khoản nợ theo ID và UserID) 
    public function getDebtById($khoanNoID, $userId) {
        $sql = "
            SELECT * FROM KhoanNo 
            WHERE KhoanNoID = {$khoanNoID} AND NguoiDungID = {$userId}
        ";
        $result = $this->db->select($sql);
        if ($result) {
            return $result->fetch_assoc();
        }
        return null;
    }
    
    public function updateDebt($khoanNoID, $userId, $soTien, $doiTac, $ngayBatDau, $ngayDenHan, $trangThai) {
        $sql = "
            UPDATE KhoanNo 
            SET SoTien = {$soTien}, 
                DoiTac = '{$doiTac}', 
                NgayBatDau = '{$ngayBatDau}', 
                NgayDenHan = '{$ngayDenHan}', 
                TrangThai = '{$trangThai}'
            WHERE KhoanNoID = {$khoanNoID} AND NguoiDungID = {$userId}
        ";
        return $this->db->update($sql);
    }


    public function deleteDebt($khoanNoID, $userId) {
        $sql = "
            DELETE FROM KhoanNo 
            WHERE KhoanNoID = {$khoanNoID} AND NguoiDungID = {$userId}
        ";
        return $this->db->delete($sql);
    }
    

    public function getDebtSummary($userId) {

        $sql = "
            SELECT
              IFNULL(SUM(CASE WHEN TrangThai <> 'Da tra' THEN SoTien ELSE 0 END), 0) AS total_owed,
              IFNULL(SUM(CASE WHEN TrangThai <> 'Da tra' AND NgayDenHan < CURDATE() THEN SoTien ELSE 0 END), 0) AS total_overdue,
              IFNULL(SUM(CASE WHEN TrangThai <> 'Da tra' AND NgayDenHan BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN SoTien ELSE 0 END), 0) AS total_due_30
            FROM KhoanNo
            WHERE NguoiDungID = {$userId}
        ";
        $result = $this->db->select($sql);
        if ($result) {
            return $result->fetch_assoc();
        }
        return ['total_owed' => 0, 'total_overdue' => 0, 'total_due_30' => 0];
    }
    
    public function getDebtList($userId) {
        $sql = "
            SELECT KhoanNoID, SoTien, DoiTac, NgayBatDau, NgayDenHan, TrangThai
            FROM KhoanNo
            WHERE NguoiDungID = {$userId}
            ORDER BY NgayDenHan ASC, KhoanNoID ASC
        ";
        $result = $this->db->select($sql);
        
        $debts = [];
        if ($result) {
            while ($r = $result->fetch_assoc()) {
                 $status = $r['TrangThai'];
                 $dueDate = $r['NgayDenHan'];
                                 $isOverdue = ($status !== 'Da tra' && strtotime($dueDate) < strtotime(date('Y-m-d')));
                 
                 if ($status === 'Da tra') {
                    $r['pill_class'] = 'st-paid';
                    $r['display_status'] = 'Đã trả';
                 } elseif ($isOverdue) {
                    $r['pill_class'] = 'st-late';
                    $r['display_status'] = 'Quá hạn'; 
                 } else {
                    $r['pill_class'] = 'st-unpaid';
                    $r['display_status'] = 'Chưa trả'; 
                 }
                $debts[] = $r;
            }
        }
        return $debts;
    }
}
?>
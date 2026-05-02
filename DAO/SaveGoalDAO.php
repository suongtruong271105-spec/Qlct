<?php
  include_once __DIR__ . "/../Connect/database.php";

  class SaveGoalDAO {
    private $db;
    public function __construct() {
      $this->db = new Database();
    }
    
    public function addNewSaveGoal($NguoiDungID, $ten, $dich, $ngay_bd, $ngay_kt) {
      $query = "INSERT INTO muctieutietkiem (NguoiDungID, TenMucTieu, MucTieuSoTien, SoTienHienTai, NgayBatDau, NgayKetThuc, TrangThai) 
                  VALUES ('$NguoiDungID', '$ten', '$dich', 0, '$ngay_bd', '$ngay_kt', 'Dang dien ra')";
      $result = $this->db->insert($query);
      return $result > 0;
    }
    public function addMoney($id, $amount) {
      $query = "UPDATE muctieutietkiem SET SoTienHienTai = SoTienHienTai + '$amount' WHERE MucTieuID = '$id'";
      $result = $this->db->update($query);
      return $result > 0;
    }
    public function showSaveProcess($id) {
      $query = "SELECT * FROM muctieutietkiem WHERE MucTieuID = '$id'";
      $result = $this->db->select($query);
      if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
      }
    }
    public function changeStatusSaveGoal($id) {
      $query = "UPDATE muctieutietkiem SET TrangThai = 'Hoan thanh' WHERE MucTieuID = '$id'";
      $result = $this->db->update($query);
      return $result > 0;
    }
    public function deleteSaveGoal($id) {
      $query = "DELETE FROM muctieutietkiem WHERE muctieutietkiem.MucTieuID = '$id'";
      $result = $this->db->delete($query);
      return $result;
    }
    public function getListSaveGoal($user_id) {
      $query = "SELECT * FROM muctieutietkiem WHERE NguoiDungID = $user_id ORDER BY field(TrangThai, 'Dang dien ra', 'Hoan thanh', 'Huy bo'), NgayKetThuc ASC";
      $result = $this->db->select($query);
      return $result;
    }
  }
?>
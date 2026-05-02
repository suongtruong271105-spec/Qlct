<?php 
include_once __DIR__ . "/../Connect/database.php";

class ReportDAO {
  private $db;
  public function __construct(){
    $this->db = new Database();
  }
  public function checkProfileReport($NguoiDungID){
    $query = "SELECT * FROM `nguoidung` WHERE NguoiDungID = '$NguoiDungID';";
    $result = $this->db->select($query);
    return $result;
  }
  public function showIncomeChart($NguoiDungID){
    $query = "SELECT SUM(giaodich.SoTien) AS TongThu FROM `danhmuc`, `giaodich` WHERE danhmuc.DanhMucID = giaodich.DanhMucID and loai = 'thu' and giaodich.NguoiDungID = '$NguoiDungID';";
    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0){
      return $result->fetch_assoc()['TongThu'];
    }
  }
  public function showExpenseChart($NguoiDungID){
    $query = "SELECT SUM(giaodich.Sotien) AS TongChi FROM `danhmuc`, `giaodich` WHERE danhmuc.DanhMucID = giaodich.DanhMucID and loai = 'chi' and giaodich.NguoiDungID = '$NguoiDungID';";
    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0){
      return $result->fetch_assoc()['TongChi'];
    }
  }
  public function showSaveChart($NguoiDungID){
    $query = "SELECT SUM(SoTienHienTai) AS TongTietKiem FROM  muctieutietkiem WHERE NguoiDungID = '$NguoiDungID';";
    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0){
      return $result->fetch_assoc()['TongTietKiem'];
    }
  }
  public function showAllIncomeExpenseSave($NguoiDungID){
    $query = "SELECT * FROM `giaodich`, `muctieutietkiem` WHERE giaodich.NguoiDungID = muctieutietkiem.NguoiDungID AND giaodich.NguoiDungID = '$NguoiDungID';";
    $result = $this->db->select($query);
    if ($result && $result->num_rows > 0){
      return $result->fetch_assoc();
    }
    return null;
  }
  public function getMonthReport($NguoiDungID){
    $query = "SELECT MONTH(giaodich.Ngay) AS Thang, danhmuc.Loai, SUM(giaodich.SoTien) AS TongTien FROM `giaodich`, `danhmuc` WHERE danhmuc.DanhMucID = giaodich.DanhMucID AND NguoiDungID = '$NguoiDungID' AND YEAR(giaodich.Ngay) = YEAR(CURRENT_DATE()) GROUP BY Thang, danhmuc.Loai ORDER BY giaodich.Ngay ASC;";
    $result = $this->db->select($query);
    return $result;
  }

}
?>

<?php
  include_once __DIR__. "../Util/database.php";

  class AuthDAO{
    private $db;

    public function __construct(){
      $this->db = new Database();
    }

    public function register($Name, $Email, $Password){
      $Name = $this->db->escape($Name);
      $Email = $this->db->escape($Email);
      $query = "INSERT INTO nguoidung (HoTen, Email, MatKhauHash) VALUES ('$Name', '$Email', '$Password')";
      return $this->db->insert($query);
    }

    public function getUserByEmail($Email){
      $Email = $this->db->escape($Email);
      $query = "SELECT * FROM nguoidung WHERE Email = '$Email' LIMIT 1";
      $result = $this->db->select($query);
      if ($result && $result->num_rows > 0){
        return $result->fetch_assoc();
      }
      return false;
    }
  }
?>
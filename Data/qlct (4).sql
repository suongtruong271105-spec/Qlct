-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2025 at 12:01 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `qlct`
--

-- --------------------------------------------------------

--
-- Table structure for table `blog`
--

CREATE TABLE `blog` (
  `BlogID` int(11) NOT NULL,
  `NguoiDungID` int(11) NOT NULL,
  `TieuDe` varchar(200) NOT NULL,
  `NoiDung` text NOT NULL,
  `NgayDang` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog`
--

INSERT INTO `blog` (`BlogID`, `NguoiDungID`, `TieuDe`, `NoiDung`, `NgayDang`) VALUES
(2, 2, 'Quản lý tiền lương', 'Hướng dẫn chi tiết cách phân chia tiền lương của bạn ngay khi nhận được. Áp dụng quy tắc 50/30/20 hoặc phương pháp chia phong bì để đảm bảo bạn đạt được các mục tiêu tài chính hàng tháng.', '2025-09-02'),
(3, 3, 'Kinh nghiệm trả nợ', 'Nếu bạn đang vật lộn với các khoản nợ, hãy tham khảo chiến lược trả nợ hiệu quả nhất: phương pháp trả nợ tuyết lăn (snowball) hoặc tuyết lở (avalanche). Bắt đầu hành trình thoát nợ ngay hôm nay!', '2025-09-03'),
(4, 4, 'Thử thách tiết kiệm 30 ngày', 'Tham gia thử thách 30 ngày để thay đổi thói quen chi tiêu của bạn! Bài viết này sẽ giúp bạn lên kế hoạch, ví dụ như tránh xa những chi tiêu không cần thiết như cà phê sữa đá, để tích lũy được một khoản tiền bất ngờ.', '2025-09-04'),
(5, 5, 'Quản lý chi tiêu gia đình', 'Việc quản lý tài chính gia đình đòi hỏi sự phối hợp. Tìm hiểu cách thiết lập ngân sách chung, phân chia chi phí điện nước và ăn uống, và cách đặt các mục tiêu tiết kiệm chung cho cả gia đình.', '2025-09-05');

-- --------------------------------------------------------

--
-- Table structure for table `danhmuc`
--

CREATE TABLE `danhmuc` (
  `DanhMucID` int(11) NOT NULL,
  `Ten` varchar(100) NOT NULL,
  `Loai` enum('Thu','Chi') NOT NULL,
  `icon` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `danhmuc`
--

INSERT INTO `danhmuc` (`DanhMucID`, `Ten`, `Loai`, `icon`) VALUES
(1, 'Lương', 'Thu', 'fa-solid fa-money-bill-wave'),
(2, 'Thuởng', 'Thu', 'fa-solid fa-gift'),
(3, 'Lãi Ngân Hàng', 'Thu', 'fa-solid fa-piggy-bank'),
(4, 'Bán Đồ Cũ', 'Thu', 'fa-solid fa-tag'),
(5, 'Khác', 'Thu', 'fa-solid fa-circle-info'),
(6, 'Ăn Uống', 'Chi', 'fa-solid fa-utensils'),
(7, 'Đi Lại', 'Chi', 'fa-solid fa-bus'),
(8, 'Mua Sắm', 'Chi', 'fa-solid fa-bag-shopping'),
(9, 'Giải Trí', 'Chi', 'fa-solid fa-champagne-glasses'),
(10, 'Hóa Đơn Điện Nước', 'Chi', 'fa-solid fa-lightbulb');

-- --------------------------------------------------------

--
-- Table structure for table `giaodich`
--

CREATE TABLE `giaodich` (
  `GiaoDichID` int(11) NOT NULL,
  `NguoiDungID` int(11) NOT NULL,
  `DanhMucID` int(11) NOT NULL,
  `SoTien` decimal(15,2) NOT NULL,
  `Ngay` date NOT NULL,
  `GhiChu` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `giaodich`
--

INSERT INTO `giaodich` (`GiaoDichID`, `NguoiDungID`, `DanhMucID`, `SoTien`, `Ngay`, `GhiChu`) VALUES
(1, 1, 1, 15000000.00, '2025-09-01', 'Lương tháng 9'),
(2, 2, 6, 200000.00, '2025-09-02', 'Ăn trưa'),
(3, 3, 7, 50000.00, '2025-09-03', 'Xe buýt'),
(4, 4, 2, 2000000.00, '2025-09-05', 'Thuởng dự án'),
(5, 5, 8, 500000.00, '2025-09-06', 'Mua áo'),
(6, 6, 9, 300000.00, '2025-09-07', 'Xem phim'),
(7, 7, 10, 400000.00, '2025-09-08', 'Tiền điện'),
(8, 8, 3, 1000000.00, '2025-09-09', 'Tiền lãi ngân hàng'),
(9, 9, 6, 100000.00, '2025-09-10', 'Ăn tối'),
(10, 10, 4, 1500000.00, '2025-09-11', 'Bán laptop cũ'),
(11, 1, 1, 12000000.00, '2025-09-12', 'Lương tháng 9'),
(12, 1, 6, 250000.00, '2025-09-13', 'Ăn trưa'),
(13, 1, 7, 55000.00, '2025-09-14', 'Đi xe buýt'),
(14, 2, 2, 3000000.00, '2025-09-12', 'Thuởng dự án tháng 9'),
(15, 2, 8, 700000.00, '2025-09-13', 'Mua quần áo'),
(16, 3, 4, 1200000.00, '2025-09-15', 'Chi phí sinh hoạt'),
(17, 3, 6, 310000.00, '2025-09-16', 'Ăn tối'),
(18, 4, 3, 1500000.00, '2025-09-17', 'Lãi ngân hàng tháng 9'),
(19, 4, 7, 200000.00, '2025-09-18', 'Chi phí di chuyển'),
(20, 5, 1, 18000000.00, '2025-09-19', 'Lương tháng 9'),
(21, 6, 5, 850000.00, '2025-09-20', 'Mua đồ dùng gia đình'),
(22, 6, 8, 1000000.00, '2025-09-21', 'Chi phí giải trí'),
(23, 7, 2, 2500000.00, '2025-09-22', 'Thuởng nhạc'),
(24, 7, 6, 400000.00, '2025-09-23', 'Chi phí ăn uống'),
(25, 8, 3, 900000.00, '2025-09-24', 'Lãi suất tiền gửi ngân hàng'),
(26, 8, 9, 450000.00, '2025-09-25', 'Hóa đơn điện thoại'),
(27, 9, 4, 3000000.00, '2025-09-26', 'Chi phí học tập'),
(28, 9, 10, 700000.00, '2025-09-27', 'Mua sách vở'),
(29, 10, 1, 10000000.00, '2025-09-28', 'Lương tháng 9'),
(30, 10, 7, 300000.00, '2025-09-29', 'Chi phí đi lại'),
(31, 2, 1, 13500000.00, '2025-10-01', 'Lương tháng 10'),
(32, 2, 2, 3000000.00, '2025-10-02', 'Thuởng dự án tháng 10'),
(33, 2, 6, 600000.00, '2025-10-03', 'Chi phí ăn uống tại nhà hàng'),
(34, 2, 8, 700000.00, '2025-10-04', 'Mua sắm quần áo mùa đông'),
(35, 2, 7, 50000.00, '2025-10-05', 'Chi phí di chuyển ô tô'),
(36, 2, 6, 250000.00, '2025-10-06', 'Chi phí ăn sáng hàng ngày'),
(37, 2, 9, 300000.00, '2025-10-07', 'Hóa đơn internet tháng 10'),
(38, 2, 10, 400000.00, '2025-10-08', 'Mua đồ dùng học tập'),
(39, 1, 6, 100000.00, '2025-09-12', 'banh xeo'),
(40, 1, 8, 100000.00, '2025-10-09', 'mua đồ tết'),
(41, 1, 6, 20000.00, '2025-09-12', 'banh mi'),
(42, 1, 5, 800000.00, '2025-09-16', 'nap game'),
(43, 1, 1, 100.00, '0000-00-00', NULL),
(44, 1, 8, 100000.00, '2025-12-02', NULL),
(45, 1, 1, 10000000.00, '2025-12-03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hanmuc`
--

CREATE TABLE `hanmuc` (
  `HanMucID` int(11) NOT NULL,
  `NguoiDungID` int(11) NOT NULL,
  `DanhMucID` int(11) NOT NULL,
  `SoTienHanMuc` decimal(15,2) NOT NULL,
  `Thang` char(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hanmuc`
--

INSERT INTO `hanmuc` (`HanMucID`, `NguoiDungID`, `DanhMucID`, `SoTienHanMuc`, `Thang`) VALUES
(1, 1, 6, 78876765.00, '2025-09'),
(2, 1, 6, 10.00, '2025-09');

-- --------------------------------------------------------

--
-- Table structure for table `khoanno`
--

CREATE TABLE `khoanno` (
  `KhoanNoID` int(11) NOT NULL,
  `NguoiDungID` int(11) NOT NULL,
  `SoTien` decimal(15,2) NOT NULL,
  `DoiTac` varchar(100) NOT NULL,
  `NgayBatDau` date NOT NULL,
  `NgayDenHan` date NOT NULL,
  `TrangThai` enum('Chua tra','Da tra','Tre han') DEFAULT 'Chua tra'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `khoanno`
--

INSERT INTO `khoanno` (`KhoanNoID`, `NguoiDungID`, `SoTien`, `DoiTac`, `NgayBatDau`, `NgayDenHan`, `TrangThai`) VALUES
(2, 2, 2000000.00, 'Nguyễn Văn Z', '2025-09-01', '2025-11-01', 'Chua tra'),
(3, 3, 1500000.00, 'Agribank', '2025-09-10', '2025-11-10', 'Chua tra'),
(4, 4, 2500000.00, 'Tiền mặt', '2025-08-01', '2025-10-30', 'Tre han'),
(5, 5, 1000000.00, 'Bạn bè', '2025-10-02', '2025-12-15', 'Chua tra'),
(12, 1, 100000.00, 'fhhg', '2025-11-29', '2025-12-17', 'Da tra'),
(13, 1, 100000.00, 'dgdg', '2025-11-29', '2026-01-20', 'Da tra'),
(15, 1, 100000.00, 'nhu', '2025-11-29', '2025-11-30', 'Chua tra'),
(16, 1, 100000.00, 'sfszsfz', '2025-11-06', '2025-11-25', 'Chua tra'),
(17, 1, 500000.00, 'em', '2025-12-07', '2025-12-10', 'Chua tra');

-- --------------------------------------------------------

--
-- Table structure for table `muctieutietkiem`
--

CREATE TABLE `muctieutietkiem` (
  `MucTieuID` int(11) NOT NULL,
  `NguoiDungID` int(11) NOT NULL,
  `TenMucTieu` varchar(255) NOT NULL,
  `MucTieuSoTien` decimal(15,2) NOT NULL,
  `SoTienHienTai` decimal(15,2) DEFAULT 0.00,
  `NgayBatDau` date NOT NULL,
  `NgayKetThuc` date NOT NULL,
  `TrangThai` enum('Dang dien ra','Hoan thanh','Huy bo') DEFAULT 'Dang dien ra'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `muctieutietkiem`
--

INSERT INTO `muctieutietkiem` (`MucTieuID`, `NguoiDungID`, `TenMucTieu`, `MucTieuSoTien`, `SoTienHienTai`, `NgayBatDau`, `NgayKetThuc`, `TrangThai`) VALUES
(1, 1, 'Tiền đặt cọc mua nhà', 10000000.00, 2000000.00, '2025-09-01', '2025-12-31', 'Dang dien ra'),
(2, 2, 'Quỹ du lịch Châu Âu', 5000000.00, 1000000.00, '2025-09-05', '2025-11-30', 'Dang dien ra'),
(3, 3, 'Mua máy ảnh chuyên nghiệp', 3000000.00, 500000.00, '2025-10-01', '2025-11-30', 'Dang dien ra'),
(4, 4, 'Quỹ học tiếng Anh', 10000000.00, 4000000.00, '2025-10-01', '2026-03-01', 'Dang dien ra'),
(5, 5, 'Quỹ dự phòng khẩn cấp', 8000000.00, 2000000.00, '2025-09-15', '2025-12-15', 'Dang dien ra');

-- --------------------------------------------------------

--
-- Table structure for table `ngansach`
--

CREATE TABLE `ngansach` (
  `NganSachID` int(11) NOT NULL,
  `NguoiDungID` int(11) NOT NULL,
  `DanhMucID` int(11) NOT NULL,
  `GioiHanSoTien` decimal(15,2) NOT NULL,
  `Thang` char(7) NOT NULL,
  `TrangThai` enum('Dang ap dung','Vuot gioi han','Con trong','Het han') DEFAULT 'Dang ap dung'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ngansach`
--

INSERT INTO `ngansach` (`NganSachID`, `NguoiDungID`, `DanhMucID`, `GioiHanSoTien`, `Thang`, `TrangThai`) VALUES
(1, 1, 6, 3000000.00, '2025-09', 'Dang ap dung'),
(2, 2, 7, 1000000.00, '2025-09', 'Dang ap dung'),
(3, 3, 8, 2000000.00, '2025-09', 'Dang ap dung'),
(4, 4, 9, 1500000.00, '2025-09', 'Dang ap dung'),
(5, 5, 10, 2500000.00, '2025-09', 'Dang ap dung');

-- --------------------------------------------------------

--
-- Table structure for table `nguoidung`
--

CREATE TABLE `nguoidung` (
  `NguoiDungID` int(11) NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `MatKhauHash` varchar(255) NOT NULL,
  `VaiTro` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nguoidung`
--

INSERT INTO `nguoidung` (`NguoiDungID`, `HoTen`, `Email`, `MatKhauHash`, `VaiTro`) VALUES
(1, 'Nguyễn Văn A', 'a@gmail.com', 'hash1', 1),
(2, 'Trần Thị B', 'b@gmail.com', 'hash2', 0),
(3, 'Lê Văn C', 'c@gmail.com', 'hash3', 0),
(4, 'Phạm Thị D', 'd@gmail.com', 'hash4', 0),
(5, 'Hoàng Văn E', 'e@gmail.com', 'hash5', 0),
(6, 'Nguyễn Thị F', 'f@gmail.com', 'hash6', 0),
(7, 'Trần Văn G', 'g@gmail.com', 'hash7', 0),
(8, 'Lê Thị H', 'h@gmail.com', 'hash8', 0),
(9, 'Phạm Văn I', 'i@gmail.com', 'hash9', 0),
(10, 'Hoàng Thị J', 'j@gmail.com', 'hash10', 0),
(11, 'b', 'hihi@gmail.com', '$2y$10$saUXJO1V2o.buHZeAnsgGuyL8bWehDyRtyvldTvkKqnhSCjtxmw4C', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blog`
--
ALTER TABLE `blog`
  ADD PRIMARY KEY (`BlogID`),
  ADD KEY `NguoiDungID` (`NguoiDungID`);

--
-- Indexes for table `danhmuc`
--
ALTER TABLE `danhmuc`
  ADD PRIMARY KEY (`DanhMucID`);

--
-- Indexes for table `giaodich`
--
ALTER TABLE `giaodich`
  ADD PRIMARY KEY (`GiaoDichID`),
  ADD KEY `NguoiDungID` (`NguoiDungID`),
  ADD KEY `DanhMucID` (`DanhMucID`);

--
-- Indexes for table `hanmuc`
--
ALTER TABLE `hanmuc`
  ADD PRIMARY KEY (`HanMucID`),
  ADD KEY `NguoiDungID` (`NguoiDungID`),
  ADD KEY `DanhMucID` (`DanhMucID`);

--
-- Indexes for table `khoanno`
--
ALTER TABLE `khoanno`
  ADD PRIMARY KEY (`KhoanNoID`),
  ADD KEY `NguoiDungID` (`NguoiDungID`);

--
-- Indexes for table `muctieutietkiem`
--
ALTER TABLE `muctieutietkiem`
  ADD PRIMARY KEY (`MucTieuID`),
  ADD KEY `NguoiDungID` (`NguoiDungID`);

--
-- Indexes for table `ngansach`
--
ALTER TABLE `ngansach`
  ADD PRIMARY KEY (`NganSachID`),
  ADD KEY `NguoiDungID` (`NguoiDungID`),
  ADD KEY `DanhMucID` (`DanhMucID`);

--
-- Indexes for table `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`NguoiDungID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blog`
--
ALTER TABLE `blog`
  MODIFY `BlogID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `danhmuc`
--
ALTER TABLE `danhmuc`
  MODIFY `DanhMucID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `giaodich`
--
ALTER TABLE `giaodich`
  MODIFY `GiaoDichID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `hanmuc`
--
ALTER TABLE `hanmuc`
  MODIFY `HanMucID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `khoanno`
--
ALTER TABLE `khoanno`
  MODIFY `KhoanNoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `muctieutietkiem`
--
ALTER TABLE `muctieutietkiem`
  MODIFY `MucTieuID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ngansach`
--
ALTER TABLE `ngansach`
  MODIFY `NganSachID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `NguoiDungID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blog`
--
ALTER TABLE `blog`
  ADD CONSTRAINT `blog_ibfk_1` FOREIGN KEY (`NguoiDungID`) REFERENCES `nguoidung` (`NguoiDungID`) ON DELETE CASCADE;

--
-- Constraints for table `giaodich`
--
ALTER TABLE `giaodich`
  ADD CONSTRAINT `giaodich_ibfk_1` FOREIGN KEY (`NguoiDungID`) REFERENCES `nguoidung` (`NguoiDungID`) ON DELETE CASCADE,
  ADD CONSTRAINT `giaodich_ibfk_2` FOREIGN KEY (`DanhMucID`) REFERENCES `danhmuc` (`DanhMucID`) ON DELETE CASCADE;

--
-- Constraints for table `hanmuc`
--
ALTER TABLE `hanmuc`
  ADD CONSTRAINT `hanmuc_ibfk_1` FOREIGN KEY (`NguoiDungID`) REFERENCES `nguoidung` (`NguoiDungID`) ON DELETE CASCADE,
  ADD CONSTRAINT `hanmuc_ibfk_2` FOREIGN KEY (`DanhMucID`) REFERENCES `danhmuc` (`DanhMucID`) ON DELETE CASCADE;

--
-- Constraints for table `khoanno`
--
ALTER TABLE `khoanno`
  ADD CONSTRAINT `khoanno_ibfk_1` FOREIGN KEY (`NguoiDungID`) REFERENCES `nguoidung` (`NguoiDungID`) ON DELETE CASCADE;

--
-- Constraints for table `muctieutietkiem`
--
ALTER TABLE `muctieutietkiem`
  ADD CONSTRAINT `muctieutietkiem_ibfk_1` FOREIGN KEY (`NguoiDungID`) REFERENCES `nguoidung` (`NguoiDungID`) ON DELETE CASCADE;

--
-- Constraints for table `ngansach`
--
ALTER TABLE `ngansach`
  ADD CONSTRAINT `ngansach_ibfk_1` FOREIGN KEY (`NguoiDungID`) REFERENCES `nguoidung` (`NguoiDungID`) ON DELETE CASCADE,
  ADD CONSTRAINT `ngansach_ibfk_2` FOREIGN KEY (`DanhMucID`) REFERENCES `danhmuc` (`DanhMucID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

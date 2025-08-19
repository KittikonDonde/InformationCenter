<?php
// header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$loggedInName = $_SESSION['fullname'] ?? 'Guest';
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ระบบขอข้อมูลสถิติทางการแพทย์</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body { background-color: #f8f9fa; }
    .navbar-custom {
      background-color: #e91e63;
    }
    .navbar-custom .navbar-brand,
    .navbar-custom .nav-link,
    .navbar-custom .dropdown-item {
      color: white;
    }
    .navbar-custom .nav-link:hover,
    .navbar-custom .dropdown-item:hover {
      color: #ffcdd2;
    }
    .navbar-custom .dropdown-menu {
      background-color: #f8bbd0;
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">ระบบขอข้อมูลสถิติทางการแพทย์</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNavDropdown">
      <ul class="navbar-nav align-items-center">

        <!-- เมนูหลัก -->
        <li class="nav-item">
          <a class="nav-link" href="index.php">หน้าแรก</a>
        </li>

        <!-- เมนูดรอปดาวน์ 1 -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            จัดการคำขอ
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="request_medstat_form.php">เพิ่มคำขอ</a></li>
            <!-- <li><a class="dropdown-item" href="request_list.php">รายการคำขอ</a></li> -->
          </ul>
        </li>

        <!-- เมนูดรอปดาวน์ 2 -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            รายงาน
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="report_summary.php">สรุปรายเดือน</a></li>
            <!-- <li><a class="dropdown-item" href="report_by_purpose.php">สรุปตามวัตถุประสงค์</a></li> -->
          </ul>
        </li>

        <!-- ชื่อผู้ใช้และลิงก์ออกจากระบบ -->
        <li class="nav-item ms-3">
          <span class="navbar-text text-white">
            <?= htmlspecialchars($loggedInName) ?> |
            <a href="logout.php" class="text-white text-decoration-underline">ออกจากระบบ</a>
          </span>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container py-4">

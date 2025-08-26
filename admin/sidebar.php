<?php
include "../koneksi.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Produk</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
    }
    html, body {
      height: auto;
      min-height: 100vh;
      margin: 0;
      padding: 0;
    }
    body {
      background-color: #f5f6fa;
      padding-left: 270px; /* beri ruang untuk sidebar agar konten tidak tertutup */
      min-height: 100vh;
      margin: 0;
      font-family: 'Inter', sans-serif;
    }
    .sidebar {
      position: fixed;
      width: 250px;
      background: linear-gradient( #f3e8ff, #fbe4ff);
      color: #333;
      padding: 30px 20px;
      margin: 20px 0 0 20px;
      border-radius: 16px;
      box-shadow: 4px 4px 12px rgba(0, 0, 0, 0.1);
      height: 130vh;
      top: 0;
      left: 0;
    } 
    .sidebar .menu-title {
      font-size: 13px;
      font-weight: 600;
      color:rgb(142, 54, 219);
      margin: 20px 0 10px 5px;
    }
    .sidebar .nav-link {
      padding: 12px 14px;
      margin-bottom: 10px;
      border-radius: 12px;
      background-color: #fff;
      color:rgb(142, 54, 219);
      text-decoration: none;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 12px;
      transition: all 0.3s ease;
      border: 1px solid #e0e0e0;
    }
    .sidebar .nav-link:hover {
      background-color: #e9e5ff;
      color:rgb(142, 54, 219);
    }
    .dropdown-toggle {
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .submenu {
      margin-left: 30px;
      margin-top: 10px;
    }
    .submenu a {
      font-size: 14px;
      display: block;
      margin: 6px 0;
      text-decoration: none;
      color: #6c63ff;
    }
    .submenu a:hover {
      text-decoration: underline;
    }
    .hidden {
      display: none;
    }
  </style>
</head>
<body>
 <div class="sidebar">
  <h4 class="text-center mb-4" style="font-weight: 700; color:rgb(142, 54, 219)">Dashboard GlowGenic</h4>

  <div class="menu-title">Menu Utama</div>
  <a href="index.php" class="nav-link"><i class="bi bi-house-door-fill"></i> Dashboard</a>

  <div class="menu-title">Data Master</div>
  <a href="dataproduk.php" class="nav-link"><i class="bi bi-box-seam"></i> Produk</a>
  <a href="kategori.php" class="nav-link"><i class="bi bi-tags-fill"></i> Kategori</a>

  <div class="menu-title">Transaksi</div>
  <a href="pesanan_masuk.php" class="nav-link"><i class="bi bi-cart-check-fill"></i> Pesanan Masuk</a>

  <div class="mt-5">
    <div class="menu-title">Akun</div>
    <a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </div>
</div>
  <script>
    function toggleDropdown() {
      const submenu = document.getElementById('submenu');
      submenu.classList.toggle('hidden');
    }
  </script>
</body>
</html>
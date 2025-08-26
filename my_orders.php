<?php
// Memulai session untuk mengakses data user yang login
session_start();

// Menginclude file koneksi database
include 'koneksi.php';

// Cek jika user belum login
if (!isset($_SESSION['users_id'])) {
    // Tampilkan alert dan redirect ke halaman login
    echo "<script>alert('Silakan login terlebih dahulu'); window.location.href = 'login.php';</script>";
    exit;
}

// Mengambil user_id dari session dan konversi(mengubah) ke integer untuk keamanan
$user_id = intval($_SESSION['users_id']);

// Mengambil parameter status filter dari URL, default 'all' jika tidak ada
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

$where_clause = "WHERE p.users_id = $user_id";

// Jika tidak sedang filter status tertentu, sembunyikan pesanan yang dibatalkan, pembayaran ditolak, atau bukti pembayaran ditolak
if ($status_filter === 'all') {
 $where_clause .= " AND p.status NOT IN ('cancelled', 'payment_rejected')";
} else if ($status_filter === 'ditolak') {
    // Filter khusus untuk bukti pembayaran yang ditolak
    $where_clause .= " AND p.status_verifikasi = 'ditolak'";
} else {
    $status_safe = mysqli_real_escape_string($koneksi, $status_filter);
    $where_clause .= " AND p.status = '$status_safe'";
}


// Query untuk mengambil data pemesanan - tambahkan kolom untuk verifikasi
$pemesanan_query = mysqli_query($koneksi, " SELECT 
        p.pemesanan_id, 
        p.status, 
        p.tanggal_pemesanan, 
        p.harga_total, 
        p.alamat,
        p.no_hp,
        p.nama_penerima,
        p.status_verifikasi,
        bayar.metode_pembayaran,
        bayar.bukti_pembayaran,
        bayar.tanggal_pembayaran
    FROM pemesanan p
    LEFT JOIN pembayaran bayar ON p.pembayaran_id = bayar.pembayaran_id
    $where_clause
    ORDER BY p.tanggal_pemesanan DESC
");

// Cek jika ada pesanan yang baru dibuat
if (isset($_SESSION['pemesanan_sudah_dibuat'])) {
    $pemesanan_id = $_SESSION['pemesanan_sudah_dibuat'];
    // Tampilkan pesan sukses pembuatan pesanan
    echo "Pesanan berhasil dibuat dengan ID: " . $pemesanan_id;
}

// Cek jika form "Selesai" dikirimkan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pemesanan_id'])) {
    $pemesanan_id = intval($_POST['pemesanan_id']);

    // Pastikan pesanan milik user yang sedang login
    $cek_pesanan = mysqli_query($koneksi, "SELECT * FROM pemesanan WHERE pemesanan_id = $pemesanan_id AND users_id = $user_id AND status = 'shipped'");

    if (mysqli_num_rows($cek_pesanan) > 0) {
        // Update status menjadi completed
        mysqli_query($koneksi, "UPDATE pemesanan SET status = 'completed' WHERE pemesanan_id = $pemesanan_id");

        // Beri pesan sukses (opsional)
        echo "<script>alert('Pesanan telah diselesaikan!'); window.location.href='my_orders.php';</script>";
        exit;
    }
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Orders | Glowgenic</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #fff0f6;
      font-family: 'Segoe UI', sans-serif;
    }
    .header-title {
      font-family: 'Playfair Display', serif;
      font-weight: 600;
      text-align: center;
      font-size: 38px;
      color: #6b4c57;
      margin: 50px 0 30px;
    }
    .order-card {
      background: linear-gradient(to bottom right, #ffffff, #ffe6f0);
      border-radius: 24px;
      box-shadow: 0 10px 30px rgba(255, 182, 193, 0.3);
      padding: 30px;
      margin-bottom: 60px;
    }
    .order-header {
      border-bottom: 2px dashed #ffc9dc;
      padding-bottom: 18px;
      margin-bottom: 25px;
    }
    .label {
      font-size: 13px;
      color: #a58691;
    }
    .sub-total {
      font-size: 22px;
      font-weight: bold;
      color: #4d2c34;
    }
    .badge-status {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            background: #d8b4fe;
            color: #6b21a8;
        }
        .badge-status.pending { background: #d8b4fe; color: #6b21a8; }
        .badge-status.processing { background: #a78bfa; color: white; }
        .badge-status.shipped { background: #f9a8d4; color: #831843; }
        .badge-status.completed { background: #bbf7d0; color: #166534; }
        .badge-status.canceled { background: #fca5a5; color: #991b1b; }
        .badge-status.payment_rejected { background: #fca5a5; color: #991b1b; }
        .badge-status.ditolak { background: #8b5cf6; color: white; }
        
    .verification-status {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.85em;
        font-weight: 500;
        margin-left: 10px;
    }
    .verification-status.pending { background: #fef3c7; color: #d97706; }
    .verification-status.verified { background: #d1fae5; color: #065f46; }
    .verification-status.ditolak { background: #fef2f2; color: #dc2626; }
    
    .item-row {
      display: flex;
      justify-content: space-between;
      gap: 30px;
      flex-wrap: wrap;
      margin-top: 30px;
    }
    .left-column {
      display: flex;
      gap: 25px;
      align-items: flex-start;
      flex: 1;
      min-width: 250px;
    }
    .item-img img {
      width: 250px;
      height: auto;
    }
    .samping-gambar {
      margin-top: 30px;
      font-family: 'Playfair Display', serif;
    }
    .product-name {
      font-weight: 700;
      color: #4a2c34;
      font-size: 20px;
    }
    .product-desc {
      font-size: 16px;
      color: #776066;
    }
    .product-jumlah_produk {
      color: #6e4c54;
      font-weight: 600;
      margin-top: 90px;
    }
    .right-column {
      flex: 1;
      min-width: 250px;
    }
    .section-title {
      font-weight: 600;
      color: #6b4c57;
      margin-bottom: 6px;
    }
    .info-box p {
      margin: 0;
      font-size: 18px;
      color: #5f4950;
    }
    .info-box {
      margin-bottom: 20px;
    }
    .status-nav a {
      margin-right: 15px;
      color: #6b4c57;
      font-weight: 500;
      text-decoration: none;
      padding: 8px 16px;
      border-radius: 20px;
      transition: all 0.3s ease;
    }
    .status-nav a.active {
      background: #6b4c57;
      color: white;
      text-decoration: none;
    }
    .status-nav a:hover {
      background: #8b5cf6;
      color: white;
      text-decoration: none;
    }
    .status-nav a.ditolak {
      background: #8b5cf6;
      color: white;
    }
    .status-nav a.ditolak.active {
      background: #7c3aed;
      color: white;
    }
    
    .payment-info {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
    }
    
    .payment-rejected {
      background: #fef2f2;
      border: 2px solid #fca5a5;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
    }
    
    .payment-rejected h6 {
      color: #dc2626;
      margin-bottom: 10px;
    }
    
    .payment-rejected p {
      color: #991b1b;
      margin: 5px 0;
    }
    
    .btn-upload {
      background: #6b4c57;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 6px;
      text-decoration: none;
      font-size: 14px;
    }
    
    .btn-upload:hover {
      background: #5a3f4a;
      color: white;
    }
  </style>
</head>
<body>


<!-- Include navigation bar -->
<?php include 'nav.php'; ?>

<div class="container">
  <!-- Judul halaman -->
  <h1 class="header-title">My Orders</h1>

  <!-- Navigasi filter status pesanan -->
  <div class="text-center status-nav mb-4">
    <a href="?status=all" class="<?= $status_filter === 'all' ? 'active' : '' ?>">Semua</a>
    <a href="?status=pending" class="<?= $status_filter === 'pending' ? 'active' : '' ?>">Pending</a>
    <a href="?status=processing" class="<?= $status_filter === 'processing' ? 'active' : '' ?>">Diproses</a>
    <a href="?status=shipped" class="<?= $status_filter === 'shipped' ? 'active' : '' ?>">Dikirim</a>
    <a href="?status=completed" class="<?= $status_filter === 'completed' ? 'active' : '' ?>">Selesai</a>
    <a href="?status=cancelled" class="<?= $status_filter === 'cancelled' ? 'active' : '' ?>">Dibatalkan</a>
    <a href="?status=payment_rejected" class="<?= $status_filter === 'payment_rejected' ? 'active' : '' ?>">Ditolak Admin</a>
  </div>

  <!-- Cek jika tidak ada pesanan -->
  <?php if (mysqli_num_rows($pemesanan_query) === 0): ?>
    <p class="text-center">Belum ada pesanan pada kategori ini.</p>
  <?php else: ?>
    <!-- Loop melalui setiap pesanan -->
    <?php
     while ($pesanan = mysqli_fetch_assoc($pemesanan_query)): 
      $pemesanan_id = $pesanan['pemesanan_id'];
      // Query untuk mengambil detail produk dari pesanan
      $produk_query = mysqli_query($koneksi, "SELECT dp.jumlah, pr.nama, pr.description, pr.images, pr.discount_price 
        FROM detail_pemesanan dp 
        JOIN produk pr ON dp.produk_id = pr.produk_id 
        WHERE dp.pemesanan_id = $pemesanan_id ");

      // Simpan data produk dalam array (menyimpan banyak nilai dalam satu variabel dengan tipe data yang sama)
      $produk_data = [];
      while ($produk = mysqli_fetch_assoc($produk_query)) {
          $produk_data[] = [
              'nama' => $produk['nama'],
              'desc' => $produk['description'],
              'gambar' => $produk['images'],
              'qty' => $produk['jumlah'],
          ];
      }
    ?>
    <!-- Card untuk menampilkan detail pesanan -->
    <div class="order-card">
      <!-- Header pesanan -->
      <div class="order-header d-flex justify-content-between flex-wrap">
        <div class="fw-bold" style="color: #a85e74;">Order at GLOWGENIC</div>
        <div class="d-flex align-items-center gap-4 flex-wrap">
          <div style="color: #7f6470;"><?= count($produk_data) ?> item yang dibeli</div>
          <div class="d-flex align-items-center gap-2">
            <span class="label">Order Status</span>
            <?php 
            // Tentukan status yang akan ditampilkan
            if (($pesanan['status_verifikasi'] ?? '') === 'ditolak') {
                $display_status = 'ditolak';
                $display_text = 'Ditolak';
            } else {
                $display_status = $pesanan['status'];
                $display_text = ucfirst($pesanan['status']);
            }
            ?>
            <span class="badge-status <?= $display_status ?>">● <?= $display_text ?></span>
          </div>
          <div class="text-end">
            <span class="label">Total Price</span><br>
            <span class="sub-total">Rp<?= number_format($pesanan['harga_total'], 0, ',', '.') ?></span>
          </div>
        </div>
      </div>
      
      <!-- Informasi Status Pembayaran -->
      <?php if ($pesanan['status'] === 'pending' && !empty($pesanan['bukti_pembayaran']) && ($pesanan['status_verifikasi'] ?? '') !== 'ditolak'): ?>
        <div class="payment-info">
          <h6 style="color: #6b4c57; margin-bottom: 10px;">
            <i class="fas fa-clock"></i> Status Pembayaran
          </h6>
          <p><strong>Bukti Pembayaran:</strong> Sudah diupload</p>
          <p><strong>Status Verifikasi:</strong> 
            <span class="verification-status <?= $pesanan['status_verifikasi'] ?? 'pending' ?>">
              <?= ucfirst($pesanan['status_verifikasi'] ?? 'pending') ?>
            </span>
          </p>
          <?php if (($pesanan['status_verifikasi'] ?? '') === 'pending'): ?>
            <p><small class="text-muted">Bukti pembayaran Anda sedang diverifikasi oleh admin.</small></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- Tampilkan info pembayaran ditolak sistem -->
      <?php if ($pesanan['status'] === 'payment_rejected'): ?>
        <div class="payment-rejected">
          <h6><i class="fas fa-exclamation-triangle"></i> Pembayaran Ditolak</h6>
          <?php if (!empty($pesanan['alasan_pembatalan'])): ?>
            <p><strong>Alasan:</strong> <?= htmlspecialchars($pesanan['alasan_pembatalan']) ?></p>
          <?php endif; ?>
          <?php if (!empty($pesanan['tanggal_pembatalan'])): ?>
            <p><strong>Tanggal Penolakan:</strong> <?= date('d M Y H:i', strtotime($pesanan['tanggal_pembatalan'])) ?></p>
          <?php endif; ?>
          <p class="text-muted">Pesanan ini telah ditolak. Silakan lakukan pemesanan ulang jika masih ingin membeli produk ini.</p>
        </div>
      <?php endif; ?>
      
      <!-- Tombol aksi berdasarkan status -->
      <div class="text-end mt-2">
        <?php if ($pesanan['status'] === 'pending' && ($pesanan['status_verifikasi'] ?? '') !== 'ditolak'): ?>
          <form action="batalkan_pesanan.php" method="POST" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');" style="display: inline-block;">
            <input type="hidden" name="pemesanan_id" value="<?= $pesanan['pemesanan_id'] ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Pesanan</button>
          </form>
        <?php endif; ?>
        
        <?php if ($pesanan['status'] === 'processing'): ?>
            <a href="cetak_struk.php?pemesanan_id=<?= $pesanan['pemesanan_id'] ?>" class="btn btn-primary btn-sm" target="_blank">
            Cetak Struk
          </a>
        <?php endif; ?>
        
        <?php if ($pesanan['status'] === 'shipped'): ?>
          <a href="cetak_struk.php?pemesanan_id=<?= $pesanan['pemesanan_id'] ?>" class="btn btn-primary btn-sm" target="_blank">
            Cetak Struk
          </a>
          <form action="my_orders.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyelesaikan pesanan ini?');" style="display: inline-block; margin-left: 5px;">
            <input type="hidden" name="pemesanan_id" value="<?= $pesanan['pemesanan_id'] ?>">
            <button type="submit" class="btn btn-outline-success btn-sm">Selesaikan Pesanan</button>
          </form>
        <?php endif; ?>

        <?php if ($pesanan['status'] === 'completed'): ?>
        <a href="cetak_struk.php?pemesanan_id=<?= $pesanan['pemesanan_id'] ?>" class="btn btn-primary btn-sm" target="_blank">
            Cetak Struk
          </a>
        <?php endif; ?>
      </div>


      <!-- Loop melalui setiap produk dalam pesanan -->
      <?php foreach ($produk_data as $p): ?>
        <div class="item-row">
          <!-- Kolom kiri - gambar dan info produk -->
          <div class="left-column">
            <div class="item-img">
              <img src="gambar/<?= htmlspecialchars($p['gambar']) ?>" alt="product-img">
            </div>
            <div class="samping-gambar">
              <div class="product-name"><?= htmlspecialchars($p['nama']) ?></div>
              <div class="product-desc"><?= htmlspecialchars($p['desc']) ?></div>
              <div class="product-jumlah_produk"><?= $p['qty'] ?> pcs</div>
            </div>
          </div>

          <!-- Kolom kanan - info pembayaran dan pengiriman -->
          <div class="right-column">
            <div class="section-title">Subtotal</div>
            <div class="info-box">
              <p>Rp <?= number_format($pesanan['harga_total'], 0, ',', '.') ?></p>
            </div>
            <div class="section-title">Data Pesanan</div>
            <div class="info-box">
              <p>Nama : <?= htmlspecialchars($pesanan['nama_penerima']) ?></p>
              <p>Nomor HP : <?= htmlspecialchars($pesanan['no_hp']) ?></p>
              <p>Alamat : <?= htmlspecialchars($pesanan['alamat']) ?></p>
              <p>Tanggal Pemesanan : <?= date('Y-m-d', strtotime($pesanan['tanggal_pemesanan'])) ?></p>
              <?php if (!empty($pesanan['metode_pembayaran'])): ?>
                <p>Metode Pembayaran : <?= htmlspecialchars($pesanan['metode_pembayaran']) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endwhile; ?>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
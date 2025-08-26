<?php
session_start();
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['users_id'])) {
    header("Location: login.php");
    exit();
}

$users_id = $_SESSION['users_id'];

// Hitung jumlah pesanan user
$query = "SELECT COUNT(*) as total FROM pemesanan WHERE users_id = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $users_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

$nomor_pesanan = $row['total'] + 1; // Nomor urut pesanan user

// Cek pesanan terakhir untuk keperluan teknis
$pemesanan_id = 0;
$query_last = "SELECT pemesanan_id FROM pemesanan WHERE users_id = ? ORDER BY tanggal_pemesanan DESC LIMIT 1";
$stmt_last = mysqli_prepare($koneksi, $query_last);
mysqli_stmt_bind_param($stmt_last, "i", $users_id);
mysqli_stmt_execute($stmt_last);
$result_last = mysqli_stmt_get_result($stmt_last);
if ($row_last = mysqli_fetch_assoc($result_last)) {
    $pemesanan_id = $row_last['pemesanan_id'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Berhasil | Nama Toko Anda</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        .order-badge {
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 50px;
            display: inline-block;
            margin: 15px 0;
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .cta-buttons {
            margin-top: 2rem;
        }
        .btn-primary {
            background-color: #3498db;
            border-color: #3498db;
            padding: 10px 25px;
        }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="text-center bg-white rounded-lg shadow-sm p-5 mx-auto" style="max-width: 600px;">
        
        <h1 class="text-success mb-3">Pesanan Berhasil!</h1>
        <p class="lead">Terima kasih telah berbelanja di toko kami.</p>
        
     
        <p class="text-muted mt-3">
            Pesanan Anda sedang diproses. Silahkan pilih menu di bawah ini.
        </p>
        
        <!-- Tombol aksi -->
        <div class="cta-buttons">
            <a href="my_orders.php" class="btn btn-primary btn-lg me-3">
                Lihat Pesanan Saya
            </a>
            <a href="index.php" class="btn btn-outline-secondary btn-lg">
                Kembali Ke Beranda
            </a>
        </div>
        
        <!-- Info teknis tersembunyi -->
        <input type="hidden" name="pemesanan_id" value="<?= $pemesanan_id ?>">
    </div>
</div>
</body>
</html>
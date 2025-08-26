<?php
include "../koneksi.php";
include "sidebar.php";

// Query untuk mendapatkan 5 pesanan terbaru
$query_pesanan_terbaru = mysqli_query($koneksi, "
    SELECT 
        p.pemesanan_id, 
        p.tanggal_pemesanan, 
        p.status, 
        p.harga_total AS total_bayar, 
        pb.metode_pembayaran, 
        GROUP_CONCAT(pr.nama SEPARATOR ', ') AS produk
    FROM pemesanan p
    JOIN detail_pemesanan dp ON p.pemesanan_id = dp.pemesanan_id
    JOIN produk pr ON dp.produk_id = pr.produk_id
    LEFT JOIN pembayaran pb ON p.pembayaran_id = pb.pembayaran_id
    GROUP BY p.pemesanan_id
    ORDER BY p.tanggal_pemesanan DESC
    LIMIT 5
");

// Query untuk menghitung total pesanan dan total produk
$query_total_pesanan = mysqli_query($koneksi, "SELECT COUNT(*) AS total_pesanan FROM pemesanan");
$total_pesanan = mysqli_fetch_assoc($query_total_pesanan)['total_pesanan'];

$query_total_produk = mysqli_query($koneksi, "SELECT SUM(dp.jumlah) AS total_produk FROM detail_pemesanan dp");
$total_produk = mysqli_fetch_assoc($query_total_produk)['total_produk'];

$query_total_users = mysqli_query($koneksi, "SELECT COUNT(*) AS total_user FROM users");
$total_user = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM users"));

// Query untuk pesanan hari ini
$query_hari_ini = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pemesanan WHERE DATE(tanggal_pemesanan) = CURDATE()");
$pesanan_hari_ini = mysqli_fetch_assoc($query_hari_ini)['total'];

// Query untuk penghasilan tahunan
$query_penghasilan_tahunan = mysqli_query($koneksi, "SELECT SUM(harga_total) AS total FROM pemesanan WHERE YEAR(tanggal_pemesanan) = YEAR(CURDATE()) AND status = 'completed'");
$penghasilan_tahunan = mysqli_fetch_assoc($query_penghasilan_tahunan)['total'] ?? 0;

$query_bulan_ini = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pemesanan WHERE MONTH(tanggal_pemesanan) = MONTH(CURDATE()) AND YEAR(tanggal_pemesanan) = YEAR(CURDATE())");
$pesanan_bulan_ini = mysqli_fetch_assoc($query_bulan_ini)['total'];

$query_tahun_ini = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pemesanan WHERE YEAR(tanggal_pemesanan) = YEAR(CURDATE())");
$pesanan_tahun_ini = mysqli_fetch_assoc($query_tahun_ini)['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    

    <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');
    body {
        margin: 0;
        padding: 0;
        font-family: 'Poppins', sans-serif;
        display: flex;
        background-color: #f2f4ff;
    }

    .content {
        flex: 1;
        padding: 30px;
        box-sizing: border-box;
    }

    h2, h4 {
        color: #333;
        font-weight: 600;
    }

    .box {
        background: #fff;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        margin-bottom: 40px;
        transition: 0.3s ease;
    }

    .box:hover {
        box-shadow: 0 8px 26px rgba(0, 0, 0, 0.12);
    }

      .table thead th {
            background-color:rgb(199, 149, 249);
            color: white;
            font-weight: 600;
        }

    /* Statistik Utama */
    .statistic-row {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin: 30px 0;
    }

    .stat-box {
        background: linear-gradient(to right, #7a91ff, #b2aaff);
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        flex: 1;
        min-width: 220px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        color: white;
    }

    .stat-icon {
        font-size: 2rem;
        color: white;
        margin-right: 15px;
    }

    .stat-box h3 {
        font-weight: bold;
        font-size: 22px;
        margin-bottom: 5px;
        color: white;
    }

    .stat-box p {
        color: #e2e8f0;
        margin: 0;
        font-size: 14px;
    }

    /* Statistik Waktu */
    .time-stat-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin: 30px 0;
    }

    .time-stat-box {
        background: #fff;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        text-align: center;
    }

    .time-stat-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.1);
    }

    .time-stat-icon {
        font-size: 1.8rem;
        color: #7a91ff;
        margin-bottom: 10px;
    }

    .time-stat-box h4 {
        font-weight: 600;
        font-size: 18px;
        margin-bottom: 5px;
        color: #4a5568;
    }

    .time-stat-box p {
        color: #718096;
        margin: 0;
        font-size: 14px;
    }

    .time-stat-value {
        font-size: 22px;
        font-weight: bold;
        color: #4a5568;
        margin: 10px 0;
    }

    /* Tabel dengan warna soft */
    .table th {
        background-color: #f0f3ff;
        color: #5a67d8;
        font-weight: 600;
        border: none;
        border-bottom: 2px solid #e2e8f0;
        font-size: 14px;
        letter-spacing: 0.5px;
    }

    .table td {
        background-color: #fafbff;
        border-color: #e8ecf5;
        color: #4a5568;
        font-weight: 400;
        padding: 12px 15px;
    }

    .table-striped tbody tr:nth-of-type(odd) td {
        background-color: #f7f9ff;
    }

    .table-striped tbody tr:hover td {
        background-color: #eef2ff;
        transition: background-color 0.2s ease;
    }

    /* Badge status dengan warna soft */
    .badge-status {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
    }

    .badge-pending {
     background-color: #fef3c7; 
     color: #92400e;
    }

    .badge-processing {
        background-color: #dbeafe; 
        color: #1e40af;
    }

    .badge-shipped {
        background-color: #d1fae5; 
        color: #065f46; 
    }

    .badge-completed {
        background-color: #c6f6d5;
        color: #2f855a;
    }

    .badge-cancelled {
        background-color: #fee2e2;
        color:  #991b1b;
    }

    .badge-payment-rejected {
        background-color:  #fca5a5;
        color: #991b1b;
        border: 1px solid #fc8181;
    }
    
    @media (max-width: 768px) {
        .time-stat-row {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 576px) {
        .time-stat-row {
            grid-template-columns: 1fr;
        }
        
        .stat-box {
            min-width: 100%;
        }
    }
    </style>
</head>
<body>
    <?php include "sidebar.php"; ?>
    <div class="content">

        <!-- Statistik Utama -->
        <div class="statistic-row">
            <div class="stat-box">
                <i class="bi bi-people-fill stat-icon"></i>
                <div>
                    <h3><?= $total_user ?></h3>
                    <p>Total Pengguna</p>
                </div>
            </div>

            <div class="stat-box">
                <i class="bi bi-bag-check-fill stat-icon"></i>
                <div>
                    <h3><?= $total_pesanan ?></h3>
                    <p>Total Pemesanan</p>
                </div>
            </div>

            <div class="stat-box">
                <i class="bi bi-box-seam stat-icon"></i>
                <div>
                    <h3><?= $total_produk ?></h3>
                    <p>Total Produk Terjual</p>
                </div>
            </div>
        </div>

        <!-- Statistik Pesanan Berdasarkan Waktu -->
        <div class="time-stat-row">
            <div class="time-stat-box">
                <i class="bi bi-calendar-day time-stat-icon"></i>
                <h4>Hari Ini</h4>
                <div class="time-stat-value"><?= $pesanan_hari_ini ?></div>
                <p>Pesanan Masuk</p>
            </div>
            
            <div class="time-stat-box">
                <i class="bi bi-cash-stack time-stat-icon"></i>
                <h4>Penghasilan Tahunan</h4>
                <div class="time-stat-value">Rp <?= number_format($penghasilan_tahunan, 0, ',', '.') ?></div>
                <p>Total penjualan tahun ini</p>
            </div>
            
            <div class="time-stat-box">
                <i class="bi bi-calendar-month time-stat-icon"></i>
                <h4>Bulan Ini</h4>
                <div class="time-stat-value"><?= $pesanan_bulan_ini ?></div>
                <p>Pesanan Masuk</p>
            </div>
            
            <!-- <div class="time-stat-box">
                <i class="bi bi-calendar2-year time-stat-icon"></i>
                <h4>Tahun Ini</h4>
                <div class="time-stat-value"><?= $pesanan_tahun_ini ?></div>
                <p>Pesanan Masuk</p>
            </div> -->
        </div>

        <!-- Tabel 5 Pesanan Terbaru -->
        <div class="box">
            <h4 style="color: #6b21a8; font-weight: bold;">5 Pesanan Terbaru</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Produk</th>
                            <th>Total Bayar</th>
                            <th>Metode Pembayaran</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pesanan = mysqli_fetch_assoc($query_pesanan_terbaru)) : ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($pesanan['tanggal_pemesanan'])) ?></td>
                                <td><?= $pesanan['produk'] ?></td>
                                <td>Rp <?= number_format($pesanan['total_bayar'], 0, ',', '.') ?></td>
                                <td><?= $pesanan['metode_pembayaran'] ?></td>
                                <td>
                                    <?php
                                    $status = strtolower($pesanan['status']);
                                    switch ($status) {
                                        case 'pending':
                                            $badge_class = 'badge-pending';
                                            $status_display = 'Pending';
                                            break;
                                        case 'processing':
                                            $badge_class = 'badge-processing';
                                            $status_display = 'Processing';
                                            break;
                                        case 'shipped':
                                            $badge_class = 'badge-shipped';
                                            $status_display = 'Shipped';
                                            break;
                                        case 'completed':
                                            $badge_class = 'badge-completed';
                                            $status_display = 'Completed';
                                            break;
                                        case 'cancelled':
                                            $badge_class = 'badge-cancelled';
                                            $status_display = 'Cancelled';
                                            break;
                                        case 'payment_rejected':
                                            $badge_class = 'badge-payment-rejected';
                                            $status_display = 'Ditolak';
                                            break;
                                        default:
                                            $badge_class = 'badge-secondary';
                                            $status_display = ucfirst(str_replace('_', ' ', $status));
                                    }
                                    ?>
                                    <span class="badge-status <?= $badge_class ?>">
                                        <?= $status_display ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
session_start();
include 'koneksi.php';

// Validasi parameter pemesanan_id
if (!isset($_GET['pemesanan_id']) || empty($_GET['pemesanan_id'])) {
    echo "<script>alert('ID Pemesanan tidak ditemukan!'); window.location.href='order_success.php';</script>";
    exit;
}

// Bersihkan input dari spasi dan karakter tersembunyi
$pemesanan_id_raw = trim($_GET['pemesanan_id']);
$pemesanan_id = mysqli_real_escape_string($koneksi, $pemesanan_id_raw);

// Validasi yang diperbaiki - lebih fleksibel
if (!is_numeric($pemesanan_id) || intval($pemesanan_id) <= 0) {
    echo "<script>
        console.log('Debug Info:');
        console.log('Raw value: \"" . addslashes($pemesanan_id_raw) . "\"');
        console.log('After escape: \"" . addslashes($pemesanan_id) . "\"');
        console.log('Is numeric: " . (is_numeric($pemesanan_id) ? 'true' : 'false') . "');
        console.log('Int value: " . intval($pemesanan_id) . "');
        alert('ID Pemesanan tidak valid: " . addslashes($pemesanan_id) . "');
        window.location.href='order_success.php';
    </script>";
    exit;
}

// Convert ke integer untuk keamanan ekstra
$pemesanan_id = intval($pemesanan_id);

// Validasi ulang setelah konversi integer
if ($pemesanan_id <= 0) {
    echo "<script>alert('ID Pemesanan harus berupa angka positif!'); window.location.href='order_success.php';</script>";
    exit;
}

// Ambil data pesanan + pembayaran dari DB
$query = "SELECT p.*, pay.bukti_pembayaran, pay.metode_pembayaran 
          FROM pemesanan p 
          LEFT JOIN pembayaran pay ON p.pembayaran_id = pay.pembayaran_id 
          WHERE p.pemesanan_id = ?";

$stmt = mysqli_prepare($koneksi, $query);
if (!$stmt) {
    echo "<script>alert('Error dalam query database!'); window.location.href='order_success.php';</script>";
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $pemesanan_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    echo "<script>alert('Data pemesanan dengan ID " . $pemesanan_id . " tidak ditemukan!'); window.location.href='order_success.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Struk Pembayaran</title>
    <style>
        @media print {
            .btn-print, .btn-back {
                display: none;
            }
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9f9f9;
            padding: 30px;
        }

        .struk {
            max-width: 600px;
            margin: auto;
            background-color: #fff;
            border: 1px solid #ddd;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .struk h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }

        .struk table {
            width: 100%;
            border-collapse: collapse;
        }

        .struk table td {
            padding: 8px 4px;
        }

        .struk table td.label {
            font-weight: bold;
            width: 40%;
            color: #555;
        }

        .struk img {
            max-width: 150px;
            display: block;
            margin: 10px auto;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .btn-container {
            margin-top: 20px;
            text-align: center;
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn-print button, .btn-back button {
            padding: 10px 20px;
            border: none;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-print button {
            background-color: #4CAF50;
            color: white;
        }

        .btn-print button:hover {
            background-color: #45a049;
        }

        .btn-back button {
            background-color: #2196F3;
            color: white;
        }

        .btn-back button:hover {
            background-color: #1976D2;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: #888;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="struk">
        <h2>Struk Pembayaran</h2>
        <table>
            <tr>
                <td class="label">No. Pemesanan</td>
                <td>: <?= htmlspecialchars($data['pemesanan_id']) ?></td>
            </tr>
            <tr>
                <td class="label">Nama Penerima</td>
                <td>: <?= htmlspecialchars($data['nama_penerima']) ?></td>
            </tr>
            <tr>
                <td class="label">Alamat</td>
                <td>: <?= htmlspecialchars($data['alamat']) ?></td>
            </tr>
            <tr>
                <td class="label">No. HP</td>
                <td>: <?= htmlspecialchars($data['no_hp']) ?></td>
            </tr>
            <tr>
                <td class="label">Metode Pembayaran</td>
                <td>: <?= htmlspecialchars(ucfirst($data['metode_pembayaran'])) ?></td>
            </tr>
            <tr>
                <td class="label">Total Bayar</td>
                <td>: Rp<?= number_format($data['harga_total'], 0, ',', '.') ?></td>
            </tr>
            <tr>
                <td class="label">Tanggal</td>
                <td>: <?= date('d-m-Y', strtotime($data['tanggal_pemesanan'])) ?></td>
            </tr>
        </table>

        <?php if (!empty($data['bukti_pembayaran'])): ?>
            <p style="text-align:center; margin-top: 20px;"><strong>Bukti Pembayaran</strong></p>
            <img src="bukti/<?= htmlspecialchars($data['bukti_pembayaran']) ?>" alt="Bukti Pembayaran">
        <?php endif; ?>

        <div class="btn-container">
            <div class="btn-back">
                <button onclick="window.location.href='my_orders.php'">← Kembali</button>
            </div>
            <div class="btn-print">
                <button onclick="window.print()">🖨 Cetak Struk</button>
            </div>
        </div>

        <div class="footer">
            Terima kasih telah berbelanja di toko kami!
        </div>
    </div>
</body>
</html>
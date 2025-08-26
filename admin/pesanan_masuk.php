<?php include "sidebar.php"; ?>
<?php include "../koneksi.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Masuk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #fff;
            display: flex;
            margin: 0;
        }
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #fff;
        }
        h2 {
            font-weight: bold;
            margin-bottom: 25px;
            color:rgb(142, 54, 219);
        }
        .table-container {
            background: linear-gradient(to bottom right, #f3e8ff, #fbe4ff);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        .table th, .table td {
            vertical-align: middle;
            text-align: center;
        }
        .table thead th {
            background-color:rgb(199, 149, 249);
            color: white;
            font-weight: 600;
        }
        .btn-detail {
            background-color:rgb(199, 152, 243);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            text-decoration: none;
        }
        .btn-detail:hover {
            background-color: #9333ea;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-pending { background-color: #fef3c7; color: #92400e; }
        .status-processing { background-color: #dbeafe; color: #1e40af; }
        .status-shipped { background-color: #d1fae5; color: #065f46; }
        .status-completed { background-color: #e0e7ff; color: #3730a3; }
        .status-cancelled { background-color: #fee2e2; color: #991b1b; }
        .status-rejected { background-color: #fca5a5; color: #991b1b; }
    </style>
</head>
<body>
    <div class="main-content">
        <h2>Pesanan Masuk</h2>
        <!-- Filter Status -->
        <div class="mb-3">
            <div class="row">
                <div class="col-md-6">
                    <form method="GET" class="d-flex">
                        <select name="status_filter" class="form-select me-2" onchange="this.form.submit()">
                            <option value="all" <?= (!isset($_GET['status_filter']) || $_GET['status_filter'] == 'all') ? 'selected' : '' ?>>Semua Status</option>
                            <option value="pending" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'pending') ? 'selected' : '' ?>>Menunggu</option>
                            <option value="processing" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'processing') ? 'selected' : '' ?>>Diproses</option>
                            <option value="shipped" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'shipped') ? 'selected' : '' ?>>Dikirim</option>
                            <option value="completed" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'completed') ? 'selected' : '' ?>>Selesai</option>
                            <option value="cancelled" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'cancelled') ? 'selected' : '' ?>>Dibatalkan</option>
                            <option value="payment_rejected" <?= (isset($_GET['status_filter']) && $_GET['status_filter'] == 'payment_rejected') ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </form>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Pelanggan</th>
                        <th>Tanggal Pemesanan</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Metode Pembayaran</th>
                        <th>Jumlah Item</th>
                        <th>Opsi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no = 1;
                
                // Ambil filter status dari URL
                $status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : 'all';
                
                // Query untuk mengambil data pesanan dengan informasi pelanggan dan jumlah item
                $where_clause = "";
                if ($status_filter !== 'all') {
                    $status_safe = mysqli_real_escape_string($koneksi, $status_filter);
                    $where_clause = "WHERE p.status = '$status_safe'";
                }
                
                $query = "SELECT 
                    p.pemesanan_id,
                    p.tanggal_pemesanan,
                    p.harga_total,
                    p.status,
                    p.nama_penerima,
                    pb.metode_pembayaran,
                    p.nama_penerima,
                    COUNT(dp.produk_id) AS jumlah_item
                FROM pemesanan p
                JOIN detail_pemesanan dp ON p.pemesanan_id = dp.pemesanan_id
                JOIN pembayaran pb ON p.pembayaran_id = pb.pembayaran_id
                JOIN users u ON p.users_id = u.users_id
                $where_clause
                GROUP BY p.pemesanan_id
                ORDER BY p.tanggal_pemesanan DESC";

                $result = mysqli_query($koneksi, $query);

                // Cek jika tidak ada data
                if (mysqli_num_rows($result) == 0) {
                    echo "<tr><td colspan='9' class='text-center text-muted'>Tidak ada pesanan ditemukan</td></tr>";
                } else {
                    while ($data = mysqli_fetch_assoc($result)) {
                    $tanggal = date('d M Y', strtotime($data['tanggal_pemesanan']));
                    
                    // Tentukan class CSS berdasarkan status
                    $status_class = '';
                    $status_text = ucfirst($data['status']);
                    switch($data['status']) {
                    case 'pending':
                        $status_class = 'status-pending';
                        $status_text = 'Menunggu';
                        break;
                    case 'processing':
                        $status_class = 'status-processing';
                        $status_text = 'Diproses';
                        break;
                    case 'shipped':
                        $status_class = 'status-shipped';
                        $status_text = 'Dikirim';
                        break;
                    case 'completed':
                        $status_class = 'status-completed';
                        $status_text = 'Selesai';
                        break;
                    case 'cancelled':
                        $status_class = 'status-cancelled';
                        $status_text = 'Dibatalkan';
                        break;
                    case 'payment_rejected':
                        $status_class = 'status-rejected';
                        $status_text = 'Ditolak';
                        break;
                    default:
                        $status_class = 'bg-secondary text-white';
                        $status_text = ucfirst($data['status']);
                }

                    
                    echo "<tr>
                        <td>$no</td>
                        <td>{$data['nama_penerima']}</td>
                        <td>$tanggal</td>
                        <td>Rp " . number_format($data['harga_total'], 0, ',', '.') . "</td>
                        <td><span class='status-badge $status_class'>$status_text</span></td>
                        <td>{$data['metode_pembayaran']}</td>
                        <td>{$data['jumlah_item']} item</td>
                        <td>
                            <a href='detail_pemesanan.php?id={$data['pemesanan_id']}' class='btn-detail'>
                               Lihat Detail
                            </a>
                        </td>
                    </tr>";
                    $no++;
                }
                }
                ?>
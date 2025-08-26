<?php
include "../koneksi.php";

// Validasi ID pemesanan
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID pemesanan tidak valid");
}

$pemesanan_id = (int)$_GET['id'];

// Proses pembatalan bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan_bukti'])) {
    $alasan = mysqli_real_escape_string($koneksi, $_POST['alasan_pembatalan']);
    
    // Update status pembayaran dan simpan alasan pembatalan
    $update_query = mysqli_query($koneksi, "UPDATE pembayaran pb 
        JOIN pemesanan p ON pb.pembayaran_id = p.pembayaran_id 
        SET p.status_verifikasi = 'ditolak', 
            p.status = 'payment_rejected'
        WHERE p.pemesanan_id = $pemesanan_id");
    
    if ($update_query) {
        echo "<script>alert('Bukti pembayaran berhasil dibatalkan!'); window.location.href = 'detail_pemesanan.php?id=$pemesanan_id';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal membatalkan bukti pembayaran!');</script>";
    }
}

// Query data pemesanan
$query = mysqli_query($koneksi, "SELECT 
    p.pemesanan_id,
    p.tanggal_pemesanan,
    pb.metode_pembayaran,
    pb.tanggal_pembayaran,
    pb.total AS total_pembayaran,
    pb.bukti_pembayaran,
    p.nama_penerima,
    p.no_hp,
    p.alamat,
    p.status,
    p.harga_total,
    p.status_verifikasi
FROM pemesanan p
LEFT JOIN pembayaran pb ON p.pembayaran_id = pb.pembayaran_id
WHERE p.pemesanan_id = $pemesanan_id");

if (!$query) {
    die("Query error: " . mysqli_error($koneksi));
}

$data = mysqli_fetch_assoc($query);

if (!$data) {
    die("Data pemesanan tidak ditemukan");
}

// Query detail produk dengan diskon
$query_produk = mysqli_query($koneksi, "SELECT 
    pr.nama AS nama_produk,
    pr.images,
    pr.price_awal AS harga_asli,
    pr.discount_price,
    dp.jumlah AS qty,
    dp.harga_satuan,
    k.nama_kategori,
    CASE 
        WHEN pr.discount_price > 0 THEN pr.price_awal - (pr.price_awal * pr.discount_price / 100)
        ELSE pr.price_awal
    END AS harga_setelah_diskon
FROM detail_pemesanan dp
JOIN produk pr ON dp.produk_id = pr.produk_id
JOIN kategori k ON pr.kategori_id = k.kategori_id
WHERE dp.pemesanan_id = $pemesanan_id");

if (!$query_produk) {
    die("Query produk error: " . mysqli_error($koneksi));
}
if (isset($_POST['pemesanan_id'])) {
    $pemesanan_id = intval($_POST['pemesanan_id']);

    // Ambil produk yang terkait dengan pesanan
    $detail_query = mysqli_query($koneksi, "SELECT produk_id, jumlah FROM detail_pemesanan WHERE pemesanan_id = $pemesanan_id");

    while ($row = mysqli_fetch_assoc($detail_query)) {
        $produk_id = $row['produk_id'];
        $jumlah_dikembalikan = $row['jumlah'];

        // Tambahkan kembali jumlah stok produk
        mysqli_query($koneksi, "UPDATE produk SET stok = stok + $jumlah_dikembalikan WHERE produk_id = $produk_id");
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Pemesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding: 30px;
            background: linear-gradient(to right, #fbeaff, #f3f0ff);
            font-family: 'Inter', sans-serif;
            position: relative;
        }
        .box {
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }

        .detail-trans {
            font-weight: bold;
            font-size: 30px;
            color: #6b21a8;
            margin-bottom: 20px;
        }
        .section-title {
            font-weight: bold;
            font-size: 20px;
            color: #6b21a8;
            margin-bottom: 12px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .info-row span:first-child {
            font-weight: 500;
            color: #6b7280;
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
        .table th {
            background-color: #f3e8ff;
            color: #6b21a8;
        }
        .product-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            padding: 4px;
        }
        .btn-custom {
            border-radius: 8px;
        }
        
        .back-button {
            position: absolute;
            top: 30px;
            right: 30px;
            z-index: 100;
        }
        
        .proof-image {
            max-width: 100%;
            max-height: 300px;
            width: auto;
            height: auto;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        
        .proof-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 200px;
        }

        .harga-asli {
            text-decoration: line-through;
            color: #6b7280;
            font-size: 0.9em;
        }
        
        .harga-diskon {
            color: #dc2626;
            font-weight: bold;
        }
        
        .badge-diskon {
            background-color: #fef3c7;
            color: #d97706;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
            margin-left: 5px;
        }

        .rejected-payment {
            background: #fef2f2;
            border: 2px solid #fca5a5;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }

        .rejected-payment h6 {
            color: #dc2626;
            margin-bottom: 10px;
        }

        .rejected-payment p {
            color: #991b1b;
            margin: 5px 0;
        }

        .modal-header {
            background-color: #c39ae4ff;
            color: white;
        }

        .payment-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .verification-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: 500;
        }

        .verification-status.pending { background: #fef3c7; color: #d97706; }
        .verification-status.verified { background: #d1fae5; color: #065f46; }
        .verification-status.ditolak { background: #fef2f2; color: #dc2626; }
    </style>
</head>
<body>

<!-- Tombol Kembali -->
<a href="pesanan_masuk.php" class="btn btn-secondary btn-custom back-button">Kembali</a>

<h3 class="detail-trans">Detail Transaksi</h3>

<div class="row">
    <!-- Data Pembayaran -->
    <div class="col-md-6">
        <div class="box">
            <div class="section-title">Data Pembayaran</div>
            <div class="info-row"><span>Nama:</span><span><?= htmlspecialchars($data['nama_penerima'] ?? '-') ?></span></div>
            <div class="info-row"><span>No. HP:</span><span><?= htmlspecialchars($data['no_hp'] ?? '-') ?></span></div>
            <div class="info-row"><span>Tanggal Pesanan:</span><span><?= isset($data['tanggal_pemesanan']) ? date('d M Y', strtotime($data['tanggal_pemesanan'])) : '-' ?></span></div>
            <div class="info-row"><span>Alamat Penerima:</span><span><?= htmlspecialchars($data['alamat'] ?? '-') ?></span></div>
            <div class="info-row"><span>Metode Pembayaran:</span><span><?= htmlspecialchars($data['metode_pembayaran'] ?? '-') ?></span></div>
            <div class="info-row"><span>Total Belanja:</span><span>Rp. <?= isset($data['total_pembayaran']) ? number_format($data['total_pembayaran'], 0, ',', '.') : '0' ?></span></div>
            <div class="info-row">
                <span>Status Pesanan:</span>
                <span class="badge-status <?= $data['status'] ?? 'pending' ?>">
                    <?= ucfirst($data['status'] ?? 'pending') ?>
                </span>
            </div>

            <!-- Tampilkan alasan penolakan jika ada -->
            <?php if (($data['status_verifikasi'] ?? '') === 'ditolak' && !empty($data['alasan_pembatalan'])) : ?>
                <div class="rejected-payment">
                    <h6><i class="fas fa-exclamation-triangle"></i> Bukti Pembayaran Ditolak</h6>
                    <p><strong>Alasan:</strong> <?= htmlspecialchars($data['alasan_pembatalan']) ?></p>
                    <p><strong>Tanggal Penolakan:</strong> <?= date('d M Y H:i', strtotime($data['tanggal_pembatalan'])) ?></p>
                    <p><small class="text-muted">Silakan upload ulang bukti pembayaran yang sesuai dengan total belanja.</small></p>
                </div>
            <?php endif; ?>

            <!-- Tombol aksi berdasarkan status -->
            <div class="mt-3">
                <?php if (($data['status'] ?? '') == 'pending' && ($data['status_verifikasi'] ?? '') != 'ditolak') : ?>
                    <button type="submit" name="kemas" class="btn btn-success btn-custom" form="statusForm">Kemas Pesanan</button>
                <?php elseif (($data['status'] ?? '') == 'processing') : ?>
                    <button type="submit" name="kirim" class="btn btn-primary btn-custom" form="statusForm">Pesanan Dikirim</button>
                <?php endif; ?>
            </div>

            <form id="statusForm" method="post" action="update_status.php?id=<?= $pemesanan_id ?>"></form>
        </div>
    </div>

    <!-- Bukti Pembayaran -->
    <div class="col-md-6">
        <div class="box">
            <div class="section-title">Bukti Pembayaran</div>
            <div class="proof-container">
                <?php if (!empty($data['bukti_pembayaran'])) : ?>
                    <img src="../bukti/<?= htmlspecialchars($data['bukti_pembayaran']) ?>" 
                         alt="Bukti Pembayaran" 
                         class="proof-image">
                    
                    <!-- Tombol batalkan hanya muncul jika status belum 'shipped' atau 'completed' -->
                    <?php if (($data['status'] ?? '') != 'shipped' && ($data['status'] ?? '') != 'completed') : ?>
                        <div class="payment-actions">
                            <button type="button" class="btn btn-danger btn-sm btn-custom" data-bs-toggle="modal" data-bs-target="#batalkanModal">
                                <i class="fas fa-times"></i> Batalkan Bukti Pembayaran
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <p class="text-muted">Bukti pembayaran belum tersedia.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Detail Produk -->
<div class="box">
    <div class="section-title">Detail Produk</div>
    <table class="table table-bordered align-middle">
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Nama Produk</th>
                <th>Jumlah Produk</th>
                <th>Kategori</th>
                <th>Harga Satuan</th>
                <th>Total Harga</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($query_produk) > 0) : ?>
                <?php $no = 1; ?>
                <?php $total_pembayaran = 0; ?>
                <?php while ($row = mysqli_fetch_assoc($query_produk)) : ?>
                    <?php 
                    $total_harga_item = $row['harga_setelah_diskon'] * $row['qty'];
                    $total_pembayaran += $total_harga_item;
                    ?>
                    <tr>
                        <td><?= $no ?></td>
                        <td><img src="../gambar/<?= htmlspecialchars($row['images']) ?>" alt="" width="80" class="product-img"></td>
                        <td>
                            <?= htmlspecialchars($row['nama_produk']) ?>
                            <?php if ($row['discount_price'] > 0) : ?>
                                <span class="badge-diskon">-<?= $row['discount_price'] ?>%</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['qty'] ?></td>
                        <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                        <td>
                            <?php if ($row['discount_price'] > 0) : ?>
                                <div class="harga-asli">Rp. <?= number_format($row['harga_asli'], 0, ',', '.') ?></div>
                                <div class="harga-diskon">Rp. <?= number_format($row['harga_setelah_diskon'], 0, ',', '.') ?></div>
                            <?php else : ?>
                                Rp. <?= number_format($row['harga_asli'], 0, ',', '.') ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong>Rp. <?= number_format($total_harga_item, 0, ',', '.') ?></strong>
                        </td>
                    </tr>
                    <?php $no++; ?>
                <?php endwhile; ?>
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="6" class="text-end">Total Keseluruhan:</td>
                    <td>
                        <strong style="color: #6b21a8; font-size: 1.1em;">
                            Rp. <?= number_format($total_pembayaran, 0, ',', '.') ?>
                        </strong>
                    </td>
                </tr>
            <?php else : ?>
                <tr>
                    <td colspan="7" class="text-center">Tidak ada produk ditemukan</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="batalkanModal" tabindex="-1" aria-labelledby="batalkanModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="batalkanModalLabel">Batalkan Bukti</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <small><strong>Perhatian:</strong> Bukti pembayaran akan dibatalkan karena pembayaran tidak sesuai.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="batalkan_bukti" class="btn btn-danger">Batalkan Bukti</button>
                    
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
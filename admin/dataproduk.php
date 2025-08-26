<?php include "sidebar.php"; ?>
<?php include "../koneksi.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
         <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #ffffff;
            margin: 0;
            display: flex;
        }
        .main-content {
            flex: 1;
            padding: 30px;
            background: #ffffff;
        }
        .table-container {
            background: linear-gradient(to bottom right, #e0f2fe, #bae6fd);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        h2 {
            font-weight: bold;
            margin-bottom: 20px;
            color:rgb(142, 54, 219);
        }
        .btn-tambah {
            background-color: #a78bfa;
            color: white;
            font-weight: 500;
            border-radius: 8px;
        }
        .btn-tambah:hover {
            background-color:rgb(198, 144, 245);
            color: white;

        }
        .badge-merah {
            background-color: #f87171;
            color: white;
            font-size: 0.85rem;
            padding: 4px 10px;
            border-radius: 8px;
        }
        .badge-biru {
            background-color: #38bdf8;
            color: white;
            font-size: 0.85rem;
            padding: 4px 10px;
            border-radius: 8px;
        }
        .icon-button {
            border: none;
            color :white;   
            background-color: rgb(199, 152, 243);
            padding: 6px 10px;
            border-radius: 6px;
            margin: 0 3px;
        }
        .icon-button:hover {
            background-color: #cbd5e1;
        }
        .table th, .table td {
            vertical-align: middle;
            text-align: center;
        }
        .table thead th {
            background-color: rgb(199, 149, 249);
            color: white;
            font-weight: 600;
        }
        input[type="text"] {
            border: 1px solid #999;
            border-radius: 4px;
            padding: 5px 10px;
        }
  
    </style>
    </style>
</head>
<body>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">Data Produk</h2>
            <a href="tambah_produk.php" class="btn btn-tambah"><i class="bi bi-plus-circle"></i> Tambah</a>
        </div>
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Diskon</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Opsi</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            // Tampilkan hanya produk aktif
            $query = mysqli_query($koneksi, "SELECT produk.*, kategori.nama_kategori FROM produk 
                                             JOIN kategori ON produk.kategori_id = kategori.kategori_id 
                                             WHERE produk.is_active = 1");
            while($data = mysqli_fetch_array($query)) {
                // Status berdasar stok
                $status = ($data['stok'] > 0) ? '<span class="badge-biru">Tersedia</span>' : '<span class="badge-merah">Habis</span>';
                $diskon = ($data['discount_price'] > 0) ? '<span class="badge-merah">'.$data['discount_price'].'%</span>' : '<span class="badge-merah">Tidak ada</span>';
            ?>
                <tr>
                    <td><?= $no++ ?>.</td>
                    <td><img src="../gambar/<?= $data['images'] ?>" width="60" class="img-thumbnail"></td>
                    <td><?= $data['nama'] ?></td>
                    <td><?= $data['nama_kategori'] ?></td>
                    <td>Rp. <?= number_format($data['price_awal'], 0, ',', '.') ?></td>
                    <td><?= $diskon ?></td>
                    <td><?= $data['stok'] ?></td>
                    <td><?= $status ?></td>
                    <td>
                        <a href="edit_produk.php?id=<?= $data['produk_id'] ?>" class="icon-button"><i class="bi bi-pencil-square"></i></a>
                        <a href="hapus_produk.php?id=<?= $data['produk_id'] ?>" onclick="return confirm('Yakin ingin menghapus produk ini?')" class="icon-button"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</body>
</html>
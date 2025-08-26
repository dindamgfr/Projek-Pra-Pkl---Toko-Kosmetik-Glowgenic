<?php
include "sidebar.php";
include "../koneksi.php";
 
// Variabel alert
$alert = "";

// Tambah kategori
if (isset($_POST['simpan_kategori'])) {
    $nama = htmlspecialchars(trim($_POST['kategori']));

    if (empty($nama)) {
        $alert = '<div class="alert alert-danger">Kategori tidak boleh kosong.</div>';
    } else {
        // Cek duplikat
        $cek = mysqli_query($koneksi, "SELECT * FROM kategori WHERE nama_kategori = '$nama'");
        if (mysqli_num_rows($cek) > 0) {
            $alert = '<div class="alert alert-warning">Kategori sudah ada.</div>';
        } else {
            $simpan = mysqli_query($koneksi, "INSERT INTO kategori (nama_kategori) VALUES ('$nama')");
            if ($simpan) {
                $alert = '<div class="alert alert-success">Kategori berhasil ditambahkan.</div>';
            } else {
                $alert = '<div class="alert alert-danger">Gagal menambahkan kategori: ' . mysqli_error($koneksi) . '</div>';
            }
        }
    }
}

// Ambil semua kategori
$queryKategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY kategori_id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kategori Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #7e22ce;
            --primary-light: #a855f7;
            --primary-lighter: #c084fc;
            --primary-dark: #6b21a8;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --bg-light: #f5f3ff;
            --border-radius: 12px;
        }
        
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar styling (asumsi sudah ada di sidebar.php) */
        
        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 250px; /* Sesuaikan dengan lebar sidebar */
            transition: all 0.3s;
        }
        
        .content-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            align-items: start;
        }
        
        .form-container {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }
        
        .table-container {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            grid-column: 1 / -1;
        }
        
        h2 {
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--primary-dark);
            font-size: 1.75rem;
            grid-column: 1 / -1;
        }
        
        h4 {
            font-weight: 600;
            font-size: 1.25rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
        }
        
        .alert {
            margin-bottom: 1rem;
            font-size: 0.875rem;
            padding: 0.75rem 1rem;
            border-radius: 8px;
        }
        
        .btn-edit {
            background-color: #facc15;
            color: #000;
            border: none;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            margin-right: 0.5rem;
            transition: all 0.2s;
        }
        
        .btn-delete {
            background-color: #ef4444;
            color: white;
            border: none;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .btn-edit:hover {
            background-color: #eab308;
            transform: translateY(-1px);
        }
        
        .btn-delete:hover {
            background-color: #dc2626;
            transform: translateY(-1px);
        }
        
        label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            display: block;
        }
        
        input.form-control {
            font-size: 0.875rem;
            padding: 0.625rem 0.75rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }
        
        input.form-control:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.15);
        }
        
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
            padding: 0.75rem 1rem;
        }
        
        td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover td {
            background-color: var(--bg-light);
        }
        
        .action-cell {
            white-space: nowrap;
        }
    </style>
</head>
<body>

<div class="main-content">
    <h2>Manajemen Kategori</h2>
    
    <div class="content-wrapper">
        <!-- Form Tambah Kategori -->
        <div class="form-container">
            <?php if (!empty($alert)) : ?>
                <?= $alert ?>
            <?php endif; ?>
            
            <h4>Tambah Kategori Baru</h4>
            <form method="post">
                <div class="mb-3">
                    <label for="kategori">Nama Kategori</label>
                    <input type="text" name="kategori" id="kategori" placeholder="Masukkan nama kategori" class="form-control" required>
                </div>
                <button type="submit" name="simpan_kategori" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan Kategori
                </button>
            </form>
        </div>
        
        <!-- Tabel Daftar Kategori -->
        <div class="table-container">
            <h4>Daftar Kategori</h4>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="60px">No.</th>
                            <th>Nama Kategori</th>
                            <th width="120px" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while ($data = mysqli_fetch_assoc($queryKategori)) {
                            echo "<tr>
                                <td>{$no}</td>
                                <td>{$data['nama_kategori']}</td>
                                <td class='action-cell text-center'>
                                    <a href='edit_kategori.php?id={$data['kategori_id']}' class='btn-edit' title='Edit'>
                                        <i class='bi bi-pencil'></i>
                                    </a>
                                    <a href='hapus_kategori.php?id={$data['kategori_id']}' class='btn-delete' title='Hapus' onclick=\"return confirm('Yakin ingin menghapus kategori ini?')\">
                                        <i class='bi bi-trash'></i>
                                    </a>
                                </td>
                            </tr>";
                            $no++;
                        }
                        
                        if ($no == 1) {
                            echo '<tr><td colspan="3" class="text-center text-muted py-4">Belum ada data kategori</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
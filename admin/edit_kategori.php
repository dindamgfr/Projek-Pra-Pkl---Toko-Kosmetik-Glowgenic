<?php
include "../koneksi.php";

$id = $_GET['id'] ?? 0;

$query = mysqli_query($koneksi, "SELECT * FROM kategori WHERE kategori_id = '$id'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "<script>alert('Data tidak ditemukan'); window.location.href='kategori.php';</script>";
    exit;
}

if (isset($_POST['update'])) {
    $namaBaru = htmlspecialchars(trim($_POST['kategori']));

    if ($namaBaru != '') {
        $cek = mysqli_query($koneksi, "SELECT * FROM kategori WHERE nama_kategori = '$namaBaru' AND kategori_id != '$id'");
        if (mysqli_num_rows($cek) == 0) {
            $update = mysqli_query($koneksi, "UPDATE kategori SET nama_kategori = '$namaBaru' WHERE kategori_id = '$id'");
            if ($update) {
                echo "<script>alert('Data berhasil diupdate'); window.location.href='kategori.php';</script>";
            } else {
                echo "<div class='alert alert-danger'>Gagal mengupdate data.</div>";
            }
        } else {
            echo "<div class='alert alert-warning'>Kategori sudah ada.</div>";
        }
    } else {
        echo "<div class='alert alert-danger'>Nama kategori tidak boleh kosong.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Kategori</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #fff
            margin: 0;
            padding: 0;
        }

        .main-content {
            padding: 40px;
            max-width: 600px;
            margin: 60px auto;
            background-color:linear-gradient(to bottom right, #f3e8ff, #fbe4ff);
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        h2 {
            color: #6d28d9;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-label {
            font-weight: 600;
            color: #4f46e5;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px;
            font-size: 15px;
        }

        .btn-primary {
            background-color: #6366f1;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: #4f46e5;
        }

        .btn-secondary {
            margin-left: 10px;
            border-radius: 8px;
            padding: 10px 20px;
        }

        .alert {
            font-size: 14px;
            margin-bottom: 20px;
            padding: 10px 16px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
   <?php include "sidebar.php" ;?>
<div class="main-content">
    <h2>Edit Kategori</h2>
    <form action="" method="post">
        <div class="mb-3">
            <label for="kategori" class="form-label">Nama Kategori</label>
            <input type="text" name="kategori" id="kategori" value="<?= $data['nama_kategori'] ?>" class="form-control" required>
        </div>
        <button type="submit" name="update" class="btn btn-primary">Update</button>
        <a href="kategori.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>
</body>
</html>
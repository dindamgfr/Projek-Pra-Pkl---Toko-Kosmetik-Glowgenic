<?php
include "../koneksi.php";

if (isset($_GET['id'])) {
    $produk_id = $_GET['id'];

    // Lakukan "soft delete" dengan mengubah status produk menjadi tidak aktif
    $sql = "UPDATE produk SET is_active = 0 WHERE produk_id = '$produk_id'";
    $query = mysqli_query($koneksi, $sql);

    if ($query) {
        header("Location: dataproduk.php?hapus=sukses");
        exit;
    } else {
        header("Location: dataproduk.php?hapus=gagal");
        exit;
    }
} else {
    header("Location: dataproduk.php?hapus=notfound");
    exit;
}

<?php
session_start();
include 'koneksi.php';

// Cek apakah pengguna sudah login
if (!isset($_SESSION['users_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu'); window.location.href = 'login.php';</script>";
    exit;
}

// Ambil ID pesanan dari form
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

    // Ubah status pemesanan jadi 'cancelled'
    mysqli_query($koneksi, "UPDATE pemesanan SET status = 'payment_rejected' WHERE pemesanan_id = $pemesanan_id");

    echo "<script>alert('Pesanan berhasil dibatalkan dan stok dikembalikan.'); window.location.href = 'my_orders.php';</script>";
    exit;
} else {
    echo "<script>alert('ID pesanan tidak valid.'); window.location.href = 'my_orders.php';</script>";
    exit;
}
?>
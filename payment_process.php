<?php
// Mulai session untuk mengakses data user yang login
session_start();

// Hubungkan ke database
include 'koneksi.php';

// Cek jika user belum login, redirect ke halaman login
if (!isset($_SESSION['users_id'])) {
    header('Location: login.php');
    exit();
}

// Ambil ID user dari session
$userId = $_SESSION['users_id'];

// Cek dan ambil data checkout dari session
if (!isset($_SESSION['checkout']) || !is_array($_SESSION['checkout'])) {
    die('Data checkout tidak ditemukan.');
}

// Ekstrak data dari session checkout ke variabel terpisah
$checkoutData      = $_SESSION['checkout'];
$daftarProduk      = $checkoutData['produk']            ?? null; // Daftar produk yang dibeli
$metodePembayaran  = $checkoutData['metode_pembayaran'] ?? null; // Metode pembayaran yang dipilih
$alamatPengiriman  = $checkoutData['alamat']            ?? null; // Alamat pengiriman
$penerima          = $checkoutData['nama_penerima']     ?? null; // Nama penerima
$nomorHp           = $checkoutData['no_hp']             ?? null; // Nomor HP penerima
$biayaOngkir       = intval($checkoutData['ongkir']     ?? 0);   // Biaya ongkir (dikonversi ke integer)
$namaBukti         = $checkoutData['bukti_pembayaran']  ?? null; // Nama file bukti pembayaran untuk uploud bukti gambarnya

// Validasi kelengkapan data kalau tidak lengkap atau kosong
if ( 
    empty($daftarProduk) || empty($alamatPengiriman) || empty($penerima) ||
    empty($nomorHp) || empty($metodePembayaran) || empty($namaBukti)
) {
    die('Data tidak lengkap.');
}


// Cek keberadaan file bukti pembayaran di server
$pathBukti = __DIR__ . '/bukti/';
if (!is_file($pathBukti . $namaBukti)) {
    die('File bukti pembayaran tidak ditemukan pada server.');
}

// Hitung total pembayaran (harga produk + ongkir)
$totalBayar = 0;
foreach ($daftarProduk as $item) {
    $hargaItem = floatval($item['harga']);   // Konversi harga ke float
    $jumlahItem = intval($item['jumlah']);   // Konversi jumlah ke integer
    $totalBayar += $hargaItem * $jumlahItem; // Hitung subtotal per item
}
$totalBayar += $biayaOngkir; // Tambahkan biaya ongkir

// Simpan data pemesanan ke database
$tanggalSekarang = date('Y-m-d H:i:s'); // Tanggal pemesanan saat ini
$statusAwal = 'pending'; // Status awal pemesanan

// Query untuk menyimpan data pemesanan
$queryPemesanan = "INSERT INTO pemesanan (users_id, tanggal_pemesanan, status, harga_total, alamat, nama_penerima, no_hp, ongkir) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $koneksi->prepare($queryPemesanan);
// Bind parameter untuk mencegah SQL injection
$stmt->bind_param("issdsssi", $userId, $tanggalSekarang, $statusAwal, $totalBayar, $alamatPengiriman, $penerima, $nomorHp, $biayaOngkir);
$stmt->execute();
$idPemesanan = $stmt->insert_id; // Ambil ID pemesanan yang baru dibuat
$stmt->close();

// Simpan data pembayaran ke database
$queryPembayaran = "INSERT INTO pembayaran (pemesanan_id, metode_pembayaran, tanggal_pembayaran, total, bukti_pembayaran)
                    VALUES (?, ?, ?, ?, ?)";
$stmt = $koneksi->prepare($queryPembayaran);
$stmt->bind_param("issds", $idPemesanan, $metodePembayaran, $tanggalSekarang, $totalBayar, $namaBukti);

$stmt->execute();
$idPembayaran = $stmt->insert_id; // Ambil ID pembayaran yang baru dibuat
$stmt->close();

// Update tabel pemesanan dengan ID pembayaran
$updatePemesanan = "UPDATE pemesanan SET pembayaran_id = ? WHERE pemesanan_id = ?";
$stmt = $koneksi->prepare($updatePemesanan);
$stmt->bind_param("ii", $idPembayaran, $idPemesanan);
$stmt->execute();
$stmt->close();

// Simpan detail pemesanan (produk yang dibeli) dan update stok produk
foreach ($daftarProduk as $item) {
    $idProduk = intval($item['produk_id']);      // ID produk
    $jumlahBeli = intval($item['jumlah']);       // Jumlah yang dibeli
    $hargaSatuan = floatval($item['harga']);     // Harga satuan produk

    // Simpan detail pemesanan
    $queryDetail = "INSERT INTO detail_pemesanan (pemesanan_id, produk_id, jumlah, harga_satuan)
                    VALUES (?, ?, ?, ?)";
    $stmt = $koneksi->prepare($queryDetail);
    $stmt->bind_param("iiid", $idPemesanan, $idProduk, $jumlahBeli, $hargaSatuan);
    $stmt->execute();
    $stmt->close();

    // Kurangi stok produk
    // $queryStok = "UPDATE produk SET stok = stok - ? WHERE produk_id = ?";
    // $stmt = $koneksi->prepare($queryStok);
    // $stmt->bind_param("ii", $jumlahBeli, $idProduk);
    // $stmt->execute();
    // $stmt->close();
}

// Hapus item dari keranjang jika pemesanan berasal dari keranjang
if (
    isset($_SESSION['checkout']['dari_keranjang']) &&
    $_SESSION['checkout']['dari_keranjang'] === true &&
    !empty($_SESSION['checkout']['keranjang_ids'])
) {
    $idKeranjangList = $_SESSION['checkout']['keranjang_ids'];
    $inClause = implode(',', array_map('intval', $idKeranjangList)); // Buat klausa IN yang aman
    $hapusKeranjang = "DELETE FROM keranjang WHERE keranjang_id IN ($inClause) AND users_id = $userId";
    $koneksi->query($hapusKeranjang);
}

// Bersihkan data session yang sudah tidak diperlukan
unset($_SESSION['checkout']);
unset($_SESSION['keranjang']);

// Redirect ke halaman pesanan dengan status sukses
header("Location: order_success.php?pemesanan_id=$idPemesanan");
exit();
?>
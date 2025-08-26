<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['users_id'])) {
    header("Location: login.php");
    exit;
} 

$users_id = $_SESSION['users_id'];
$keranjang = [];
$keranjang_ids_disimpan = [];
$harga_total = 0;
$error = '';

$nama_penerima = $_POST['nama_penerima'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$no_hp = $_POST['no_hp'] ?? '';
$metode = $_POST['metode_pembayaran'] ?? '';
$username = '';
$pin = '';

// Handle tombol Buy Now
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["buy_now"])) {
    $_SESSION["beli_langsung"] = [
        "produk_id" => $_POST["produk_id"],
        "jumlah" => $_POST["jumlah"]
    ];
}

// Ambil Data Produk
function ambil_data_produk($produk_id, $jumlah) {
    global $koneksi, $harga_total;

    $stmt = $koneksi->prepare("SELECT produk_id, nama, images, price_awal, discount_price FROM produk WHERE produk_id = ?");
    $stmt->bind_param("i", $produk_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $produk = $result->fetch_assoc();

    if ($produk) {
        $harga_diskon = $produk['price_awal'] - ($produk['discount_price'] / 100 * $produk['price_awal']);
        $subtotal = $harga_diskon * $jumlah;
        $harga_total += $subtotal;

        return [[
            'produk_id' => $produk['produk_id'],
            'nama' => $produk['nama'],
            'images' => $produk['images'],
            'jumlah' => $jumlah,
            'harga' => $harga_diskon,
            'subtotal' => $subtotal
        ]];
    }
    return [];
}

// Ambil Data dari Keranjang
function ambil_data_keranjang($keranjang_ids, $users_id) {
    global $koneksi, $harga_total, $keranjang_ids_disimpan;

    $keranjang = [];
    if (count($keranjang_ids) > 0) {
        $in = str_repeat('?,', count($keranjang_ids) - 1) . '?';
        $types = str_repeat('i', count($keranjang_ids)) . 'i';
        $params = array_merge($keranjang_ids, [$users_id]);

        $sql = "SELECT k.keranjang_id, k.jumlah_produk, p.produk_id, p.nama, p.images, 
                       p.price_awal, p.discount_price, 
                       (p.price_awal - (p.discount_price / 100 * p.price_awal)) AS harga_setelah_diskon
                FROM keranjang k 
                JOIN produk p ON k.produk_id = p.produk_id 
                WHERE k.keranjang_id IN ($in) AND k.users_id = ?";

        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $subtotal = $row['harga_setelah_diskon'] * $row['jumlah_produk'];
            $harga_total += $subtotal;

            $keranjang[] = [
                'keranjang_id' => $row['keranjang_id'],
                'produk_id' => $row['produk_id'],
                'nama' => $row['nama'],
                'images' => $row['images'],
                'jumlah' => $row['jumlah_produk'],
                'harga' => $row['harga_setelah_diskon'],
                'subtotal' => $subtotal
            ];
            $keranjang_ids_disimpan[] = $row['keranjang_id'];
        }
    }
    return $keranjang;
}

// Ambil data saat halaman dimuat (GET atau POST)
if (isset($_GET['langsung']) && isset($_SESSION["beli_langsung"])) {
    $keranjang = ambil_data_produk($_SESSION["beli_langsung"]["produk_id"],
                                   $_SESSION["beli_langsung"]["jumlah"]);
} elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["pilih"])) {
    $keranjang = ambil_data_keranjang(array_keys($_POST["pilih"]), $users_id);
}

// Hitung ringkasan biaya
$totalBeforeOngkir = $harga_total;          
$ongkir            = intval($_POST['ongkir'] ?? 0);
$grandTotal        = $totalBeforeOngkir + $ongkir;

// Proses saat checkout
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["submit_checkout"])) {
    if (isset($_SESSION["beli_langsung"])) {
        $keranjang = ambil_data_produk($_SESSION["beli_langsung"]["produk_id"], $_SESSION["beli_langsung"]["jumlah"]);
        $dari_keranjang = false;
        $keranjang_ids = []; 
        unset($_SESSION["beli_langsung"]);
    } elseif (isset($_POST["keranjang_ids"])) {
        $keranjang_ids = array_map('intval', $_POST["keranjang_ids"]);
        $keranjang = ambil_data_keranjang($keranjang_ids, $users_id);
        $dari_keranjang = true;
    }

    // Validasi & Simpan File Bukti Pembayaran
    $folder = __DIR__ . '/bukti/';
    if (!is_dir($folder)) mkdir($folder, 0775, true);

    if (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Silakan pilih file bukti pembayaran.';
    } else {
        $orig    = basename($_FILES['bukti']['name']);
        $ext     = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        $size    = $_FILES['bukti']['size'];

        if ($size > 5 * 1024 * 1024)            $error = 'Ukuran foto maksimal 5 MB.';
        elseif (!in_array($ext, $allowed))       $error = 'Tipe harus jpg/jpeg/png/gif.';
        else {
            $buktiName = uniqid('bukti_') . '.' . $ext;
            if (!move_uploaded_file($_FILES['bukti']['tmp_name'], $folder . $buktiName)) {
                $error = 'Gagal menyimpan file bukti.';
            }
        }
    }

    // Validasi form
    if (empty($nama_penerima) || empty($alamat) || empty($no_hp)) {
        $error = "Nama penerima, alamat, dan nomor HP wajib diisi.";
    } elseif (empty($metode)) {
        $error = "Silakan pilih metode pembayaran.";
    } elseif (!in_array($metode, ['shopeepay', 'gopay'])) {
        $error = "Metode pembayaran tidak valid.";
    }

    $ongkir = intval($_POST['ongkir'] ?? 0);
    $grand  = $harga_total + $ongkir;   
    
    if (empty($error)) {
        $_SESSION['checkout'] = [
            'produk'            => $keranjang,
            'alamat'            => $alamat,
            'nama_penerima'     => $nama_penerima,
            'no_hp'             => $no_hp,
            'username'          => $username,
            'pin'               => $pin,
            'ongkir'            => intval($_POST['ongkir'] ?? 0),
            'total_bayar'       => $harga_total + intval($_POST['ongkir'] ?? 0),
            'metode_pembayaran' => $metode,
            'dari_keranjang'    => $dari_keranjang,
            'keranjang_ids'     => $keranjang_ids ?? [],
            'bukti_pembayaran'  => $buktiName          
        ];
        header("Location: payment_process.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&display=swap" rel="stylesheet">

<style>
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #ffd6e7 0%, #e9f7ff 100%);
            background-attachment: fixed;
            min-height: 90vh;
        }
        .page-wrapper {
            background-color: #fff; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            margin: 20px auto; 
            max-width: 1300px; 
            padding: 30px; 
            position: relative; 
            z-index: 1; 
        }

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            display: flex;
            gap: 20px;
        }
        .left-section {
            flex: 2;
        }
        .right-section {
            flex: 1;
        }
        .checkout-header {
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5rem;
            color: #B8336A;
            font-family: 'Playfair Display', serif;
        }
        .card-checkout {
            background-color: #fff;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .produk-item {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 15px;
        }
        .produk-item img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            border-radius: 10px;
        }
        .produk-detail {
            flex-grow: 1;
        }
        .produk-detail strong {
            font-size: 1.2rem;
            color: #5D1A6D;
        }
        .total-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        .form-control {
            border-radius: 10px;
            padding: 10px;
        }
        
        /* CSS untuk metode pembayaran dinamis */
        .payment-method-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .payment-option {
            display: block;
            cursor: pointer;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            background: #fff;
        }

        .payment-option:hover {
            border-color: #ff8db7;
            background-color: #fff5f8;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 141, 183, 0.2);
        }

        .payment-option input[type="radio"] {
            display: none;
        }

        .payment-option:has(input[type="radio"]:checked) {
            border-color: #ff8db7;
            background: linear-gradient(135deg, #fff5f8 0%, #ffe8f0 100%);
        }

        .payment-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .payment-logo {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border-radius: 8px;
            transition: transform 0.3s ease;
        }

        .payment-option:has(input[type="radio"]:checked) .payment-logo {
            transform: scale(1.05);
        }

        .payment-name {
            font-weight: 600;
            font-size: 1.1rem;
            color: #333;
        }

        /* Info pembayaran dinamis */
        .payment-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-top: 20px;
            display: none;
            border-left: 4px solid #ff8db7;
        }

        .payment-info.show {
            display: block;
            animation: fadeIn 0.3s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .payment-info h5 {
            margin: 0 0 15px 0;
            color: #B8336A;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .payment-details {
            background-color: white;
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #dee2e6;
            margin: 10px 0;
        }

        .payment-number {
            font-size: 1.3rem;
            font-weight: bold;
            color: #ff8db7;
            margin: 10px 0;
            text-align: center;
            background: linear-gradient(135deg, #fff5f8 0%, #ffe8f0 100%);
            padding: 12px;
            border-radius: 8px;
        }

        .payment-name-info {
            text-align: center;
            font-weight: 600;
            color: #333;
            margin-top: 10px;
        }

        .instruction {
            font-style: italic;
            color: #666;
            margin-top: 15px;
            text-align: center;
            font-size: 0.95rem;
        }
        
        .total-display {
            background: linear-gradient(135deg, #ff8db7 0%, #fbb1ff 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 600;
            margin-top: 15px;
        }
        
        .btn-pay {
            background: linear-gradient(90deg, #ff8db7, #fbb1ff);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            width: 100%;
            font-size: 1.2rem;
            margin-top: 25px;
            transition: 0.3s ease;
        }
        .btn-pay:hover {
            background: linear-gradient(90deg, #fbb1ff, #ff8db7);
        }
        .text-danger {
            color: red;
        }

        /* CSS untuk tabel vertikal */
        .summary-table {
            background: linear-gradient(135deg, #f8f9ff 0%, #fff5f8 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .summary-table h4 {
            color: #B8336A;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(184, 51, 106, 0.1);
        }
        
        .summary-row:last-child {
            border-bottom: none;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 2px solid #ff8db7;
        }
        
        .summary-label {
            font-weight: 500;
            color: #333;
        }
        
        .summary-value {
            font-weight: 600;
            color: #B8336A;
        }
        
        .summary-row.total {
            background: rgb(184, 51, 106);
            color: white;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            border: none;
        }
        
        .summary-row.total .summary-label,
        .summary-row.total .summary-value {
            color: white;
            font-size: 1.1rem;
            font-weight: 700;
        }
        
        .region-select-container {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .region-select-container h4 {
            color: #B8336A;
            margin-bottom: 15px;
            font-weight: 600;
        }
</style>

</head>
<body>

    <?php include 'nav.php'; ?>

    <div class="page-wrapper">
    <div class="container">
        <div class="container">
        <div class="checkout-header">Checkout</div>

        <?php if (!empty($error)): ?>
            <div class="text-danger mb-3 text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="checkout.php" enctype="multipart/form-data">
            <div class="main-container">
                <div class="left-section">
                    <div class="card-checkout">
                        <h4 class="mb-3">Produk yang Dibeli</h4>
                            <?php if (empty($keranjang)): ?>
                                <p class="text-center text-muted">Tidak ada produk yang dipilih.</p>
                            <?php else: ?>
                                <?php foreach ($keranjang as $item): ?>
                                    <div style="display: flex; align-items: center; margin-bottom: 15px;">
                                        <img src="gambar/<?= htmlspecialchars($item['images']) ?>" width="100" style="margin-right: 15px;">
                                        
                                        <div class="produk-checkout produk-detail">
                                            <strong><?= htmlspecialchars($item['nama']) ?></strong><br>
                                            Harga Setelah Diskon: Rp<?= number_format($item['harga'], 0, ',', '.') ?><br>
                                            Jumlah: <?= $item['jumlah'] ?><br>
                                            Subtotal: Rp<?= number_format($item['subtotal'], 0, ',', '.') ?><br>
                                        </div>
                                    </div>
                                    <hr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                    </div>

                    <div class="card-checkout">
                        <h4 class="mb-3">Detail Pengiriman</h4>
                        <div class="mb-3">
                            <input type="text" name="nama_penerima" class="form-control" placeholder="Nama penerima" required value="<?= htmlspecialchars($nama_penerima) ?>">
                        </div>
                        <div class="mb-3">
                            <input type="text" name="alamat" class="form-control" placeholder="Alamat lengkap" required value="<?= htmlspecialchars($alamat) ?>">
                        </div>
                        <div class="mb-3">
                            <input type="text" name="no_hp" class="form-control" placeholder="Nomor HP" required value="<?= htmlspecialchars($no_hp) ?>">
                        </div>
                    </div>

                    <div class="card-checkout">
                        <h4 class="mb-3">Metode Pembayaran</h4>
                        <div class="payment-method-grid">
                            <label class="payment-option">
                                <input type="radio" name="metode_pembayaran" value="shopeepay" required>
                                <div class="payment-content">
                                    <img src="gambar/shopee.png" alt="ShopeePay" class="payment-logo">
                                    <div class="payment-name">ShopeePay</div>
                                </div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="metode_pembayaran" value="gopay" required>
                                <div class="payment-content">
                                    <img src="gambar/gopay.png" alt="GoPay" class="payment-logo">
                                    <div class="payment-name">GoPay</div>
                                </div>
                            </label>
                        </div>
                        
                        <!-- Info pembayaran ShopeePay -->
                        <div class="payment-info" id="shopeepay-info">
                            <h5>Informasi Pembayaran ShopeePay</h5>
                            <div class="payment-details">
                                <div class="payment-number">0895-0601-9709</div>
                                <div class="payment-name-info">Atas Nama: PT Glowgenic Indonesia</div>
                            </div>
                            <div class="instruction">
                                Silakan transfer melalui ShopeePay ke nomor di atas, kemudian unggah bukti pembayaran.
                            </div>
                        </div>

                        <!-- Info pembayaran GoPay -->
                        <div class="payment-info" id="gopay-info">
                            <h5>Informasi Pembayaran GoPay</h5>
                            <div class="payment-details">
                                <div class="payment-number">0812-3456-7890</div>
                                <div class="payment-name-info">Atas Nama: PT Glowgenic Indonesia</div>
                            </div>
                            <div class="instruction">
                                Silakan transfer melalui GoPay ke nomor di atas, kemudian unggah bukti pembayaran.
                            </div>
                        </div>
                    </div>
                    <div class="card-checkout">
                        <h4 class="mb-3">Upload Bukti Pembayaran</h4>
                        <input type="file" name="bukti" class="form-control" required>
                    </div>
                </div>

                <div class="right-section">
                    <!-- Pilihan Wilayah -->
                    <div class="region-select-container">
                        <h4>Wilayah Pengiriman</h4>
                        <select id="region" class="form-select" name="region" onchange="updateOngkir()" required>
                            <option value="">-- Pilih Wilayah --</option>
                            <option value="jawa">Jawa</option>
                            <option value="sumatra">Sumatra</option>
                            <option value="sulawesi">Sulawesi</option>
                            <option value="kalimantan">Kalimantan</option>
                            <option value="bali">Bali</option>
                            <option value="papua">Papua</option>
                        </select>
                    </div>

                    <!-- Ringkasan Biaya - Tabel Vertikal -->
                    <div class="summary-table">
                        <h4>Ringkasan Pesanan</h4>
                        
                        <div class="summary-row">
                            <span class="summary-label">SubTotal Produk</span>
                            <span class="summary-value">Rp<span id="preOngkir"><?= number_format($totalBeforeOngkir,0,',','.') ?></span></span>
                        </div>
                        
                        <div class="summary-row">
                            <span class="summary-label">Biaya Pengiriman</span>
                            <span class="summary-value">Rp<span id="ongkirDisplay">0</span></span>
                        </div>
                        
                        <div class="summary-row total">
                            <span class="summary-label">Total Pembayaran</span>
                            <span class="summary-value">Rp<span id="grandTotal"><?= number_format($grandTotal,0,',','.') ?></span></span>
                        </div>
                    </div>
                    
                    <!-- kirim ongkir ke server -->
                    <input type="hidden" id="ongkirInput" name="ongkir" value="0">
                    
                    <?php if (!empty($keranjang_ids_disimpan)): ?>
                        <?php foreach ($keranjang_ids_disimpan as $kid): ?>
                            <input type="hidden" name="keranjang_ids[]" value="<?= $kid ?>">
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="text-center mt-4">
                        <button type="submit" name="submit_checkout" class="btn-pay">Buat Pesanan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    </div>
</div>

<!-- JavaScript untuk ongkir dan metode pembayaran dinamis -->
<script>
    // Fungsi untuk menampilkan info pembayaran
    function showPaymentInfo(selectedMethod) {
        // Sembunyikan semua info pembayaran
        const paymentInfos = document.querySelectorAll('.payment-info');
        paymentInfos.forEach(info => {
            info.classList.remove('show');
        });

        // Tampilkan info pembayaran yang dipilih
        const selectedInfo = document.getElementById(selectedMethod + '-info');
        if (selectedInfo) {
            selectedInfo.classList.add('show');
        }
    }

    // Event listener untuk radio button metode pembayaran
    document.addEventListener('DOMContentLoaded', function() {
        const paymentMethods = document.querySelectorAll('input[name="metode_pembayaran"]');
        
        paymentMethods.forEach(method => {
            method.addEventListener('change', function() {
                if (this.checked) {
                    showPaymentInfo(this.value);
                }
            });
        });
    });

    // Fungsi untuk update ongkir
    function updateOngkir() {
        const region = document.getElementById("region").value;
        const ongkirDisplay = document.getElementById("ongkirDisplay");
        const ongkirInput = document.getElementById("ongkirInput");
        const preOngkir = parseInt(document.getElementById("preOngkir").innerText.replace(/\./g, '')) || 0;
        let ongkir = 0;

        switch (region) {
            case "jawa": ongkir = 10000; break;
            case "sumatra": ongkir = 15000; break;
            case "sulawesi": ongkir = 20000; break;
            case "kalimantan": ongkir = 22000; break;
            case "bali": ongkir = 18000; break;
            case "papua": ongkir = 30000; break;
        }

        ongkirDisplay.innerText = ongkir.toLocaleString('id-ID');

        const grandTotal = preOngkir + ongkir;
        document.getElementById("grandTotal").innerText = grandTotal.toLocaleString('id-ID');
        
        // Update semua total payment display di info pembayaran
        const totalPaymentDisplays = document.querySelectorAll('.totalPaymentDisplay');
        totalPaymentDisplays.forEach(display => {
            display.innerText = grandTotal.toLocaleString('id-ID');
        });
        
        ongkirInput.value = ongkir;
    }
    
    document.addEventListener("DOMContentLoaded", updateOngkir);

    // Tangani submit form
    document.querySelector("form").addEventListener("submit", function(e) {
        const region = document.getElementById("region").value;
        if (!region) {
            e.preventDefault();
            alert("Silakan pilih wilayah pengiriman terlebih dahulu.");
        } else {
            updateOngkir(); // Pastikan ongkir terupdate sebelum submit
        }
    });
</script>

    <?php include 'footer.html'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle"></script>
  
</body>
</html>
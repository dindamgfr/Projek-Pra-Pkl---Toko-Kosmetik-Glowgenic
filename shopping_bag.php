<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['users_id'])) {
    header("Location: login.php");
    exit;
}

$users_id = $_SESSION['users_id'];

// PERBAIKAN: Proses checkout - langsung redirect tanpa debug
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['from_cart'])) {
    // Validasi apakah ada produk yang dipilih
    if (!isset($_POST['pilih']) || empty($_POST['pilih'])) {
        $_SESSION['error_message'] = "Pilih minimal satu produk untuk checkout!";
        header("Location: shopping_bag.php");
        exit;
    }
    
    // Simpan data checkout ke session untuk digunakan di checkout.php
    $_SESSION['checkout_data'] = [
        'pilih' => $_POST['pilih'],
        'jumlah' => $_POST['jumlah'] ?? []
    ];
    
    header("Location: checkout.php");
    exit;
}

// Hapus produk dari keranjang
if (isset($_GET['hapus'])) {
    $hapus_id = intval($_GET['hapus']);
    $stmt = $koneksi->prepare("DELETE FROM keranjang WHERE keranjang_id = ? AND users_id = ?");
    $stmt->bind_param('ii', $hapus_id, $users_id);
    $stmt->execute();
    header("Location: shopping_bag.php");
    exit;
}

// Proses update jumlah via AJAX - PINDAHKAN KE ATAS SEBELUM QUERY SELECT
// PERBAIKAN: Proses penambahan produk ke keranjang dengan validasi stok
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produk_id'])) {
    $produk_id = intval($_POST['produk_id']);
    $jumlah = intval($_POST['jumlah']);

    if ($jumlah > 0) {
        // Ambil data produk + stok
        $stmt = $koneksi->prepare("SELECT price_awal, discount_price, stok FROM produk WHERE produk_id = ?");
        $stmt->bind_param('i', $produk_id);
        $stmt->execute();
        $produk = $stmt->get_result()->fetch_assoc();

        if ($produk) {
            // Validasi stok
            if ($jumlah > $produk['stok']) {
                $_SESSION['error_message'] = "Jumlah melebihi stok tersedia!";
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }

            $harga_awal = $produk['price_awal'];
            $diskon = $produk['discount_price'];
            $harga_setelah_diskon = $harga_awal - ($harga_awal * $diskon / 100);

            // Cek apakah produk sudah ada di keranjang
            $stmt = $koneksi->prepare("SELECT * FROM keranjang WHERE users_id = ? AND produk_id = ?");
            $stmt->bind_param('ii', $users_id, $produk_id);
            $stmt->execute();
            $cek = $stmt->get_result();

            if ($cek->num_rows > 0) {
                // Update jumlah produk yang sudah ada (dengan validasi stok total)
                $row = $cek->fetch_assoc();
                $jumlah_lama = $row['jumlah_produk'];
                $jumlah_baru = $jumlah_lama + $jumlah;

                if ($jumlah_baru > $produk['stok']) {
                    $_SESSION['error_message'] = "Jumlah melebihi stok tersedia!";
                    header('Location: ' . $_SERVER['HTTP_REFERER']);
                    exit;
                }

                $subtotal_baru = $harga_setelah_diskon * $jumlah_baru;
                $stmt = $koneksi->prepare("UPDATE keranjang SET jumlah_produk = ?, subtotal = ? WHERE users_id = ? AND produk_id = ?");
                $stmt->bind_param('idii', $jumlah_baru, $subtotal_baru, $users_id, $produk_id);
                $stmt->execute();
            } else {
                // Insert produk baru ke keranjang
                $subtotal_baru = $harga_setelah_diskon * $jumlah;
                $stmt = $koneksi->prepare("INSERT INTO keranjang (users_id, produk_id, jumlah_produk, subtotal) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiid', $users_id, $produk_id, $jumlah, $subtotal_baru);
                $stmt->execute();
            }
        }
        header('Location: shopping_bag.php');
        exit;
    }
}

// Ambil data keranjang
$stmt = $koneksi->prepare("SELECT k.keranjang_id, k.jumlah_produk, p.nama, p.images AS foto, p.price_awal, p.discount_price AS harga, 
    (p.price_awal - (p.discount_price / 100 * p.price_awal)) AS harga_setelah_diskon,
    ((p.price_awal - (p.discount_price / 100 * p.price_awal)) * k.jumlah_produk) AS subtotal
    FROM keranjang k
    JOIN produk p ON k.produk_id = p.produk_id 
    WHERE k.users_id = ?");

$stmt->bind_param('i', $users_id);
$stmt->execute();
$result = $stmt->get_result();
$keranjang = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Shopping Bag</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fff0f6;
            font-family: 'Roboto', sans-serif;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .bag-header {
            text-align: center;
            font-size: 2.5rem;
            color: #B8336A;
            margin-bottom: 30px;
            font-family: 'Playfair Display', serif;
        }

        .card-bag {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .produk-item {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .produk-item img {
            width: 120px;
            height: 160px;
            object-fit: cover;
            border-radius: 10px;
        }

        .produk-detail {
            flex-grow: 1;
        }

        .produk-detail strong {
            font-size: 1.2rem;
            color: #5D1A6D;
        }

        .jumlah-box {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .jumlah-box button {
            background-color: #ffc0cb;
            border: none;
            padding: 5px 12px;
            font-size: 1rem;
            border-radius: 5px;
            cursor: pointer;
        }

        .jumlah-box input {
            width: 50px;
            text-align: center;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .hapus-btn {
            background-color: transparent;
            border: none;
            color: crimson;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .total-harga {
            font-size: 1.3rem;
            font-weight: bold;
            text-align: right;
            color: #333;
        }

        .btn-checkout {
            width: 100%;
            padding: 12px;
            font-size: 1.2rem;
            background: linear-gradient(90deg, #ff8db7, #fbb1ff);
            border: none;
            border-radius: 10px;
            color: white;
            transition: 0.3s;
            cursor: pointer;
        }
        .btn-checkout:hover {
            background: linear-gradient(90deg, #fbb1ff, #ff8db7);
        }

        .alert-custom {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .alert{
            text-align: center;
        }
    </style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
    <div class="bag-header">Shopping Bag</div>

    <?php 
    // Tampilkan pesan error jika ada
    if (isset($_SESSION['error_message'])): 
    ?>
        <div class="alert-custom">
            <?= htmlspecialchars($_SESSION['error_message']) ?>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <?php if (empty($keranjang)): ?>
        <div class="alert">
            <p>Keranjang kamu kosong.</p>
        </div>
    <?php else: ?>
        <form action="checkout.php" method="post" id="checkoutForm">

            <?php foreach ($keranjang as $item): 
                // Get product stock from database
                $stmt = $koneksi->prepare("SELECT stok FROM produk WHERE produk_id = (SELECT produk_id FROM keranjang WHERE keranjang_id = ?)");
                $stmt->bind_param('i', $item['keranjang_id']);
                $stmt->execute();
                $produk = $stmt->get_result()->fetch_assoc();
                $stok_tersedia = $produk['stok'] ?? 0;
            ?>
                <div class="card-bag">
                    <div class="produk-item">
                        <img src="gambar/<?= htmlspecialchars($item['foto']) ?>" alt="<?= htmlspecialchars($item['nama']) ?>">
                        <div class="produk-detail">
                            <strong><?= htmlspecialchars($item['nama']) ?></strong><br>

                            <?php if (isset($item['price_awal']) && $item['price_awal'] > 0): ?>
                                <small>Harga Awal: <del>Rp <?= number_format($item['price_awal'], 0, ',', '.') ?></del></small><br>
                                <small>Harga Setelah Diskon: Rp <?= number_format($item['harga_setelah_diskon'], 0, ',', '.') ?></small><br>
                            <?php endif; ?>

                            <span style="color: #d9534f; font-weight: bold;">
                                Diskon: <?= number_format($item['harga'], 0, ',', '.'); ?>%
                            </span><br>
                            
                            <small style="color: #6c757d; font-weight: bold;"> 
                                Stok Tersedia: <?= $stok_tersedia ?>
                            </small>

                            <div class="jumlah-box">
                                <button type="button" onclick="ubahJumlah(<?= $item['keranjang_id'] ?>, -1, <?= $stok_tersedia ?>)" 
                                        id="minus_<?= $item['keranjang_id'] ?>">-</button>
                                <input type="number" name="jumlah[<?= $item['keranjang_id'] ?>]" 
                                       id="jumlah_produk<?= $item['keranjang_id'] ?>"
                                       value="<?= $item['jumlah_produk'] ?>" 
                                       min="1" 
                                       max="<?= $stok_tersedia ?>"
                                       data-harga="<?= $item['harga_setelah_diskon'] ?>"
                                       class="jumlah-input" 
                                       data-id="<?= $item['keranjang_id'] ?>" 
                                       data-stok="<?= $stok_tersedia ?>"
                                       readonly>
                                <button type="button" onclick="ubahJumlah(<?= $item['keranjang_id'] ?>, 1, <?= $stok_tersedia ?>)" 
                                        id="plus_<?= $item['keranjang_id'] ?>">+</button>
                            </div>
                        </div>
                        <div class="text-end">
                            Subtotal:<br>
                            <span class="subtotal" id="subtotal_<?= $item['keranjang_id'] ?>">
                                Rp<?= number_format($item['subtotal'], 0, ',', '.') ?>
                            </span><br><br>
                            <a href="?hapus=<?= $item['keranjang_id'] ?>" class="hapus-btn" 
                               onclick="return confirm('Hapus produk ini?')">Hapus</a><br>
                            <input type="checkbox" name="pilih[<?= $item['keranjang_id'] ?>]" 
                                   value="1" class="checkbox-produk" 
                                   onchange="hitungSubtotalDanTotal()"> Pilih Produk
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="card-bag">
                <div class="total-harga">Total: <span id="totalHarga">Rp0</span></div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" name="from_cart" value="1" class="btn-checkout">
                    Lanjut ke Checkout
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
function ubahJumlah(id, delta, stok) {
    const input = document.getElementById('jumlah_produk' + id);
    let jumlah = parseInt(input.value);
    jumlah = isNaN(jumlah) ? 1 : jumlah + delta;
    
    // Apply min and max limits
    jumlah = Math.max(1, jumlah); // Minimum 1
    jumlah = Math.min(jumlah, stok); // Maximum stock available
    
    input.value = jumlah;
    
    // Update button states
    document.getElementById('minus_' + id).disabled = (jumlah <= 1);
    document.getElementById('plus_' + id).disabled = (jumlah >= stok);

    hitungSubtotalDanTotal();

    // Update ke database via AJAX
    fetch('shopping_bag.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `ajax_update_jumlah=1&keranjang_id=${id}&jumlah_baru=${jumlah}`
    })
    .then(response => response.text())
    .then(data => {
        console.log("Jumlah diupdate:", data);
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

function hitungSubtotalDanTotal() {
    let total = 0;

    document.querySelectorAll('.jumlah-input').forEach(input => {
        const id = input.dataset.id;
        const harga = parseFloat(input.dataset.harga);
        const jumlah = parseInt(input.value);
        const stok = parseInt(input.dataset.stok);
        const subtotal = harga * jumlah;

        // Update tampilan subtotal
        const subtotalElement = document.getElementById('subtotal_' + id);
        if (subtotalElement) {
            subtotalElement.textContent = 'Rp' + subtotal.toLocaleString('id-ID');
        }

        // Update button states
        document.getElementById('minus_' + id).disabled = (jumlah <= 1);
        document.getElementById('plus_' + id).disabled = (jumlah >= stok);

        // Cek apakah produk ini dipilih
        const checkbox = document.querySelector(`input[name="pilih[${id}]"]`);
        if (checkbox && checkbox.checked) {
            total += subtotal;
        }
    });

    document.getElementById('totalHarga').textContent = 'Rp' + total.toLocaleString('id-ID');
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Initialize button states and total
    document.querySelectorAll('.jumlah-input').forEach(input => {
        const id = input.dataset.id;
        const jumlah = parseInt(input.value);
        const stok = parseInt(input.dataset.stok);
        
        document.getElementById('minus_' + id).disabled = (jumlah <= 1);
        document.getElementById('plus_' + id).disabled = (jumlah >= stok);
    });
    
    hitungSubtotalDanTotal();
    
    // Event listener untuk checkbox
    document.querySelectorAll('.checkbox-produk').forEach(cb => {
        cb.addEventListener('change', hitungSubtotalDanTotal);
    });
});

// Form validation sebelum submit
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('.checkbox-produk:checked');
    
    if (checkboxes.length === 0) {
        e.preventDefault();
        alert('Pilih minimal satu produk untuk checkout!');
        return false;
    }
    
    return true;
});
</script>

<?php include 'footer.html'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
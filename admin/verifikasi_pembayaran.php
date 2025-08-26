<?php
include "../koneksi.php";

// Set header untuk response JSON
header('Content-Type: application/json');

// Validasi request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validasi parameter
if (!isset($_POST['pemesanan_id']) || !isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$pemesanan_id = (int)$_POST['pemesanan_id'];
$action = $_POST['action'];

// Validasi ID pemesanan
if ($pemesanan_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid pemesanan ID']);
    exit;
}

if ($action === 'verifikasi') {
    // Update status verifikasi menjadi verified dan status pesanan menjadi processing
    $update_query = "UPDATE pemesanan SET 
                     status_verifikasi = 'verified',
                     status = 'processing',
                     tanggal_verifikasi = NOW()
                     WHERE pemesanan_id = $pemesanan_id";
    
    $result = mysqli_query($koneksi, $update_query);
    
    if ($result) {
        // Cek apakah ada row yang ter-update
        if (mysqli_affected_rows($koneksi) > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'Bukti pembayaran berhasil diverifikasi'
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Tidak ada data yang diupdate'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . mysqli_error($koneksi)
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

mysqli_close($koneksi);
?>
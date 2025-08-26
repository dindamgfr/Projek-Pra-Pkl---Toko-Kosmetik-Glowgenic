<?php
session_start();
include "koneksi.php";

$users_id      = $_POST['users_id'];
$nama_lengkap  = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
$username      = mysqli_real_escape_string($koneksi, $_POST['username']);
$email         = mysqli_real_escape_string($koneksi, $_POST['email']);
$no_hp         = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
$alamat        = mysqli_real_escape_string($koneksi, $_POST['alamat']);

$password_lama = $_POST['password_lama'];
$password_baru = $_POST['password_baru'];

$avatar_name = $_FILES['avatar']['name'];
$avatar_tmp  = $_FILES['avatar']['tmp_name'];
$avatar_size = $_FILES['avatar']['size'];
$allowed_ext = ['jpg','jpeg','png'];


//    1. Ambil data user lama
  
$user_query = mysqli_query($koneksi,"SELECT * FROM users WHERE users_id='$users_id'");
$user_data  = mysqli_fetch_assoc($user_query);

if (!$user_data) {
    echo "<script>alert('User tidak ditemukan');history.back();</script>";
    exit;
}


//    2. Proses avatar (jika ada)
 
if (!empty($avatar_name)) {
    $ext = strtolower(pathinfo($avatar_name, PATHINFO_EXTENSION));

    // Validasi ekstensi
    if (!in_array($ext, $allowed_ext)) {
        echo "<script>alert('Format gambar tidak valid. Gunakan JPG, JPEG, atau PNG');history.back();</script>";
        exit;
    }

    // Validasi ukuran
    if ($avatar_size > 2 * 1024 * 1024) {
        echo "<script>alert('Ukuran gambar terlalu besar (maks 2MB)');history.back();</script>";
        exit;
    }

    // Pastikan folder ../gambar ada – kalau belum, buat
    $target_dir = realpath(__DIR__ . '/../gambar');
    if ($target_dir === false) {                // folder belum ada
        $target_dir = __DIR__ . '/../gambar';
        mkdir($target_dir, 0755, true);
    }

    $avatar_baru = uniqid('avatar_') . '.' . $ext;
    $target_file = $target_dir . '/' . $avatar_baru;

    if (!move_uploaded_file($avatar_tmp, $target_file)) {
        echo "<script>alert('Gagal meng-upload gambar');history.back();</script>";
        exit;
    }
} else {
    $avatar_baru = $user_data['avatar'];  // Tetap pakai avatar lama
}


//    3. Proses password (MD5)

if (!empty($password_lama) && !empty($password_baru)) {
    if (md5($password_lama) === $user_data['password']) {
        $password_final = md5($password_baru);
    } else {
        echo "<script>alert('Password lama salah!');history.back();</script>";
        exit;
    }
} else {
    $password_final = $user_data['password'];
}

//    4. Update ke database

$query_update = mysqli_query($koneksi,"UPDATE users SET
    nama_lengkap='$nama_lengkap',
    username='$username',
    email='$email',
    no_hp='$no_hp',
    alamat='$alamat',
    password='$password_final',
    avatar='$avatar_baru'
    WHERE users_id='$users_id'");

if ($query_update) {
    echo "<script>
        alert('Profil berhasil diperbarui!');
        setTimeout(function () {
            window.location = 'profil.php?update=success';
        }, 1000); // delay 1 detik
    </script>";
} else {
    $err = addslashes(mysqli_error($koneksi));
    echo "<script>
        alert('Gagal memperbarui profil: $err');
        setTimeout(function () {
            history.back();
        }, 1000);
    </script>";
}
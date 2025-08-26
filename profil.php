<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['users_id'])) {
    header("Location: ../login.php");
    exit;
}

$users_id = $_SESSION['users_id'];
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE users_id = '$users_id'");
$data = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #fce4ec, #f3e5f5, #e0f7fa);
            padding: 0 15px;
            margin: 0;
        }

        .container-title {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-wrapper {
            max-width: 750px; 
            margin: 30px auto 20px auto; 
            display: flex;
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.07);
        }

        .profile-left {
            flex: 1;
            background: linear-gradient(145deg, #f8bbd0, #e1bee7);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .profile-left img.avatar {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #fff;
            margin-bottom: 10px;
        }

        .profile-right {
            flex: 2;
            padding: 15px; 
        }

        .profile-right h5 {
            color: #a64ac9;
            font-weight: 700;
            margin-bottom: 15px;
        }

        label {
            font-weight: 600;
            color: #7b1fa2;
            font-size: 14px;
        }

        .form-control {
            border-radius: 10px;
            padding: 6px 10px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #ce93d8;
            box-shadow: 0 0 4px rgba(206, 147, 216, 0.4);
        }

        .btn-save {
            background: linear-gradient(90deg, #f8bbd0, #d1b2e1);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            width: 100%;
            padding: 8px;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: linear-gradient(90deg, #f48fb1, #b39ddb);
            transform: translateY(-2px);
        }

        hr {
            border-color: #f3e5f5;
            margin: 12px 0;
        }

        textarea {
            resize: none;
        }

        @media (max-width: 768px) {
            .profile-wrapper {
                flex-direction: column;
            }

            .profile-left, .profile-right {
                width: 100%;
            }

            .profile-wrapper {
                margin: 30px 10px;
            }
        }
    </style>
</head>
<body>
<?php include 'nav.php';?>


        <form method="POST" enctype="multipart/form-data" action="proses_edit_profil.php">
        <div class="profile-wrapper">
            <div class="profile-left text-center">
                <img src="../gambar/<?= $data['avatar'] ?>" alt="Avatar" class="avatar">
                <div class="mt-2 w-100">
                    <label class="form-label text-white">Ganti Foto</label>
                    <input type="file" name="avatar" class="form-control">
                </div>
            </div>

    <div class="profile-right">
        <h5>Profil Saya</h5>
            <input type="hidden" name="users_id" value="<?= $data['users_id'] ?>">

            <div class="mb-2">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="<?= $data['nama_lengkap'] ?>" class="form-control" required>
            </div>

            <div class="mb-2">
                <label for="username">Username</label>
                <input type="text" name="username" value="<?= $data['username'] ?>" class="form-control" required>
            </div>

            <div class="mb-2">
                <label for="email">Email</label>
                <input type="email" name="email" value="<?= $data['email'] ?>" class="form-control" required>
            </div>

            <div class="mb-2">
                <label for="no_hp">No HP</label>
                <input type="text" name="no_hp" value="<?= $data['no_hp'] ?>" class="form-control">
            </div>

            <div class="mb-2">
                <label for="alamat">Alamat</label>
                <textarea name="alamat" rows="2" class="form-control"><?= htmlspecialchars($data['alamat']) ?></textarea>
            </div>

            <hr>

            <div class="mb-2">
                <label for="password_lama">Password Lama</label>
                <input type="password" name="password_lama" class="form-control">
            </div>

            <div class="mb-3">
                <label for="password_baru">Password Baru</label>
                <input type="password" name="password_baru" class="form-control">
            </div>

            <button type="submit" class="btn btn-save">Simpan Perubahan</button>
        </form>
    </div>
</div>

</body>
</html>
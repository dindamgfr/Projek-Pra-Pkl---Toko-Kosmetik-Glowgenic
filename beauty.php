<?php include 'koneksi.php'; ?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Beauty Tips</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Poppins:wght@300;400;500&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Roboto', sans-serif;
      background-color: #ffffff;
      color: #333;
    }

    .card {
      border: none;
      border-radius: 20px;
      overflow: hidden;
      transition: all 0.3s ease-in-out;
    }

    .card:hover {
      transform: scale(1.015);
      box-shadow: 0 12px 30px rgba(215, 90, 139, 0.1);
    }

    .card-title {
      font-size: 1.25rem;
      font-weight: 600;
      color: #d75a8b;
      font-family: 'Playfair Display', serif;
    }

    .card-text {
      color: #555;
      font-size: 0.95rem;
    }

    .brand-ambassador img {
      width: 100%;
      height: auto;
      border-radius: 12px;
    }

    .beauty-tips-section {
      background-color: #fff;
      padding: 60px 20px;
    }

    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: 2.5rem;
      font-weight: 600;
      color: #d75a8b;
      text-align: center;
      margin-bottom: 40px;
    }

    .tips-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 24px;
      max-width: 1000px;
      margin: 0 auto;
    }

    .tip-card {
      background-color: #fef6fa;
      border: 1px solid #f7dce7;
      border-radius: 16px;
      padding: 20px 24px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .tip-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.06);
    }

    .tip-card strong {
      display: block;
      font-size: 1.1rem;
      color: #c04c7b;
      margin-bottom: 8px;
    }

    .tip-card p {
      font-size: 0.95rem;
      color: #555;
      line-height: 1.5;
      margin: 0;
    }

    @media (max-width: 768px) {
      .section-title {
        font-size: 2rem;
      }
    }
  </style>
</head>
<body>
  <?php include 'nav.php'; ?>

  <!-- Bagian Brand Ambassador -->
  <section class="container py-5">
    <h3 class="section-title">Brand Ambassador Kami</h3>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card brand-ambassador">
          <img src="gambar/ziva.jpg" alt="Brand Ambassador 1">
          <div class="card-body text-center">
            <h5 class="card-title">Ziva Magnolya</h5>
            <p class="card-text">Mewakili produk Makeup terbaik kami.</p>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card brand-ambassador">
          <img src="gambar/sandrina.jpg" alt="Brand Ambassador 2">
          <div class="card-body text-center">
            <h5 class="card-title">Sandrinna Michelle</h5>
            <p class="card-text">Menginspirasi kecantikan alami setiap hari.</p>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card brand-ambassador">
          <img src="gambar/syifa.jpg" alt="Brand Ambassador 3">
          <div class="card-body text-center">
            <h5 class="card-title">Syifa Hadju</h5>
            <p class="card-text">Membawa pesona indah ke produk kami.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

 <section class="beauty-section container py-5">
  <h2 class="section-title">Beauty Tips of the Week</h2>

  <div class="row g-4">

    <!-- Video 1 -->
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="ratio ratio-16x9">
          <iframe src="https://www.youtube.com/embed/9joYArfZQD8" title="Tips Wajah Glowing" allowfullscreen></iframe>
        </div>
        <div class="card-body">
          <h5 class="card-title">Tips Tahapan Skincare</h5>
          <p class="card-text">Pelajari cara mudah mendapatkan kulit glowing dengan skincare tanpa harus ke klinik.</p>
        </div>
      </div>
    </div>

    <!-- Video 2 -->
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="ratio ratio-16x9">
          <iframe src="https://www.youtube.com/embed/SSwzN4OD_w8?si=Ez2pLmC2ff4dSBgK" title="Makeup Natural" allowfullscreen></iframe>
        </div>
        <div class="card-body">
          <h5 class="card-title">Cara Pakai Skincare Yang Benar</h5>
          <p class="card-text">Tutorial Skincare dengan 3 produk skincare aja untuk pemula agar tampil fresh setiap hari.</p>
        </div>
      </div>
    </div>

    <!-- Video 3 -->
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="ratio ratio-16x9">
          <iframe src="https://www.youtube.com/embed/R8kAyTsXg3w" title="Perawatan Kulit Remaja" allowfullscreen></iframe>
        </div>
        <div class="card-body">
          <h5 class="card-title">Belajar Makeup Anti Gagal</h5>
          <p class="card-text">Rangkaian Belajar Makeup Gratis khusus pemula yang mudah diikuti dan ramah di kantong.</p>
        </div>
      </div>
    </div>

    <!-- Video 4 -->
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="ratio ratio-16x9">
          <iframe src="https://www.youtube.com/embed/2DNx-sOncyU" title="Cleansing Routine" allowfullscreen></iframe>
        </div>
        <div class="card-body">
          <h5 class="card-title">Tampil Cantik Pada Saat Lebaran</h5>
          <p class="card-text">Langkah-langkah Makeup untuk Hari Raya secara maksimal untuk hasil yang lebih natural dan flawless.</p>
        </div>
      </div>
    </div>

  </div>
</section>

<!-- Bagian Tips Kecantikan -->
<section class="beauty-tips-section py-5">
  <div class="container">
    <h2 class="section-title">Tips Kecantikan Bermanfaat</h2>
    <div class="tips-cards">
      <div class="tip-card">
        <strong>Gunakan Sunscreen Setiap Hari</strong>
        <p>Melindungi kulit dari sinar UV dan mencegah penuaan dini serta flek hitam.</p>
      </div>
      <div class="tip-card">
        <strong>Minum Air Putih yang Cukup</strong>
        <p>Menjaga kelembapan dan kesegaran kulit dari dalam.</p>
      </div>
      <div class="tip-card">
        <strong>Makan Buah dan Sayur</strong>
        <p>Membantu kulit lebih bercahaya karena kaya vitamin dan antioksidan.</p>
      </div>
      <div class="tip-card">
        <strong>Double Cleansing</strong>
        <p>Membersihkan wajah secara optimal dari makeup dan kotoran.</p>
      </div>
      <div class="tip-card">
        <strong>Cukup Tidur</strong>
        <p>Regenerasi kulit paling baik terjadi saat kamu istirahat cukup.</p>
      </div>
      <div class="tip-card">
        <strong>Jaga Kebersihan Diri</strong>
        <p>Menjaga kebersihan diri sendiri dengan pembiasaan yang baik.</p>
      </div>
    </div>
  </div>
          </div>
</section>

<?php include 'footer.html'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
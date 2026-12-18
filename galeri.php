<?php
include 'config.php';

$judul   = "Galeri";
$halaman = "galeri";

// semua foto, yang terbaru di atas
$daftar = mysqli_query($conn, "SELECT * FROM galeri ORDER BY created_at DESC");

include 'includes/publik_header.php';
?>

<section class="hero-kecil">
  <div class="container"><h1>Galeri Kegiatan</h1></div>
</section>

<div class="container mt-5">
  <div class="row g-3">
    <?php if (mysqli_num_rows($daftar) == 0): ?>
      <div class="col-12 text-center text-muted">Belum ada foto.</div>
    <?php else: while ($g = mysqli_fetch_assoc($daftar)): ?>
      <div class="col-6 col-md-4">
        <div class="kartu">
          <!-- klik foto = buka ukuran penuh di tab baru -->
          <a href="assets/img/galeri/<?= htmlspecialchars($g['file']) ?>" target="_blank">
            <img class="foto-galeri" src="assets/img/galeri/<?= htmlspecialchars($g['file']) ?>" alt="">
          </a>
          <div class="p-3">
            <div class="fw-semibold"><?= htmlspecialchars($g['judul']) ?></div>
            <small class="text-muted"><?= htmlspecialchars($g['keterangan']) ?></small>
          </div>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>
</div>

<?php include 'includes/publik_footer.php'; ?>
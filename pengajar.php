<?php
include 'config.php';

$judul   = "Ustaz & Ustazah";
$halaman = "pengajar";

$daftar = mysqli_query($conn, "SELECT * FROM pengajar ORDER BY nama ASC");

include 'includes/publik_header.php';
?>

<section class="hero-kecil">
  <div class="container"><h1>Ustaz &amp; Ustazah</h1></div>
</section>

<div class="container mt-5">
  <div class="row g-3">
    <?php if (mysqli_num_rows($daftar) == 0): ?>
      <div class="col-12 text-center text-muted">Data pengajar belum tersedia.</div>
    <?php else: while ($p = mysqli_fetch_assoc($daftar)): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="kartu p-4 text-center">
          <?php if ($p['foto']): ?>
            <img class="foto-bulat" src="assets/img/pengajar/<?= htmlspecialchars($p['foto']) ?>" alt="">
          <?php else: ?>
            <div class="foto-kosong"><?= strtoupper(mb_substr($p['nama'], 0, 1)) ?></div>
          <?php endif; ?>
          <h6 class="mt-3 mb-1"><?= htmlspecialchars($p['nama']) ?></h6>
          <small class="text-muted d-block mb-2"><?= htmlspecialchars($p['jabatan']) ?></small>
          <small><?= nl2br(htmlspecialchars($p['keterangan'])) ?></small>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>
</div>

<?php include 'includes/publik_footer.php'; ?>
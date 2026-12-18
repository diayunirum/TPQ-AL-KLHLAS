<?php
include 'config.php';

$judul   = "Sejarah TPQ";
$halaman = "sejarah";

// sejarah dibuat per bagian (judul + isi + foto), diurutkan sesuai kolom urutan
$bagian = mysqli_query($conn, "SELECT * FROM sejarah_bagian WHERE halaman = 'sejarah' ORDER BY urutan ASC, id ASC");

include 'includes/publik_header.php';
?>

<section class="hero-c">
  <div class="container">
    <div class="crumb">Simak sejarahnya!!!</div>
    <h1>Sejarah TPQ AL-IKHLAS</h1>
    <p>Perjalanan kami dari awal hingga sekarang.</p>
  </div>
</section>

<div class="container mt-5">
  <?php if (mysqli_num_rows($bagian) == 0): ?>
    <div class="kartu p-4 text-center text-muted">Sejarah belum diisi.</div>
  <?php else: $i = 0; while ($b = mysqli_fetch_assoc($bagian)): $i++; ?>
    <div class="kartu p-4 p-md-5 <?= $i > 1 ? 'mt-4' : '' ?>">
      <h4 class="mb-3"><?= htmlspecialchars($b['judul']) ?></h4>
      <div class="row g-4 align-items-center">
        <!-- foto selang-seling: bagian genap fotonya di kanan -->
        <?php if (!empty($b['foto'])): ?>
          <div class="col-md-3 text-center <?= $i % 2 == 0 ? 'order-md-2' : '' ?>">
            <img class="foto2" src="assets/img/halaman/<?= htmlspecialchars($b['foto']) ?>" alt="">
            <?php if (!empty($b['keterangan_foto'])): ?>
              <div class="small text-muted mt-2"><?= htmlspecialchars($b['keterangan_foto']) ?></div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="<?= !empty($b['foto']) ? 'col-md-9' : 'col-12' ?>" style="line-height:1.8">
          <?= nl2br(htmlspecialchars($b['isi'])) ?>
        </div>
      </div>
    </div>
  <?php endwhile; endif; ?>
</div>

<?php include 'includes/publik_footer.php'; ?>
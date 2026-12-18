<?php
include 'config.php';

$judul   = "Beranda";
$halaman = "beranda";

// 3 agenda terdekat (yang belum lewat)
$agenda = mysqli_query($conn, "SELECT * FROM agenda WHERE tanggal >= CURDATE() ORDER BY tanggal ASC LIMIT 3");

// 4 pengajar
$pengajar = mysqli_query($conn, "SELECT * FROM pengajar ORDER BY nama ASC LIMIT 4");

// 6 foto galeri terbaru
$galeri = mysqli_query($conn, "SELECT * FROM galeri ORDER BY created_at DESC LIMIT 6");

include 'includes/publik_header.php';
?>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <h1>Selamat Datang di <span>TPQ Al-Ikhlas</span></h1>
    <p class="mt-3 mb-4">Tempat anak-anak belajar mengaji dengan tenang dan menyenangkan. Lihat kegiatan, pengajar, dan agenda terbaru kami di sini.</p>
    <a href="agenda.php" class="btn btn-emas px-4 me-2">Lihat Agenda</a>
    <a href="profil.php" class="btn btn-outline-light px-4">Tentang Kami</a>
  </div>
</section>

<div class="container">

  <!-- Agenda terdekat -->
  <div class="judul-bagian">
    <h2>Agenda Terdekat</h2>
    <div class="garis"></div>
  </div>
  <div class="row g-3">
    <?php if (mysqli_num_rows($agenda) == 0): ?>
      <div class="col-12 text-center text-muted">Belum ada agenda mendatang.</div>
    <?php else: while ($a = mysqli_fetch_assoc($agenda)): ?>
      <div class="col-md-4">
        <div class="kartu p-4">
          <span class="tgl"><?= date('d M Y', strtotime($a['tanggal'])) ?></span>
          <h5 class="mt-3"><?= htmlspecialchars($a['judul']) ?></h5>
          <div class="text-muted small">
            <?= htmlspecialchars($a['waktu']) ?>
            <?= ($a['waktu'] && $a['tempat']) ? ' &middot; ' : '' ?>
            <?= htmlspecialchars($a['tempat']) ?>
          </div>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>

</div>

<!-- Pengumuman terbaru (file terpisah) -->
<?php require_once __DIR__ . '/includes/pengumuman_beranda.php'; ?>

<div class="container">

  <!-- Pengajar -->
  <div class="judul-bagian">
    <h2>Ustaz &amp; Ustazah</h2>
    <div class="garis"></div>
  </div>
  <div class="row g-3">
    <?php if (mysqli_num_rows($pengajar) == 0): ?>
      <div class="col-12 text-center text-muted">Data pengajar belum tersedia.</div>
    <?php else: while ($p = mysqli_fetch_assoc($pengajar)): ?>
      <div class="col-6 col-md-3">
        <div class="kartu p-4 text-center">
          <!-- kalau belum ada foto, tampilkan huruf pertama nama -->
          <?php if ($p['foto']): ?>
            <img class="foto-bulat" src="assets/img/pengajar/<?= htmlspecialchars($p['foto']) ?>" alt="">
          <?php else: ?>
            <div class="foto-kosong"><?= strtoupper(mb_substr($p['nama'], 0, 1)) ?></div>
          <?php endif; ?>
          <h6 class="mt-3 mb-1"><?= htmlspecialchars($p['nama']) ?></h6>
          <small class="text-muted"><?= htmlspecialchars($p['jabatan']) ?></small>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- Galeri (disembunyikan kalau kosong) -->
  <?php if (mysqli_num_rows($galeri) > 0): ?>
    <div class="judul-bagian">
      <h2>Galeri Kegiatan</h2>
      <div class="garis"></div>
    </div>
    <div class="row g-3">
      <?php while ($g = mysqli_fetch_assoc($galeri)): ?>
        <div class="col-6 col-md-4">
          <div class="kartu">
            <a href="galeri.php">
              <img class="foto-galeri" src="assets/img/galeri/<?= htmlspecialchars($g['file']) ?>" alt="">
            </a>
            <div class="p-3">
              <div class="fw-semibold small"><?= htmlspecialchars($g['judul']) ?></div>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
    <div class="text-center mt-4">
      <a href="galeri.php" class="btn btn-emas px-4">Lihat Semua Galeri</a>
    </div>
  <?php endif; ?>

</div>

<!-- Kontak dan lokasi (file terpisah) -->
<?php require_once __DIR__ . '/includes/kontak_beranda.php'; ?>

<?php include 'includes/publik_footer.php'; ?>
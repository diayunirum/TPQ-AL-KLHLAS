<?php
include 'config.php';

$judul   = "Agenda";
$halaman = "agenda";

// agenda yang belum lewat (urut dari yang paling dekat)
$mendatang = mysqli_query($conn, "SELECT * FROM agenda WHERE tanggal >= CURDATE() ORDER BY tanggal ASC");
// 10 agenda terakhir yang sudah lewat
$lalu      = mysqli_query($conn, "SELECT * FROM agenda WHERE tanggal < CURDATE() ORDER BY tanggal DESC LIMIT 10");

include 'includes/publik_header.php';
?>

<section class="hero-kecil">
  <div class="container"><h1>Agenda Kegiatan</h1></div>
</section>

<div class="container mt-5">

  <h4 class="mb-3">Akan Datang</h4>
  <div class="row g-3">
    <?php if (mysqli_num_rows($mendatang) == 0): ?>
      <div class="col-12 text-muted">Belum ada agenda mendatang.</div>
    <?php else: while ($a = mysqli_fetch_assoc($mendatang)): ?>
      <div class="col-md-6">
        <div class="kartu p-4">
          <span class="tgl"><?= date('d M Y', strtotime($a['tanggal'])) ?></span>
          <h5 class="mt-3"><?= htmlspecialchars($a['judul']) ?></h5>
          <div class="text-muted small mb-2">
            <?= htmlspecialchars($a['waktu']) ?>
            <?= ($a['waktu'] && $a['tempat']) ? ' &middot; ' : '' ?>
            <?= htmlspecialchars($a['tempat']) ?>
          </div>
          <div><?= nl2br(htmlspecialchars($a['deskripsi'])) ?></div>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- agenda yang sudah lewat, tampil lebih pudar -->
  <h4 class="mt-5 mb-3">Sudah Lewat</h4>
  <div class="row g-3">
    <?php if (mysqli_num_rows($lalu) == 0): ?>
      <div class="col-12 text-muted">Belum ada.</div>
    <?php else: while ($a = mysqli_fetch_assoc($lalu)): ?>
      <div class="col-md-6">
        <div class="kartu p-3" style="opacity:.75">
          <span class="tgl"><?= date('d M Y', strtotime($a['tanggal'])) ?></span>
          <strong class="ms-2"><?= htmlspecialchars($a['judul']) ?></strong>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>

</div>

<?php include 'includes/publik_footer.php'; ?>
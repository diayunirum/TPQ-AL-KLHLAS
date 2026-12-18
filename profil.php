<?php
include 'config.php';

$judul   = "Profil TPQ";
$halaman = "profil";

// seluruh isi profil disimpan di satu baris tabel profil_web (id = 1)
$r = mysqli_query($conn, "SELECT * FROM profil_web WHERE id = 1");
$d = mysqli_fetch_assoc($r) ?: [];

// fungsi bantu: amankan teks dari kode jahat (XSS)
function e($t) { return htmlspecialchars($t ?? ''); }
// fungsi bantu: pecah teks per baris jadi daftar (dipakai misi & tujuan)
function baris($t) {
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$t))));
}
// fungsi bantu: hitung jumlah baris data
function hitung($conn, $sql) {
    $q = mysqli_query($conn, $sql);
    return $q ? (int)mysqli_fetch_row($q)[0] : 0;
}

$misi   = baris($d['misi'] ?? '');
$tujuan = baris($d['tujuan'] ?? '');
// nilai-nilai ditulis admin dipisah koma
$nilai  = array_values(array_filter(array_map('trim', explode(',', (string)($d['nilai'] ?? '')))));
$ikon   = ['&#9733;', '&#10084;', '&#9998;', '&#10022;', '&#9728;', '&#9829;'];

// angka statistik diambil langsung dari database
$jmlSantri   = hitung($conn, "SELECT COUNT(*) FROM santri");
$jmlPengajar = hitung($conn, "SELECT COUNT(*) FROM pengajar");

include 'includes/publik_header.php';
?>

<section class="hero-c">
  <div class="container">
    <div class="crumb">Beranda &rsaquo; Profil TPQ</div>
    <h1>Profil TPQ Al-Ikhlas</h1>
    <p>Membimbing generasi Qur'ani dengan akhlak mulia.</p>
  </div>
</section>

<div class="container">

  <!-- 1. Sambutan (tampil kalau diisi admin) -->
  <?php if (!empty($d['sambutan'])): ?>
    <div class="lbl2">Sambutan</div>
    <h2 class="jdl">Pengenalan TPQ</h2><div class="gr"></div>
    <div class="kartu p-4 p-md-5">
      <div class="row g-4 align-items-center">
        <?php if (!empty($d['foto_pimpinan'])): ?>
          <div class="col-md-3 text-center">
            <img class="potret" src="assets/img/halaman/<?= e($d['foto_pimpinan']) ?>" alt="">
            <div class="mt-2">
              <b><?= e($d['nama_pimpinan']) ?></b>
              <div class="small text-muted"><?= e($d['jabatan_pimpinan']) ?></div>
            </div>
          </div>
        <?php endif; ?>
        <div class="<?= !empty($d['foto_pimpinan']) ? 'col-md-9' : 'col-12' ?>" style="line-height:1.8">
          <?= nl2br(e($d['sambutan'])) ?>
          <?php if (empty($d['foto_pimpinan']) && !empty($d['nama_pimpinan'])): ?>
            <div class="mt-3"><b><?= e($d['nama_pimpinan']) ?></b>
            <div class="small text-muted"><?= e($d['jabatan_pimpinan']) ?></div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- 2. Tentang -->
  <?php if (!empty($d['tentang'])): ?>
    <div class="lbl2">Tentang Kami</div>
    <h2 class="jdl">Tentang TPQ</h2><div class="gr"></div>
    <div class="kartu p-4 p-md-5">
      <div class="row g-4 align-items-center">
        <?php if (!empty($d['foto_tentang'])): ?>
          <div class="col-md-3 text-center">
            <img class="foto2" src="assets/img/halaman/<?= e($d['foto_tentang']) ?>" alt="">
            <div class="small text-muted mt-2">Lingkungan TPQ Al-Ikhlas</div>
          </div>
        <?php endif; ?>
        <div class="<?= !empty($d['foto_tentang']) ? 'col-md-9' : 'col-12' ?>" style="line-height:1.8">
          <?= nl2br(e($d['tentang'])) ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- 3. Visi dan Misi -->
  <?php if (!empty($d['visi']) || $misi): ?>
    <div class="lbl2">Arah Kami</div>
    <h2 class="jdl">Visi dan Misi</h2><div class="gr"></div>

    <?php if (!empty($d['visi'])): ?>
      <div class="visi"><div class="lbl">Visi</div><p><?= nl2br(e($d['visi'])) ?></p></div>
    <?php endif; ?>

    <!-- tiap baris misi jadi satu kartu bernomor -->
    <?php if ($misi): ?>
      <div class="row g-3 mt-1">
        <?php foreach ($misi as $i => $m): ?>
          <div class="col-md-4">
            <div class="misi">
              <div class="no"><?= $i + 1 ?></div>
              <b>Misi <?= $i + 1 ?></b>
              <div class="small mt-1" style="line-height:1.7"><?= e($m) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($d['foto_kegiatan']) || !empty($d['teks_kegiatan'])): ?>
      <div class="kartu p-4 mt-3">
        <div class="row g-4 align-items-center">
          <?php if (!empty($d['foto_kegiatan'])): ?>
            <div class="col-md-3 text-center">
              <img class="foto2" src="assets/img/halaman/<?= e($d['foto_kegiatan']) ?>" alt="">
              <div class="small text-muted mt-2">Kegiatan belajar</div>
            </div>
          <?php endif; ?>
          <div class="<?= !empty($d['foto_kegiatan']) ? 'col-md-9' : 'col-12' ?>" style="line-height:1.8">
            <?= nl2br(e($d['teks_kegiatan'])) ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- 4. Tujuan Pendidikan (format tiap baris: "Judul: isi") -->
  <?php if ($tujuan): ?>
    <div class="lbl2">Yang Kami Tuju</div>
    <h2 class="jdl">Tujuan Pendidikan</h2><div class="gr"></div>
    <div class="row g-3">
      <?php foreach ($tujuan as $i => $t):
          // pisah judul dan isi di tanda titik dua pertama
          $bagian = explode(':', $t, 2);
          $judulT = trim($bagian[0]);
          $isiT   = isset($bagian[1]) ? trim($bagian[1]) : '';
      ?>
        <div class="col-md-4">
          <div class="misi">
            <div class="ic"><?= $ikon[$i % count($ikon)] ?></div>
            <b><?= e($judulT) ?></b>
            <div class="small mt-1" style="line-height:1.7"><?= e($isiT) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($d['foto_santri']) || !empty($d['teks_santri'])): ?>
      <div class="kartu p-4 mt-3">
        <div class="row g-4 align-items-center">
          <?php if (!empty($d['foto_santri'])): ?>
            <div class="col-md-3 text-center order-md-2">
              <img class="foto2" src="assets/img/halaman/<?= e($d['foto_santri']) ?>" alt="">
              <div class="small text-muted mt-2">Santri mengaji bersama</div>
            </div>
          <?php endif; ?>
          <div class="<?= !empty($d['foto_santri']) ? 'col-md-9' : 'col-12' ?>" style="line-height:1.8">
            <?= nl2br(e($d['teks_santri'])) ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- 5. Nilai-nilai -->
  <?php if ($nilai): ?>
    <div class="lbl2">Prinsip Kami</div>
    <h2 class="jdl">Nilai-Nilai TPQ</h2><div class="gr"></div>
    <div class="text-center">
      <?php foreach ($nilai as $n): ?><span class="tag"><?= e($n) ?></span><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Statistik -->
  <div class="row g-3 mt-5 mb-5 justify-content-center">
    <div class="col-6 col-md-3"><div class="stat"><b><?= $jmlSantri ?></b><span>Santri</span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><b><?= $jmlPengajar ?></b><span>Ustaz &amp; Ustazah</span></div></div>
    <?php if (!empty($d['tahun_berdiri'])): ?>
      <div class="col-6 col-md-3"><div class="stat"><b><?= e($d['tahun_berdiri']) ?></b><span>Tahun berdiri</span></div></div>
    <?php endif; ?>
  </div>

</div>

<?php include 'includes/publik_footer.php'; ?>
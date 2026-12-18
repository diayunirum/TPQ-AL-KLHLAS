<?php
// halaman admin: ubah isi halaman Profil TPQ (data hanya satu baris, id = 1)
// profil dibagi jadi 5 bagian, tiap bagian punya kolom teks dan foto sendiri
include '../auth.php';
wajib_login('admin');   // hanya admin yang boleh masuk

$judul   = "Profil TPQ";
$halaman = "profil_web";
$folder  = __DIR__ . '/../assets/img/halaman/';   // folder tempat foto disimpan

// pembagian bagian dan kolom di tiap bagian
$bagian = [
    'sambutan' => ['label' => 'Sambutan',            'teks' => ['nama_pimpinan', 'jabatan_pimpinan', 'sambutan'], 'foto' => ['foto_pimpinan']],
    'tentang'  => ['label' => 'Tentang TPQ',         'teks' => ['tentang'],                                       'foto' => ['foto_tentang']],
    'visi'     => ['label' => 'Visi dan Misi',       'teks' => ['visi', 'misi', 'teks_kegiatan'],                 'foto' => ['foto_kegiatan']],
    'tujuan'   => ['label' => 'Tujuan Pendidikan',   'teks' => ['tujuan', 'teks_santri'],                         'foto' => ['foto_santri']],
    'nilai'    => ['label' => 'Nilai dan Statistik', 'teks' => ['nilai', 'tahun_berdiri'],                        'foto' => []],
];

// nama kolom -> tulisan label di form
$label = [
    'nama_pimpinan' => 'Nama pimpinan', 'jabatan_pimpinan' => 'Jabatan', 'sambutan' => 'Kata sambutan',
    'tentang' => 'Penjelasan tentang TPQ', 'visi' => 'Visi', 'misi' => 'Misi',
    'teks_kegiatan' => 'Teks di dekat foto kegiatan', 'tujuan' => 'Tujuan', 'teks_santri' => 'Teks di dekat foto santri',
    'nilai' => 'Nilai-nilai', 'tahun_berdiri' => 'Tahun berdiri',
    'foto_pimpinan' => 'Potret pimpinan', 'foto_tentang' => 'Foto gedung / lingkungan TPQ',
    'foto_kegiatan' => 'Foto kegiatan belajar', 'foto_santri' => 'Foto santri mengaji',
];
$pendek    = ['nama_pimpinan', 'jabatan_pimpinan', 'nilai', 'tahun_berdiri'];   // isian satu baris (bukan textarea)
$baris_ta  = ['sambutan' => 9, 'tentang' => 10, 'visi' => 3, 'misi' => 6, 'teks_kegiatan' => 3, 'tujuan' => 6, 'teks_santri' => 3];   // tinggi textarea
$petunjuk  = [
    'sambutan' => 'Kosongkan satu baris untuk memisah paragraf.',
    'misi' => 'Satu baris = satu poin.',
    'tujuan' => 'Satu per baris, format: Judul: penjelasan',
    'nilai' => 'Pisahkan dengan koma.',
    'tahun_berdiri' => 'Jumlah santri dan ustaz/ustazah dihitung otomatis.',
];

// ambil satu-satunya baris profil dari database
function ambilRow($conn) {
    $r = mysqli_query($conn, "SELECT * FROM profil_web WHERE id = 1");
    return mysqli_fetch_assoc($r) ?: [];
}

// upload foto
// null = tidak ada file, false = file tidak valid, selain itu = nama file baru
function unggah($kunci, $folder) {
    if (empty($_FILES[$kunci]['name'])) return null;
    if ($_FILES[$kunci]['error'] !== UPLOAD_ERR_OK) return false;
    $ext = strtolower(pathinfo($_FILES[$kunci]['name'], PATHINFO_EXTENSION));
    // syarat: ekstensi gambar, maksimal 3 MB, dan isinya benar-benar gambar
    $ok  = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])
           && $_FILES[$kunci]['size'] <= 3 * 1024 * 1024
           && getimagesize($_FILES[$kunci]['tmp_name']) !== false;
    if (!$ok) return false;
    if (!is_dir($folder)) { mkdir($folder, 0777, true); }
    $nama = uniqid('w_') . '.' . $ext;   // nama unik biar tidak bentrok
    if (!move_uploaded_file($_FILES[$kunci]['tmp_name'], $folder . $nama)) return false;
    return $nama;
}

/* ---------- SIMPAN (hanya bagian yang dikirim) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // file terlalu besar (melebihi batas PHP) membuat $_POST kosong
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        header("Location: profil_web.php?gagal=foto"); exit;
    }

    // bagian mana yang disimpan; kalau tidak dikenal, balik ke daftar
    $kb = $_POST['bagian'] ?? '';
    if (!isset($bagian[$kb])) { header("Location: profil_web.php"); exit; }

    $lama  = ambilRow($conn);
    $set   = [];      // potongan SQL: "kolom = ?"
    $nilai = [];      // nilai yang akan diisikan ke tanda tanya
    $gagal = false;

    // kolom teks: ambil dari form
    foreach ($bagian[$kb]['teks'] as $k) {
        $set[]   = "$k = ?";
        $nilai[] = trim($_POST[$k] ?? '');
    }

    // kolom foto: pertahankan foto lama, kecuali dihapus atau diganti
    foreach ($bagian[$kb]['foto'] as $k) {
        $f = $lama[$k] ?? null;

        // centang "Hapus foto ini"
        if (!empty($_POST['hapus_' . $k]) && $f) {
            if (is_file($folder . $f)) { unlink($folder . $f); }
            $f = null;
        }
        // upload foto baru (kalau ada)
        $baru = unggah($k, $folder);
        if ($baru === false) {
            $gagal = true;
        } elseif ($baru) {
            if ($f && is_file($folder . $f)) { unlink($folder . $f); }   // hapus foto lama
            $f = $baru;
        }
        $set[]   = "$k = ?";
        $nilai[] = $f;
    }

    // susun query UPDATE dari kolom yang terkumpul tadi
    $sql  = "UPDATE profil_web SET " . implode(', ', $set) . " WHERE id = 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, str_repeat('s', count($nilai)), ...$nilai);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: profil_web.php?" . ($gagal ? "gagal=foto&sebagian=$kb" : "ok=$kb"));
    exit;
}

/* ---------- TENTUKAN HALAMAN ---------- */
// mode halaman ditentukan dari parameter di URL
$mode = 'daftar';
$bagianAktif = '';
if (isset($_GET['edit'])  && isset($bagian[$_GET['edit']]))  { $mode = 'edit';  $bagianAktif = $_GET['edit']; }
if (isset($_GET['lihat']) && isset($bagian[$_GET['lihat']])) { $mode = 'lihat'; $bagianAktif = $_GET['lihat']; }

$d = ambilRow($conn);
// ambil nilai kolom dengan aman (anti XSS)
function v($d, $k) { return htmlspecialchars($d[$k] ?? ''); }

// kotak foto: pratinjau foto sekarang + pilihan ganti/hapus
function kotakFoto($d, $k, $label, $base) {
    echo '<label class="form-label">' . $label . '</label>';
    if (!empty($d[$k])) {
        echo '<div class="mb-2"><img src="' . $base . 'assets/img/halaman/' . htmlspecialchars($d[$k]) .
             '" style="max-width:100%;max-height:200px;border-radius:10px;" alt="">' .
             '<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="hapus_' . $k .
             '" value="1" id="h_' . $k . '"><label class="form-check-label" for="h_' . $k . '">Hapus foto ini</label></div></div>';
    } else {
        echo '<div class="d-flex align-items-center justify-content-center bg-light text-muted mb-2" style="height:140px;border-radius:10px;border:2px dashed #c3cde0">Foto belum dipilih</div>';
    }
    echo '<input type="file" name="' . $k . '" class="form-control" accept=".jpg,.jpeg,.png,.webp">';
    echo '<small class="text-muted">JPG/PNG/WEBP, maks 3 MB, boleh kosong.</small>';
}

include '../includes/admin_header.php';

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$subjudul = 'Profil TPQ';
if ($mode !== 'daftar') $subjudul .= ' › ' . ($mode === 'edit' ? 'Edit' : 'Lihat') . ' ' . $bagian[$bagianAktif]['label'];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<!-- pesan sukses / gagal -->
<?php if (isset($_GET['ok'])): ?>
  <div class="alert alert-success">Bagian profil berhasil disimpan.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === 'foto'): ?>
  <div class="alert alert-warning">Data teks tersimpan, tapi foto gagal diunggah. Pastikan JPG/PNG/WEBP dan ukuran maksimal 3 MB.</div>
<?php endif; ?>

<?php if ($mode === 'daftar'): ?>

  <!-- daftar bagian profil (tiap bagian bisa dilihat / diedit) -->
  <div class="card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead>
            <tr>
              <th style="width:60px">No</th>
              <th>Bagian</th>
              <th>Ringkasan isi</th>
              <th style="width:120px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $no = 1; foreach ($bagian as $key => $b):
              // ambil ringkasan dari kolom teks pertama yang terisi
              $ringkas = '';
              foreach ($b['teks'] as $kt) { $vv = trim((string)($d[$kt] ?? '')); if ($vv !== '') { $ringkas = mb_strimwidth($vv, 0, 80, '...'); break; } }
            ?>
              <tr>
                <td><?= $no++ ?></td>
                <td class="fw-semibold"><?= $h($b['label']) ?></td>
                <td class="text-muted small"><?= $ringkas !== '' ? $h($ringkas) : '<span class="text-muted">Belum diisi</span>' ?></td>
                <td>
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#aksiProfil<?= $h($key) ?>">
                    Detail
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="text-muted small">Ditampilkan <b><?= count($bagian) ?></b> bagian profil.</div>
    </div>
  </div>

  <!-- Modal aksi per bagian profil -->
  <?php foreach ($bagian as $key => $b):
    $ringkas = '';
    foreach ($b['teks'] as $kt) { $vv = trim((string)($d[$kt] ?? '')); if ($vv !== '') { $ringkas = mb_strimwidth($vv, 0, 90, '...'); break; } }
  ?>
  <div class="modal fade" id="aksiProfil<?= $h($key) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
                    <h5 class="modal-title"><?= $h($b['label']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
        <div class="modal-body py-2">
          <div class="mb-2"><span class="text-muted small">Ringkasan</span>
            <div class="small text-muted"><?= $ringkas !== '' ? $h($ringkas) : 'Belum diisi' ?></div>
          </div>
          <div class="text-muted small">Pilih aksi:</div>
        </div>
        <div class="modal-footer">
          <a href="profil_web.php?lihat=<?= $h($key) ?>" class="btn btn-outline-primary">Lihat</a>
          <a href="profil_web.php?edit=<?= $h($key) ?>" class="btn btn-outline-secondary">Edit</a>
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

<?php elseif ($mode === 'edit'): ?>

  <!-- FORM EDIT SATU BAGIAN -->
  <?php $b = $bagian[$bagianAktif]; ?>
  <div class="card">
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="bagian" value="<?= $bagianAktif ?>">

        <div class="row g-4">
          <div class="<?= $b['foto'] ? 'col-lg-8' : 'col-lg-8' ?>">
            <!-- isian teks: dibuat otomatis dari daftar kolom bagian ini -->
            <?php foreach ($b['teks'] as $k): ?>
              <label class="form-label"><?= $h($label[$k]) ?></label>
              <?php if (in_array($k, $pendek)): ?>
                <input type="text" name="<?= $k ?>" class="form-control mb-1" value="<?= v($d, $k) ?>">
              <?php else: ?>
                <textarea name="<?= $k ?>" class="form-control mb-1" rows="<?= $baris_ta[$k] ?? 4 ?>"><?= v($d, $k) ?></textarea>
              <?php endif; ?>
              <div class="form-text mb-3"><?= $h($petunjuk[$k] ?? '') ?></div>
            <?php endforeach; ?>
          </div>

          <!-- kolom foto (hanya muncul kalau bagian ini punya foto) -->
          <?php if ($b['foto']): ?>
            <div class="col-lg-4">
              <?php foreach ($b['foto'] as $k) { kotakFoto($d, $k, $label[$k], $base_url); } ?>
            </div>
          <?php endif; ?>
        </div>

        <hr>
        <button class="btn btn-warning fw-semibold px-4">Simpan</button>
        <a href="profil_web.php" class="btn btn-outline-secondary px-4">Batal</a>
      </form>
    </div>
  </div>

<?php else: ?>

  <!-- DETAIL SATU BAGIAN (hanya baca) -->
  <?php $b = $bagian[$bagianAktif]; ?>
  <div class="card" style="max-width:800px">
    <div class="card-body">
      <?php foreach ($b['foto'] as $k): ?>
        <?php if (!empty($d[$k])): ?>
          <figure class="mb-3">
            <img src="<?= $base_url ?>assets/img/halaman/<?= $h($d[$k]) ?>" alt="" class="img-fluid" style="border-radius:10px;max-height:320px">
            <figcaption class="text-muted small mt-1"><?= $h($label[$k]) ?></figcaption>
          </figure>
        <?php endif; ?>
      <?php endforeach; ?>

      <?php foreach ($b['teks'] as $k): ?>
        <div class="text-muted small"><?= $h($label[$k]) ?></div>
        <p style="white-space:pre-line"><?= trim((string)($d[$k] ?? '')) !== '' ? $h($d[$k]) : '-' ?></p>
      <?php endforeach; ?>

      <a href="profil_web.php" class="btn btn-outline-secondary px-4">Kembali</a>
      <a href="profil_web.php?edit=<?= $bagianAktif ?>" class="btn btn-primary px-4">Edit</a>
    </div>
  </div>

<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
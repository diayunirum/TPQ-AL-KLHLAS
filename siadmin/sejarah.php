<?php
// halaman admin: kelola bagian-bagian sejarah TPQ (list, tambah, edit, lihat, hapus) + upload foto
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');   // hanya admin yang boleh masuk

// cari koneksi database dari config.php (apa pun nama variabelnya)
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$folder = __DIR__ . '/../assets/img/halaman/';   // folder tempat foto disimpan

// simpan foto yang diupload
// '' = tidak upload, false = gagal, selain itu = nama file baru
function simpan_foto($file, $folder) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > 3 * 1024 * 1024) return false;                 // maksimal 3 MB
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return false; // hanya gambar
    if (!getimagesize($file['tmp_name'])) return false;                // pastikan isinya benar-benar gambar
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    $nama = uniqid('sjr_') . '.' . $ext;                               // nama unik biar tidak bentrok
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) return false;
    return $nama;
}

// hapus file foto dari folder
function hapus_file($folder, $nama) {
    if ($nama && is_file($folder . $nama)) unlink($folder . $nama);
}

/* ---------- PROSES FORM ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // file terlalu besar (melebihi batas PHP) membuat $_POST kosong
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        header('Location: sejarah.php?gagal=foto'); exit;
    }

    $aksi = $_POST['aksi'] ?? '';
    $idp  = (int)($_POST['id'] ?? 0);
    $jd   = trim($_POST['judul'] ?? '');
    $is   = trim($_POST['isi'] ?? '');
    $ur   = (int)($_POST['urutan'] ?? 0);
    $kf   = trim($_POST['keterangan_foto'] ?? '');

    // hapus bagian sejarah beserta fotonya
    // (tabel sejarah_bagian dipakai bersama halaman lain, jadi selalu ada syarat halaman = 'sejarah')
    if ($aksi === 'hapus') {
        $st = mysqli_prepare($k, "SELECT foto FROM sejarah_bagian WHERE id = ? AND halaman = 'sejarah'");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        $lama = mysqli_stmt_get_result($st)->fetch_assoc();
        hapus_file($folder, $lama['foto'] ?? '');

        $st = mysqli_prepare($k, "DELETE FROM sejarah_bagian WHERE id = ? AND halaman = 'sejarah'");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        header('Location: sejarah.php?ok=hapus'); exit;
    }

    // judul dan isi wajib diisi
    if ($jd === '' || $is === '') {
        header('Location: sejarah.php?gagal=1'); exit;
    }

    // proses foto (kalau ada)
    $foto_baru = simpan_foto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE], $folder);
    if ($foto_baru === false) {
        header('Location: sejarah.php?gagal=foto'); exit;
    }

    if ($aksi === 'tambah') {
        $f = ($foto_baru === '') ? null : $foto_baru;
        $st = mysqli_prepare($k, "INSERT INTO sejarah_bagian (judul, isi, foto, keterangan_foto, urutan, halaman, created_at) VALUES (?, ?, ?, ?, ?, 'sejarah', NOW())");
        mysqli_stmt_bind_param($st, 'ssssi', $jd, $is, $f, $kf, $ur);
        mysqli_stmt_execute($st);
        header('Location: sejarah.php?ok=tambah'); exit;
    }

    if ($aksi === 'edit') {
        // ambil nama foto lama dulu
        $st = mysqli_prepare($k, "SELECT foto FROM sejarah_bagian WHERE id = ? AND halaman = 'sejarah'");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        $lama = mysqli_stmt_get_result($st)->fetch_assoc();
        if (!$lama) { header('Location: sejarah.php'); exit; }   // data tidak ada: balik ke daftar
        $foto_lama = $lama['foto'] ?? null;

        $f = $foto_lama;
        if ($foto_baru !== '') {                       // ganti foto
            hapus_file($folder, $foto_lama);
            $f = $foto_baru;
        } elseif (isset($_POST['hapus_foto'])) {       // hapus foto saja
            hapus_file($folder, $foto_lama);
            $f = null;
        }

        $st = mysqli_prepare($k, "UPDATE sejarah_bagian SET judul = ?, isi = ?, foto = ?, keterangan_foto = ?, urutan = ? WHERE id = ? AND halaman = 'sejarah'");
        mysqli_stmt_bind_param($st, 'ssssii', $jd, $is, $f, $kf, $ur, $idp);
        mysqli_stmt_execute($st);
        header('Location: sejarah.php?ok=edit'); exit;
    }
}

/* ---------- TENTUKAN HALAMAN ---------- */
// mode halaman ditentukan dari parameter di URL
$mode = 'daftar';
if (isset($_GET['tambah'])) $mode = 'tambah';
if (isset($_GET['edit']))   $mode = 'edit';
if (isset($_GET['lihat']))  $mode = 'lihat';

// ambil satu data untuk halaman edit / lihat
$data = null;
if ($mode === 'edit' || $mode === 'lihat') {
    $idc = (int)($_GET['edit'] ?? $_GET['lihat']);
    $st = mysqli_prepare($k, "SELECT * FROM sejarah_bagian WHERE id = ? AND halaman = 'sejarah'");
    mysqli_stmt_bind_param($st, 'i', $idc);
    mysqli_stmt_execute($st);
    $data = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!$data) { header('Location: sejarah.php'); exit; }   // id tidak ada: balik ke daftar
}

// urutan berikutnya untuk form Tambah (urutan terbesar + 1)
$urutan_baru = 1;
if ($mode === 'tambah') {
    $row = mysqli_fetch_row(mysqli_query($k, "SELECT MAX(urutan) FROM sejarah_bagian WHERE halaman = 'sejarah'"));
    $urutan_baru = (int)$row[0] + 1;
}

/* ---------- DATA DAFTAR ---------- */
// daftar bagian sejarah (dengan pencarian judul / isi), diurutkan sesuai nomor urutan
$q = trim($_GET['q'] ?? '');
$total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM sejarah_bagian WHERE halaman = 'sejarah'"))[0];
$baris = [];
if ($mode === 'daftar') {
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = mysqli_prepare($k, "SELECT * FROM sejarah_bagian WHERE halaman = 'sejarah' AND (judul LIKE ? OR isi LIKE ?) ORDER BY urutan ASC, id ASC");
        mysqli_stmt_bind_param($st, 'ss', $like, $like);
    } else {
        $st = mysqli_prepare($k, "SELECT * FROM sejarah_bagian WHERE halaman = 'sejarah' ORDER BY urutan ASC, id ASC");
    }
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}

$halaman = 'sejarah';
$judul   = 'Sejarah';   // dipakai oleh admin_header.php
require_once '../includes/admin_header.php';

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');   // singkatan untuk mencegah XSS
$url_foto = $base_url . 'assets/img/halaman/';
// teks judul sesuai mode
$subjudul   = ['daftar' => 'Sejarah', 'tambah' => 'Sejarah › Tambah', 'edit' => 'Sejarah › Edit', 'lihat' => 'Sejarah › Lihat'][$mode];
$judulbesar = ['daftar' => 'Data Sejarah', 'tambah' => 'Tambah Bagian Sejarah', 'edit' => 'Edit Bagian Sejarah', 'lihat' => 'Lihat Bagian Sejarah'][$mode];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<!-- pesan sukses / gagal -->
<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Data sejarah berhasil disimpan.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === '1'): ?>
    <div class="alert alert-danger">Judul dan isi tulisan wajib diisi.</div>
<?php elseif (($_GET['gagal'] ?? '') === 'foto'): ?>
    <div class="alert alert-danger">Foto gagal diunggah. Pakai JPG, PNG, atau WEBP dengan ukuran maksimal 3 MB.</div>
<?php endif; ?>

<?php if ($mode === 'daftar'): ?>

    <!-- DAFTAR BAGIAN SEJARAH -->
    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Cari judul / isi...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="sejarah.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <a href="sejarah.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Sejarah</a>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:80px">Urutan</th>
                            <th style="width:90px">Foto</th>
                            <th>Judul</th>
                            <th>Cuplikan isi</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($baris) === 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $r): ?>
                        <tr>
                            <td><?= (int)$r['urutan'] ?></td>
                            <td>
                                <?php if (!empty($r['foto'])): ?>
                                    <img src="<?= $url_foto . $h($r['foto']) ?>" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="width:64px;height:64px;border-radius:8px"><i class="bi bi-image"></i></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $h($r['judul']) ?></td>
                            <td class="text-muted small"><?= $h(mb_strimwidth((string)$r['isi'], 0, 70, '...')) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#aksiSejarah<?= $r['id'] ?>">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-muted small">
                <?php if ($q === ''): ?>
                    Ditampilkan <b><?= count($baris) ?></b> data.
                <?php else: ?>
                    Ditemukan <b><?= count($baris) ?></b> data untuk pencarian "<b><?= $h($q) ?></b>" dari total <?= $total ?> data.
                <?php endif; ?>
                &nbsp;·&nbsp; Halaman Sejarah di web ditampilkan sesuai nomor Urutan.
            </div>
        </div>
    </div>

    <!-- Modal aksi sejarah -->
    <?php foreach ($baris as $r): ?>
    <div class="modal fade" id="aksiSejarah<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $h($r['judul']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-2">
                    <div class="mb-2"><span class="text-muted small">Urutan</span><div class="fw-semibold"><?= (int)$r['urutan'] ?></div></div>
                    <div class="mb-2"><span class="text-muted small">Cuplikan</span><div class="small text-muted"><?= $h(mb_strimwidth((string)$r['isi'], 0, 90, '...')) ?></div></div>
                    <div class="text-muted small">Pilih aksi:</div>
                </div>
                <div class="modal-footer">
                    <a href="sejarah.php?lihat=<?= $r['id'] ?>" class="btn btn-outline-primary">Lihat</a>
                    <a href="sejarah.php?edit=<?= $r['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Yakin hapus bagian sejarah ini?')">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button class="btn btn-outline-danger">Hapus</button>
                    </form>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

<?php elseif ($mode === 'tambah' || $mode === 'edit'): ?>

    <!-- FORM TAMBAH / EDIT (satu form dipakai berdua) -->
    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body p-4">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="<?= $mode ?>">
                <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-9">
                        <label class="form-label">Judul bagian</label>
                        <input type="text" name="judul" class="form-control" required value="<?= $h($data['judul'] ?? '') ?>" placeholder="Contoh: Awal Berdiri">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Urutan</label>
                        <input type="number" name="urutan" min="0" class="form-control" value="<?= $mode === 'edit' ? (int)$data['urutan'] : $urutan_baru ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Isi tulisan</label>
                        <textarea name="isi" rows="8" class="form-control" required placeholder="Tulis sejarah bagian ini..."><?= $h($data['isi'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Foto (opsional)</label>
                        <?php if ($mode === 'edit' && !empty($data['foto'])): ?>
                            <div class="mb-2">
                                <img src="<?= $url_foto . $h($data['foto']) ?>" alt="" class="img-fluid rounded-3" style="max-height:160px;object-fit:cover;">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="hapus_foto" id="hf">
                                    <label class="form-check-label" for="hf">Hapus foto ini</label>
                                </div>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG, PNG, atau WEBP, maksimal 3 MB.<?= $mode === 'edit' ? ' Pilih file baru untuk mengganti foto.' : '' ?></div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Keterangan foto (opsional)</label>
                        <input type="text" name="keterangan_foto" class="form-control" value="<?= $h($data['keterangan_foto'] ?? '') ?>" placeholder="Contoh: Pendiri TPQ pada tahun 1998">
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="sejarah.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <!-- DETAIL SATU BAGIAN SEJARAH -->
    <div class="card" style="max-width:800px">
        <div class="card-body">
            <?php if (!empty($data['foto'])): ?>
                <figure class="mb-3">
                    <img src="<?= $url_foto . $h($data['foto']) ?>" alt="" class="img-fluid" style="border-radius:10px">
                    <?php if (!empty($data['keterangan_foto'])): ?>
                        <figcaption class="text-muted small mt-1"><?= $h($data['keterangan_foto']) ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php endif; ?>
            <h4><?= $h($data['judul']) ?> <span class="badge text-bg-secondary fs-6">Urutan <?= (int)$data['urutan'] ?></span></h4>
            <p style="white-space:pre-line"><?= $h($data['isi']) ?></p>
            <a href="sejarah.php" class="btn btn-outline-secondary px-4">Kembali</a>
            <a href="sejarah.php?edit=<?= $data['id'] ?>" class="btn btn-primary px-4">Edit</a>
        </div>
    </div>

<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>
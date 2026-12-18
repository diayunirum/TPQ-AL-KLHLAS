<?php
// File bersama untuk galeri admin, ustazah, dan wali
// Variabel yang harus sudah ada: $header, $footer, $peran ('admin' / 'ustazah' / 'wali')

// cari koneksi database dari config.php (apa pun nama variabelnya)
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$id_user = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
$folder  = __DIR__ . '/../assets/img/galeri/';
$boleh_tambah = ($peran !== 'wali');

function tgl_id($t) {
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
}

// '' = tidak upload, false = gagal, selain itu = nama file baru
function simpan_foto($file, $folder) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > 3 * 1024 * 1024) return false;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return false;
    if (!getimagesize($file['tmp_name'])) return false;
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    $nama = uniqid('glr_') . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) return false;
    return $nama;
}

function hapus_file($folder, $nama) {
    if ($nama && is_file($folder . $nama)) unlink($folder . $nama);
}

// admin: semua foto, ustazah: hanya miliknya, wali: tidak boleh
function bisa_ubah($peran, $id_user, $dibuat_oleh) {
    if ($peran === 'admin') return true;
    if ($peran === 'ustazah') return ((int)$dibuat_oleh === $id_user);
    return false;
}

function ambil_boleh($k, $idp, $peran, $id_user) {
    $st = mysqli_prepare($k, "SELECT * FROM galeri WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $idp);
    mysqli_stmt_execute($st);
    $r = mysqli_stmt_get_result($st)->fetch_assoc();
    if ($r && bisa_ubah($peran, $id_user, $r['dibuat_oleh'])) return $r;
    return null;
}

/* ---------- PROSES FORM ---------- */
if ($boleh_tambah && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        header('Location: galeri.php?gagal=foto'); exit;
    }

    $aksi = $_POST['aksi'] ?? '';
    $idp  = (int)($_POST['id'] ?? 0);
    $jd   = trim($_POST['judul'] ?? '');
    $ket  = trim($_POST['keterangan'] ?? '');

    if ($aksi === 'hapus') {
        $lama = ambil_boleh($k, $idp, $peran, $id_user);
        if ($lama) {
            hapus_file($folder, $lama['file']);
            $st = mysqli_prepare($k, "DELETE FROM galeri WHERE id = ?");
            mysqli_stmt_bind_param($st, 'i', $idp);
            mysqli_stmt_execute($st);
        }
        header('Location: galeri.php?ok=hapus'); exit;
    }

    if ($jd === '') {
        header('Location: galeri.php?gagal=1'); exit;
    }

    $foto_baru = simpan_foto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE], $folder);
    if ($foto_baru === false) {
        header('Location: galeri.php?gagal=foto'); exit;
    }

    if ($aksi === 'tambah') {
        if ($foto_baru === '') { header('Location: galeri.php?gagal=wajibfoto'); exit; }
        $st = mysqli_prepare($k, "INSERT INTO galeri (judul, keterangan, file, dibuat_oleh, created_at) VALUES (?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($st, 'sssi', $jd, $ket, $foto_baru, $id_user);
        mysqli_stmt_execute($st);
        header('Location: galeri.php?ok=tambah'); exit;
    }

    if ($aksi === 'edit') {
        $lama = ambil_boleh($k, $idp, $peran, $id_user);
        if (!$lama) { header('Location: galeri.php'); exit; }

        $f = $lama['file'];
        if ($foto_baru !== '') {
            hapus_file($folder, $lama['file']);
            $f = $foto_baru;
        }
        $st = mysqli_prepare($k, "UPDATE galeri SET judul = ?, keterangan = ?, file = ? WHERE id = ?");
        mysqli_stmt_bind_param($st, 'sssi', $jd, $ket, $f, $idp);
        mysqli_stmt_execute($st);
        header('Location: galeri.php?ok=edit'); exit;
    }
}

/* ---------- TENTUKAN HALAMAN ---------- */
$mode = 'daftar';
if ($boleh_tambah && isset($_GET['tambah'])) $mode = 'tambah';
if ($boleh_tambah && isset($_GET['edit']))   $mode = 'edit';
if (isset($_GET['lihat']))                   $mode = 'lihat';

$data = null;
if ($mode === 'edit' || $mode === 'lihat') {
    $idc = (int)($_GET['edit'] ?? $_GET['lihat']);
    $st = mysqli_prepare($k, "SELECT * FROM galeri WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $idc);
    mysqli_stmt_execute($st);
    $data = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!$data) { header('Location: galeri.php'); exit; }
    if ($mode === 'edit' && !bisa_ubah($peran, $id_user, $data['dibuat_oleh'])) {
        header('Location: galeri.php'); exit;
    }
}

/* ---------- DATA DAFTAR ---------- */
$q = trim($_GET['q'] ?? '');
$total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM galeri"))[0];
$baris = [];
if ($mode === 'daftar') {
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = mysqli_prepare($k, "SELECT * FROM galeri WHERE judul LIKE ? OR keterangan LIKE ? ORDER BY created_at DESC");
        mysqli_stmt_bind_param($st, 'ss', $like, $like);
    } else {
        $st = mysqli_prepare($k, "SELECT * FROM galeri ORDER BY created_at DESC");
    }
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}

$halaman = 'galeri';
$judul   = 'Galeri';   // dipakai oleh header
require_once $header;

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$url_foto = $base_url . 'assets/img/galeri/';
$subjudul   = ['daftar' => 'Galeri', 'tambah' => 'Galeri &rsaquo; Tambah', 'edit' => 'Galeri &rsaquo; Edit', 'lihat' => 'Galeri &rsaquo; Lihat'][$mode];
$judulbesar = ['daftar' => 'Galeri Foto', 'tambah' => 'Tambah Foto', 'edit' => 'Edit Foto', 'lihat' => 'Lihat Foto'][$mode];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Data galeri berhasil disimpan.</div>
<?php endif; ?>
<?php $g = $_GET['gagal'] ?? ''; ?>
<?php if ($g === '1'): ?>
    <div class="alert alert-danger">Judul wajib diisi.</div>
<?php elseif ($g === 'wajibfoto'): ?>
    <div class="alert alert-danger">Foto wajib dipilih.</div>
<?php elseif ($g === 'foto'): ?>
    <div class="alert alert-danger">Foto gagal diunggah. Pakai JPG, PNG, atau WEBP dengan ukuran maksimal 3 MB.</div>
<?php endif; ?>

<?php if ($mode === 'daftar'): ?>

    <div class="card mb-3">
        <div class="card-body">
            <!-- toolbar: pencarian di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Cari judul / keterangan...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="galeri.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <?php if ($boleh_tambah): ?>
                    <a href="galeri.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Foto</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if (count($baris) === 0): ?>
        <div class="card"><div class="card-body text-center text-muted py-5">Foto tidak ditemukan.</div></div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($baris as $r): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card h-100">
                    <a href="galeri.php?lihat=<?= $r['id'] ?>">
                        <img src="<?= $url_foto . $h($r['file']) ?>" alt="" style="width:100%;height:170px;object-fit:cover;border-radius:.375rem .375rem 0 0">
                    </a>
                    <div class="card-body p-2">
                        <div class="fw-semibold small"><?= $h($r['judul']) ?></div>
                        <div class="text-muted" style="font-size:.75rem"><?= tgl_id($r['created_at']) ?></div>
                        <div class="mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#aksiGaleri<?= $r['id'] ?>">
                                Detail
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="text-muted small mt-3">
        <?php if ($q === ''): ?>
            Ditampilkan <b><?= count($baris) ?></b> foto.
        <?php else: ?>
            Ditemukan <b><?= count($baris) ?></b> foto untuk pencarian "<b><?= $h($q) ?></b>" dari total <?= $total ?> foto.
        <?php endif; ?>
        <?php if ($peran === 'ustazah'): ?> &nbsp;&middot;&nbsp; Edit dan Hapus hanya untuk foto buatanmu.<?php endif; ?>
    </div>

    <!-- Modal aksi galeri -->
    <?php foreach ($baris as $r): $boleh = bisa_ubah($peran, $id_user, $r['dibuat_oleh']); ?>
    <div class="modal fade" id="aksiGaleri<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $h($r['judul']) ?: 'Foto' ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-2">
                    <div class="text-center mb-3">
                        <img src="<?= $url_foto . $h($r['file']) ?>" alt="" class="img-fluid rounded-3" style="max-height:220px;object-fit:cover;">
                    </div>
                    <div class="mb-2"><span class="text-muted small">Judul</span><div class="fw-semibold"><?= $h($r['judul']) ?: '-' ?></div></div>
                    <div class="mb-2"><span class="text-muted small">Keterangan</span><div><?= $h($r['keterangan']) ?: '-' ?></div></div>
                    <div><span class="text-muted small">Tanggal</span><div class="fw-semibold"><?= tgl_id($r['created_at']) ?></div></div>
                </div>
                <div class="modal-footer">
                    <a href="galeri.php?lihat=<?= $r['id'] ?>" class="btn btn-outline-primary">Lihat</a>
                    <?php if ($boleh): ?>
                        <a href="galeri.php?edit=<?= $r['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Yakin hapus foto ini?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button class="btn btn-outline-danger">Hapus</button>
                        </form>
                    <?php endif; ?>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

<?php elseif ($mode === 'tambah' || $mode === 'edit'): ?>

    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body p-4">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="<?= $mode ?>">
                <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Judul foto</label>
                        <input type="text" name="judul" class="form-control" required value="<?= $h($data['judul'] ?? '') ?>" placeholder="Contoh: Khataman Santri 2026">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" rows="3" class="form-control" placeholder="Cerita singkat tentang foto ini..."><?= $h($data['keterangan'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Foto</label>
                        <?php if ($mode === 'edit'): ?>
                            <div class="mb-2"><img src="<?= $url_foto . $h($data['file']) ?>" alt="" class="img-fluid rounded-3" style="max-height:180px;object-fit:cover;"></div>
                        <?php endif; ?>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp" <?= $mode === 'tambah' ? 'required' : '' ?>>
                        <div class="form-text">JPG, PNG, atau WEBP, maksimal 3 MB.<?= $mode === 'edit' ? ' Pilih file baru untuk mengganti foto.' : '' ?></div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="galeri.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <div class="card" style="max-width:800px">
        <div class="card-body">
            <img src="<?= $url_foto . $h($data['file']) ?>" alt="" class="img-fluid mb-3" style="border-radius:10px">
            <h4><?= $h($data['judul']) ?></h4>
            <p class="text-muted small"><?= tgl_id($data['created_at']) ?></p>
            <p style="white-space:pre-line"><?= $h($data['keterangan']) ?></p>
            <a href="galeri.php" class="btn btn-outline-secondary px-4">Kembali</a>
            <?php if (bisa_ubah($peran, $id_user, $data['dibuat_oleh'])): ?>
                <a href="galeri.php?edit=<?= $data['id'] ?>" class="btn btn-primary px-4">Edit</a>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>

<?php require_once $footer; ?>
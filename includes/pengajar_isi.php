<?php
// File bersama untuk siadmin/pengajar.php dan ustadz/pengajar.php
// Variabel yang harus sudah ada: $header, $footer, $boleh_ubah (true/false)

// cari koneksi database dari config.php (apa pun nama variabelnya)
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$folder = __DIR__ . '/../assets/img/pengajar/';

// '' = tidak upload, false = gagal, selain itu = nama file baru
function simpan_foto($file, $folder) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > 2 * 1024 * 1024) return false;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return false;
    if (!getimagesize($file['tmp_name'])) return false;
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    $nama = uniqid('pjr_') . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) return false;
    return $nama;
}

function hapus_file($folder, $nama) {
    if ($nama && is_file($folder . $nama)) unlink($folder . $nama);
}

/* ---------- PROSES FORM (hanya jika boleh mengubah) ---------- */
if ($boleh_ubah && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        header('Location: pengajar.php?gagal=foto'); exit;
    }

    $aksi = $_POST['aksi'] ?? '';
    $idp  = (int)($_POST['id'] ?? 0);
    $nm   = trim($_POST['nama'] ?? '');
    $jb   = trim($_POST['jabatan'] ?? '');
    $ket  = trim($_POST['keterangan'] ?? '');

    if ($aksi === 'hapus') {
        $st = mysqli_prepare($k, "SELECT foto FROM pengajar WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        $lama = mysqli_stmt_get_result($st)->fetch_assoc();
        hapus_file($folder, $lama['foto'] ?? '');

        $st = mysqli_prepare($k, "DELETE FROM pengajar WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        header('Location: pengajar.php?ok=hapus'); exit;
    }

    if ($nm === '') {
        header('Location: pengajar.php?gagal=1'); exit;
    }

    $foto_baru = simpan_foto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE], $folder);
    if ($foto_baru === false) {
        header('Location: pengajar.php?gagal=foto'); exit;
    }

    if ($aksi === 'tambah') {
        $f = ($foto_baru === '') ? null : $foto_baru;
        $st = mysqli_prepare($k, "INSERT INTO pengajar (nama, jabatan, keterangan, foto, created_at) VALUES (?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($st, 'ssss', $nm, $jb, $ket, $f);
        mysqli_stmt_execute($st);
        header('Location: pengajar.php?ok=tambah'); exit;
    }

    if ($aksi === 'edit') {
        $st = mysqli_prepare($k, "SELECT foto FROM pengajar WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        $lama = mysqli_stmt_get_result($st)->fetch_assoc();
        $foto_lama = $lama['foto'] ?? null;

        $f = $foto_lama;
        if ($foto_baru !== '') {
            hapus_file($folder, $foto_lama);
            $f = $foto_baru;
        } elseif (isset($_POST['hapus_foto'])) {
            hapus_file($folder, $foto_lama);
            $f = null;
        }

        $st = mysqli_prepare($k, "UPDATE pengajar SET nama = ?, jabatan = ?, keterangan = ?, foto = ? WHERE id = ?");
        mysqli_stmt_bind_param($st, 'ssssi', $nm, $jb, $ket, $f, $idp);
        mysqli_stmt_execute($st);
        header('Location: pengajar.php?ok=edit'); exit;
    }
}

/* ---------- TENTUKAN HALAMAN ---------- */
$mode = 'daftar';
if ($boleh_ubah && isset($_GET['tambah'])) $mode = 'tambah';
if ($boleh_ubah && isset($_GET['edit']))   $mode = 'edit';
if (isset($_GET['lihat']))                 $mode = 'lihat';

$data = null;
if ($mode === 'edit' || $mode === 'lihat') {
    $idc = (int)($_GET['edit'] ?? $_GET['lihat']);
    $st = mysqli_prepare($k, "SELECT * FROM pengajar WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $idc);
    mysqli_stmt_execute($st);
    $data = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!$data) { header('Location: pengajar.php'); exit; }
}

/* ---------- DATA DAFTAR ---------- */
$q = trim($_GET['q'] ?? '');
$total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM pengajar"))[0];
$baris = [];
if ($mode === 'daftar') {
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = mysqli_prepare($k, "SELECT * FROM pengajar WHERE nama LIKE ? OR jabatan LIKE ? OR keterangan LIKE ? ORDER BY nama ASC");
        mysqli_stmt_bind_param($st, 'sss', $like, $like, $like);
    } else {
        $st = mysqli_prepare($k, "SELECT * FROM pengajar ORDER BY nama ASC");
    }
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}

$halaman = 'pengajar';
$judul   = 'Ustaz/Ustazah';   // dipakai oleh header
require_once $header;

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$url_foto = $base_url . 'assets/img/pengajar/';
$subjudul   = ['daftar' => 'Ustaz/Ustazah', 'tambah' => 'Ustaz/Ustazah &rsaquo; Tambah', 'edit' => 'Ustaz/Ustazah &rsaquo; Edit', 'lihat' => 'Ustaz/Ustazah &rsaquo; Lihat'][$mode];
$judulbesar = ['daftar' => 'Data Ustaz/Ustazah', 'tambah' => 'Tambah Ustaz/Ustazah', 'edit' => 'Edit Ustaz/Ustazah', 'lihat' => 'Lihat Ustaz/Ustazah'][$mode];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Data ustaz/ustazah berhasil disimpan.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === '1'): ?>
    <div class="alert alert-danger">Nama wajib diisi.</div>
<?php elseif (($_GET['gagal'] ?? '') === 'foto'): ?>
    <div class="alert alert-danger">Foto gagal diunggah. Pakai JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</div>
<?php endif; ?>

<?php if ($mode === 'daftar'): ?>

    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Cari nama / jabatan...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="pengajar.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <?php if ($boleh_ubah): ?>
                    <!-- tombol tambah di sisi kanan -->
                    <a href="pengajar.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Pengajar</a>
                <?php endif; ?>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            <th style="width:90px">Foto</th>
                            <th>Nama</th>
                            <th>Jabatan</th>
                            <th>Keterangan</th>
                            <th style="width:110px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($baris) === 0): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <?php if (!empty($r['foto'])): ?>
                                    <img src="<?= $url_foto . $h($r['foto']) ?>" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:50%">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="width:64px;height:64px;border-radius:50%"><i class="bi bi-person"></i></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $h($r['nama']) ?></td>
                            <td><?= $h($r['jabatan']) ?></td>
                            <td><?= $h(mb_strimwidth((string)$r['keterangan'], 0, 60, '...')) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailPengajar<?= $r['id'] ?>">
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
            </div>
        </div>
    </div>

    <!-- Modal detail pengajar (Bootstrap, hanya tampilan) -->
    <?php foreach ($baris as $r): ?>
    <div class="modal fade" id="detailPengajar<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $h($r['nama']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-2">
                    <div class="row g-3 align-items-start">
                        <div class="col-md-4 text-center">
                            <?php if (!empty($r['foto'])): ?>
                                <img src="<?= $url_foto . $h($r['foto']) ?>" alt="" class="img-fluid rounded-3 shadow-sm" style="max-height:260px;object-fit:cover;">
                            <?php else: ?>
                                <div class="d-flex align-items-center justify-content-center bg-light text-muted rounded-3 mx-auto" style="width:160px;height:160px;font-size:3rem;"><i class="bi bi-person"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-8">
                            <div class="border rounded p-3 h-100">
                                <div class="small text-muted">Jabatan</div>
                                <div class="fw-semibold mb-3"><?= $h($r['jabatan']) ?: '-' ?></div>
                                <div class="small text-muted">Keterangan</div>
                                <div style="white-space:pre-line"><?= $h($r['keterangan']) ?: '-' ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <?php if ($boleh_ubah): ?>
                        <a href="pengajar.php?edit=<?= $r['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Yakin hapus data ini?')">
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
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" required value="<?= $h($data['nama'] ?? '') ?>" placeholder="Nama lengkap">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Jabatan</label>
                        <input type="text" name="jabatan" class="form-control" value="<?= $h($data['jabatan'] ?? '') ?>" placeholder="Contoh: Ustazah Pengajar Jilid 1">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" rows="6" class="form-control" placeholder="Pendidikan, pengalaman, dll."><?= $h($data['keterangan'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Foto (opsional)</label>
                        <?php if ($mode === 'edit' && !empty($data['foto'])): ?>
                            <div class="mb-2">
                                <img src="<?= $url_foto . $h($data['foto']) ?>" alt="" class="img-fluid rounded-3 mb-2" style="max-height:180px;object-fit:cover;">
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" name="hapus_foto" id="hf">
                                    <label class="form-check-label" for="hf">Hapus foto ini</label>
                                </div>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.<?= $mode === 'edit' ? ' Pilih file baru untuk mengganti foto.' : '' ?></div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="pengajar.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body">
            <?php if (!empty($data['foto'])): ?>
                <img src="<?= $url_foto . $h($data['foto']) ?>" alt="" class="mb-3" style="max-width:240px;border-radius:12px">
            <?php endif; ?>
            <h4 class="mb-0"><?= $h($data['nama']) ?></h4>
            <p class="text-muted"><?= $h($data['jabatan']) ?></p>
            <p style="white-space:pre-line"><?= $h($data['keterangan']) ?></p>
            <a href="pengajar.php" class="btn btn-outline-secondary px-4">Kembali</a>
            <?php if ($boleh_ubah): ?>
                <a href="pengajar.php?edit=<?= $data['id'] ?>" class="btn btn-primary px-4">Edit</a>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>

<?php require_once $footer; ?>
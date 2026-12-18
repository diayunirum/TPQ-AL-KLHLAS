<?php
// halaman admin: kelola pengumuman (list, tambah, edit, lihat, hapus) + upload foto
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');   // hanya admin yang boleh masuk

// cari koneksi database dari config.php (apa pun nama variabelnya)
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$id_user = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;      // id admin yang login
$folder  = __DIR__ . '/../assets/img/pengumuman/';            // folder tempat foto disimpan

// ubah tanggal jadi "08 Des 2026"
function tgl_id($t) {
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
}

// simpan foto yang diupload
// '' = tidak upload, false = gagal, selain itu = nama file baru
function simpan_foto($file, $folder) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > 2 * 1024 * 1024) return false;                 // maksimal 2 MB
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return false; // hanya gambar
    if (!getimagesize($file['tmp_name'])) return false;                // pastikan isinya benar-benar gambar
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    $nama = uniqid('png_') . '.' . $ext;                               // nama unik biar tidak bentrok
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) return false;
    return $nama;
}

// hapus file foto dari folder
function hapus_file($folder, $nama) {
    if ($nama && is_file($folder . $nama)) unlink($folder . $nama);
}

// daftar kelas untuk pilihan tujuan
$peta_kelas = [];
$res = mysqli_query($k, "SELECT id, nama FROM kelas ORDER BY id");
while ($r = mysqli_fetch_assoc($res)) { $peta_kelas[(int)$r['id']] = $r['nama']; }

/* ---------- PROSES FORM ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // file terlalu besar (melebihi batas PHP) membuat $_POST kosong
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        header('Location: pengumuman.php?gagal=foto'); exit;
    }

    $aksi = $_POST['aksi'] ?? '';
    $jd   = trim($_POST['judul'] ?? '');
    $is   = trim($_POST['isi'] ?? '');
    $idp  = (int)($_POST['id'] ?? 0);
    $ik   = (int)($_POST['id_kelas'] ?? 0);
    if (!isset($peta_kelas[$ik])) $ik = null;      // kosong = untuk semua

    // hapus pengumuman beserta fotonya
    if ($aksi === 'hapus') {
        $st = mysqli_prepare($k, "SELECT foto FROM pengumuman WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        $lama = mysqli_stmt_get_result($st)->fetch_assoc();
        hapus_file($folder, $lama['foto'] ?? '');

        $st = mysqli_prepare($k, "DELETE FROM pengumuman WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        header('Location: pengumuman.php?ok=hapus'); exit;
    }

    // judul dan isi wajib diisi
    if ($jd === '' || $is === '') {
        header('Location: pengumuman.php?gagal=1'); exit;
    }

    // proses foto (kalau ada)
    $foto_baru = simpan_foto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE], $folder);
    if ($foto_baru === false) {
        header('Location: pengumuman.php?gagal=foto'); exit;
    }

    if ($aksi === 'tambah') {
        $f = ($foto_baru === '') ? null : $foto_baru;
       $st = mysqli_prepare($k, "INSERT INTO pengumuman (judul, isi, foto, id_kelas, dibuat_oleh, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if (!$st) { die('Error SQL: ' . mysqli_error($k)); }
        mysqli_stmt_bind_param($st, 'sssii', $jd, $is, $f, $ik, $id_user);
        mysqli_stmt_execute($st);
        header('Location: pengumuman.php?ok=tambah'); exit;
    }

    if ($aksi === 'edit') {
        // ambil nama foto lama dulu
        $st = mysqli_prepare($k, "SELECT foto FROM pengumuman WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        $lama = mysqli_stmt_get_result($st)->fetch_assoc();
        $foto_lama = $lama['foto'] ?? null;

        $f = $foto_lama;
        if ($foto_baru !== '') {                       // ganti foto
            hapus_file($folder, $foto_lama);
            $f = $foto_baru;
        } elseif (isset($_POST['hapus_foto'])) {       // hapus foto saja
            hapus_file($folder, $foto_lama);
            $f = null;
        }

        $st = mysqli_prepare($k, "UPDATE pengumuman SET judul = ?, isi = ?, foto = ?, id_kelas = ? WHERE id = ?");
        mysqli_stmt_bind_param($st, 'sssii', $jd, $is, $f, $ik, $idp);
        mysqli_stmt_execute($st);
        header('Location: pengumuman.php?ok=edit'); exit;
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
    $st = mysqli_prepare($k, "SELECT p.*, kl.nama AS nama_kelas FROM pengumuman p LEFT JOIN kelas kl ON kl.id = p.id_kelas WHERE p.id = ?");
    mysqli_stmt_bind_param($st, 'i', $idc);
    mysqli_stmt_execute($st);
    $data = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!$data) { header('Location: pengumuman.php'); exit; }   // id tidak ada: balik ke daftar
}

/* ---------- DATA DAFTAR ---------- */
// daftar pengumuman (dengan pencarian judul / isi)
$q = trim($_GET['q'] ?? '');
$total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM pengumuman"))[0];
$baris = [];
if ($mode === 'daftar') {
    $dasar = "SELECT p.*, kl.nama AS nama_kelas FROM pengumuman p LEFT JOIN kelas kl ON kl.id = p.id_kelas";
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = mysqli_prepare($k, $dasar . " WHERE p.judul LIKE ? OR p.isi LIKE ? ORDER BY p.created_at DESC");
        mysqli_stmt_bind_param($st, 'ss', $like, $like);
    } else {
        $st = mysqli_prepare($k, $dasar . " ORDER BY p.created_at DESC");
    }
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}

$halaman = 'pengumuman';
$judul   = 'Pengumuman';   // dipakai oleh admin_header.php
require_once '../includes/admin_header.php';

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');   // singkatan untuk mencegah XSS
$url_foto = $base_url . 'assets/img/pengumuman/';
// teks judul sesuai mode
$subjudul   = ['daftar' => 'Pengumuman', 'tambah' => 'Pengumuman › Tambah', 'edit' => 'Pengumuman › Edit', 'lihat' => 'Pengumuman › Lihat'][$mode];
$judulbesar = ['daftar' => 'Data Pengumuman', 'tambah' => 'Tambah Pengumuman', 'edit' => 'Edit Pengumuman', 'lihat' => 'Lihat Pengumuman'][$mode];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<!-- pesan sukses / gagal -->
<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Data pengumuman berhasil disimpan.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === '1'): ?>
    <div class="alert alert-danger">Judul dan isi wajib diisi.</div>
<?php elseif (($_GET['gagal'] ?? '') === 'foto'): ?>
    <div class="alert alert-danger">Foto gagal diunggah. Pakai JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</div>
<?php endif; ?>

<?php if ($mode === 'daftar'): ?>

    <!-- DAFTAR PENGUMUMAN -->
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
                        <a href="pengumuman.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <a href="pengumuman.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Pengumuman</a>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            <th style="width:90px">Foto</th>
                            <th>Judul Pengumuman</th>
                            <th>Tujuan</th>
                            <th>Dipublikasikan</th>
                            <th style="width:140px">Aksi</th>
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
                                    <img src="<?= $url_foto . $h($r['foto']) ?>" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="width:64px;height:64px;border-radius:8px"><i class="bi bi-image"></i></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $h($r['judul']) ?></td>
                            <td>
                                <?php if ($r['nama_kelas']): ?>
                                    <span class="badge" style="background:#E8D3A2;color:#0F1A30">Kelas <?= $h($r['nama_kelas']) ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Semua</span>
                                <?php endif; ?>
                            </td>
                            <td><?= tgl_id($r['created_at']) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#aksiPengumuman<?= $r['id'] ?>">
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

    <!-- Modal aksi pengumuman -->
    <?php foreach ($baris as $r): ?>
    <div class="modal fade" id="aksiPengumuman<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $h($r['judul']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-2">
                    <div class="mb-2"><span class="text-muted small">Tujuan</span>
                        <div class="fw-semibold"><?= $r['nama_kelas'] ? 'Kelas ' . $h($r['nama_kelas']) : 'Semua (umum)' ?></div>
                    </div>
                    <div class="mb-2"><span class="text-muted small">Dipublikasikan</span><div class="fw-semibold"><?= tgl_id($r['created_at']) ?></div></div>
                    <div class="text-muted small">Pilih aksi:</div>
                </div>
                <div class="modal-footer">
                    <a href="pengumuman.php?lihat=<?= $r['id'] ?>" class="btn btn-outline-primary">Lihat</a>
                    <a href="pengumuman.php?edit=<?= $r['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Yakin hapus pengumuman ini?')">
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
    <?php $kl_skrg = (int)($data['id_kelas'] ?? 0); ?>
    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body p-4">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="<?= $mode ?>">
                <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Judul</label>
                        <input type="text" name="judul" class="form-control" required
                               value="<?= $h($data['judul'] ?? '') ?>" placeholder="Contoh: Libur Maulid Nabi">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tujuan</label>
                        <select name="id_kelas" class="form-select">
                            <option value="">Semua (umum, tampil di Beranda)</option>
                            <?php foreach ($peta_kelas as $kid => $knama): ?>
                                <option value="<?= $kid ?>" <?= $kl_skrg === $kid ? 'selected' : '' ?>>Hanya kelas <?= $h($knama) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Pengumuman kelas hanya untuk wali dan ustazah kelas itu.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Isi pengumuman</label>
                        <textarea name="isi" rows="6" class="form-control" required
                                  placeholder="Tulis isi pengumuman..."><?= $h($data['isi'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Foto (opsional)</label>
                        <?php if ($mode === 'edit' && !empty($data['foto'])): ?>
                            <div class="mb-2">
                                <img src="<?= $url_foto . $h($data['foto']) ?>" alt="" class="img-fluid rounded-3" style="max-height:180px;object-fit:cover;">
                                <div class="form-check mt-2">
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
                    <a href="pengumuman.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <!-- DETAIL SATU PENGUMUMAN -->
    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body">
            <?php if (!empty($data['foto'])): ?>
                <img src="<?= $url_foto . $h($data['foto']) ?>" alt="" class="img-fluid mb-3" style="border-radius:10px">
            <?php endif; ?>
            <h4><?= $h($data['judul']) ?></h4>
            <p class="text-muted small mb-1"><?= tgl_id($data['created_at']) ?>, <?= date('H.i', strtotime($data['created_at'])) ?></p>
            <p class="mb-3">
                <?php if ($data['nama_kelas']): ?>
                    <span class="badge" style="background:#E8D3A2;color:#0F1A30">Hanya kelas <?= $h($data['nama_kelas']) ?></span>
                <?php else: ?>
                    <span class="badge text-bg-secondary">Untuk semua</span>
                <?php endif; ?>
            </p>
            <p style="white-space:pre-line"><?= $h($data['isi']) ?></p>
            <a href="pengumuman.php" class="btn btn-outline-secondary px-4">Kembali</a>
            <a href="pengumuman.php?edit=<?= $data['id'] ?>" class="btn btn-primary px-4">Edit</a>
        </div>
    </div>

<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>
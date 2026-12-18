<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');

// cari koneksi database dari config.php
$db = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $db = $v; break; }
}
if (!$db) { die('Koneksi database tidak ditemukan.'); }

$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

// cari nama kolom "nama" di tabel users (nama_lengkap / nama / name / username)
$kolomNama = 'username';
$ada = [];
$cek = $db->query("SHOW COLUMNS FROM users");
while ($r = $cek->fetch_assoc()) { $ada[] = $r['Field']; }
foreach (['nama_lengkap', 'nama', 'name', 'username'] as $c) {
    if (in_array($c, $ada, true)) { $kolomNama = $c; break; }
}

$galat  = '';
$form   = ['nama' => '', 'id_ustazah' => ''];
$mode   = 'list';
$idUbah = 0;

// tentukan tampilan dari URL
if (isset($_GET['tambah'])) { $mode = 'tambah'; }
elseif (isset($_GET['edit']))  { $mode = 'edit';  $idUbah = (int)$_GET['edit']; }
elseif (isset($_GET['lihat'])) { $mode = 'lihat'; $idUbah = (int)$_GET['lihat']; }

/* ====== PROSES SIMPAN / HAPUS ====== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        // kelas yang masih ada santrinya tidak boleh dihapus
        $st = $db->prepare("SELECT COUNT(*) FROM santri WHERE id_kelas = ?");
        $st->bind_param('i', $id);
        $st->execute();
        $st->bind_result($jml);
        $st->fetch();
        $st->close();

        if ($jml > 0) {
            header('Location: kelas.php?gagal=1');
            exit;
        }
        $st = $db->prepare("DELETE FROM kelas WHERE id = ?");
        $st->bind_param('i', $id);
        $st->execute();
        $st->close();
        header('Location: kelas.php?ok=hapus');
        exit;
    }

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $nama = trim($_POST['nama'] ?? '');
        $us   = (int)($_POST['id_ustazah'] ?? 0);
        $form = ['nama' => $nama, 'id_ustazah' => $us ?: ''];

        if ($nama === '') {
            $galat = 'Nama kelas wajib diisi.';
        }

        if ($galat === '') {
            // 0 berarti "belum ada ustazah", disimpan sebagai NULL
            $usSimpan = $us > 0 ? $us : null;
            if ($aksi === 'tambah') {
                $st = $db->prepare("INSERT INTO kelas (nama, id_ustazah) VALUES (?, ?)");
                $st->bind_param('si', $nama, $usSimpan);
            } else {
                $st = $db->prepare("UPDATE kelas SET nama = ?, id_ustazah = ? WHERE id = ?");
                $st->bind_param('sii', $nama, $usSimpan, $id);
            }
            $st->execute();
            $st->close();
            header('Location: kelas.php?ok=' . $aksi);
            exit;
        }

        // kalau ada error, tampilkan form lagi
        $mode   = $aksi;
        $idUbah = $id;
    }
}

/* ====== DATA TAMPILAN ====== */
// daftar ustazah untuk dropdown (admin juga boleh jadi pengampu)
$daftarUstazah = [];
$res = $db->query("SELECT id, `$kolomNama` AS nama FROM users
                   WHERE role IN ('ustazah','admin') AND status = 'aktif'
                   ORDER BY `$kolomNama`");
while ($r = $res->fetch_assoc()) { $daftarUstazah[] = $r; }

// data kelas yang mau diedit
if ($mode === 'edit' && $galat === '') {
    $st = $db->prepare("SELECT nama, id_ustazah FROM kelas WHERE id = ?");
    $st->bind_param('i', $idUbah);
    $st->execute();
    $st->bind_result($fn, $fu);
    if ($st->fetch()) { $form = ['nama' => $fn, 'id_ustazah' => $fu ?: '']; }
    else { $mode = 'list'; }
    $st->close();
}

// detail kelas + daftar santrinya (tampilan lihat)
$detail = null;
$santriKelas = [];
if ($mode === 'lihat') {
    // LEFT JOIN: kelas tanpa ustazah tetap muncul
    $st = $db->prepare("SELECT k.nama, u.`$kolomNama` AS ustazah
                        FROM kelas k LEFT JOIN users u ON u.id = k.id_ustazah
                        WHERE k.id = ?");
    $st->bind_param('i', $idUbah);
    $st->execute();
    $detail = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$detail) { $mode = 'list'; }
    else {
        $st = $db->prepare("SELECT nama, status FROM santri WHERE id_kelas = ? ORDER BY nama");
        $st->bind_param('i', $idUbah);
        $st->execute();
        $santriKelas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
    }
}

// daftar kelas (tampilan list)
$q = trim($_GET['q'] ?? '');
$totalSemua = (int)$db->query("SELECT COUNT(*) FROM kelas")->fetch_row()[0];
$baris = [];
if ($mode === 'list') {
    // subquery (SELECT COUNT...) untuk menghitung jumlah santri tiap kelas
    $sql = "SELECT k.id, k.nama, u.`$kolomNama` AS ustazah,
                   (SELECT COUNT(*) FROM santri s WHERE s.id_kelas = k.id) AS jml
            FROM kelas k LEFT JOIN users u ON u.id = k.id_ustazah";
    if ($q !== '') {
        $st = $db->prepare($sql . " WHERE k.nama LIKE ? ORDER BY k.id");
        $like = '%' . $q . '%';
        $st->bind_param('s', $like);
    } else {
        $st = $db->prepare($sql . " ORDER BY k.id");
    }
    $st->execute();
    $baris = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

$judul   = 'Kelas';
$halaman = 'kelas';
include '../includes/admin_header.php';

$subjudul   = ['list' => 'Kelas', 'tambah' => 'Kelas › Tambah', 'edit' => 'Kelas › Edit', 'lihat' => 'Kelas › Lihat'][$mode];
$judulbesar = ['list' => 'Data Kelas', 'tambah' => 'Tambah Kelas', 'edit' => 'Edit Kelas', 'lihat' => 'Lihat Kelas'][$mode];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<?php if (($_GET['ok'] ?? '') !== ''): ?>
    <div class="alert alert-success">
        <?php
        $pesan = ['tambah' => 'Kelas berhasil ditambahkan.',
                  'edit'   => 'Kelas berhasil diubah.',
                  'hapus'  => 'Kelas berhasil dihapus.'];
        echo $e($pesan[$_GET['ok']] ?? 'Berhasil.');
        ?>
    </div>
<?php endif; ?>
<?php if (isset($_GET['gagal'])): ?>
    <div class="alert alert-danger">Kelas tidak bisa dihapus karena masih berisi santri. Pindahkan santrinya dulu.</div>
<?php endif; ?>

<?php if ($mode === 'tambah' || $mode === 'edit'): ?>

    <!-- FORM TAMBAH / EDIT -->
    <div class="card shadow-sm border-0" style="max-width:860px">
        <div class="card-body p-4">
            <?php if ($galat): ?><div class="alert alert-danger"><?= $e($galat) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="aksi" value="<?= $mode ?>">
                <input type="hidden" name="id" value="<?= (int)$idUbah ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama kelas</label>
                        <input type="text" name="nama" class="form-control" maxlength="50" required value="<?= $e($form['nama']) ?>" placeholder="Contoh: Jilid 1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ustazah pengampu</label>
                        <select name="id_ustazah" class="form-select">
                            <option value="">- Belum ada -</option>
                            <?php foreach ($daftarUstazah as $u): ?>
                                <option value="<?= (int)$u['id'] ?>" <?= (string)$form['id_ustazah'] === (string)$u['id'] ? 'selected' : '' ?>>
                                    <?= $e($u['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Satu ustazah boleh mengampu lebih dari satu kelas.</div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="kelas.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($mode === 'lihat'): ?>

    <!-- TAMPILAN LIHAT: detail kelas + daftar santri -->
    <div class="card shadow-sm border-0" style="max-width:860px">
        <div class="card-body">
            <h4><?= $e($detail['nama']) ?></h4>
            <table class="table table-borderless mb-3">
                <tr><td style="width:160px" class="text-muted">Ustazah pengampu</td><td><?= $e($detail['ustazah'] ?: '-') ?></td></tr>
                <tr><td class="text-muted">Jumlah santri</td><td><?= count($santriKelas) ?></td></tr>
            </table>

            <table class="table table-striped align-middle">
                <thead>
                    <tr><th style="width:50px">No</th><th>Nama Santri</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if (!$santriKelas): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada santri di kelas ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($santriKelas as $i => $s): $aktif = (($s['status'] ?? 'Aktif') === 'Aktif'); ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= $e($s['nama']) ?></td>
                        <td><span class="badge text-bg-<?= $aktif ? 'success' : 'secondary' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <a href="kelas.php" class="btn btn-outline-secondary px-4">Kembali</a>
            <a href="kelas.php?edit=<?= $idUbah ?>" class="btn btn-primary px-4">Edit</a>
        </div>
    </div>

<?php else: ?>

    <!-- TAMPILAN DAFTAR -->
    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $e($q) ?>" class="form-control" placeholder="Cari nama kelas...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="kelas.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <a href="kelas.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Kelas</a>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Nama Kelas</th>
                            <th>Ustazah Pengampu</th>
                            <th style="width:130px">Jumlah Santri</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$baris): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $i => $b): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= $e($b['nama']) ?></td>
                            <td><?= $b['ustazah'] ? $e($b['ustazah']) : '<span class="text-muted">Belum ada</span>' ?></td>
                            <td><?= (int)$b['jml'] ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#aksiKelas<?= (int)$b['id'] ?>">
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
                    Ditampilkan <b><?= count($baris) ?></b> data
                <?php else: ?>
                    Ditemukan <b><?= count($baris) ?></b> data untuk pencarian "<b><?= $e($q) ?></b>" dari total <?= $totalSemua ?> data
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal aksi kelas -->
    <?php foreach ($baris as $b): ?>
    <div class="modal fade" id="aksiKelas<?= (int)$b['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $e($b['nama']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-2">
                    <div class="mb-2"><span class="text-muted small">Ustazah Pengampu</span><div class="fw-semibold"><?= $b['ustazah'] ? $e($b['ustazah']) : 'Belum ada' ?></div></div>
                    <div><span class="text-muted small">Jumlah Santri</span><div class="fw-semibold"><?= (int)$b['jml'] ?></div></div>
                </div>
                <div class="modal-footer">
                    <a href="kelas.php?lihat=<?= (int)$b['id'] ?>" class="btn btn-outline-primary">Lihat</a>
                    <a href="kelas.php?edit=<?= (int)$b['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Yakin hapus kelas ini?')">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <button class="btn btn-outline-danger">Hapus</button>
                    </form>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
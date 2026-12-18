<?php
// halaman admin: riwayat kenaikan jilid santri (list, tambah, edit, lihat, hapus)
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');   // hanya admin yang boleh masuk

// cari koneksi database dari config.php
$db = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $db = $v; break; }
}
if (!$db) { die('Koneksi database tidak ditemukan.'); }

$e   = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');   // singkatan untuk mencegah XSS
$uid = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);           // id admin yang login

// ubah tanggal jadi "08 Des 2026"
$bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$tgl = function ($t) use ($bln) {
    if (!$t) return '-';
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
};

// pilihan hasil tes yang boleh dipakai
$opsi_hasil = ['Lulus', 'Lulus dengan catatan', 'Belum lulus'];

// daftar kelas: id => nama
$peta_kelas = [];
$res = $db->query("SELECT id, nama FROM kelas ORDER BY id");
while ($r = $res->fetch_assoc()) { $peta_kelas[(int)$r['id']] = $r['nama']; }

// daftar santri aktif untuk pilihan di form tambah
$daftar_santri = [];
$res = $db->query("SELECT id, nama, id_kelas FROM santri WHERE status = 'Aktif' ORDER BY nama");
while ($r = $res->fetch_assoc()) { $daftar_santri[(int)$r['id']] = $r; }

$galat  = '';       // pesan error validasi
$mode   = 'list';   // list / tambah / edit / lihat
$idUbah = 0;
$form   = ['id_santri' => '', 'ke_kelas' => '', 'tanggal' => date('Y-m-d'), 'hasil_tes' => 'Lulus', 'catatan' => ''];

// mode halaman ditentukan dari parameter di URL
if (isset($_GET['tambah'])) { $mode = 'tambah'; }
elseif (isset($_GET['edit']))  { $mode = 'edit';  $idUbah = (int)$_GET['edit']; }
elseif (isset($_GET['lihat'])) { $mode = 'lihat'; $idUbah = (int)$_GET['lihat']; }

/* ====== PROSES ====== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    // hapus riwayat (kelas santri tidak ikut berubah)
    if ($aksi === 'hapus') {
        $st = $db->prepare("DELETE FROM kenaikan WHERE id = ?");
        $st->bind_param('i', $id);
        $st->execute();
        $st->close();
        header('Location: kenaikan.php?ok=hapus');
        exit;
    }

    // data form yang dipakai tambah dan edit
    $tanggal = trim($_POST['tanggal'] ?? '');
    $hasil   = $_POST['hasil_tes'] ?? 'Lulus';
    $catatan = trim($_POST['catatan'] ?? '');
    if (!in_array($hasil, $opsi_hasil, true)) $hasil = 'Lulus';   // kalau isinya aneh, pakai Lulus

    if ($aksi === 'tambah') {
        $ids = (int)($_POST['id_santri'] ?? 0);
        $ke  = (int)($_POST['ke_kelas'] ?? 0);
        $form = ['id_santri' => $ids, 'ke_kelas' => $ke, 'tanggal' => $tanggal, 'hasil_tes' => $hasil, 'catatan' => $catatan];

        // validasi
        if (!isset($daftar_santri[$ids])) {
            $galat = 'Pilih santri terlebih dahulu.';
        } elseif (!isset($peta_kelas[$ke])) {
            $galat = 'Pilih kelas tujuan.';
        } elseif (!strtotime($tanggal)) {
            $galat = 'Tanggal tidak valid.';
        } elseif ((int)$daftar_santri[$ids]['id_kelas'] === $ke && $hasil !== 'Belum lulus') {
            $galat = 'Kelas tujuan sama dengan kelas sekarang.';
        }

        if ($galat === '') {
            $dari   = $daftar_santri[$ids]['id_kelas'] ? (int)$daftar_santri[$ids]['id_kelas'] : null;
            $namaKe = $peta_kelas[$ke];

            // transaksi: simpan riwayat dan pindah kelas harus sukses dua-duanya
            $db->begin_transaction();
            $st = $db->prepare("INSERT INTO kenaikan (id_santri, dari_kelas, ke_kelas, tanggal, hasil_tes, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $st->bind_param('iiisssi', $ids, $dari, $ke, $tanggal, $hasil, $catatan, $uid);
            $st->execute();
            $st->close();

            // kalau lulus, kelas dan jilid santri ikut berpindah
            if ($hasil !== 'Belum lulus') {
                $st = $db->prepare("UPDATE santri SET id_kelas = ?, jilid = ? WHERE id = ?");
                $st->bind_param('isi', $ke, $namaKe, $ids);
                $st->execute();
                $st->close();
            }
            $db->commit();

            header('Location: kenaikan.php?ok=tambah');
            exit;
        }
        $mode = 'tambah';   // ada error: tetap di form tambah
    }

    if ($aksi === 'edit') {
        // edit hanya mengubah tanggal, hasil tes, dan catatan (kelas tidak diubah)
        $form = ['id_santri' => '', 'ke_kelas' => '', 'tanggal' => $tanggal, 'hasil_tes' => $hasil, 'catatan' => $catatan];
        if (!strtotime($tanggal)) { $galat = 'Tanggal tidak valid.'; }

        if ($galat === '') {
            $st = $db->prepare("UPDATE kenaikan SET tanggal = ?, hasil_tes = ?, catatan = ? WHERE id = ?");
            $st->bind_param('sssi', $tanggal, $hasil, $catatan, $id);
            $st->execute();
            $st->close();
            header('Location: kenaikan.php?ok=edit');
            exit;
        }
        $mode   = 'edit';
        $idUbah = $id;
    }
}

/* ====== DATA TAMPILAN ====== */
// ambil satu data untuk halaman edit / lihat
$detail = null;
if ($mode === 'edit' || $mode === 'lihat') {
    $st = $db->prepare("SELECT n.*, s.nama AS santri, kd.nama AS dari, kk.nama AS ke
                        FROM kenaikan n
                        LEFT JOIN santri s ON s.id = n.id_santri
                        LEFT JOIN kelas kd ON kd.id = n.dari_kelas
                        LEFT JOIN kelas kk ON kk.id = n.ke_kelas
                        WHERE n.id = ?");
    $st->bind_param('i', $idUbah);
    $st->execute();
    $detail = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$detail) { header('Location: kenaikan.php'); exit; }   // id tidak ada: balik ke daftar
    if ($mode === 'edit' && $galat === '') {
        $form = ['id_santri' => '', 'ke_kelas' => '', 'tanggal' => $detail['tanggal'], 'hasil_tes' => $detail['hasil_tes'], 'catatan' => $detail['catatan']];
    }
}

// daftar riwayat (dengan pencarian nama santri)
$q = trim($_GET['q'] ?? '');
$totalSemua = (int)$db->query("SELECT COUNT(*) FROM kenaikan")->fetch_row()[0];
$baris = [];
if ($mode === 'list') {
    $sql = "SELECT n.id, n.tanggal, n.hasil_tes, s.nama AS santri, kd.nama AS dari, kk.nama AS ke
            FROM kenaikan n
            LEFT JOIN santri s ON s.id = n.id_santri
            LEFT JOIN kelas kd ON kd.id = n.dari_kelas
            LEFT JOIN kelas kk ON kk.id = n.ke_kelas";
    if ($q !== '') {
        $st = $db->prepare($sql . " WHERE s.nama LIKE ? ORDER BY n.tanggal DESC, n.id DESC");
        $like = '%' . $q . '%';
        $st->bind_param('s', $like);
    } else {
        $st = $db->prepare($sql . " ORDER BY n.tanggal DESC, n.id DESC");
    }
    $st->execute();
    $baris = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

$judul   = 'Kenaikan Jilid';
$halaman = 'kenaikan';
include '../includes/admin_header.php';
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<!-- pesan sukses setelah tambah / edit / hapus -->
<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success"><?= ['tambah' => 'Kenaikan jilid berhasil disimpan.', 'edit' => 'Catatan kenaikan berhasil diperbarui.', 'hapus' => 'Riwayat kenaikan berhasil dihapus.'][$_GET['ok']] ?? 'Berhasil.' ?></div>
<?php endif; ?>

<?php if ($mode === 'list'): ?>

    <!-- DAFTAR RIWAYAT -->
    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $e($q) ?>" class="form-control" placeholder="Cari nama santri...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="kenaikan.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <a href="kenaikan.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Kenaikan</a>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Tanggal</th>
                            <th>Santri</th>
                            <th>Dari</th>
                            <th>Ke</th>
                            <th>Hasil Tes</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$baris): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $i => $b): $lulus = ($b['hasil_tes'] ?? '') !== 'Belum lulus'; ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= $tgl($b['tanggal']) ?></td>
                            <td><?= $e($b['santri'] ?? '(santri dihapus)') ?></td>
                            <td><?= $e($b['dari'] ?? '-') ?></td>
                            <td><?= $e($b['ke'] ?? '-') ?></td>
                            <td><span class="badge text-bg-<?= $lulus ? 'success' : 'secondary' ?>"><?= $e($b['hasil_tes'] ?? '') ?></span></td>
                            <td>
                                <!-- tombol Detail membuka modal milik baris ini -->
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#aksiKenaikan<?= (int)$b['id'] ?>">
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

    <!-- Modal detail kenaikan (satu modal per baris) -->
    <?php foreach ($baris as $b): $lulus = ($b['hasil_tes'] ?? '') !== 'Belum lulus'; ?>
    <div class="modal fade" id="aksiKenaikan<?= (int)$b['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $e($b['santri'] ?? '(santri dihapus)') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-2">
                    <div class="mb-2"><span class="text-muted small">Tanggal</span><div class="fw-semibold"><?= $tgl($b['tanggal']) ?></div></div>
                    <div class="mb-2"><span class="text-muted small">Dari / Ke</span><div class="fw-semibold"><?= $e($b['dari'] ?? '-') ?> &rarr; <?= $e($b['ke'] ?? '-') ?></div></div>
                    <div><span class="text-muted small">Hasil Tes</span><div><span class="badge text-bg-<?= $lulus ? 'success' : 'secondary' ?>"><?= $e($b['hasil_tes'] ?? '') ?></span></div></div>
                </div>
                <div class="modal-footer">
                    <a href="kenaikan.php?lihat=<?= (int)$b['id'] ?>" class="btn btn-outline-primary">Lihat</a>
                    <a href="kenaikan.php?edit=<?= (int)$b['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus riwayat ini? Kelas santri tidak ikut berubah.')">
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

<?php elseif ($mode === 'tambah'): ?>

    <!-- FORM TAMBAH -->
    <div class="card" style="max-width:700px">
        <div class="card-body">
            <?php if ($galat): ?><div class="alert alert-danger"><?= $e($galat) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="aksi" value="tambah">

                <label class="form-label">Santri</label>
                <select name="id_santri" class="form-select mb-3" required>
                    <option value="">- Pilih santri -</option>
                    <?php foreach ($daftar_santri as $sid => $s): ?>
                        <option value="<?= $sid ?>" <?= (int)$form['id_santri'] === $sid ? 'selected' : '' ?>>
                            <?= $e($s['nama']) ?> (kelas sekarang: <?= $e($peta_kelas[(int)$s['id_kelas']] ?? 'belum ada') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Naik ke kelas</label>
                        <select name="ke_kelas" class="form-select" required>
                            <option value="">- Pilih kelas tujuan -</option>
                            <?php foreach ($peta_kelas as $kid => $knama): ?>
                                <option value="<?= $kid ?>" <?= (int)$form['ke_kelas'] === $kid ? 'selected' : '' ?>><?= $e($knama) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Kalau <b>Belum lulus</b>, pilih kelas yang sama dengan kelas sekarang.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= $e($form['tanggal']) ?>" required>
                    </div>
                </div>

                <label class="form-label">Hasil tes</label>
                <select name="hasil_tes" class="form-select mb-3">
                    <?php foreach ($opsi_hasil as $o): ?>
                        <option value="<?= $e($o) ?>" <?= $form['hasil_tes'] === $o ? 'selected' : '' ?>><?= $e($o) ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label">Catatan untuk orang tua</label>
                <textarea name="catatan" class="form-control mb-3" rows="3" placeholder="Contoh: Alhamdulillah lulus tes. Mohon dibiasakan mengulang di rumah."><?= $e($form['catatan']) ?></textarea>

                <div class="alert alert-info py-2 small">
                    <b>Lulus</b> atau <b>Lulus dengan catatan</b>: kelas santri otomatis berpindah ke kelas tujuan.<br>
                    <b>Belum lulus</b>: santri tetap di kelasnya, hanya riwayat yang dicatat.
                </div>

                <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                <a href="kenaikan.php" class="btn btn-outline-secondary px-4">Batal</a>
            </form>
        </div>
    </div>

<?php elseif ($mode === 'edit'): ?>

    <!-- FORM EDIT (hanya tanggal, hasil tes, catatan) -->
    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body p-4">
            <?php if ($galat): ?><div class="alert alert-danger"><?= $e($galat) ?></div><?php endif; ?>
            <p class="mb-3"><b><?= $e($detail['santri'] ?? '(santri dihapus)') ?></b> : <?= $e($detail['dari'] ?? '-') ?> → <?= $e($detail['ke'] ?? '-') ?></p>
            <form method="post">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" value="<?= (int)$idUbah ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= $e($form['tanggal']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hasil tes</label>
                        <select name="hasil_tes" class="form-select">
                            <?php foreach ($opsi_hasil as $o): ?>
                                <option value="<?= $e($o) ?>" <?= $form['hasil_tes'] === $o ? 'selected' : '' ?>><?= $e($o) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan untuk orang tua</label>
                        <textarea name="catatan" class="form-control" rows="3"><?= $e($form['catatan']) ?></textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="kenaikan.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($mode === 'lihat'): ?>

    <!-- DETAIL SATU RIWAYAT -->
    <?php $lulus = ($detail['hasil_tes'] ?? '') !== 'Belum lulus'; ?>
    <div class="card" style="max-width:700px">
        <div class="card-body">
            <h4><?= $e($detail['santri'] ?? '(santri dihapus)') ?>
                <span class="badge text-bg-<?= $lulus ? 'success' : 'secondary' ?> fs-6"><?= $e($detail['hasil_tes'] ?: '-') ?></span>
            </h4>
            <table class="table table-borderless mb-3">
                <tr><td style="width:180px" class="text-muted">Dari kelas</td><td><?= $e($detail['dari'] ?? '-') ?></td></tr>
                <tr><td class="text-muted">Naik ke kelas</td><td><?= $e($detail['ke'] ?? '-') ?></td></tr>
                <tr><td class="text-muted">Tanggal</td><td><?= $tgl($detail['tanggal']) ?></td></tr>
                <tr><td class="text-muted">Catatan untuk orang tua</td><td><?= nl2br($e($detail['catatan'] ?: '-')) ?></td></tr>
            </table>
            <a href="kenaikan.php" class="btn btn-outline-secondary px-4">Kembali</a>
            <a href="kenaikan.php?edit=<?= (int)$detail['id'] ?>" class="btn btn-primary px-4">Edit</a>
        </div>
    </div>

<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
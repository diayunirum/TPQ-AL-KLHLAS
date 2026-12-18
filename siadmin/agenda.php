<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');

// cari koneksi database dari config.php (apa pun nama variabelnya)
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$id_user = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

// ubah tanggal jadi "08 Des 2026"
function tgl_id($t) {
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
}

// "14:00:00" -> "14:00" (teks bebas dibiarkan apa adanya)
function jam($w) {
    return preg_match('/^\d{2}:\d{2}:\d{2}$/', (string)$w) ? substr($w, 0, 5) : (string)$w;
}

// status agenda dilihat dari tanggalnya
function status_agenda($tanggal) {
    $hari_ini = date('Y-m-d');
    if ($tanggal > $hari_ini)  return ['Akan datang', 'primary'];
    if ($tanggal == $hari_ini) return ['Hari ini', 'warning'];
    return ['Selesai', 'secondary'];
}

/* ---------- PROSES FORM ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $idp  = (int)($_POST['id'] ?? 0);
    $jd   = trim($_POST['judul'] ?? '');
    $tgl  = trim($_POST['tanggal'] ?? '');
    $wkt  = trim($_POST['waktu'] ?? '');
    $tmp  = trim($_POST['tempat'] ?? '');
    $des  = trim($_POST['deskripsi'] ?? '');

    // hapus
    if ($aksi === 'hapus') {
        $st = mysqli_prepare($k, "DELETE FROM agenda WHERE id = ?");
        mysqli_stmt_bind_param($st, 'i', $idp);
        mysqli_stmt_execute($st);
        header('Location: agenda.php?ok=hapus'); exit;
    }

    // judul dan tanggal wajib diisi
    if ($jd === '' || $tgl === '') {
        header('Location: agenda.php?gagal=1'); exit;
    }

    // tambah
    if ($aksi === 'tambah') {
        $st = mysqli_prepare($k, "INSERT INTO agenda (judul, tanggal, waktu, tempat, deskripsi, dibuat_oleh, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($st, 'sssssi', $jd, $tgl, $wkt, $tmp, $des, $id_user);
        mysqli_stmt_execute($st);
        header('Location: agenda.php?ok=tambah'); exit;
    }

    // edit
    if ($aksi === 'edit') {
        $st = mysqli_prepare($k, "UPDATE agenda SET judul = ?, tanggal = ?, waktu = ?, tempat = ?, deskripsi = ? WHERE id = ?");
        mysqli_stmt_bind_param($st, 'sssssi', $jd, $tgl, $wkt, $tmp, $des, $idp);
        mysqli_stmt_execute($st);
        header('Location: agenda.php?ok=edit'); exit;
    }
}

/* ---------- TENTUKAN HALAMAN ---------- */
// satu file untuk 3 tampilan: daftar, tambah, edit (mode lihat lama dihapus)
$mode = 'daftar';
if (isset($_GET['tambah'])) $mode = 'tambah';
if (isset($_GET['edit']))   $mode = 'edit';

// kalau edit, ambil dulu datanya
$data = null;
if ($mode === 'edit') {
    $idc = (int)($_GET['edit'] ?? 0);
    $st = mysqli_prepare($k, "SELECT * FROM agenda WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $idc);
    mysqli_stmt_execute($st);
    $data = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!$data) { header('Location: agenda.php'); exit; }
}

/* ---------- DATA DAFTAR ---------- */
$q = trim($_GET['q'] ?? '');
$total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM agenda"))[0];
$baris = [];
if ($mode === 'daftar') {
    if ($q !== '') {
        // pencarian pakai LIKE
        $like = '%' . $q . '%';
        $st = mysqli_prepare($k, "SELECT * FROM agenda WHERE judul LIKE ? OR tempat LIKE ? OR deskripsi LIKE ? ORDER BY tanggal DESC");
        mysqli_stmt_bind_param($st, 'sss', $like, $like, $like);
    } else {
        $st = mysqli_prepare($k, "SELECT * FROM agenda ORDER BY tanggal DESC");
    }
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}

$halaman = 'agenda';
$judul   = 'Agenda';   // dipakai oleh admin_header.php
require_once '../includes/admin_header.php';

// $h = singkatan htmlspecialchars, biar aman dari XSS
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$subjudul   = ['daftar' => 'Agenda', 'tambah' => 'Agenda › Tambah', 'edit' => 'Agenda › Edit'][$mode];
$judulbesar = ['daftar' => 'Data Agenda', 'tambah' => 'Tambah Agenda', 'edit' => 'Edit Agenda'][$mode];
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Data agenda berhasil disimpan.</div>
<?php endif; ?>
<?php if (isset($_GET['gagal'])): ?>
    <div class="alert alert-danger">Judul dan tanggal wajib diisi.</div>
<?php endif; ?>

<?php if ($mode === 'daftar'): ?>

    <!-- TAMPILAN DAFTAR -->
    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Cari judul / tempat...">
                    </div>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== ''): ?>
                        <a href="agenda.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <a href="agenda.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Agenda</a>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            <th>Tanggal</th>
                            <th>Judul Agenda</th>
                            <th>Waktu</th>
                            <th>Tempat</th>
                            <th>Status</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($baris) === 0): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $i => $r): [$stt, $warna] = status_agenda($r['tanggal']); ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= tgl_id($r['tanggal']) ?></td>
                            <td><?= $h($r['judul']) ?></td>
                            <td><?= $h(jam($r['waktu'])) ?></td>
                            <td><?= $h($r['tempat']) ?></td>
                            <td><span class="badge text-bg-<?= $warna ?>"><?= $stt ?></span></td>
                            <td>
                                <!-- tombol detail: buka 1 modal umum, data diambil dari atribut data-* -->
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary btn-detail-agenda"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalDetailAgenda"
                                    data-id="<?= (int)$r['id'] ?>"
                                    data-judul="<?= $h($r['judul']) ?>"
                                    data-tanggal="<?= $h(tgl_id($r['tanggal'])) ?>"
                                    data-waktu="<?= $h(jam($r['waktu']) ?: '-') ?>"
                                    data-tempat="<?= $h($r['tempat'] ?: '-') ?>"
                                    data-status="<?= $h($stt) ?>"
                                    data-warna="<?= $h($warna) ?>"
                                    data-deskripsi="<?= $h($r['deskripsi'] ?? '') ?>"
                                    data-edit="agenda.php?edit=<?= (int)$r['id'] ?>">
                                    <i class="bi bi-eye me-1"></i>Detail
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

    <!-- satu modal saja, isinya diisi lewat JS dari atribut data-* tombol -->
    <div class="modal fade" id="modalDetailAgenda" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Agenda</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <!-- tabel dua kolom tanpa garis -->
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted" style="width:35%;">Judul</td>
                                <td id="detailJudul">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tanggal</td>
                                <td id="detailTanggal">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Waktu</td>
                                <td id="detailWaktu">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tempat</td>
                                <td id="detailTempat">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Status</td>
                                <td><span id="detailStatus" class="badge text-bg-secondary">-</span></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Deskripsi</td>
                                <td id="detailDeskripsi" style="white-space:pre-line;">-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    <!-- form hapus: id diisi lewat JS (name/aksi tetap sama) -->
                    <form method="post" id="detailHapusForm" class="d-inline" onsubmit="return confirm('Yakin hapus agenda ini?')">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" id="detailHapusId" value="">
                        <button class="btn btn-outline-danger">Hapus</button>
                    </form>
                    <a href="#" id="detailEditLink" class="btn btn-navy">Edit</a>
                </div>
            </div>
        </div>
    </div>

    <!-- script kecil: isi modal detail dari data-* tombol yang diklik -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('modalDetailAgenda');
        if (!modal) return;
        modal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget; // tombol Detail yang diklik
            if (!btn) return;
            // ambil data dari atribut data-*
            document.getElementById('detailJudul').textContent = btn.getAttribute('data-judul') || '-';
            document.getElementById('detailTanggal').textContent = btn.getAttribute('data-tanggal') || '-';
            document.getElementById('detailWaktu').textContent = btn.getAttribute('data-waktu') || '-';
            document.getElementById('detailTempat').textContent = btn.getAttribute('data-tempat') || '-';
            document.getElementById('detailDeskripsi').textContent = btn.getAttribute('data-deskripsi') || '-';
            // status pakai badge
            var st = document.getElementById('detailStatus');
            st.textContent = btn.getAttribute('data-status') || '-';
            st.className = 'badge text-bg-' + (btn.getAttribute('data-warna') || 'secondary');
            // link edit diarahkan ke halaman edit agenda
            document.getElementById('detailEditLink').setAttribute('href', btn.getAttribute('data-edit') || '#');
            // isi id untuk form hapus
            var hid = document.getElementById('detailHapusId');
            if (hid) hid.value = btn.getAttribute('data-id') || '';
        });
    });
    </script>

<?php elseif ($mode === 'tambah' || $mode === 'edit'): ?>

    <!-- FORM TAMBAH / EDIT (satu form dipakai berdua) -->
    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body p-4">
            <form method="post">
                <input type="hidden" name="aksi" value="<?= $mode ?>">
                <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Judul agenda</label>
                        <input type="text" name="judul" class="form-control" required
                               value="<?= $h($data['judul'] ?? '') ?>" placeholder="Contoh: Khataman Santri">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Waktu</label>
                        <input type="time" name="waktu" class="form-control" value="<?= $h(jam($data['waktu'] ?? '')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= $h($data['tanggal'] ?? '') ?>">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Tempat</label>
                        <input type="text" name="tempat" class="form-control"
                               value="<?= $h($data['tempat'] ?? '') ?>" placeholder="Contoh: Aula TPQ">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" rows="4" class="form-control"
                                  placeholder="Keterangan tambahan..."><?= $h($data['deskripsi'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="agenda.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>

<?php
// File bersama untuk siadmin/santri.php dan ustadz/santri.php
// Variabel yang harus ada: $header, $footer, $peran ('admin' atau 'ustazah')

$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$peran = $peran ?? 'admin';
$uid   = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

function usia($t) {
    if (!$t) return '-';
    return (new DateTime($t))->diff(new DateTime('today'))->y . ' th';
}

function tgl_id($t) {
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
}

// jalankan query dengan parameter
function santri_q($k, $sql, $tipe = '', $param = []) {
    $st = mysqli_prepare($k, $sql);
    if ($tipe !== '') { mysqli_stmt_bind_param($st, $tipe, ...$param); }
    mysqli_stmt_execute($st);
    return $st;
}

/* ---------- DATA PENDUKUNG ---------- */
$kolomNama = 'username';
$ada = [];
$cek = mysqli_query($k, "SHOW COLUMNS FROM users");
while ($r = mysqli_fetch_assoc($cek)) { $ada[] = $r['Field']; }
foreach (['nama_lengkap', 'nama', 'name', 'username'] as $c) {
    if (in_array($c, $ada, true)) { $kolomNama = $c; break; }
}

// semua kelas
$peta_kelas = [];
$res = mysqli_query($k, "SELECT id, nama FROM kelas ORDER BY id");
while ($r = mysqli_fetch_assoc($res)) { $peta_kelas[(int)$r['id']] = $r['nama']; }

// akun wali
$peta_wali = [];
$res = mysqli_query($k, "SELECT id, `$kolomNama` AS nama FROM users WHERE role = 'orang_tua' AND status = 'aktif' ORDER BY `$kolomNama`");
while ($r = mysqli_fetch_assoc($res)) { $peta_wali[(int)$r['id']] = $r['nama']; }

// kelas milik ustazah yang login (bisa lebih dari satu)
$kelas_saya = [];
if ($peran === 'ustazah') {
    $st = santri_q($k, "SELECT id FROM kelas WHERE id_ustazah = ? ORDER BY id", 'i', [$uid]);
    $hasil = mysqli_stmt_get_result($st);
    while ($r = $hasil->fetch_assoc()) { $kelas_saya[] = (int)$r['id']; }
}
$daftar_kelas_ustazah = implode(',', $kelas_saya);   // aman: isinya angka saja

// kelas yang boleh dipilih di form dan filter
$kelas_boleh = $peta_kelas;
if ($peran === 'ustazah') {
    $kelas_boleh = [];
    foreach ($kelas_saya as $kid) { $kelas_boleh[$kid] = $peta_kelas[$kid]; }
}

// hanya admin yang boleh menambah dan menghapus santri
$bisa_tambah_hapus = ($peran === 'admin');

// ustazah hanya boleh mengurus santri di kelas-kelasnya
function boleh_santri($k, $peran, $daftar, $id) {
    if ($peran === 'admin') return true;
    if ($daftar === '') return false;
    $st = santri_q($k, "SELECT id FROM santri WHERE id = ? AND id_kelas IN ($daftar)", 'i', [$id]);
    return (bool)mysqli_stmt_get_result($st)->fetch_assoc();
}

/* ---------- PROSES FORM ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $idp  = (int)($_POST['id'] ?? 0);
    $nm   = trim($_POST['nama'] ?? '');
    $pg   = trim($_POST['panggilan'] ?? '');
    $jk   = $_POST['jk'] ?? '';
    $tl   = trim($_POST['tgl_lahir'] ?? '');
    $wl   = trim($_POST['nama_wali'] ?? '');
    $stt  = ($_POST['status'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
    $ik   = (int)($_POST['id_kelas'] ?? 0);
    $iw   = (int)($_POST['id_wali'] ?? 0);

    if (!in_array($jk, ['L', 'P'])) $jk = null;
    if ($tl === '') $tl = null;

    // tambah dan hapus: khusus admin
    if (($aksi === 'tambah' || $aksi === 'hapus') && !$bisa_tambah_hapus) {
        header('Location: santri.php?gagal=izin'); exit;
    }

    if ($aksi === 'hapus') {
        santri_q($k, "DELETE FROM santri WHERE id = ?", 'i', [$idp]);
        header('Location: santri.php?ok=hapus'); exit;
    }

    if ($peran === 'ustazah' && $aksi === 'edit') {
        // ustazah tidak memindahkan kelas: pakai kelas yang sudah ada
        if (!boleh_santri($k, $peran, $daftar_kelas_ustazah, $idp)) { header('Location: santri.php'); exit; }
        $st = santri_q($k, "SELECT id_kelas FROM santri WHERE id = ?", 'i', [$idp]);
        $baris_lama = mysqli_stmt_get_result($st)->fetch_assoc();
        $ik = (int)($baris_lama['id_kelas'] ?? 0);
    }

    if (!isset($peta_kelas[$ik])) $ik = null;
    if (!isset($peta_wali[$iw]))  $iw = null;

    $jl = $ik ? $peta_kelas[$ik] : '';
    if ($wl === '' && $iw) $wl = $peta_wali[$iw];

    if ($nm === '') {
        header('Location: santri.php?gagal=1'); exit;
    }

    if ($aksi === 'tambah') {
        santri_q($k,
            "INSERT INTO santri (nama, panggilan, jk, tgl_lahir, jilid, nama_wali, status, id_kelas, id_wali, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            'sssssssii', [$nm, $pg, $jk, $tl, $jl, $wl, $stt, $ik, $iw]);
        header('Location: santri.php?ok=tambah'); exit;
    }

    if ($aksi === 'edit') {
        if (!boleh_santri($k, $peran, $daftar_kelas_ustazah, $idp)) { header('Location: santri.php'); exit; }
        santri_q($k,
            "UPDATE santri SET nama = ?, panggilan = ?, jk = ?, tgl_lahir = ?, jilid = ?, nama_wali = ?, status = ?, id_kelas = ?, id_wali = ? WHERE id = ?",
            'sssssssiii', [$nm, $pg, $jk, $tl, $jl, $wl, $stt, $ik, $iw, $idp]);
        header('Location: santri.php?ok=edit'); exit;
    }
}

/* ---------- TENTUKAN HALAMAN ---------- */
$mode = 'daftar';
if (isset($_GET['tambah'])) $mode = 'tambah';
if (isset($_GET['edit']))   $mode = 'edit';
// mode lihat lama dihapus, detail ditampilkan lewat modal

// ustazah tidak boleh membuka halaman tambah
if ($mode === 'tambah' && !$bisa_tambah_hapus) { header('Location: santri.php?gagal=izin'); exit; }

$data = null;
if ($mode === 'edit') {
    $idc = (int)($_GET['edit'] ?? 0);
    if (!boleh_santri($k, $peran, $daftar_kelas_ustazah, $idc)) { header('Location: santri.php'); exit; }
    $st = santri_q($k, "SELECT s.*, kl.nama AS nama_kelas FROM santri s LEFT JOIN kelas kl ON kl.id = s.id_kelas WHERE s.id = ?", 'i', [$idc]);
    $data = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!$data) { header('Location: santri.php'); exit; }
}

/* ---------- DATA DAFTAR ---------- */
$q  = trim($_GET['q'] ?? '');
$fk = (int)($_GET['kelas'] ?? 0);
if ($fk > 0 && !isset($kelas_boleh[$fk])) $fk = 0;   // filter hanya kelas yang boleh

// total dalam cakupan
if ($peran === 'ustazah') {
    $total = $daftar_kelas_ustazah === ''
        ? 0
        : mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM santri WHERE id_kelas IN ($daftar_kelas_ustazah)"))[0];
} else {
    $total = mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM santri"))[0];
}

$baris = [];
if ($mode === 'daftar' && !($peran === 'ustazah' && $daftar_kelas_ustazah === '')) {
    $where = []; $tipe = ''; $param = [];
    if ($fk > 0) {
        $where[] = "s.id_kelas = ?"; $tipe .= 'i'; $param[] = $fk;
    } elseif ($peran === 'ustazah') {
        $where[] = "s.id_kelas IN ($daftar_kelas_ustazah)";
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = "(s.nama LIKE ? OR s.panggilan LIKE ? OR s.nama_wali LIKE ?)";
        $tipe .= 'sss'; array_push($param, $like, $like, $like);
    }
    $sql = "SELECT s.*, kl.nama AS nama_kelas FROM santri s LEFT JOIN kelas kl ON kl.id = s.id_kelas";
    if ($where) $sql .= " WHERE " . implode(' AND ', $where);
    $sql .= " ORDER BY s.nama ASC";
    $st = santri_q($k, $sql, $tipe, $param);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
}
$n_aktif = 0;
foreach ($baris as $r) { if (($r['status'] ?? 'Aktif') === 'Aktif') $n_aktif++; }

$halaman = 'santri';
$judul   = 'Santri';
require_once $header;

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$subjudul   = ['daftar' => 'Santri', 'tambah' => 'Santri &rsaquo; Tambah', 'edit' => 'Santri &rsaquo; Edit'][$mode];
$judulbesar = ['daftar' => 'Data Santri', 'tambah' => 'Tambah Santri', 'edit' => 'Edit Santri'][$mode];
$info_kelas = '';
if ($peran === 'ustazah' && $kelas_saya) {
    $nama_kelas_saya = [];
    foreach ($kelas_saya as $kid) { $nama_kelas_saya[] = $peta_kelas[$kid]; }
    $info_kelas = ' &middot; Kelas ' . implode(', ', $nama_kelas_saya);
}
?>

<!-- judul sudah ditampilkan dari header, jadi blok judul dobel dihapus -->

<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Data santri berhasil disimpan.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === 'izin'): ?>
    <div class="alert alert-danger">Menambah atau menghapus santri hanya bisa dilakukan admin.</div>
<?php elseif (isset($_GET['gagal'])): ?>
    <div class="alert alert-danger">Nama santri wajib diisi.</div>
<?php endif; ?>

<?php if ($peran === 'ustazah' && !$kelas_saya): ?>
    <div class="alert alert-warning">Kamu belum ditugaskan ke kelas mana pun. Silakan hubungi admin.</div>
<?php elseif ($mode === 'daftar'): ?>

    <div class="card">
        <div class="card-body">
            <!-- toolbar: pencarian + filter di kiri, tombol tambah di kanan -->
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    <!-- input cari dengan ikon kaca pembesar -->
                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" value="<?= $h($q) ?>" class="form-control" placeholder="Cari nama / wali...">
                    </div>
                    <?php if (count($kelas_boleh) > 1 || $peran === 'admin'): ?>
                        <!-- filter kelas (opsional) -->
                        <select name="kelas" class="form-select" style="width:auto; min-width:160px; max-width:100%;">
                            <option value="0"><?= $peran === 'admin' ? 'Semua kelas' : 'Semua kelasku' ?></option>
                            <?php foreach ($kelas_boleh as $kid => $knama): ?>
                                <option value="<?= $kid ?>" <?= $fk === $kid ? 'selected' : '' ?>><?= $h($knama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <button class="btn btn-navy">Cari</button>
                    <?php if ($q !== '' || $fk > 0): ?>
                        <a href="santri.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
                <?php if ($bisa_tambah_hapus): ?>
                    <!-- tombol tambah di sisi kanan -->
                    <a href="santri.php?tambah=1" class="btn btn-emas"><i class="bi bi-plus-lg me-1"></i>Tambah Santri</a>
                <?php endif; ?>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Status</th>
                            <th>Nama Santri</th>
                            <th>Panggilan</th>
                            <th>L/P</th>
                            <th>Usia</th>
                            <th>Kelas</th>
                            <th>Nama Wali</th>
                            <th style="width:110px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($baris) === 0): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($baris as $i => $r): $aktif = (($r['status'] ?? 'Aktif') === 'Aktif'); ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><span class="badge text-bg-<?= $aktif ? 'success' : 'secondary' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td><?= $h($r['nama']) ?></td>
                            <td><?= $h($r['panggilan'] ?? '') ?></td>
                            <td><?= $h($r['jk'] ?? '') ?></td>
                            <td><?= usia($r['tgl_lahir'] ?? null) ?></td>
                            <td><?= $r['nama_kelas'] ? $h($r['nama_kelas']) : '<span class="text-muted">-</span>' ?></td>
                            <td><?= $h($r['nama_wali']) ?></td>
                            <td>
                                <!-- tombol detail: 1 modal umum, isi diisi dari atribut data-* -->
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalDetailSantri"
                                    data-nama="<?= $h($r['nama']) ?>"
                                    data-status="<?= (($r['status'] ?? 'Aktif') === 'Aktif') ? 'Aktif' : 'Nonaktif' ?>"
                                    data-status-warna="<?= (($r['status'] ?? 'Aktif') === 'Aktif') ? 'success' : 'secondary' ?>"
                                    data-panggilan="<?= $h($r['panggilan'] ?? '') ?: '-' ?>"
                                    data-jk="<?= ($r['jk'] ?? '') === 'L' ? 'Laki-laki' : (($r['jk'] ?? '') === 'P' ? 'Perempuan' : '-') ?>"
                                    data-tgl-lahir="<?= !empty($r['tgl_lahir']) ? $h(tgl_id($r['tgl_lahir'])) : '-' ?>"
                                    data-usia="<?= $h(usia($r['tgl_lahir'] ?? null)) ?>"
                                    data-kelas="<?= $h($r['nama_kelas'] ?? '') ?: '-' ?>"
                                    data-wali="<?= $h($r['nama_wali']) ?: '-' ?>"
                                    data-akun-wali="<?= (!empty($r['id_wali']) && isset($peta_wali[(int)$r['id_wali']])) ? $h($peta_wali[(int)$r['id_wali']]) : 'Belum dihubungkan' ?>"
                                    data-edit="santri.php?edit=<?= (int)$r['id'] ?>"
                                    data-id="<?= (int)$r['id'] ?>">
                                    <i class="bi bi-eye me-1"></i>Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-muted small">
                <?php if ($q === '' && $fk === 0): ?>
                    Ditampilkan <b><?= count($baris) ?></b> data
                <?php else: ?>
                    Ditemukan <b><?= count($baris) ?></b> data dari total <?= $total ?> data
                <?php endif; ?>
                (Aktif <?= $n_aktif ?>, Nonaktif <?= count($baris) - $n_aktif ?>).
            </div>
        </div>
    </div>

    <!-- satu modal saja, isinya diisi lewat JS dari atribut data-* tombol -->
    <div class="modal fade" id="modalDetailSantri" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Santri</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <!-- tabel dua kolom tanpa garis (label abu, nilai di kanan) -->
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr><td class="text-muted" style="width:35%;">Nama</td><td id="dsNama">-</td></tr>
                            <tr><td class="text-muted">Status</td><td><span id="dsStatus" class="badge text-bg-secondary">-</span></td></tr>
                            <tr><td class="text-muted">Panggilan</td><td id="dsPanggilan">-</td></tr>
                            <tr><td class="text-muted">Jenis kelamin</td><td id="dsJk">-</td></tr>
                            <tr><td class="text-muted">Tanggal lahir</td><td id="dsTgl">-</td></tr>
                            <tr><td class="text-muted">Usia</td><td id="dsUsia">-</td></tr>
                            <tr><td class="text-muted">Kelas</td><td id="dsKelas">-</td></tr>
                            <tr><td class="text-muted">Nama wali</td><td id="dsWali">-</td></tr>
                            <tr><td class="text-muted">Akun wali</td><td id="dsAkunWali">-</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    <?php if ($bisa_tambah_hapus): ?>
                        <!-- form hapus: id diisi lewat JS -->
                        <form method="post" id="dsFormHapus" class="d-inline" onsubmit="return confirm('Yakin hapus data santri ini?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" id="dsHapusId" value="">
                            <button class="btn btn-outline-danger">Hapus</button>
                        </form>
                    <?php endif; ?>
                    <a href="#" id="dsEditLink" class="btn btn-navy">Edit</a>
                </div>
            </div>
        </div>
    </div>

    <!-- script kecil: isi modal detail dari data-* tombol yang diklik -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('modalDetailSantri');
        if (!modal) return;
        modal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget; // tombol Detail yang diklik
            if (!btn) return;
            // isi teks detail
            document.getElementById('dsNama').textContent = btn.getAttribute('data-nama') || '-';
            document.getElementById('dsPanggilan').textContent = btn.getAttribute('data-panggilan') || '-';
            document.getElementById('dsJk').textContent = btn.getAttribute('data-jk') || '-';
            document.getElementById('dsTgl').textContent = btn.getAttribute('data-tgl-lahir') || '-';
            document.getElementById('dsUsia').textContent = btn.getAttribute('data-usia') || '-';
            document.getElementById('dsKelas').textContent = btn.getAttribute('data-kelas') || '-';
            document.getElementById('dsWali').textContent = btn.getAttribute('data-wali') || '-';
            document.getElementById('dsAkunWali').textContent = btn.getAttribute('data-akun-wali') || '-';
            // status pakai badge
            var st = document.getElementById('dsStatus');
            st.textContent = btn.getAttribute('data-status') || '-';
            st.className = 'badge text-bg-' + (btn.getAttribute('data-status-warna') || 'secondary');
            // link edit & id hapus
            document.getElementById('dsEditLink').setAttribute('href', btn.getAttribute('data-edit') || '#');
            var hid = document.getElementById('dsHapusId');
            if (hid) hid.value = btn.getAttribute('data-id') || '';
        });
    });
    </script>
<?php elseif ($mode === 'tambah' || $mode === 'edit'): ?>

    <?php
    $jk_skrg = $data['jk'] ?? '';
    $st_skrg = $data['status'] ?? 'Aktif';
    $kl_skrg = (int)($data['id_kelas'] ?? 0);
    $wl_skrg = (int)($data['id_wali'] ?? 0);
    ?>
    <div class="card shadow-sm border-0" style="max-width:980px">
        <div class="card-body p-4">
            <form method="post">
                <input type="hidden" name="aksi" value="<?= $mode ?>">
                <?php if ($mode === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama santri</label>
                        <input type="text" name="nama" class="form-control" required value="<?= $h($data['nama'] ?? '') ?>" placeholder="Nama lengkap">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Aktif" <?= $st_skrg === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="Nonaktif" <?= $st_skrg === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Panggilan</label>
                        <input type="text" name="panggilan" class="form-control" value="<?= $h($data['panggilan'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jenis kelamin</label>
                        <select name="jk" class="form-select">
                            <option value="">- Pilih -</option>
                            <option value="L" <?= $jk_skrg === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= $jk_skrg === 'P' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal lahir</label>
                        <input type="date" name="tgl_lahir" class="form-control" value="<?= $h($data['tgl_lahir'] ?? '') ?>">
                        <div class="form-text">Usia dihitung otomatis.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kelas</label>
                        <?php if ($peran === 'admin'): ?>
                            <select name="id_kelas" class="form-select">
                                <option value="">- Pilih kelas -</option>
                                <?php foreach ($peta_kelas as $kid => $knama): ?>
                                    <option value="<?= $kid ?>" <?= $kl_skrg === $kid ? 'selected' : '' ?>><?= $h($knama) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Mengubah kelas = memindahkan santri (naik jilid).</div>
                        <?php else: ?>
                            <input type="text" class="form-control" value="<?= $h($peta_kelas[$kl_skrg] ?? '') ?>" disabled>
                            <div class="form-text">Kelas dikunci. Pemindahan kelas dilakukan admin.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Akun wali</label>
                        <select name="id_wali" class="form-select">
                            <option value="">- Belum dihubungkan -</option>
                            <?php foreach ($peta_wali as $wid => $wnama): ?>
                                <option value="<?= $wid ?>" <?= $wl_skrg === $wid ? 'selected' : '' ?>><?= $h($wnama) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Supaya wali bisa memantau anaknya.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Nama wali</label>
                        <input type="text" name="nama_wali" class="form-control" value="<?= $h($data['nama_wali'] ?? '') ?>" placeholder="Kosongkan = ikut nama akun wali">
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-warning fw-semibold px-4">Simpan</button>
                    <a href="santri.php" class="btn btn-outline-secondary px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php endif; ?>

<?php require_once $footer; ?>
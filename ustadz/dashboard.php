<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('ustazah');

$db = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $db = $v; break; }
}
if (!$db) { die('Koneksi database tidak ditemukan.'); }

$e   = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$uid = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

// ubah tanggal jadi "08 Des 2026"
$bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$tgl = function ($t) use ($bln) {
    if (!$t) return '-';
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
};
// hitung usia dari tanggal lahir
$usia = function ($t) {
    if (!$t) return '-';
    return (new DateTime($t))->diff(new DateTime('today'))->y . ' th';
};

/* ---------- KELAS YANG DIAMPU (boleh lebih dari satu) ---------- */
$kelas = [];   // id => nama
$st = $db->prepare("SELECT id, nama FROM kelas WHERE id_ustazah = ? ORDER BY id");
$st->bind_param('i', $uid);
$st->execute();
$hasil = $st->get_result();
while ($r = $hasil->fetch_assoc()) { $kelas[(int)$r['id']] = $r['nama']; }
$st->close();
$csv_kelas = $kelas ? implode(',', array_keys($kelas)) : '0';   // daftar id kelas, aman karena angka semua

/* ---------- SANTRI TIAP KELAS ---------- */
$santri_per_kelas = [];
$n_aktif = 0;
$n_nonaktif = 0;
foreach ($kelas as $kid => $knama) {
    $st = $db->prepare("SELECT nama, panggilan, jk, tgl_lahir, status, nama_wali
                        FROM santri WHERE id_kelas = ? ORDER BY nama");
    $st->bind_param('i', $kid);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    $santri_per_kelas[$kid] = $rows;
    foreach ($rows as $s) {
        if (($s['status'] ?? 'Aktif') === 'Aktif') $n_aktif++; else $n_nonaktif++;
    }
}
$n_santri = $n_aktif + $n_nonaktif;

/* ---------- AGENDA DAN PENGUMUMAN ---------- */
$agenda = [];
$res = $db->query("SELECT judul, tanggal FROM agenda WHERE tanggal >= CURDATE() ORDER BY tanggal ASC LIMIT 3");
if ($res) { $agenda = $res->fetch_all(MYSQLI_ASSOC); }
$n_agenda = 0;
$res = $db->query("SELECT COUNT(*) FROM agenda WHERE tanggal >= CURDATE()");
if ($res) { $n_agenda = (int)$res->fetch_row()[0]; }

// cari nama kolom tanggal di tabel pengumuman
$kolomTgl = null;
$kolomP = [];
$cek = $db->query("SHOW COLUMNS FROM pengumuman");
while ($cek && $r = $cek->fetch_assoc()) { $kolomP[] = $r['Field']; }
foreach (['created_at', 'tanggal'] as $c) {
    if (in_array($c, $kolomP, true)) { $kolomTgl = $c; break; }
}
// pengumuman yang boleh dilihat: umum, untuk kelasnya, atau buatannya sendiri
$boleh = "(p.id_kelas IS NULL OR p.id_kelas IN ($csv_kelas) OR p.dibuat_oleh = $uid)";
$pengumuman = [];
$n_pengumuman = 0;
if ($kolomTgl) {
    $res = $db->query("SELECT p.judul, p.`$kolomTgl` AS tgl, kl.nama AS nama_kelas
                       FROM pengumuman p
                       LEFT JOIN kelas kl ON kl.id = p.id_kelas
                       WHERE $boleh
                       ORDER BY p.`$kolomTgl` DESC LIMIT 3");
    if ($res) { $pengumuman = $res->fetch_all(MYSQLI_ASSOC); }
    // jumlah pengumuman 7 hari terakhir
    $res = $db->query("SELECT COUNT(*) FROM pengumuman p
                       WHERE $boleh AND p.`$kolomTgl` >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    if ($res) { $n_pengumuman = (int)$res->fetch_row()[0]; }
}

$judul   = 'Dashboard';
$halaman = 'dashboard';
include '../includes/user_header.php';

// fungsi bantu: gambar satu kotak angka (komponen info-box bawaan AdminLTE)
// h-100 supaya ketiga kotak sama tinggi
function kotak_u($ikon, $kelasWarna, $teks, $angka, $ket = '') {
    echo '<div class="col-md-4"><div class="info-box h-100 mb-0">';
    echo '<span class="info-box-icon ' . $kelasWarna . ' shadow-sm"><i class="bi ' . $ikon . '"></i></span>';
    echo '<div class="info-box-content"><span class="info-box-text">' . $teks . '</span>';
    echo '<span class="info-box-number">' . (int)$angka . '</span>';
    if ($ket !== '') echo '<small class="text-muted">' . $ket . '</small>';
    echo '</div></div></div>';
}
?>

<!-- SAPAAN -->
<div class="mb-3">
    <div class="fs-5 fw-semibold">Selamat datang, <?= $e($_SESSION['nama'] ?? 'Ustazah') ?></div>
    <?php if ($kelas): ?>
        <div class="text-muted">Kamu mengampu kelas:
            <?php foreach ($kelas as $kid => $knama): ?>
                <span class="badge text-bg-warning"><?= $e($knama) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$kelas): ?>
    <div class="callout callout-warning">Kamu belum ditugaskan ke kelas mana pun. Silakan hubungi admin TPQ.</div>
<?php endif; ?>

<!-- 3 KOTAK ANGKA -->
<div class="row g-3 mb-3">
    <?php kotak_u('bi-people-fill',         'ikon-navy', 'Santri di kelasku',          $n_santri, $n_aktif . ' aktif &middot; ' . $n_nonaktif . ' nonaktif'); ?>
    <?php kotak_u('bi-calendar-event-fill', 'ikon-emas', 'Agenda mendatang',           $n_agenda); ?>
    <?php kotak_u('bi-megaphone-fill',      'ikon-biru', 'Pengumuman 7 hari terakhir', $n_pengumuman); ?>
</div>

<!-- TABEL SANTRI: SATU KARTU PER KELAS -->
<?php foreach ($kelas as $kid => $knama): $rows = $santri_per_kelas[$kid]; ?>
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Santri kelas <?= $e($knama) ?> <span class="text-muted small">(<?= count($rows) ?>)</span></h3>
        <div class="card-tools"><a href="santri.php?kelas=<?= $kid ?>" class="small">Kelola santri</a></div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama</th>
                        <th>L/P</th>
                        <th>Usia</th>
                        <th>Status</th>
                        <th>Nama Wali</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada santri di kelas ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $i => $s): $aktif = (($s['status'] ?? 'Aktif') === 'Aktif'); ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= $e($s['nama']) ?><?= !empty($s['panggilan']) ? ' <small class="text-muted">(' . $e($s['panggilan']) . ')</small>' : '' ?></td>
                        <td><?= $e($s['jk'] ?? '') ?></td>
                        <td><?= $usia($s['tgl_lahir'] ?? null) ?></td>
                        <td><span class="badge text-bg-<?= $aktif ? 'success' : 'secondary' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td><?= $e($s['nama_wali']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- AGENDA DAN PENGUMUMAN -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <h3 class="card-title">Agenda terdekat</h3>
                <div class="card-tools"><a href="agenda.php" class="small">Lihat semua</a></div>
            </div>
            <div class="card-body">
                <?php if (!$agenda): ?><div class="text-muted small">Belum ada agenda mendatang.</div><?php endif; ?>
                <?php foreach ($agenda as $g): ?>
                    <div class="py-2 border-bottom">
                        <span class="text-muted me-2"><?= $tgl($g['tanggal']) ?></span><?= $e($g['judul']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <h3 class="card-title">Pengumuman terbaru</h3>
                <div class="card-tools"><a href="pengumuman.php" class="small">Lihat semua</a></div>
            </div>
            <div class="card-body">
                <?php if (!$pengumuman): ?><div class="text-muted small">Belum ada pengumuman.</div><?php endif; ?>
                <?php foreach ($pengumuman as $p): ?>
                    <div class="py-2 border-bottom">
                        <span class="text-muted me-2"><?= $tgl($p['tgl']) ?></span><?= $e($p['judul']) ?>
                        <?php if (!empty($p['nama_kelas'])): ?>
                            <span class="badge text-bg-secondary">Kelas <?= $e($p['nama_kelas']) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Semua</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/user_footer.php'; ?>
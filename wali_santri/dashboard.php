<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('orang_tua');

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

// cari nama kolom nama di tabel users (nama_lengkap / nama / name / username)
$kolomNama = 'username';
$ada = [];
$cek = $db->query("SHOW COLUMNS FROM users");
while ($r = $cek->fetch_assoc()) { $ada[] = $r['Field']; }
foreach (['nama_lengkap', 'nama', 'name', 'username'] as $c) {
    if (in_array($c, $ada, true)) { $kolomNama = $c; break; }
}

// nama wali yang login
$namaWali = 'Bapak/Ibu';
$st = $db->prepare("SELECT `$kolomNama` FROM users WHERE id = ?");
$st->bind_param('i', $uid);
$st->execute();
$st->bind_result($nw);
if ($st->fetch() && $nw) { $namaWali = $nw; }
$st->close();

// anak-anak milik wali ini (satu wali bisa punya banyak anak, dihubungkan lewat santri.id_wali)
$st = $db->prepare("SELECT s.id, s.nama, s.panggilan, s.status, kl.nama AS kelas, u.`$kolomNama` AS pengampu
                    FROM santri s
                    LEFT JOIN kelas kl ON kl.id = s.id_kelas
                    LEFT JOIN users u ON u.id = kl.id_ustazah
                    WHERE s.id_wali = ?
                    ORDER BY s.nama");
$st->bind_param('i', $uid);
$st->execute();
$anak = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();

// riwayat kenaikan jilid tiap anak
$riwayat = [];
foreach ($anak as $a) {
    $st = $db->prepare("SELECT n.tanggal, n.hasil_tes, n.catatan, kd.nama AS dari, kk.nama AS ke
                        FROM kenaikan n
                        LEFT JOIN kelas kd ON kd.id = n.dari_kelas
                        LEFT JOIN kelas kk ON kk.id = n.ke_kelas
                        WHERE n.id_santri = ?
                        ORDER BY n.tanggal DESC, n.id DESC");
    $st->bind_param('i', $a['id']);
    $st->execute();
    $riwayat[$a['id']] = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

// agenda terdekat
$agenda = [];
$res = $db->query("SELECT judul, tanggal FROM agenda WHERE tanggal >= CURDATE() ORDER BY tanggal ASC LIMIT 3");
if ($res) { $agenda = $res->fetch_all(MYSQLI_ASSOC); }

// pengumuman terbaru: umum + kelas anak-anak wali ini
$kolomTgl = null;
$cek = $db->query("SHOW COLUMNS FROM pengumuman");
$kolomP = [];
while ($r = $cek->fetch_assoc()) { $kolomP[] = $r['Field']; }
foreach (['created_at', 'tanggal'] as $c) {
    if (in_array($c, $kolomP, true)) { $kolomTgl = $c; break; }
}
$pengumuman = [];
if ($kolomTgl) {
    // subquery: ambil kelas tempat anak-anak wali ini berada
    $res = $db->query("SELECT p.judul, p.`$kolomTgl` AS tgl, kl.nama AS nama_kelas
                       FROM pengumuman p
                       LEFT JOIN kelas kl ON kl.id = p.id_kelas
                       WHERE p.id_kelas IS NULL
                          OR p.id_kelas IN (SELECT id_kelas FROM santri WHERE id_wali = $uid AND id_kelas IS NOT NULL)
                       ORDER BY p.`$kolomTgl` DESC LIMIT 3");
    if ($res) { $pengumuman = $res->fetch_all(MYSQLI_ASSOC); }
}

$judul   = 'Dashboard';
$halaman = 'dashboard';
include '../includes/user_header.php';
?>

<!-- SAPAAN -->
<div class="mb-3">
    <div class="fs-5 fw-semibold">Assalamu'alaikum, <?= $e($namaWali) ?></div>
    <div class="text-muted">Pantau perkembangan putra-putri Anda di TPQ.</div>
</div>

<!-- ANAK SAYA -->
<?php if (!$anak): ?>
    <div class="callout callout-warning">Belum ada anak yang dihubungkan dengan akun Anda. Silakan hubungi admin TPQ.</div>
<?php endif; ?>

<!-- satu kartu per anak -->
<div class="row g-3 mb-3">
<?php foreach ($anak as $a):
    $aktif = (($a['status'] ?? 'Aktif') === 'Aktif');
    $riw   = $riwayat[$a['id']] ?? [];
    $akhir = $riw[0] ?? null;   // catatan kenaikan paling baru
?>
    <div class="col-lg-6">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <h3 class="card-title"><?= $e($a['nama']) ?>
                    <?php if (!empty($a['panggilan'])): ?><small class="text-muted">(<?= $e($a['panggilan']) ?>)</small><?php endif; ?>
                </h3>
            </div>
            <div class="card-body">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <!-- lingkaran berisi huruf pertama nama anak -->
                    <div class="rounded-circle d-flex align-items-center justify-content-center fs-3 text-white flex-shrink-0"
                         style="width:56px;height:56px;background:#192338">
                        <?= $e(mb_strtoupper(mb_substr($a['nama'], 0, 1))) ?>
                    </div>
                    <div>
                        <span class="badge text-bg-warning"><?= $e($a['kelas'] ?: 'Belum ada kelas') ?></span>
                        <span class="badge text-bg-<?= $aktif ? 'success' : 'secondary' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span>
                        <div class="small text-muted mt-1">Ustazah pengampu: <b><?= $e($a['pengampu'] ?: '-') ?></b></div>
                    </div>
                </div>

                <hr>
                <div class="small text-muted mb-1">Catatan kenaikan terakhir</div>
                <?php if ($akhir): ?>
                    <div>
                        <b><?= $e($akhir['dari'] ?? '-') ?> &rarr; <?= $e($akhir['ke'] ?? '-') ?></b>
                        <span class="badge text-bg-<?= $akhir['hasil_tes'] === 'Belum lulus' ? 'secondary' : 'success' ?>"><?= $e($akhir['hasil_tes']) ?></span>
                        <div class="small text-muted"><?= $tgl($akhir['tanggal']) ?></div>
                    </div>
                    <?php if (!empty($akhir['catatan'])): ?>
                        <div class="callout callout-warning mb-0">
                            <?= nl2br($e($akhir['catatan'])) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-muted">Belum ada catatan kenaikan jilid.</div>
                <?php endif; ?>

                <!-- riwayat lengkap, bisa dibuka/ditutup (tag details, tanpa JavaScript) -->
                <?php if (count($riw) > 0): ?>
                    <details class="mt-3">
                        <summary class="fw-semibold" style="cursor:pointer">Lihat semua riwayat (<?= count($riw) ?>)</summary>
                        <div class="mt-3">
                        <?php foreach ($riw as $r): ?>
                            <div class="mb-3 ps-3 border-start border-3">
                                <b><?= $e($r['dari'] ?? '-') ?> &rarr; <?= $e($r['ke'] ?? '-') ?></b>
                                <span class="badge text-bg-<?= $r['hasil_tes'] === 'Belum lulus' ? 'secondary' : 'success' ?>"><?= $e($r['hasil_tes']) ?></span>
                                <div class="small text-muted"><?= $tgl($r['tanggal']) ?></div>
                                <?php if (!empty($r['catatan'])): ?>
                                    <div class="small"><?= nl2br($e($r['catatan'])) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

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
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

// ubah tanggal jadi "08 Des 2026"
$bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$tgl = function ($t) use ($bln) {
    if (!$t) return '-';
    $x = strtotime($t);
    return date('d', $x) . ' ' . $bln[(int)date('n', $x)] . ' ' . date('Y', $x);
};

// jalankan query COUNT dan kembalikan angkanya
$hitung = function ($sql) use ($db) {
    $res = $db->query($sql);
    return $res ? (int)$res->fetch_row()[0] : 0;
};

/* ---------- 4 KOTAK ANGKA ---------- */
$n_santri   = $hitung("SELECT COUNT(*) FROM santri WHERE status = 'Aktif'");
$n_pengajar = $hitung("SELECT COUNT(*) FROM pengajar");
$n_agenda   = $hitung("SELECT COUNT(*) FROM agenda WHERE tanggal >= CURDATE()");
$n_pending  = $hitung("SELECT COUNT(*) FROM users WHERE status = 'pending'");

/* ---------- GRAFIK BATANG: SANTRI PER KELAS ---------- */
// LEFT JOIN supaya kelas yang belum punya santri tetap muncul (jumlahnya 0)
$label_kelas = [];
$data_kelas  = [];
$res = $db->query("SELECT k.nama, COUNT(s.id) AS jml
                   FROM kelas k
                   LEFT JOIN santri s ON s.id_kelas = k.id AND s.status = 'Aktif'
                   GROUP BY k.id, k.nama
                   ORDER BY k.id");
while ($res && $r = $res->fetch_assoc()) {
    $label_kelas[] = $r['nama'];
    $data_kelas[]  = (int)$r['jml'];
}

/* ---------- GRAFIK DONAT: LAKI-LAKI DAN PEREMPUAN ---------- */
$n_l = $hitung("SELECT COUNT(*) FROM santri WHERE status = 'Aktif' AND jk = 'L'");
$n_p = $hitung("SELECT COUNT(*) FROM santri WHERE status = 'Aktif' AND jk = 'P'");
$n_x = max(0, $n_santri - $n_l - $n_p);   // yang jenis kelaminnya belum diisi

/* ---------- PERLU DILENGKAPI ---------- */
// data yang masih kurang: [teks, jumlah, halaman tujuan]
$lengkapi = [
    ['Santri belum punya kelas',          $hitung("SELECT COUNT(*) FROM santri WHERE status = 'Aktif' AND id_kelas IS NULL"), 'santri.php'],
    ['Santri belum terhubung ke wali',    $hitung("SELECT COUNT(*) FROM santri WHERE status = 'Aktif' AND id_wali IS NULL"),  'santri.php'],
    ['Santri belum diisi tanggal lahir',  $hitung("SELECT COUNT(*) FROM santri WHERE status = 'Aktif' AND tgl_lahir IS NULL"), 'santri.php'],
    ['Kelas belum punya ustazah',         $hitung("SELECT COUNT(*) FROM kelas WHERE id_ustazah IS NULL"),                      'kelas.php'],
];
$total_kurang = 0;
foreach ($lengkapi as $l) { $total_kurang += $l[1]; }

/* ---------- AGENDA TERDEKAT ---------- */
$agenda = [];
$res = $db->query("SELECT judul, tanggal FROM agenda WHERE tanggal >= CURDATE() ORDER BY tanggal ASC LIMIT 3");
if ($res) { $agenda = $res->fetch_all(MYSQLI_ASSOC); }

/* ---------- PENGUMUMAN TERBARU (admin melihat semua, lengkap dengan tujuan) ---------- */
// cari nama kolom tanggal di tabel pengumuman (created_at atau tanggal)
$kolomTgl = null;
$kolomP = [];
$cek = $db->query("SHOW COLUMNS FROM pengumuman");
while ($cek && $r = $cek->fetch_assoc()) { $kolomP[] = $r['Field']; }
foreach (['created_at', 'tanggal'] as $c) {
    if (in_array($c, $kolomP, true)) { $kolomTgl = $c; break; }
}
$pengumuman = [];
if ($kolomTgl) {
    $res = $db->query("SELECT p.judul, p.`$kolomTgl` AS tgl, kl.nama AS nama_kelas
                       FROM pengumuman p
                       LEFT JOIN kelas kl ON kl.id = p.id_kelas
                       ORDER BY p.`$kolomTgl` DESC LIMIT 3");
    if ($res) { $pengumuman = $res->fetch_all(MYSQLI_ASSOC); }
}

$judul   = 'Dashboard';
$halaman = 'dashboard';
include '../includes/admin_header.php';

// fungsi bantu: gambar satu kotak angka (komponen info-box bawaan AdminLTE)
function kotak($ikon, $kelasWarna, $teks, $angka) {
    echo '<div class="col-6 col-lg-3"><div class="info-box">';
    echo '<span class="info-box-icon ' . $kelasWarna . ' shadow-sm"><i class="bi ' . $ikon . '"></i></span>';
    echo '<div class="info-box-content"><span class="info-box-text">' . $teks . '</span>';
    echo '<span class="info-box-number">' . (int)$angka . '</span></div>';
    echo '</div></div>';
}
?>

<!-- RINGKASAN ATAS -->
<div class="card border-0 mb-3" style="background:linear-gradient(135deg,#192338 0%, #31487A 100%); color:#fff; border-radius:16px;">
    <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center gap-3">
        <div class="me-auto">
            <div class="fw-semibold fs-5">Ringkasan TPQ Al-Ikhlas</div>
            <div style="color:#D6DEEA;">Pantau data utama, agenda, dan hal yang perlu dilengkapi.</div>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2 ms-auto text-nowrap">
            <a href="santri.php?tambah=1" class="btn btn-sm btn-light fw-semibold"><i class="bi bi-plus-lg me-1"></i>Santri</a>
            <a href="pengumuman.php?tambah=1" class="btn btn-sm btn-outline-light fw-semibold"><i class="bi bi-megaphone me-1"></i>Pengumuman</a>
        </div>
    </div>
</div>

<!-- 4 KOTAK ANGKA -->
<div class="row g-3 mb-1">
    <?php kotak('bi-people-fill',         'ikon-navy',  'Santri aktif',             $n_santri); ?>
    <?php kotak('bi-person-badge-fill',   'ikon-biru',  'Ustaz/Ustazah',            $n_pengajar); ?>
    <?php kotak('bi-calendar-event-fill', 'ikon-emas',  'Agenda mendatang',         $n_agenda); ?>
    <?php kotak('bi-bell-fill',           'ikon-merah', 'Akun menunggu verifikasi', $n_pending); ?>
</div>

<!-- DUA GRAFIK (digambar oleh Chart.js di bagian skrip bawah) -->
<!-- g-3 = jarak antar kolom, mb-3 = jarak ke baris di bawahnya -->
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100 mb-0">
            <div class="card-header"><h3 class="card-title">Jumlah santri per kelas</h3></div>
            <div class="card-body">
                <?php if (!$label_kelas): ?>
                    <div class="text-muted small">Belum ada data kelas.</div>
                <?php else: ?>
                    <div style="position:relative;height:<?= max(220, count($label_kelas) * 34) ?>px">
                        <canvas id="grafikKelas"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100 mb-0">
            <div class="card-header"><h3 class="card-title">Laki-laki dan Perempuan</h3></div>
            <div class="card-body">
                <?php if ($n_santri === 0): ?>
                    <div class="text-muted small">Belum ada santri aktif.</div>
                <?php else: ?>
                    <div style="position:relative;height:240px">
                        <canvas id="grafikJk"></canvas>
                    </div>
                    <?php if ($n_x > 0): ?>
                        <div class="text-muted small mt-2"><?= $n_x ?> santri belum diisi jenis kelaminnya.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- PERLU DILENGKAPI, AGENDA, PENGUMUMAN -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100 mb-0">
            <div class="card-header"><h3 class="card-title">Perlu dilengkapi</h3></div>
            <div class="card-body">
                <?php if ($total_kurang === 0): ?>
                    <div class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Semua data sudah lengkap.</div>
                <?php else: ?>
                    <?php foreach ($lengkapi as $l): ?>
                        <a href="<?= $l[2] ?>" class="d-flex justify-content-between align-items-center py-2 border-bottom text-decoration-none text-body">
                            <span><?= $e($l[0]) ?></span>
                            <span class="badge <?= $l[1] > 0 ? 'text-bg-warning' : 'text-bg-light' ?>"><?= (int)$l[1] ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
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
    <div class="col-lg-4">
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

<!-- banner akun menunggu verifikasi (hanya muncul kalau ada) -->
<?php if ($n_pending > 0): ?>
    <div class="callout callout-warning">
        <b><?= $n_pending ?> akun</b> menunggu verifikasi.
        <a href="akun.php" class="btn btn-warning btn-sm ms-2">Verifikasi sekarang</a>
    </div>
<?php endif; ?>

<!-- Chart.js: pustaka JavaScript untuk menggambar grafik -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    // grafik batang: data dari PHP dikirim ke JavaScript lewat json_encode
    var elKelas = document.getElementById('grafikKelas');
    if (elKelas) {
        new Chart(elKelas, {
            type: 'bar',
            data: {
                labels: <?= json_encode($label_kelas) ?>,
                datasets: [{
                    label: 'Santri aktif',
                    data: <?= json_encode($data_kelas) ?>,
                    backgroundColor: '#31487A',
                    borderRadius: 4
                }]
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    // grafik donat laki-laki / perempuan
    var elJk = document.getElementById('grafikJk');
    if (elJk) {
        new Chart(elJk, {
            type: 'doughnut',
            data: {
                labels: ['Laki-laki', 'Perempuan', 'Belum diisi'],
                datasets: [{
                    data: [<?= $n_l ?>, <?= $n_p ?>, <?= $n_x ?>],
                    backgroundColor: ['#31487A', '#C9A66B', '#CBD2E0']
                }]
            },
            options: {
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
})();
</script>

<?php include '../includes/admin_footer.php'; ?>
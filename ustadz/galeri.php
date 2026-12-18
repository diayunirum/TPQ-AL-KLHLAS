<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('ustazah');

$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

// deteksi nama kolom galeri
$kolom = [];
$rc = mysqli_query($k, "SHOW COLUMNS FROM galeri");
while ($c = mysqli_fetch_assoc($rc)) { $kolom[] = $c['Field']; }
$pilih = function ($kandidat) use ($kolom) {
    foreach ($kandidat as $x) if (in_array($x, $kolom)) return $x;
    return null;
};
$kol_foto  = $pilih(['foto', 'gambar', 'file', 'nama_file', 'image']);
$kol_judul = $pilih(['judul', 'caption', 'keterangan', 'nama', 'deskripsi']);
$kol_urut  = $pilih(['created_at', 'tanggal', 'id']);

// pencarian (sama seperti halaman galeri lainnya)
$q     = trim($_GET['q'] ?? '');
$total = (int)mysqli_fetch_row(mysqli_query($k, "SELECT COUNT(*) FROM galeri"))[0];

$kol_cari = [];
foreach (['judul', 'keterangan', 'caption', 'deskripsi', 'nama'] as $calon) {
    if (in_array($calon, $kolom, true)) $kol_cari[] = $calon;
}

$sql  = "SELECT * FROM galeri";
$tipe = '';
$param = [];
if ($q !== '' && $kol_cari) {
    $bagian = [];
    $like   = '%' . $q . '%';
    foreach ($kol_cari as $kc) {
        $bagian[] = "`$kc` LIKE ?";
        $tipe    .= 's';
        $param[]  = $like;
    }
    $sql .= " WHERE " . implode(' OR ', $bagian);
}
$sql .= " ORDER BY `" . ($kol_urut ?? 'id') . "` DESC";

if ($tipe !== '') {
    $st = mysqli_prepare($k, $sql);
    mysqli_stmt_bind_param($st, $tipe, ...$param);
    mysqli_stmt_execute($st);
    $baris = mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);
} else {
    $baris = mysqli_query($k, $sql)->fetch_all(MYSQLI_ASSOC);
}

// cari folder gambar yang benar
$folder_url = $base_url . 'assets/img/galeri/';
foreach (['assets/img/galeri/', 'assets/uploads/galeri/', 'assets/img/', 'assets/galeri/', 'uploads/galeri/'] as $f) {
    if ($baris && $kol_foto && is_file(__DIR__ . '/../' . $f . $baris[0][$kol_foto])) {
        $folder_url = $base_url . $f; break;
    }
}

$halaman = 'galeri';
$judul   = 'Galeri';
require_once '../includes/user_header.php';

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:52px;height:52px;background:#192338;color:#E8D3A2">
        <i class="bi bi-images fs-4"></i>
    </div>
    <div>
        <h3 class="mb-0">Galeri</h3>
        <small class="text-muted">Beranda &rsaquo; Galeri</small>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <!-- toolbar: pencarian (tanpa tombol tambah) -->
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
            </form>
    </div>
</div>

<?php if (count($baris) === 0): ?>
    <div class="card"><div class="card-body text-center text-muted py-5"><?= $q === '' ? 'Belum ada foto.' : 'Foto tidak ditemukan.' ?></div></div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($baris as $r): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card h-100">
                    <?php if ($kol_foto && !empty($r[$kol_foto])): ?>
                        <img src="<?= $folder_url . $h($r[$kol_foto]) ?>" alt="" style="width:100%;height:180px;object-fit:cover;border-radius:.375rem .375rem 0 0">
                    <?php endif; ?>
                    <?php if ($kol_judul && !empty($r[$kol_judul])): ?>
                        <div class="card-body py-2"><small><?= $h($r[$kol_judul]) ?></small></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="text-muted small mt-3">
    <?php if ($q === ''): ?>
        Ditampilkan <b><?= count($baris) ?></b> foto dari total <?= $total ?> foto.
    <?php else: ?>
        Ditemukan <b><?= count($baris) ?></b> foto untuk pencarian "<b><?= $h($q) ?></b>" dari total <?= $total ?> foto.
    <?php endif; ?>
</div>

<?php require_once '../includes/user_footer.php'; ?>
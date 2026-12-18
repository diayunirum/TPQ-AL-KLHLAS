<?php
// halaman admin: lihat dan ubah kontak TPQ (data hanya satu baris)
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');

// cari koneksi database dari config.php
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$galat = '';          // pesan error yang ditampilkan di layar
$mode  = isset($_GET['edit']) ? 'edit' : 'lihat';

try {
    /* ---------- SIMPAN ---------- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mode   = 'edit';   // kalau gagal, tetap di form
        $alamat = trim($_POST['alamat'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $jam    = trim($_POST['jam_belajar'] ?? '');

        // WhatsApp: angka saja, awalan 0 jadi 62
        $wa = preg_replace('/\D/', '', $_POST['whatsapp'] ?? '');
        if (strpos($wa, '0') === 0) $wa = '62' . substr($wa, 1);

        // Peta: boleh tempel kode iframe atau link src-nya
        $peta = trim($_POST['peta'] ?? '');
        if (preg_match('/src="([^"]+)"/', $peta, $m)) $peta = $m[1];

        if ($peta !== '' && !preg_match('#^https://(www\.google\.com|maps\.google\.com)/maps#', $peta)) {
            $galat = 'Link peta tidak valid. Gunakan link Google Maps (sematkan).';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $galat = 'Format email tidak valid.';
        } else {
            // pakai baris pertama yang ada; kalau belum ada, buat baru dengan id 1
            $ada = mysqli_fetch_assoc(mysqli_query($k, "SELECT id FROM kontak ORDER BY id LIMIT 1"));
            if ($ada) {
                $id = (int)$ada['id'];
                $st = mysqli_prepare($k, "UPDATE kontak SET alamat=?, whatsapp=?, email=?, jam_belajar=?, peta=? WHERE id=?");
                mysqli_stmt_bind_param($st, 'sssssi', $alamat, $wa, $email, $jam, $peta, $id);
            } else {
                $st = mysqli_prepare($k, "INSERT INTO kontak (id, alamat, whatsapp, email, jam_belajar, peta) VALUES (1,?,?,?,?,?)");
                mysqli_stmt_bind_param($st, 'sssss', $alamat, $wa, $email, $jam, $peta);
            }
            mysqli_stmt_execute($st);
            header('Location: kontak.php?ok=1'); exit;
        }
    }
} catch (Throwable $e) {
    // tampilkan alasan gagal supaya mudah dicari penyebabnya
    $galat = 'Gagal menyimpan: ' . $e->getMessage();
}

// data yang ditampilkan: kalau habis gagal simpan, pakai isian terakhir
$data = mysqli_fetch_assoc(mysqli_query($k, "SELECT * FROM kontak ORDER BY id LIMIT 1")) ?: [];
if ($galat !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_merge($data, [
        'alamat' => $_POST['alamat'] ?? '', 'jam_belajar' => $_POST['jam_belajar'] ?? '',
        'whatsapp' => $_POST['whatsapp'] ?? '', 'email' => $_POST['email'] ?? '', 'peta' => $_POST['peta'] ?? '',
    ]);
}

$halaman = 'kontak';
$judul   = 'Kontak dan Lokasi';
require_once '../includes/admin_header.php';
?>

<?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">Kontak berhasil disimpan.</div>
<?php endif; ?>
<?php if ($galat !== ''): ?>
    <div class="alert alert-danger"><?= $h($galat) ?></div>
<?php endif; ?>

<?php if ($mode === 'lihat'): ?>
<!-- ===== MODE LIHAT ===== -->
<div class="card" style="max-width:980px">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Data kontak</h3>
        <a href="kontak.php?edit=1" class="btn btn-emas btn-sm">Edit</a>
    </div>
    <div class="card-body">
        <table class="table table-borderless mb-0">
            <tr><th style="width:180px">Alamat</th><td><?= nl2br($h($data['alamat'] ?? '')) ?: '-' ?></td></tr>
            <tr><th>Jam belajar</th><td><?= nl2br($h($data['jam_belajar'] ?? '')) ?: '-' ?></td></tr>
            <tr><th>WhatsApp</th><td><?= $h($data['whatsapp'] ?? '') ?: '-' ?></td></tr>
            <tr><th>Email</th><td><?= $h($data['email'] ?? '') ?: '-' ?></td></tr>
        </table>
        <?php if (!empty($data['peta'])): ?>
            <div class="fw-semibold mt-3 mb-2">Peta</div>
            <div class="ratio ratio-16x9" style="max-height:320px;">
                <iframe src="<?= $h($data['peta']) ?>" style="border:0" loading="lazy"></iframe>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- ===== MODE EDIT ===== -->
<div class="card" style="max-width:980px">
    <div class="card-header"><h3 class="card-title mb-0">Edit kontak</h3></div>
    <form method="post" action="kontak.php?edit=1">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" rows="4" class="form-control"><?= $h($data['alamat'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam belajar</label>
                    <textarea name="jam_belajar" rows="4" class="form-control"><?= $h($data['jam_belajar'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">WhatsApp</label>
                    <input type="text" name="whatsapp" class="form-control" value="<?= $h($data['whatsapp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                    <div class="form-text">Angka saja. Awalan 0 diubah ke 62 otomatis.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= $h($data['email'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Peta (link Google Maps / iframe)</label>
                    <textarea name="peta" rows="3" class="form-control"><?= $h($data['peta'] ?? '') ?></textarea>
                    <div class="form-text">Boleh tempel seluruh kode &lt;iframe ...&gt; atau hanya link src-nya.</div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button type="submit" class="btn btn-emas">Simpan</button>
            <a href="kontak.php" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>
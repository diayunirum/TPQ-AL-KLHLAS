<?php
require_once '../config.php';
include '../auth.php';
wajib_login('orang_tua');

$judul   = "Pengumuman";
$halaman = "pengumuman";

$uid = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

// kelas tempat anak-anak wali ini berada
$kelas_anak = [];
$st = mysqli_prepare($conn, "SELECT DISTINCT id_kelas FROM santri WHERE id_wali = ? AND id_kelas IS NOT NULL");
mysqli_stmt_bind_param($st, 'i', $uid);
mysqli_stmt_execute($st);
$hs = mysqli_stmt_get_result($st);
while ($r = mysqli_fetch_assoc($hs)) { $kelas_anak[] = (int)$r['id_kelas']; }
$csv = count($kelas_anak) ? implode(',', $kelas_anak) : '0';

$daftar = mysqli_query($conn, "SELECT p.*, kl.nama AS nama_kelas
    FROM pengumuman p
    LEFT JOIN kelas kl ON kl.id = p.id_kelas
    WHERE p.id_kelas IS NULL OR p.id_kelas IN ($csv)
    ORDER BY p.created_at DESC");

$url_foto = ($base_url ?? '') . 'assets/img/pengumuman/';

include '../includes/user_header.php';
?>

<?php if (mysqli_num_rows($daftar) == 0): ?>
  <div class="card"><div class="card-body text-center text-muted">Belum ada pengumuman.</div></div>
<?php else: while ($p = mysqli_fetch_assoc($daftar)): ?>
  <div class="card mb-2">
    <div class="card-body">
      <h5 class="mb-1"><?= htmlspecialchars($p['judul']) ?></h5>
      <small class="text-muted"><?= date('d M Y, H:i', strtotime($p['created_at'])) ?></small>
      <?php if (!empty($p['nama_kelas'])): ?>
        <span class="badge ms-1" style="background:#E8D3A2;color:#0F1A30">Kelas <?= htmlspecialchars($p['nama_kelas']) ?></span>
      <?php endif; ?>
      <?php if (!empty($p['foto'])): ?>
        <div class="mt-2"><img src="<?= $url_foto . htmlspecialchars($p['foto']) ?>" alt="" style="max-width:100%;max-height:260px;border-radius:10px"></div>
      <?php endif; ?>
      <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($p['isi'])) ?></p>
    </div>
  </div>
<?php endwhile; endif; ?>

<?php include '../includes/user_footer.php'; ?>
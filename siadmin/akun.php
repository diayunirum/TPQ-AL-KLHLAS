<?php
include '../auth.php';
wajib_login('admin');

$judul   = "Kelola Akun";
$halaman = "akun";
$uid     = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

// tab yang dipilih; kalau isinya aneh, balik ke "pending"
$tab = $_GET['tab'] ?? 'pending';
if (!in_array($tab, ['pending', 'aktif', 'ditolak', 'semua'])) {
    $tab = 'pending';
}

// 1. proses form (Setujui / Tolak / Reset password)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $hasil = 'ok=status';

    if ($aksi === 'reset') {
        // reset password: admin mengetik password sementara, lalu disimpan dalam bentuk hash
        $pwBaru = $_POST['password_baru'] ?? '';
        if ($id <= 0) {
            $hasil = 'gagal=data';
        } elseif (strlen($pwBaru) < 8) {
            // terlalu pendek: kembali ke form reset
            header("Location: akun.php?tab=" . urlencode($tab) . "&reset=$id&gagal=pendek");
            exit;
        } else {
            $hash = password_hash($pwBaru, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hash, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $hasil = 'ok=reset';
        }
    } elseif ($id === $uid) {
        // admin tidak boleh mengubah status akunnya sendiri
        $hasil = 'gagal=diri';
    } elseif ($id > 0 && ($aksi === 'setujui' || $aksi === 'tolak')) {
        $statusBaru = $aksi === 'setujui' ? 'aktif' : 'ditolak';
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $statusBaru, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    // redirect supaya kalau di-refresh tidak kirim ulang form
    header("Location: akun.php?tab=" . urlencode($tab) . "&" . $hasil);
    exit;
}

// 2. kalau ada ?reset=ID, ambil data akunnya untuk ditampilkan di form reset
$akunReset = null;
if (isset($_GET['reset'])) {
    $idReset = (int)$_GET['reset'];
    $stmt = mysqli_prepare($conn, "SELECT id, nama, username FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $idReset);
    mysqli_stmt_execute($stmt);
    $akunReset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// 3. hitung jumlah akun untuk angka di tiap tab
$jumlah = ['pending' => 0, 'aktif' => 0, 'ditolak' => 0, 'semua' => 0];
$r = mysqli_query($conn, "SELECT status, COUNT(*) AS n FROM users GROUP BY status");
while ($b = mysqli_fetch_assoc($r)) {
    if (isset($jumlah[$b['status']])) { $jumlah[$b['status']] = (int)$b['n']; }
    $jumlah['semua'] += (int)$b['n'];
}

// 4. ambil daftar akun sesuai tab
$sql = "SELECT id, nama, username, email, role, status, created_at, nama_anak FROM users";
if ($tab !== 'semua') {
    $sql .= " WHERE status = '$tab'";   // aman: $tab sudah dicek di atas
}
$sql .= " ORDER BY created_at DESC";
$daftar = mysqli_query($conn, $sql);
$banyak = mysqli_num_rows($daftar);

// nama role biar enak dibaca
$namaRole = ['admin' => 'Admin', 'ustazah' => 'Ustazah', 'orang_tua' => 'Orang Tua/Wali'];

include '../includes/admin_header.php';
?>

<!-- pesan sukses / gagal -->
<?php if (($_GET['ok'] ?? '') === 'status'): ?>
  <div class="alert alert-success">Status akun berhasil diubah.</div>
<?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'reset'): ?>
  <div class="alert alert-success">Password berhasil direset. Beritahu password sementara itu ke orangnya.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === 'diri'): ?>
  <div class="alert alert-danger">Status akunmu sendiri tidak bisa diubah dari sini.</div>
<?php endif; ?>
<?php if (($_GET['gagal'] ?? '') === 'pendek'): ?>
  <div class="alert alert-danger">Password minimal 8 karakter.</div>
<?php endif; ?>

<?php /* modal reset password ditampilkan otomatis kalau ada ?reset=ID */ ?>

<!-- Tab filter -->
<ul class="nav nav-pills mb-3">
  <?php
  $namaTab = ['pending' => 'Menunggu', 'aktif' => 'Aktif', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
  foreach ($namaTab as $kt => $nama): ?>
    <li class="nav-item">
      <a class="nav-link <?= $tab === $kt ? 'active' : '' ?>" href="akun.php?tab=<?= $kt ?>">
        <?= $nama ?> <span class="badge text-bg-light"><?= $jumlah[$kt] ?></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<!-- Tabel akun -->
<div class="card">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-striped align-middle mb-2">
      <thead>
        <tr>
          <th>Nama</th><th>Username</th><th>Role</th><th>Daftar</th><th>Status</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($banyak == 0): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada akun di tab ini.</td></tr>
        <?php else: while ($u = mysqli_fetch_assoc($daftar)): ?>
          <?php $diriSendiri = ((int)$u['id'] === $uid); ?>
          <tr>
            <td>
              <?= htmlspecialchars($u['nama']) ?><?= $diriSendiri ? ' <span class="badge text-bg-secondary">Kamu</span>' : '' ?>
              <?php if ($u['role'] === 'orang_tua' && !empty($u['nama_anak'])): ?>
                <div class="small text-muted">Wali dari: <b><?= htmlspecialchars($u['nama_anak']) ?></b></div>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td>
              <?php if ($u['role'] === 'admin'): ?>
                <span class="badge" style="background:#192338;color:#E8D3A2">Admin</span>
              <?php else: ?>
                <?= $namaRole[$u['role']] ?? htmlspecialchars($u['role']) ?>
              <?php endif; ?>
            </td>
            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php
              // warna badge sesuai status
              $warna = ['pending' => 'warning', 'aktif' => 'success', 'ditolak' => 'danger'][$u['status']] ?? 'secondary';
              ?>
              <span class="badge text-bg-<?= $warna ?>"><?= htmlspecialchars($u['status']) ?></span>
            </td>
            <td>
              <?php if (!$diriSendiri): ?>
                <form method="POST" action="akun.php?tab=<?= $tab ?>" class="d-inline">
                  <input type="hidden" name="id" value="<?= $u['id'] ?>">
                  <?php if ($u['status'] !== 'aktif'): ?>
                    <button name="aksi" value="setujui" class="btn btn-primary btn-sm">Setujui</button>
                  <?php endif; ?>
                  <?php if ($u['status'] !== 'ditolak'): ?>
                    <button name="aksi" value="tolak" class="btn btn-outline-danger btn-sm"
                            onclick="return confirm('Yakin ingin menolak / menonaktifkan akun ini?')">
                      <?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Tolak' ?>
                    </button>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
              <!-- reset password: buka modal sederhana -->
              <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalReset<?= (int)$u['id'] ?>">Reset password</button>
            </td>
          </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
    </div>
    <div class="text-muted small">Ditampilkan <b><?= $banyak ?></b> data</div>
  </div>
</div>

<?php
// modal reset password per akun (sederhana, dipakai admin)
$daftar2 = mysqli_query($conn, $sql);
while ($u2 = mysqli_fetch_assoc($daftar2)):
?>
<div class="modal fade" id="modalReset<?= (int)$u2['id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
                    <h5 class="modal-title"><?= htmlspecialchars($u2['nama']) ?> (<?= htmlspecialchars($u2['username']) ?>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
      <form method="POST" action="akun.php?tab=<?= htmlspecialchars($tab) ?>">
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= (int)$u2['id'] ?>">
          <input type="hidden" name="aksi" value="reset">
          <label class="form-label fw-semibold">Password sementara</label>
          <!-- type text supaya admin bisa lihat password yang diketik -->
          <input type="text" name="password_baru" class="form-control" minlength="8" placeholder="Minimal 8 karakter" required autocomplete="off">
          <div class="form-text">Password lama akan diganti. Sampaikan password ini ke pemilik akun.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endwhile; ?>

<?php if ($akunReset): ?>
<!-- buka otomatis modal reset kalau diarahkan dari link ?reset=ID -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  var el = document.getElementById('modalReset<?= (int)$akunReset['id'] ?>');
  if (el && window.bootstrap) { new bootstrap.Modal(el).show(); }
});
</script>
<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
<?php
include '../auth.php';
wajib_login('orang_tua');

$judul   = "Agenda TPQ";
$halaman = "agenda";

$daftar = mysqli_query($conn, "SELECT * FROM agenda ORDER BY tanggal DESC");

include '../includes/user_header.php';
?>

<div class="card">
  <div class="card-body p-0">
    <table class="table mb-0 align-middle">
      <thead>
        <tr><th>Tanggal</th><th>Judul</th><th>Waktu</th><th>Tempat</th><th>Keterangan</th></tr>
      </thead>
      <tbody>
        <?php if (mysqli_num_rows($daftar) == 0): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada agenda.</td></tr>
        <?php else: while ($a = mysqli_fetch_assoc($daftar)): ?>
          <tr>
            <td><?= date('d M Y', strtotime($a['tanggal'])) ?></td>
            <td><?= htmlspecialchars($a['judul']) ?></td>
            <td><?= htmlspecialchars($a['waktu']) ?></td>
            <td><?= htmlspecialchars($a['tempat']) ?></td>
            <td><?= htmlspecialchars($a['deskripsi']) ?></td>
          </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/user_footer.php'; ?>
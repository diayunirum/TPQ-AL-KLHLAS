<?php
// ambil data kontak dari database untuk footer
$kf = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $kf = $v; break; }
}
$kt = null;
if ($kf) {
    $res = mysqli_query($kf, "SELECT * FROM kontak WHERE id = 1");
    if ($res) $kt = mysqli_fetch_assoc($res);
}
$ef = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$bu = $base_url ?? '';
?>

<footer style="background:#0F1A30;color:#D9E1F1;border-top:3px solid #C9A66B;padding:36px 0 18px;margin-top:56px">
  <div class="container">
    <div class="row g-4">

      <!-- kolom 1: alamat, whatsapp, email (hanya tampil kalau diisi) -->
      <div class="col-md-5">
        <h6 style="color:#E8D3A2;font-family:Georgia,serif">TPQ Al-Ikhlas</h6>
        <?php if ($kt && $kt['alamat']): ?>
          <div style="color:#B9C4DC;font-size:.9rem" class="mb-1"><?= nl2br($ef($kt['alamat'])) ?></div>
        <?php endif; ?>
        <?php if ($kt && $kt['whatsapp']): ?>
          <div style="color:#B9C4DC;font-size:.9rem">WhatsApp: <a href="https://wa.me/<?= $ef($kt['whatsapp']) ?>" target="_blank" rel="noopener" style="color:#E8D3A2;text-decoration:none">+<?= $ef($kt['whatsapp']) ?></a></div>
        <?php endif; ?>
        <?php if ($kt && $kt['email']): ?>
          <div style="color:#B9C4DC;font-size:.9rem">Email: <a href="mailto:<?= $ef($kt['email']) ?>" style="color:#E8D3A2;text-decoration:none"><?= $ef($kt['email']) ?></a></div>
        <?php endif; ?>
      </div>

      <!-- kolom 2: pintasan menu -->
      <div class="col-6 col-md-3">
        <h6 style="color:#E8D3A2;font-family:Georgia,serif">Menu</h6>
        <ul class="list-unstyled mb-0" style="font-size:.9rem">
          <li class="mb-1"><a href="<?= $bu ?>index.php" style="color:#B9C4DC;text-decoration:none">Beranda</a></li>
          <li class="mb-1"><a href="<?= $bu ?>profil.php" style="color:#B9C4DC;text-decoration:none">Profil TPQ</a></li>
          <li class="mb-1"><a href="<?= $bu ?>sejarah.php" style="color:#B9C4DC;text-decoration:none">Sejarah</a></li>
          <li class="mb-1"><a href="<?= $bu ?>pengajar.php" style="color:#B9C4DC;text-decoration:none">Ustaz/Ustazah</a></li>
          <li class="mb-1"><a href="<?= $bu ?>agenda.php" style="color:#B9C4DC;text-decoration:none">Agenda</a></li>
          <li class="mb-1"><a href="<?= $bu ?>galeri.php" style="color:#B9C4DC;text-decoration:none">Galeri</a></li>
        </ul>
      </div>

      <!-- kolom 3: jam belajar -->
      <div class="col-6 col-md-4">
        <?php if ($kt && $kt['jam_belajar']): ?>
          <h6 style="color:#E8D3A2;font-family:Georgia,serif">Jam Belajar</h6>
          <div style="color:#B9C4DC;font-size:.9rem"><?= $ef($kt['jam_belajar']) ?></div>
        <?php endif; ?>
      </div>

    </div>

    <hr style="border-color:#2a3b5f">
    <div class="text-center" style="color:#B9C4DC;font-size:.85rem">
      &copy; <?= date('Y') ?> TPQ Al-Ikhlas. Seluruh hak cipta dilindungi.
      <div class="mt-1">Made by DA</div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
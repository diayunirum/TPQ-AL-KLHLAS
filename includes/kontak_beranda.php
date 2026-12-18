<?php
// ambil data kontak (baris id = 1)
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

$kt = null;
if ($k) {
    $res = mysqli_query($k, "SELECT * FROM kontak WHERE id = 1");
    if ($res) $kt = mysqli_fetch_assoc($res);
}

// bagian ini tampil hanya kalau minimal satu data kontak sudah diisi
if ($kt && ($kt['alamat'] || $kt['whatsapp'] || $kt['email'] || $kt['jam_belajar'])):
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    // susun daftar info yang ada isinya: [ikon, judul, isi]
    $item = [];
    if ($kt['alamat'])      $item[] = ['<i class="bi bi-geo-alt-fill"></i>', 'Alamat', nl2br($e($kt['alamat']))];
    if ($kt['whatsapp'])    $item[] = ['<i class="bi bi-whatsapp"></i>', 'WhatsApp', '+' . $e($kt['whatsapp'])];
    if ($kt['email'])       $item[] = ['<i class="bi bi-envelope-fill"></i>', 'Email', '<a href="mailto:' . $e($kt['email']) . '" style="color:inherit">' . $e($kt['email']) . '</a>'];
    if ($kt['jam_belajar']) $item[] = ['<i class="bi bi-clock-fill"></i>', 'Jam Belajar', $e($kt['jam_belajar'])];
?>
<section class="container my-5" id="kontak">
    <div class="text-center mb-4">
        <div style="color:#B88E4A;font-size:.8rem;letter-spacing:.16em;text-transform:uppercase;font-weight:600">Hubungi Kami</div>
        <h2 style="font-family:Georgia,serif;color:#0F1A30">Kontak dan Lokasi</h2>
        <div style="width:64px;height:3px;background:linear-gradient(90deg,#E8D3A2,#B88E4A);margin:8px auto 0;border-radius:3px"></div>
    </div>

    <div class="row g-4">
        <!-- lebar kolom menyesuaikan: sempit kalau ada peta, lebar kalau tidak -->
        <div class="<?= $kt['peta'] ? 'col-md-5' : 'col-md-8 mx-auto' ?>">
            <div class="p-4 h-100" style="background:#fff;border-top:3px solid #C9A66B;border-radius:14px;box-shadow:0 4px 18px rgba(15,26,48,.08)">
                <?php foreach ($item as $it): ?>
                    <div class="d-flex gap-3 mb-3">
                        <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;border-radius:50%;background:#192338;color:#E8D3A2"><?= $it[0] ?></div>
                        <div>
                            <b style="display:block"><?= $it[1] ?></b>
                            <span class="text-muted" style="font-size:.92rem"><?= $it[2] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- tombol WhatsApp langsung membuka chat -->
                <?php if ($kt['whatsapp']): ?>
                    <a href="https://wa.me/<?= $e($kt['whatsapp']) ?>" target="_blank" rel="noopener" class="btn px-4 mt-2" style="background:linear-gradient(135deg,#E8D3A2,#C9A66B,#B88E4A);color:#0F1A30;font-weight:600;border:0">Hubungi via WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- peta Google Maps (iframe), hanya kalau link-nya diisi -->
        <?php if ($kt['peta']): ?>
            <div class="col-md-7">
                <iframe src="<?= $e($kt['peta']) ?>" style="border:3px solid #C9A66B;border-radius:14px;width:100%;height:100%;min-height:330px" loading="lazy" allowfullscreen></iframe>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
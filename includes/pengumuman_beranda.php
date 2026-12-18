<?php
// ambil koneksi database dari config.php
$k = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $k = $v; break; }
}

// 3 pengumuman terbaru; hanya yang umum (id_kelas kosong), yang khusus kelas tidak ditampilkan di Beranda
$daftar_png = [];
if ($k) {
    $res = mysqli_query($k, "SELECT * FROM pengumuman WHERE id_kelas IS NULL ORDER BY created_at DESC LIMIT 3");
    if ($res) $daftar_png = mysqli_fetch_all($res, MYSQLI_ASSOC);
}

// bagian ini tampil hanya kalau ada pengumuman
if (count($daftar_png) > 0):
    $e   = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $url_png = $base_url . 'assets/img/pengumuman/';
?>
<section class="container my-5">
    <div class="text-center mb-4">
        <div style="color:#B88E4A;font-size:.8rem;letter-spacing:.16em;text-transform:uppercase;font-weight:600">Informasi</div>
        <h2 style="font-family:Georgia,serif;color:#0F1A30">Pengumuman Terbaru</h2>
        <div style="width:64px;height:3px;background:linear-gradient(90deg,#E8D3A2,#B88E4A);margin:8px auto 0;border-radius:3px"></div>
    </div>

    <div style="background:#fff;border-top:3px solid #C9A66B;border-radius:14px;box-shadow:0 4px 18px rgba(15,26,48,.08)">
        <?php foreach ($daftar_png as $i => $p):
            $t = strtotime($p['created_at']);
            $baru = ($t >= strtotime('-7 days'));   // label "Baru" kalau kurang dari 7 hari
        ?>
            <div class="d-flex gap-3 p-3 p-md-4 <?= $i > 0 ? 'border-top' : '' ?>">
                <!-- kotak tanggal di kiri -->
                <div class="text-center flex-shrink-0" style="background:#192338;color:#E8D3A2;border-radius:12px;padding:8px 12px;min-width:62px;font-family:Georgia,serif">
                    <b style="display:block;font-size:1.4rem"><?= date('d', $t) ?></b>
                    <small><?= $bln[(int)date('n', $t)] ?></small>
                </div>
                <div class="flex-grow-1">
                    <h6 class="mb-1" style="font-family:Georgia,serif">
                        <?= $e($p['judul']) ?>
                        <?php if ($baru): ?>
                            <span style="background:#E8D3A2;color:#0F1A30;border-radius:20px;font-size:.7rem;padding:2px 9px;margin-left:6px;font-family:system-ui">Baru</span>
                        <?php endif; ?>
                    </h6>
                    <?php if (!empty($p['foto'])): ?>
                        <img src="<?= $url_png . $e($p['foto']) ?>" alt="" class="my-2" style="max-width:100%;max-height:200px;border-radius:10px">
                    <?php endif; ?>
                    <!-- isi dipotong 180 huruf; sisanya lewat "Baca selengkapnya" -->
                    <p class="mb-1 text-muted" style="font-size:.92rem;white-space:pre-line"><?= $e(mb_strimwidth((string)$p['isi'], 0, 180, '...')) ?></p>
                    <?php if (mb_strlen((string)$p['isi']) > 180): ?>
                        <details style="font-size:.88rem">
                            <summary style="color:#B88E4A;cursor:pointer">Baca selengkapnya</summary>
                            <p class="mt-2 mb-0" style="white-space:pre-line"><?= $e($p['isi']) ?></p>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
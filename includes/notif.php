<?php
// Lonceng notifikasi. Dipanggil dari header: tampil_lonceng();

// cari koneksi database yang sudah dibuat di config.php
function notif_db() {
    foreach ($GLOBALS as $v) {
        if ($v instanceof mysqli) return $v;
    }
    return null;
}

// kumpulkan daftar notifikasi sesuai role yang sedang login
function notif_kumpulkan() {
    $k    = notif_db();
    $uid  = (int)($_SESSION['user_id'] ?? 0);
    $role = $_SESSION['role'] ?? '';
    $items = [];
    if (!$k || !$uid) return $items;

    // batas "baru": waktu terakhir user menekan "tandai sudah dibaca", atau 7 hari terakhir
    $since = date('Y-m-d H:i:s', strtotime('-7 days'));
    $st = mysqli_prepare($k, "SELECT terakhir_lihat FROM users WHERE id = ?");
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    $u = mysqli_stmt_get_result($st)->fetch_assoc();
    if (!empty($u['terakhir_lihat'])) $since = $u['terakhir_lihat'];

    $base = $GLOBALS['base_url'] ?? '';

    // admin: notifikasinya hanya akun yang menunggu persetujuan
    if ($role === 'admin') {
        $st = mysqli_prepare($k, "SELECT nama, created_at FROM users WHERE status = 'pending' ORDER BY created_at DESC LIMIT 10");
        mysqli_stmt_execute($st);
        foreach (mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC) as $r) {
            $items[] = ['ikon' => 'bi-person-plus', 'teks' => 'Akun menunggu persetujuan: ' . $r['nama'],
                        'waktu' => $r['created_at'], 'url' => $base . 'siadmin/akun.php'];
        }
        return $items;
    }

    // ustazah/wali: cari kelas yang relevan
    // ustazah = kelas yang ia ampu; wali = kelas tempat anak-anaknya
    $kelas = [];
    if ($role === 'ustazah') {
        $st = mysqli_prepare($k, "SELECT id FROM kelas WHERE id_ustazah = ?");
    } else {
        $st = mysqli_prepare($k, "SELECT DISTINCT id_kelas AS id FROM santri WHERE id_wali = ? AND id_kelas IS NOT NULL");
    }
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    foreach (mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC) as $r) { $kelas[] = (int)$r['id']; }
    $csv = count($kelas) ? implode(',', $kelas) : '0';

    $folder = ($role === 'ustazah') ? 'ustadz/' : 'wali_santri/';

    // pengumuman baru: yang umum + yang untuk kelasnya, bukan buatan sendiri
    $st = mysqli_prepare($k, "SELECT judul, created_at FROM pengumuman
        WHERE created_at > ? AND (id_kelas IS NULL OR id_kelas IN ($csv)) AND (dibuat_oleh IS NULL OR dibuat_oleh <> ?)
        ORDER BY created_at DESC LIMIT 10");
    mysqli_stmt_bind_param($st, 'si', $since, $uid);
    mysqli_stmt_execute($st);
    foreach (mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC) as $r) {
        $items[] = ['ikon' => 'bi-megaphone', 'teks' => 'Pengumuman baru: ' . $r['judul'],
                    'waktu' => $r['created_at'], 'url' => $base . $folder . 'pengumuman.php'];
    }

    // agenda baru
    $st = mysqli_prepare($k, "SELECT judul, created_at FROM agenda WHERE created_at > ? ORDER BY created_at DESC LIMIT 10");
    mysqli_stmt_bind_param($st, 's', $since);
    mysqli_stmt_execute($st);
    foreach (mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC) as $r) {
        $items[] = ['ikon' => 'bi-calendar-event', 'teks' => 'Agenda baru: ' . $r['judul'],
                    'waktu' => $r['created_at'], 'url' => $base . $folder . 'agenda.php'];
    }

    // khusus wali: hasil kenaikan jilid anaknya
    if ($role === 'orang_tua') {
        $st = mysqli_prepare($k, "SELECT s.nama, kn.hasil_tes, kn.created_at
            FROM kenaikan kn JOIN santri s ON s.id = kn.id_santri
            WHERE s.id_wali = ? AND kn.created_at > ? ORDER BY kn.created_at DESC LIMIT 10");
        mysqli_stmt_bind_param($st, 'is', $uid, $since);
        mysqli_stmt_execute($st);
        foreach (mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC) as $r) {
            $items[] = ['ikon' => 'bi-award', 'teks' => 'Hasil tes ' . $r['nama'] . ': ' . $r['hasil_tes'],
                        'waktu' => $r['created_at'], 'url' => $base . 'wali_santri/dashboard.php'];
        }
    }

    // urutkan dari yang terbaru, ambil maksimal 10
    usort($items, fn($a, $b) => strcmp($b['waktu'], $a['waktu']));
    return array_slice($items, 0, 10);
}

// tampilkan ikon lonceng + daftar notifikasi (dropdown)
function tampil_lonceng() {
    $items = notif_kumpulkan();
    $n = count($items);   // jumlah untuk angka merah di lonceng
    $base = $GLOBALS['base_url'] ?? '';
    $kembali = urlencode(basename($_SERVER['PHP_SELF']));
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    ?>
    <li class="nav-item dropdown">
        <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
            <i class="bi bi-bell fs-5"></i>
            <!-- angka merah hanya muncul kalau ada notifikasi -->
            <?php if ($n > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.65rem"><?= $n ?></span>
            <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-end p-0" style="width:320px;max-width:92vw">
            <div class="px-3 py-2 fw-semibold border-bottom">Notifikasi</div>
            <div style="max-height:320px;overflow-y:auto">
                <?php if ($n === 0): ?>
                    <div class="px-3 py-3 text-muted small">Tidak ada notifikasi baru.</div>
                <?php endif; ?>
                <?php foreach ($items as $it): ?>
                    <a href="<?= $h($it['url']) ?>" class="dropdown-item d-flex gap-2 py-2" style="white-space:normal">
                        <i class="bi <?= $h($it['ikon']) ?> mt-1" style="color:#B88E4A"></i>
                        <span>
                            <span class="d-block small"><?= $h($it['teks']) ?></span>
                            <span class="d-block text-muted" style="font-size:.7rem"><?= $h(date('d M Y, H.i', strtotime($it['waktu']))) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($n > 0): ?>
                <a href="<?= $h($base) ?>includes/notif_baca.php?kembali=<?= $kembali ?>" class="dropdown-item text-center small border-top py-2">Tandai sudah dibaca</a>
            <?php endif; ?>
        </div>
    </li>
    <?php
}
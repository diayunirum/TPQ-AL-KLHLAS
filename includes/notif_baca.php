<?php
require_once '../config.php';
require_once '../auth.php';

// ambil koneksi database
$db = null;
foreach (get_defined_vars() as $v) {
    if ($v instanceof mysqli) { $db = $v; break; }
}

// tandai "sudah dibaca": simpan waktu sekarang di kolom terakhir_lihat
// (notifikasi yang lebih baru dari waktu ini dianggap baru)
$uid = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
if ($db && $uid > 0) {
    $st = $db->prepare("UPDATE users SET terakhir_lihat = NOW() WHERE id = ?");
    $st->bind_param('i', $uid);
    $st->execute();
    $st->close();
}

// kembali ke halaman asal (hanya nama file di folder yang sama)
$kembali = $_GET['kembali'] ?? 'dashboard.php';
// cek nama file, supaya tidak bisa diarahkan ke alamat lain (keamanan)
if (!preg_match('/^[A-Za-z0-9_\-]+\.php$/', $kembali)) { $kembali = 'dashboard.php'; }

// halaman asal ada di folder siadmin / ustadz / wali_santri
$asal = $_SERVER['HTTP_REFERER'] ?? '';
$folder = dirname(parse_url($asal, PHP_URL_PATH) ?: '');
header('Location: ' . $folder . '/' . $kembali);
exit;
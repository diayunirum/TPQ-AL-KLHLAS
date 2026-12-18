<?php
include_once __DIR__ . '/../config.php';

$role = $_SESSION['role'] ?? '';

// folder tujuan menu sesuai role (alamat penuh, supaya aman dari halaman mana pun)
$dir_menu = $base_url . ($role === 'ustazah' ? 'ustadz/' : 'wali_santri/');

// menu untuk ustazah dan wali: kode => [nama, ikon, file]
$menu = [
    'dashboard'  => ['Dashboard',  'bi-speedometer2',   'dashboard.php'],
    'agenda'     => ['Agenda',     'bi-calendar-event', 'agenda.php'],
    'pengumuman' => ['Pengumuman', 'bi-megaphone',      'pengumuman.php'],
];

// menu tambahan khusus ustazah
if ($role === 'ustazah') {
    $menu['santri']   = ['Santri',        'bi-mortarboard',  'santri.php'];
    $menu['pengajar'] = ['Ustaz/Ustazah', 'bi-person-badge', 'pengajar.php'];
}
$menu['galeri'] = ['Galeri', 'bi-images', 'galeri.php'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $judul ?> - TPQ Al-Ikhlas</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4/dist/css/adminlte.min.css">
  <!-- ?v=... = waktu file terakhir diubah, supaya browser selalu ambil CSS terbaru -->
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/tema-adminlte.css?v=<?= filemtime(__DIR__ . '/../assets/css/tema-adminlte.css') ?>">
</head>
<body class="layout-fixed sidebar-expand-lg">
<div class="app-wrapper">

  <!-- Bar atas -->
  <nav class="app-header navbar navbar-expand">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a>
        </li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <!-- lonceng notifikasi (file notif.php) -->
        <?php require_once __DIR__ . '/notif.php'; tampil_lonceng(); ?>
        <li class="nav-item"><span class="nav-link">Halo, <?= htmlspecialchars($_SESSION['nama']) ?></span></li>
      </ul>
    </div>
  </nav>

  <!-- Sidebar -->
  <aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <a href="<?= $dir_menu ?>dashboard.php" class="brand-link">
        <img src="<?= $base_url ?>assets/img/logo-tpq.png" alt="Logo" class="brand-image">
        <span class="brand-text">TPQ Al-Ikhlas</span>
      </a>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2">
        <ul class="nav sidebar-menu flex-column" role="menu">
          <?php foreach ($menu as $kode => $m): ?>
            <li class="nav-item">
              <!-- menu yang cocok dengan $halaman diberi class "active" (menyala) -->
              <a href="<?= $dir_menu . $m[2] ?>" class="nav-link <?= ($halaman ?? '') === $kode ? 'active' : '' ?>">
                <i class="nav-icon bi <?= $m[1] ?>"></i><p><?= $m[0] ?></p>
              </a>
            </li>
          <?php endforeach; ?>
          <li class="nav-item">
            <a href="<?= $base_url ?>index.php" class="nav-link">
              <i class="nav-icon bi bi-house"></i><p>Beranda</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="<?= $base_url ?>logout.php" class="nav-link">
              <i class="nav-icon bi bi-box-arrow-right"></i><p>Keluar</p>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </aside>

  <!-- Isi halaman dimulai di sini (ditutup oleh user_footer.php) -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid"><h3 class="mb-0"><?= $judul ?></h3></div>
    </div>
    <div class="app-content">
      <div class="container-fluid">
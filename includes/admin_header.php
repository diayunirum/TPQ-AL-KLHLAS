<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $judul ?> - TPQ Al-Ikhlas</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4/dist/css/adminlte.min.css">
  <!-- tema warna kita (navy + emas), dimuat setelah adminlte supaya menimpa warna bawaan -->
  <!-- ?v=... = waktu file terakhir diubah, supaya browser selalu ambil CSS terbaru -->
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/tema-adminlte.css?v=<?= filemtime(__DIR__ . '/../assets/css/tema-adminlte.css') ?>">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

  <!-- Bar atas -->
  <nav class="app-header navbar navbar-expand bg-body">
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
      <a href="<?= $base_url ?>siadmin/dashboard.php" class="brand-link">
        <img src="<?= $base_url ?>assets/img/logo-tpq.png" alt="Logo">
        <span>TPQ<br>Al-Ikhlas</span>
      </a>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2">
        <ul class="nav sidebar-menu flex-column" role="menu" data-lte-toggle="treeview">
          <?php
          // daftar menu: kode => [nama, ikon]. Mau tambah menu, cukup tambah satu baris di sini
          $menu = [
            'dashboard'  => ['Dashboard',   'bi-speedometer2'],
            'akun'       => ['Akun',         'bi-people'],
            'pengajar'   => ['Pengajar',     'bi-person-badge'],
            'santri'     => ['Santri',       'bi-mortarboard'],
            'agenda'     => ['Agenda',       'bi-calendar-event'],
            'galeri'     => ['Galeri',       'bi-images'],
            'pengumuman' => ['Pengumuman',   'bi-megaphone'],
            'kontak'     => ['Kontak dan Lokasi', 'bi-geo-alt'],
            'kelas'      => ['Kelas',          'bi-diagram-3'],
            'kenaikan'   => ['Kenaikan Jilid', 'bi-arrow-up-circle'],
          ];

          // satu putaran = satu menu. Menu yang cocok dengan $halaman diberi class "active" (menyala)
          foreach ($menu as $kode => $m): ?>
            <li class="nav-item">
              <a href="<?= $base_url ?>siadmin/<?= $kode ?>.php"
                 class="nav-link <?= $halaman === $kode ? 'active' : '' ?>">
                <i class="nav-icon bi <?= $m[1] ?>"></i><p><?= $m[0] ?></p>
              </a>
            </li>
          <?php endforeach; ?>

          <!-- Menu yang bisa dibuka ke bawah (Profil & Sejarah) -->
          <?php $bukaProfil = in_array($halaman, ['profil_web', 'sejarah']); ?>
          <li class="nav-item <?= $bukaProfil ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $bukaProfil ? 'active' : '' ?>">
              <i class="nav-icon bi bi-info-circle"></i>
              <p>Profil &amp; Sejarah <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="<?= $base_url ?>siadmin/profil_web.php"
                   class="nav-link <?= $halaman === 'profil_web' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-dot"></i><p>Profil TPQ</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="<?= $base_url ?>siadmin/sejarah.php"
                   class="nav-link <?= $halaman === 'sejarah' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-dot"></i><p>Sejarah</p>
                </a>
              </li>
            </ul>
          </li>

          <li class="nav-item">
            <a href="<?= $base_url ?>index.php" class="nav-link">
              <i class="nav-icon bi bi-house"></i><p>Beranda</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="<?= $base_url ?>logout.php" class="nav-link">
              <i class="nav-icon bi bi-box-arrow-right"></i><p>Logout</p>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </aside>

  <!-- Isi halaman dimulai di sini (ditutup oleh admin_footer.php) -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid"><h3 class="mb-0"><?= $judul ?></h3></div>
    </div>
    <div class="app-content">
      <div class="container-fluid">
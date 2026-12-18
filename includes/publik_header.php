<?php
include_once __DIR__ . '/../config.php';

// daftar menu atas: kode => [nama, file]
$menu = [
    'beranda'  => ['Beranda', 'index.php'],
    'profil'   => ['Profil TPQ', 'profil.php'],
    'sejarah'  => ['Sejarah', 'sejarah.php'],
    'pengajar' => ['Ustaz/Ustazah', 'pengajar.php'],
    'agenda'   => ['Agenda', 'agenda.php'],
    'galeri'   => ['Galeri', 'galeri.php'],
];

// tombol kanan: Login atau Dashboard (tergantung sudah login atau belum)
$folder = ['admin' => 'siadmin', 'ustazah' => 'ustadz', 'orang_tua' => 'wali_santri'];
$role   = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $judul ?? 'TPQ Al-Ikhlas' ?> - TPQ Al-Ikhlas</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <!-- ?v=... = waktu file terakhir diubah, supaya browser selalu ambil CSS terbaru -->
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/publik.css?v=<?= filemtime(__DIR__ . '/../assets/css/publik.css') ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg nav-publik">
  <div class="container">
    <a class="navbar-brand" href="<?= $base_url ?>index.php">
      <img src="<?= $base_url ?>assets/img/logo-tpq.png" alt="Logo"> TPQ Al-Ikhlas
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuAtas">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menuAtas">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <!-- menu yang sedang dibuka diberi class active -->
        <?php foreach ($menu as $kode => $m): ?>
          <li class="nav-item">
            <a class="nav-link <?= ($halaman ?? '') === $kode ? 'active' : '' ?>"
               href="<?= $base_url . $m[1] ?>"><?= $m[0] ?></a>
          </li>
        <?php endforeach; ?>
        <li class="nav-item ms-lg-3">
          <?php if (isset($folder[$role])): ?>
            <a class="btn btn-emas btn-sm px-3" href="<?= $base_url . $folder[$role] ?>/dashboard.php">Dashboard</a>
          <?php else: ?>
            <a class="btn btn-emas btn-sm px-3" href="<?= $base_url ?>login.php">Login</a>
          <?php endif; ?>
        </li>
      </ul>
    </div>
  </div>
</nav>
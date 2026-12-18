<?php
// Halaman login: cek username & password, lalu arahkan sesuai role
include 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // cari user berdasarkan username (prepared statement biar aman dari SQL injection)
    $stmt = $conn->prepare("SELECT id, nama, password, role, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Username atau password salah.';
    } elseif ($user['status'] === 'pending') {
        $error = 'Akunmu belum disetujui admin.';
    } elseif ($user['status'] !== 'aktif') {
        $error = 'Pendaftaran akunmu ditolak. Hubungi admin.';
    } else {
        // login berhasil: simpan data ke session
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];

        // arahkan ke dashboard sesuai role
        if ($user['role'] === 'admin') {
            header('Location: siadmin/dashboard.php');
        } elseif ($user['role'] === 'ustazah') {
            header('Location: ustadz/dashboard.php');
        } else {
            header('Location: wali_santri/dashboard.php');
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - TPQ Al-Ikhlas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @import url('https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.8/400.css');
        @import url('https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.8/600.css');

        body { font-family: 'Source Sans 3', system-ui, sans-serif; }

        /* kolom kiri (navy) */
        .kiri {
            background: #192338; color: #fff;
            min-height: 100vh; padding: 48px 56px;
            display: flex; flex-direction: column;
        }
        .kiri .logo { display: flex; align-items: center; gap: 12px; font-weight: 600; font-size: 1.15rem; }
        .kiri .logo i {
            width: 44px; height: 44px; border-radius: 6px;
            background: #fff; color: #192338; font-size: 1.4rem;
            display: flex; align-items: center; justify-content: center;
        }
        .kiri h1 { font-weight: 600; font-size: 2.3rem; line-height: 1.2; margin-top: auto; }
        .kiri .garis { width: 48px; height: 3px; background: #C9A66B; margin: 16px 0; }
        .kiri p { color: #c9d0de; max-width: 420px; }
        .kiri small { margin-top: auto; padding-top: 40px; color: #8f99ad; }

        /* kolom kanan (form) */
        .kanan { min-height: 100vh; display: flex; align-items: center; padding: 48px 24px; }
        .kanan .isi { width: 100%; max-width: 380px; margin: auto; }
        .btn-navy { background: #192338; border: 1px solid #192338; color: #fff; }
        .btn-navy:hover { background: #31487A; border-color: #31487A; color: #fff; }
        .link-emas { color: #B88E4A; font-weight: 600; text-decoration: none; }
        .link-emas:hover { color: #192338; }
        .form-control:focus { border-color: #C9A66B; box-shadow: 0 0 0 .2rem rgba(201,166,107,.25); }
    </style>
</head>
<body>
<div class="row g-0">

    <!-- kiri: sambutan (disembunyikan di layar HP) -->
    <div class="col-md-6 kiri d-none d-md-flex">
        <div class="logo"><i class="bi bi-book"></i>TPQ Al-Ikhlas</div>
        <h1>Selamat datang di<br>TPQ Al-Ikhlas</h1>
        <div class="garis"></div>
        <p>Masuk untuk melihat pengumuman, agenda kegiatan, dan perkembangan santri.</p>
        <small>&copy; <?= date('Y') ?> TPQ Al-Ikhlas</small>
    </div>

    <!-- kanan: form login -->
    <div class="col-12 col-md-6 kanan">
        <div class="isi">
            <a href="index.php" class="text-secondary text-decoration-none small">
                <i class="bi bi-arrow-left"></i> Kembali ke Beranda
            </a>

            <h3 class="fw-semibold mt-4">Masuk ke akun</h3>
            <p class="text-secondary">Gunakan akun yang sudah disetujui admin.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <label class="form-label fw-semibold">Username</label>
                <input type="text" name="username" class="form-control mb-3"
                       placeholder="Masukkan username" required autofocus
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

                <label class="form-label fw-semibold">Password</label>
                <div class="input-group mb-4">
                    <input type="password" name="password" id="pw" class="form-control"
                           placeholder="Masukkan password" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="lihatPassword()">
                        <i class="bi bi-eye" id="ikonMata"></i>
                    </button>
                </div>

                <button type="submit" class="btn btn-navy w-100 py-2">Login</button>
            </form>

            <p class="text-center text-secondary mt-3 mb-0 small">
                Belum punya akun? <a href="daftar.php" class="link-emas">Daftar di sini</a>
            </p>
        </div>
    </div>

</div>

<script>
// tombol mata: tampilkan / sembunyikan password
function lihatPassword() {
    var p = document.getElementById('pw');
    var i = document.getElementById('ikonMata');
    if (p.type === 'password') { p.type = 'text';     i.className = 'bi bi-eye-slash'; }
    else                       { p.type = 'password'; i.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
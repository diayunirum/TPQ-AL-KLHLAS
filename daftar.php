<?php
// Halaman daftar akun: ustazah / orang tua mendaftar, lalu menunggu disetujui admin
include 'config.php';

$error = '';
$ok    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $role      = $_POST['role'] ?? '';
    $nama_anak = trim($_POST['nama_anak'] ?? '');

    // validasi isian
    if ($nama === '' || $username === '') {
        $error = 'Nama dan username wajib diisi.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (!in_array($role, ['ustazah', 'orang_tua'])) {
        $error = 'Pilih daftar sebagai apa.';
    } elseif ($role === 'orang_tua' && $nama_anak === '') {
        $error = 'Nama anak wajib diisi untuk orang tua/wali.';
    } else {
        // cek username sudah dipakai atau belum
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = 'Username sudah dipakai, coba yang lain.';
        } else {
            // simpan, password di-hash, status awal 'pending'
            $hash  = password_hash($password, PASSWORD_DEFAULT);
            $email = ($email === '') ? null : $email;
            $anak  = ($role === 'orang_tua') ? $nama_anak : null;

            $stmt = $conn->prepare("INSERT INTO users (nama, username, email, password, role, status, nama_anak)
                                    VALUES (?, ?, ?, ?, ?, 'pending', ?)");
            $stmt->bind_param("ssssss", $nama, $username, $email, $hash, $role, $anak);

            if ($stmt->execute()) {
                $ok = 'Pendaftaran berhasil. Tunggu admin menyetujui akunmu, lalu kamu bisa login.';
                $_POST = []; // kosongkan form
            } else {
                $error = 'Gagal menyimpan. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - TPQ Al-Ikhlas</title>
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
        .kanan { min-height: 100vh; display: flex; align-items: center; padding: 40px 24px; }
        .kanan .isi { width: 100%; max-width: 380px; margin: auto; }
        .btn-navy { background: #192338; border: 1px solid #192338; color: #fff; }
        .btn-navy:hover { background: #31487A; border-color: #31487A; color: #fff; }
        .link-emas { color: #B88E4A; font-weight: 600; text-decoration: none; }
        .link-emas:hover { color: #192338; }
        .form-control:focus, .form-select:focus { border-color: #C9A66B; box-shadow: 0 0 0 .2rem rgba(201,166,107,.25); }
    </style>
</head>
<body>
<div class="row g-0">

    <!-- kiri: sambutan (disembunyikan di layar HP) -->
    <div class="col-md-6 kiri d-none d-md-flex">
        <div class="logo"><i class="bi bi-book"></i>TPQ Al-Ikhlas</div>
        <h1>Gabung bersama<br>TPQ Al-Ikhlas</h1>
        <div class="garis"></div>
        <p>Daftar sebagai ustazah atau orang tua/wali untuk mengikuti kegiatan dan perkembangan santri.</p>
        <small>&copy; <?= date('Y') ?> TPQ Al-Ikhlas</small>
    </div>

    <!-- kanan: form daftar -->
    <div class="col-12 col-md-6 kanan">
        <div class="isi">
            <a href="login.php" class="text-secondary text-decoration-none small">
                <i class="bi bi-arrow-left"></i> Kembali ke Login
            </a>

            <h3 class="fw-semibold mt-4">Buat akun baru</h3>
            <p class="text-secondary">Isi data di bawah ini.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($ok): ?>
                <div class="alert alert-success py-2"><?= htmlspecialchars($ok) ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <label class="form-label fw-semibold">Nama lengkap</label>
                <input type="text" name="nama" class="form-control mb-3" required
                       value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">

                <label class="form-label fw-semibold">Username</label>
                <input type="text" name="username" class="form-control mb-3" required
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

                <label class="form-label fw-semibold">Email <span class="fw-normal text-secondary">(boleh kosong)</span></label>
                <input type="email" name="email" class="form-control mb-3"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

                <label class="form-label fw-semibold">Password <span class="fw-normal text-secondary">(minimal 8 karakter)</span></label>
                <div class="input-group mb-3">
                    <input type="password" name="password" id="pw1" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="lihat('pw1','m1')">
                        <i class="bi bi-eye" id="m1"></i>
                    </button>
                </div>

                <label class="form-label fw-semibold">Konfirmasi password</label>
                <div class="input-group mb-3">
                    <input type="password" name="konfirmasi" id="pw2" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="lihat('pw2','m2')">
                        <i class="bi bi-eye" id="m2"></i>
                    </button>
                </div>

                <label class="form-label fw-semibold">Daftar sebagai</label>
                <select name="role" id="role" class="form-select mb-3" required onchange="tampilAnak()">
                    <option value="">Pilih...</option>
                    <option value="ustazah"   <?= (($_POST['role'] ?? '') === 'ustazah')   ? 'selected' : '' ?>>Ustazah</option>
                    <option value="orang_tua" <?= (($_POST['role'] ?? '') === 'orang_tua') ? 'selected' : '' ?>>Orang tua / wali</option>
                </select>

                <!-- hanya muncul kalau pilih orang tua / wali -->
                <div id="kotakAnak" style="display:none">
                    <label class="form-label fw-semibold">Nama anak</label>
                    <input type="text" name="nama_anak" id="nama_anak" class="form-control mb-3"
                           value="<?= htmlspecialchars($_POST['nama_anak'] ?? '') ?>">
                </div>

                <p class="text-secondary small">Akun akan diperiksa dan disetujui admin TPQ sebelum bisa dipakai untuk login.</p>

                <button type="submit" class="btn btn-navy w-100 py-2">Daftar</button>
            </form>

            <p class="text-center text-secondary mt-3 mb-0 small">
                Sudah punya akun? <a href="login.php" class="link-emas">Login</a>
            </p>
        </div>
    </div>

</div>

<script>
// tombol mata: tampilkan / sembunyikan password
function lihat(idInput, idIkon) {
    var p = document.getElementById(idInput);
    var i = document.getElementById(idIkon);
    if (p.type === 'password') { p.type = 'text';     i.className = 'bi bi-eye-slash'; }
    else                       { p.type = 'password'; i.className = 'bi bi-eye'; }
}

// tampilkan isian "Nama anak" hanya untuk orang tua / wali
function tampilAnak() {
    var wali = document.getElementById('role').value === 'orang_tua';
    document.getElementById('kotakAnak').style.display = wali ? 'block' : 'none';
    document.getElementById('nama_anak').required = wali;
}
tampilAnak(); // jalankan sekali saat halaman dibuka
</script>
</body>
</html>
<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');

// isi halamannya ada di includes/pengajar_isi.php (dipakai bareng ustazah dan wali)
$header = '../includes/admin_header.php';
$footer = '../includes/admin_footer.php';
$boleh_ubah = true;   // admin boleh tambah, edit, hapus
require_once '../includes/pengajar_isi.php';
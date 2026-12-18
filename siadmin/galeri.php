<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');

// isi halamannya ada di includes/galeri_isi.php (dipakai bareng ustazah dan wali)
$header = '../includes/admin_header.php';
$footer = '../includes/admin_footer.php';
$peran  = 'admin';
require_once '../includes/galeri_isi.php';
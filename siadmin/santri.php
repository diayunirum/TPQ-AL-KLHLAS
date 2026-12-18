<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('admin');

// isi halamannya ada di includes/santri_isi.php (dipakai bareng ustazah)
$peran  = 'admin';
$header = '../includes/admin_header.php';
$footer = '../includes/admin_footer.php';
require_once '../includes/santri_isi.php';
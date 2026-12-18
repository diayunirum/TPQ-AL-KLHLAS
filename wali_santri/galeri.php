<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('orang_tua');

$header = '../includes/user_header.php';
$footer = '../includes/user_footer.php';
$peran  = 'wali';
require_once '../includes/galeri_isi.php';
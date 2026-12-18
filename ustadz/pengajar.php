<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('ustazah');

$header = '../includes/user_header.php';
$footer = '../includes/user_footer.php';
$boleh_ubah = false;
require_once '../includes/pengajar_isi.php';
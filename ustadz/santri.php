<?php
require_once '../config.php';
require_once '../auth.php';
wajib_login('ustazah');

$peran  = 'ustazah';
$header = '../includes/user_header.php';
$footer = '../includes/user_footer.php';
require_once '../includes/santri_isi.php';
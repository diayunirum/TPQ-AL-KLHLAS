<?php
session_start();

// hapus semua data session
$_SESSION = array();
session_destroy();

// balik ke login
header("Location: login.php");
exit;
?>
<?php
include_once 'config.php';

// cek role, kalau tidak cocok lempar ke login
function wajib_login($role) {
    global $base_url;
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header("Location: " . $base_url . "login.php");
        exit;
    }
}
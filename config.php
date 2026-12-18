<?php
session_start();

// koneksi database
// (di hosting, ganti 4 baris ini dengan data dari panel hosting)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "tpq_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal.");
}

// alamat dasar web, dibuat otomatis dari lokasi folder ini
// jadi tetap benar di localhost maupun di hosting
$protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$root     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$folder   = str_replace('\\', '/', __DIR__);
$path     = str_replace($root, '', $folder);
$base_url = $protokol . '://' . $_SERVER['HTTP_HOST'] . $path . '/';
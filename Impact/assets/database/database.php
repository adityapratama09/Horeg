<?php
// koneksi.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "horeghotel";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Jangan die() di production, tapi untuk debugging OK
    die("Koneksi gagal: " . $e->getMessage() . 
        "<br>Pastikan database '$db' sudah dibuat di phpMyAdmin");
}

// JANGAN ADA spasi/karakter setelah tag penutup ?>
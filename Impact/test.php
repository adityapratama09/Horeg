<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Test Page</h1>";

// Cek session
session_start();
echo "Session ID: " . session_id() . "<br>";

// Cek apakah ada redirect
if (headers_sent()) {
    echo "Headers sudah terkirim<br>";
}

// Data kamar statis sederhana
$rooms = [
    ['name' => 'Standard Room', 'price' => 500000],
    ['name' => 'Superior Room', 'price' => 750000],
    ['name' => 'Deluxe Room', 'price' => 1200000],
    ['name' => 'Executive Room', 'price' => 1800000],
    ['name' => 'Junior Suite', 'price' => 2500000],
    ['name' => 'Suite Room', 'price' => 3500000],
    ['name' => 'Presidential Suite', 'price' => 8000000]
];

foreach($rooms as $index => $room) {
    echo ($index + 1) . ". " . $room['name'] . " - Rp " . number_format($room['price'], 0, ',', '.') . "<br>";
}
?>
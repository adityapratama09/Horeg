<?php
session_start();

// Gunakan jalur koneksi yang konsisten
$path_koneksi = __DIR__ . '/../../../koneksi.php';

if (file_exists($path_koneksi)) {
    require_once($path_koneksi);
} else {
    die("File koneksi.php tidak ditemukan!");
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Ambil data dari POST atau GET
$action  = $_POST['action'] ?? $_GET['action'] ?? '';
$room_id = $_POST['room_id'] ?? $_GET['room_id'] ?? null;
$package = $_POST['package'] ?? 'Room Only'; // Menangkap pilihan paket

// 1. LOGIKA TAMBAH KE KERANJANG
if ($room_id && ($action == 'add' || $_SERVER['REQUEST_METHOD'] == 'POST')) {
    try {
        // Ambil detail kamar dan tipe kamar
        $stmt = $pdo->prepare("
            SELECT r.id, rt.type_name, rt.price_per_night 
            FROM rooms r 
            JOIN room_types rt ON r.room_type_id = rt.id 
            WHERE r.id = ?
        ");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($room) {
            // Logika perhitungan harga berdasarkan paket
            $final_price = $room['price_per_night'];
            if ($package == 'Room Breakfast') {
                $final_price += 150000; // Tambahan biaya sarapan (harus sama dengan di halaman pencarian)
            }

            // Simpan ke session cart dengan ID unik (Room ID + Nama Paket) 
            // agar user bisa pesan tipe kamar yang sama dengan paket berbeda
            $cart_key = $room_id . "_" . str_replace(' ', '', $package);

            $_SESSION['cart'][$cart_key] = [
                'room_id'   => $room['id'],
                'name'      => $room['type_name'],
                'package'   => $package,
                'price'     => $final_price,
                'check_in'  => $_SESSION['temp_check_in'] ?? date('Y-m-d'),
                'check_out' => $_SESSION['temp_check_out'] ?? date('Y-m-d', strtotime('+1 day'))
            ];
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}

// 2. LOGIKA HAPUS DARI KERANJANG
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['room_id'])) {
    $key_to_remove = $_GET['room_id']; // Ini akan menerima cart_key
    if (isset($_SESSION['cart'][$key_to_remove])) {
        unset($_SESSION['cart'][$key_to_remove]);
    }
}

// Kembali ke halaman check-availability
header("Location: check-availability.php");
exit;
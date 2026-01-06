<?php
require_once 'koneksi.php';

echo "<h2>Test Database Connection</h2>";

// Test 1: Cek koneksi
echo "1. Koneksi OK<br>";

// Test 2: Cek database
try {
    $result = $pdo->query("SELECT DATABASE() as db");
    $db_name = $result->fetch()['db'];
    echo "2. Database: " . $db_name . "<br>";
} catch(Exception $e) {
    echo "2. Error: " . $e->getMessage() . "<br>";
}

// Test 3: Cek tabel rooms
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'rooms'");
    if ($stmt->rowCount() > 0) {
        echo "3. Tabel 'rooms' ADA<br>";
        
        // Cek isi
        $data = $pdo->query("SELECT COUNT(*) as total FROM rooms")->fetch();
        echo "   Jumlah data: " . $data['total'] . "<br>";
    } else {
        echo "3. Tabel 'rooms' TIDAK ADA<br>";
    }
} catch(Exception $e) {
    echo "3. Error: " . $e->getMessage() . "<br>";
}

// Test 4: Cek tabel room_types
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'room_types'");
    if ($stmt->rowCount() > 0) {
        echo "4. Tabel 'room_types' ADA<br>";
    } else {
        echo "4. Tabel 'room_types' TIDAK ADA<br>";
    }
} catch(Exception $e) {
    echo "4. Error: " . $e->getMessage() . "<br>";
}

echo "<hr><h3>Jika tabel tidak ada, buat dengan query ini:</h3>";
echo "<pre>";
echo "
CREATE TABLE room_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type_name VARCHAR(100) NOT NULL,
    description TEXT,
    price_per_night DECIMAL(10,2) NOT NULL,
    capacity INT NOT NULL,
    amenities TEXT
);

CREATE TABLE rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    room_type_id INT NOT NULL,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    floor INT,
    view_type VARCHAR(50),
    FOREIGN KEY (room_type_id) REFERENCES room_types(id)
);
";
echo "</pre>";
?>
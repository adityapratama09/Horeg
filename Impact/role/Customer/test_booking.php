<?php
session_start();
require_once('../../koneksi.php');

echo "<h2>Testing Booking System</h2>";

// Test 1: Cek apakah database terhubung
echo "<h3>1. Testing Database Connection</h3>";
try {
    $result = $pdo->query("SELECT DATABASE() as db");
    $data = $result->fetch();
    echo "Database: " . $data['db'] . " ✓<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . " ✗<br>";
}

// Test 2: Cek tabel bookings
echo "<h3>2. Checking bookings table</h3>";
try {
    $result = $pdo->query("SHOW CREATE TABLE bookings");
    $data = $result->fetch();
    echo "Table bookings exists ✓<br>";
    
    // Tampilkan struktur
    echo "<pre>Table structure:\n";
    echo $data['Create Table'] . "</pre>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . " ✗<br>";
}

// Test 3: Coba insert data langsung
echo "<h3>3. Testing Direct Insert</h3>";
try {
    // Cek users yang ada
    echo "Available users:<br>";
    $users = $pdo->query("SELECT id, fullname FROM users LIMIT 5");
    foreach ($users as $user) {
        echo "- ID: " . $user['id'] . ", Name: " . $user['fullname'] . "<br>";
    }
    
    // Cek rooms yang ada
    echo "<br>Available rooms:<br>";
    $rooms = $pdo->query("SELECT id, room_number FROM rooms LIMIT 5");
    foreach ($rooms as $room) {
        echo "- ID: " . $room['id'] . ", Room: " . $room['room_number'] . "<br>";
    }
    
    // Coba insert data
    echo "<br>Trying to insert test data...<br>";
    $booking_code = 'TEST-' . date('YmdHis');
    $customer_id = 1; // Ganti dengan ID user yang ada
    $room_id = 1; // Ganti dengan ID room yang ada
    
    $sql = "INSERT INTO bookings (
        booking_code, customer_id, room_id, customer_name, email, phone, 
        total_price, status, payment_status
    ) VALUES (?, ?, ?, 'Test Customer', 'test@email.com', '123456789', 
        500000, 'pending', 'unpaid')";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$booking_code, $customer_id, $room_id]);
    
    if ($result) {
        echo "SUCCESS! Insert worked ✓<br>";
        echo "Last Insert ID: " . $pdo->lastInsertId() . "<br>";
        
        // Hapus data test
        $pdo->exec("DELETE FROM bookings WHERE booking_code = '$booking_code'");
        echo "Test data cleaned up.<br>";
    } else {
        echo "FAILED! Insert didn't work ✗<br>";
        $error = $stmt->errorInfo();
        echo "Error: " . $error[2] . "<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . " ✗<br>";
}

// Test 4: Cek foreign keys
echo "<h3>4. Checking Foreign Keys</h3>";
try {
    $result = $pdo->query("
        SELECT 
            TABLE_NAME,
            COLUMN_NAME,
            CONSTRAINT_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'bookings'
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    
    echo "Foreign keys in bookings table:<br>";
    foreach ($result as $row) {
        echo "- " . $row['COLUMN_NAME'] . " → " . 
             $row['REFERENCED_TABLE_NAME'] . "." . 
             $row['REFERENCED_COLUMN_NAME'] . "<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . " ✗<br>";
}
?>
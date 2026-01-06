<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('../../koneksi.php');

echo "<h2>Test Database Insert</h2>";

try {
    // Test 1: Cek koneksi
    echo "Testing database connection...<br>";
    $db_name = $pdo->query("SELECT DATABASE() as db")->fetch();
    echo "Connected to: " . $db_name['db'] . "<br>";
    
    // Test 2: Cek tabel
    echo "Checking bookings table...<br>";
    $table = $pdo->query("SHOW TABLES LIKE 'bookings'")->fetch();
    if (!$table) {
        echo "ERROR: bookings table not found!<br>";
        exit;
    }
    echo "bookings table found<br>";
    
    // Test 3: Coba INSERT sederhana
    echo "Testing simple insert...<br>";
    $sql = "INSERT INTO bookings (customer_name, email, total_price, status, payment_status) 
            VALUES ('Test Customer', 'test@email.com', 1000000, 'pending', 'unpaid')";
    
    $result = $pdo->exec($sql);
    
    if ($result) {
        $id = $pdo->lastInsertId();
        echo "SUCCESS! Inserted ID: " . $id . "<br>";
        
        // Cek data
        $check = $pdo->query("SELECT * FROM bookings WHERE id = $id")->fetch();
        echo "Data inserted:<pre>";
        print_r($check);
        echo "</pre>";
    } else {
        echo "FAILED!<br>";
    }
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "<br>";
}
?>
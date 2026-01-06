<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('../../koneksi.php');

echo "<h2>Direct Insert Test</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "INSERT INTO bookings 
                (customer_name, email, room_type, total_price, status, payment_status, created_at) 
                VALUES (?, ?, ?, ?, 'pending', 'unpaid', NOW())";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $_POST['name'],
            $_POST['email'],
            $_POST['room'],
            $_POST['price']
        ]);
        
        if ($result) {
            $id = $pdo->lastInsertId();
            echo "✅ SUCCESS! Inserted ID: " . $id . "<br>";
            
            // Show the data
            $check = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
            $check->execute([$id]);
            $data = $check->fetch();
            
            echo "<pre>";
            print_r($data);
            echo "</pre>";
            
            echo "<a href='my-booking.php'>Check in My Booking</a><br>";
            echo "<a href='test_booking_debug.php'>Back to Test</a>";
            
        } else {
            echo "❌ FAILED!<br>";
            echo "<pre>";
            print_r($stmt->errorInfo());
            echo "</pre>";
        }
        
    } catch (Exception $e) {
        echo "❌ ERROR: " . $e->getMessage() . "<br>";
    }
}
?>
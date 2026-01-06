<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Set session untuk testing
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'customer';

require_once('../../koneksi.php');

echo "<h2>Test My Booking</h2>";

// 1. Cek data customer
$customer_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id, fullname, email, phone FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

echo "<h3>1. Customer Data:</h3>";
if ($customer) {
    echo "✅ Customer found:<br>";
    echo "ID: " . $customer['id'] . "<br>";
    echo "Name: " . $customer['fullname'] . "<br>";
    echo "Email: " . $customer['email'] . "<br>";
    echo "Phone: " . $customer['phone'] . "<br>";
} else {
    echo "❌ Customer NOT FOUND with ID: " . $customer_id . "<br>";
}

// 2. Cek data di bookings table
echo "<h3>2. Data in bookings table for email: " . $customer['email'] . "</h3>";
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE email = ? ORDER BY created_at DESC");
$stmt->execute([$customer['email']]);
$bookings = $stmt->fetchAll();

if (count($bookings) > 0) {
    echo "✅ Found " . count($bookings) . " bookings:<br>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Booking Code</th><th>Name</th><th>Room</th><th>Total</th><th>Status</th><th>Created</th></tr>";
    foreach ($bookings as $booking) {
        echo "<tr>";
        echo "<td>" . $booking['id'] . "</td>";
        echo "<td>" . $booking['booking_code'] . "</td>";
        echo "<td>" . $booking['customer_name'] . "</td>";
        echo "<td>" . $booking['room_type'] . "</td>";
        echo "<td>" . $booking['total_price'] . "</td>";
        echo "<td>" . $booking['status'] . "</td>";
        echo "<td>" . $booking['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No bookings found for this email<br>";
    
    // Cek semua data di bookings
    echo "<h3>3. All data in bookings table:</h3>";
    $all_bookings = $pdo->query("SELECT * FROM bookings ORDER BY id DESC LIMIT 10")->fetchAll();
    if (count($all_bookings) > 0) {
        echo "Total records in bookings: " . count($all_bookings) . "<br>";
        echo "<pre>";
        print_r($all_bookings);
        echo "</pre>";
    } else {
        echo "❌ No data in bookings table at all!<br>";
    }
}

// 3. Test query tanpa filter
echo "<h3>4. Test query (all bookings):</h3>";
$test = $pdo->query("SELECT COUNT(*) as total FROM bookings")->fetch();
echo "Total bookings in database: " . $test['total'] . "<br>";

// 4. Manual insert untuk testing
echo "<h3>5. Manual insert test:</h3>";
?>
<form method="POST">
    <input type="hidden" name="test_insert" value="1">
    <button type="submit">Insert Test Booking</button>
</form>

<?php
if (isset($_POST['test_insert'])) {
    try {
        $booking_code = 'TEST' . date('YmdHis');
        $sql = "INSERT INTO bookings 
                (booking_code, customer_name, email, phone, room_type, total_price, 
                 status, payment_status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', 'unpaid', NOW())";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $booking_code,
            $customer['fullname'],
            $customer['email'],
            $customer['phone'],
            'Test Room',
            1000000
        ]);
        
        if ($result) {
            $id = $pdo->lastInsertId();
            echo "✅ Test insert success! ID: " . $id . "<br>";
            echo "<meta http-equiv='refresh' content='2'>";
        }
        
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "<br>";
    }
}
?>
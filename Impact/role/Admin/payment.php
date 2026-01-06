<?php
// 1. KONEKSI DATABASE DULU
require_once '../../booking.php';  // ini file buat koneksi ke database

// 2. QUERY UNTUK AMBIL DATA PAYMENT METHOD
$sql = "SELECT pm.name AS payment_method, pt.name AS payment_type, pt.provider
        FROM payment_methods pm
        LEFT JOIN payment_types pt ON pm.id = pt.payment_method_id
        WHERE pm.is_active = 1 AND pt.is_active = 1
        ORDER BY pm.id, pt.id";

// 3. JALANKAN QUERY
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Methods</title>
</head>
<body>
    <h2>🏧 Pilih Metode Pembayaran</h2>
    
    <form method="POST" action="process_payment.php">
        <select name="payment_method">
            <?php while($row = $result->fetch_assoc()): ?>
            <option value="<?php echo $row['payment_type']; ?>">
                <?php echo $row['payment_method'] . " - " . $row['payment_type']; ?>
            </option>
            <?php endwhile; ?>
        </select>
        
        <button type="submit">Bayar Sekarang</button>
    </form>
</body>
</html>
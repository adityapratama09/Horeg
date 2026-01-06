<?php
// 1. KONEKSI DATABASE
require_once '../includes/config.php';

// 2. AMBIL DATA DARI FORM
$booking_id = $_POST['booking_id'];
$method_id = $_POST['payment_method_id'];
$type_id = $_POST['payment_type_id'];
$amount = $_POST['amount'];

// 3. SIMPAN KE TABEL PAYMENTS (INI LANGKAH 7 YANG PERTAMA!)
$sql1 = "INSERT INTO payments (booking_id, payment_method_id, payment_type_id, amount, status)
         VALUES (?, ?, ?, ?, 'pending')";

$stmt1 = $conn->prepare($sql1);
$stmt1->bind_param("iiid", $booking_id, $method_id, $type_id, $amount);
$stmt1->execute();

// 4. UPDATE STATUS BOOKING (INI LANGKAH 7 YANG KEDUA!)
$sql2 = "UPDATE bookings 
         SET paid_amount = paid_amount + ?,
             payment_status = CASE 
                 WHEN paid_amount + ? >= total_amount THEN 'paid'
                 WHEN paid_amount + ? > 0 THEN 'partially_paid'
                 ELSE 'unpaid'
             END
         WHERE id = ?";

$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("dddi", $amount, $amount, $amount, $booking_id);
$stmt2->execute();

echo "✅ Pembayaran berhasil diproses!";
?>
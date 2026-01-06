<?php
session_start();
require_once('../../koneksi.php');

// 1. PEMANGGILAN LIBRARY PHPMAILER (Pastikan folder 'phpmailer' ada di lokasi ini)
require 'phpmailer/Exception.php';
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_GET['code'])) {
    die("Akses ditolak. Kode booking tidak ditemukan.");
}

$booking_code = $_GET['code'];

try {
    $sql = "SELECT * FROM bookings WHERE booking_code = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$booking_code]);
    $b = $stmt->fetch();

    if (!$b) die("Data booking tidak ditemukan.");
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Persiapan Variabel
$customer_email = $b['email'] ?? '';
$customer_name = $b['customer_name'] ?? 'Tamu';
$room_type = $b['room_type'] ?? '-';
$total_price = number_format(($b['total_price'] ?? 0), 0, ',', '.');
$check_in = isset($b['check_in']) ? date('d M Y', strtotime($b['check_in'])) : '-';

// 2. LOGIKA KIRIM EMAIL OTOMATIS SAAT TOMBOL DIKLIK
if (isset($_POST['send_direct_email'])) {
    $mail = new PHPMailer(true);
    try {
        // Konfigurasi SMTP Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'email-hotel-anda@gmail.com'; // GANTI dengan email hotel Anda
        $mail->Password   = 'xxxx xxxx xxxx xxxx';         // GANTI dengan 16 digit App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Pengaturan Pengirim & Penerima
        $mail->setFrom('email-hotel-anda@gmail.com', 'Horeg Luxury Hotel');
        $mail->addAddress($customer_email, $customer_name); 

        // Isi Email (Format HTML agar rapi)
        $mail->isHTML(true);
        $mail->Subject = "Bukti Reservasi Hotel Horeg - " . $booking_code;
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px; max-width: 600px;'>
                <h2 style='color: #d4af37;'>HOREG LUXURY HOTEL</h2>
                <p>Halo <b>$customer_name</b>, berikut adalah bukti reservasi Anda:</p>
                <hr>
                <p><b>Kode Booking:</b> $booking_code</p>
                <p><b>Tipe Kamar:</b> $room_type</p>
                <p><b>Check-in:</b> $check_in</p>
                <p><b>Total Bayar:</b> Rp $total_price</p>
                <hr>
                <p style='font-size: 12px; color: #777;'>*Harap simpan email ini untuk ditunjukkan saat check-in.</p>
            </div>";

        $mail->send();
        echo "<script>alert('Email Berhasil Dikirim ke $customer_email');</script>";
    } catch (Exception $e) {
        echo "<script>alert('Gagal mengirim email: {$mail->ErrorInfo}');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Receipt - <?php echo htmlspecialchars($booking_code); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 40px; }
        .receipt-card { max-width: 700px; margin: auto; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-top: 8px solid #d4af37; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h2 { margin: 0; color: #d4af37; letter-spacing: 2px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .item-label { font-size: 12px; color: #888; text-transform: uppercase; font-weight: bold; }
        .item-value { font-size: 15px; color: #333; font-weight: 600; margin-top: 5px; }
        .divider { border-top: 1px dashed #eee; margin: 20px 0; }
        .total-box { background: #fffdf5; padding: 20px; border-radius: 10px; border: 1px solid #f9f1d7; text-align: right; }
        .action-area { text-align: center; margin-top: 30px; display: flex; justify-content: center; gap: 15px; }
        .btn-action { padding: 12px 25px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; }
        .btn-action i { margin-right: 8px; }
        .btn-print { background: #d4af37; color: #000; }
        .btn-email { background: #333; color: #fff; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>

<div class="receipt-card">
    <div class="header">
        <h2>HOREG LUXURY HOTEL</h2>
        <p style="margin:5px 0; color:#777;">Bukti Reservasi Digital</p>
        <h3 style="margin-top:20px;"><?php echo htmlspecialchars($booking_code); ?></h3>
    </div>

    <div class="divider"></div>

    <div class="info-grid">
        <div><div class="item-label">Nama Tamu</div><div class="item-value"><?php echo htmlspecialchars($customer_name); ?></div></div>
        <div><div class="item-label">Email Pelanggan</div><div class="item-value"><?php echo htmlspecialchars($customer_email); ?></div></div>
    </div>

    <div class="info-grid">
        <div><div class="item-label">Tipe Kamar</div><div class="item-value"><?php echo htmlspecialchars($room_type); ?></div></div>
        <div><div class="item-label">Check-In</div><div class="item-value"><?php echo $check_in; ?></div></div>
    </div>

    <div class="divider"></div>

    <div class="total-box">
        <div class="item-label">Total Pembayaran</div>
        <div class="item-value" style="font-size: 20px; color: #d4af37;">Rp <?php echo $total_price; ?></div>
    </div>

    <div class="action-area no-print">
        <button class="btn-action btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> CETAK BUKTI
        </button>
        
        <form method="POST">
            <button type="submit" name="send_direct_email" class="btn-action btn-email">
                <i class="fas fa-envelope"></i> KIRIM KE EMAIL
            </button>
        </form>
    </div>
</div>

</body>
</html>
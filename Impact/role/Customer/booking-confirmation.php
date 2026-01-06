<?php
session_start();
require_once '../../koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// 1. CEK LOGIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: ../../login.php");
    exit();
}

// 2. CEK APAKAH ADA ID BOOKING DARI PROCESS-BOOKING.PHP
if (!isset($_GET['id'])) {
    // Jika tidak ada ID, coba cari dari session
    if (isset($_SESSION['last_booking_id'])) {
        $booking_id = $_SESSION['last_booking_id'];
    } else {
        header("Location: my-booking.php");
        exit();
    }
} else {
    $booking_id = $_GET['id'];
}

// 3. AMBIL DATA BOOKING
try {
    $stmt = $pdo->prepare("
        SELECT b.*, r.room_number, rt.type_name, rt.image_url,
               u.fullname, u.email, u.phone
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN room_types rt ON r.room_type_id = rt.id
        JOIN users u ON b.customer_id = u.id
        WHERE b.id = ? AND b.customer_id = ?
    ");
    
    $stmt->execute([$booking_id, $_SESSION['user_id']]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        header("Location: my-booking.php");
        exit();
    }
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Hapus session booking data jika ada
if (isset($_SESSION['booking_data'])) {
    unset($_SESSION['booking_data']);
}

// Simpan booking ID terakhir di session (untuk backup)
$_SESSION['last_booking_id'] = $booking_id;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - Hotel Horeg</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }
        
        .success-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: #28a745;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 40px;
        }
        
        .booking-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin: 25px 0;
            border-left: 5px solid #007bff;
        }
        
        .booking-code {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
            display: inline-block;
            margin: 15px 0;
        }
        
        .status-badge {
            background: #ffc107;
            color: #856404;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }
        
        .next-steps {
            background: #e8f4f8;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
            text-align: left;
        }
        
        .next-steps li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-action {
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            margin: 10px;
            transition: all 0.3s;
        }
        
        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .admin-processing {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .admin-processing i {
            color: #0c5460;
            font-size: 24px;
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .whatsapp-btn {
            background: #25D366;
            color: white;
            border: none;
        }
        
        .whatsapp-btn:hover {
            background: #1da851;
            color: white;
        }
    </style>
</head>
<body>

<div class="success-container">
    <!-- ✅ ICON CEKLIS HIJAU -->
    <div class="success-icon">
        <i class="fas fa-check"></i>
    </div>
    
    <h1 class="mb-3">Pembayaran Berhasil!</h1>
    <p class="text-muted mb-4">Terima kasih telah melakukan booking di Hotel Horeg</p>
    
    <!-- KODE BOOKING -->
    <div class="booking-code">
        <?= htmlspecialchars($booking['booking_code'] ?? 'BOOK-' . str_pad($booking['id'], 6, '0', STR_PAD_LEFT)) ?>
    </div>
    
    <!-- STATUS -->
    <div class="status-badge">
        <i class="fas fa-clock"></i>
        STATUS: <?= strtoupper($booking['status']) ?>
    </div>
    
    <!-- DETAIL BOOKING -->
    <div class="booking-card">
        <h5 class="mb-3">Detail Booking</h5>
        <div class="row text-start">
            <div class="col-md-6 mb-2">
                <strong><i class="fas fa-bed me-2"></i>Kamar:</strong>
                <p><?= htmlspecialchars($booking['type_name']) ?> - Room <?= htmlspecialchars($booking['room_number']) ?></p>
            </div>
            <div class="col-md-6 mb-2">
                <strong><i class="fas fa-calendar me-2"></i>Tanggal:</strong>
                <p>
                    <?= date('d M Y', strtotime($booking['check_in_date'])) ?> - 
                    <?= date('d M Y', strtotime($booking['check_out_date'])) ?>
                    (<?= $booking['total_nights'] ?> malam)
                </p>
            </div>
            <div class="col-md-6 mb-2">
                <strong><i class="fas fa-user me-2"></i>Nama:</strong>
                <p><?= htmlspecialchars($booking['fullname']) ?></p>
            </div>
            <div class="col-md-6 mb-2">
                <strong><i class="fas fa-money-bill-wave me-2"></i>Total:</strong>
                <p class="text-success fw-bold">Rp <?= number_format($booking['total_price'], 0, ',', '.') ?></p>
            </div>
            <div class="col-md-6 mb-2">
                <strong><i class="fas fa-wallet me-2"></i>Metode:</strong>
                <p><?= htmlspecialchars($booking['payment_method']) ?> - <?= htmlspecialchars($booking['payment_detail']) ?></p>
            </div>
            <div class="col-md-6 mb-2">
                <strong><i class="fas fa-clock me-2"></i>Booking Date:</strong>
                <p><?= date('d M Y H:i', strtotime($booking['booking_date'])) ?></p>
            </div>
        </div>
    </div>
    
    <!-- ✅ ADMIN SEDANG MEMPROSES -->
    <div class="admin-processing pulse-animation">
        <i class="fas fa-cogs fa-spin"></i>
        <div>
            <strong>Admin sedang memproses booking Anda</strong>
            <p class="mb-0 small">Status akan berubah menjadi "Confirmed" setelah diverifikasi</p>
        </div>
    </div>
    
    <!-- NEXT STEPS -->
    <div class="next-steps">
        <h6><i class="fas fa-list-check me-2"></i>Langkah Selanjutnya:</h6>
        <ul class="mb-0">
            <li>
                <i class="fas fa-envelope text-primary"></i>
                <span>Cek email <strong><?= htmlspecialchars($booking['email']) ?></strong> untuk konfirmasi</span>
            </li>
            <li>
                <i class="fas fa-bell text-warning"></i>
                <span>Pantau status booking di halaman "My Booking"</span>
            </li>
            <li>
                <i class="fas fa-phone text-success"></i>
                <span>Hubungi kami jika ada pertanyaan</span>
            </li>
            <li>
                <i class="fas fa-calendar-day text-info"></i>
                <span>Check-in pada tanggal yang telah dipilih</span>
            </li>
        </ul>
    </div>
    
    <!-- ACTION BUTTONS -->
    <div class="mt-4">
        <a href="my-booking.php" class="btn btn-primary btn-action">
            <i class="fas fa-calendar-alt me-2"></i>Lihat My Booking
        </a>
        
        <a href="whatsapp://send?phone=628123456789&text=Halo%20Admin,%20saya%20baru%20booking%20dengan%20kode%20<?= urlencode($booking['booking_code'] ?? '') ?>%20dan%20ingin%20konfirmasi" 
           class="btn whatsapp-btn btn-action">
            <i class="fab fa-whatsapp me-2"></i>Chat Admin via WhatsApp
        </a>
        
        <a href="check-availability.php" class="btn btn-outline-primary btn-action">
            <i class="fas fa-plus me-2"></i>Booking Lagi
        </a>
    </div>
    
    <!-- INFO PENTING -->
    <div class="alert alert-light border mt-4">
        <div class="d-flex">
            <i class="fas fa-info-circle text-info me-3 mt-1"></i>
            <div>
                <small class="d-block mb-1"><strong>Perhatian:</strong> Simpan kode booking untuk keperluan check-in</small>
                <small class="d-block mb-1"><strong>Check-in:</strong> 14:00 WIB | <strong>Check-out:</strong> 12:00 WIB</small>
                <small class="d-block">Booking dapat dibatalkan maksimal 24 jam sebelum check-in</small>
            </div>
        </div>
    </div>
</div>

<!-- AUTO REDIRECT KE MY-BOOKING SETELAH 10 DETIK -->
<script>
    setTimeout(function() {
        document.querySelector('.btn-primary').click();
    }, 10000); // 10 detik
    
    // Hitung mundur
    let countdown = 10;
    const countdownElement = document.createElement('div');
    countdownElement.className = 'text-muted small mt-3';
    countdownElement.innerHTML = `Otomatis redirect ke My Booking dalam <span id="countdown">${countdown}</span> detik...`;
    document.querySelector('.success-container').appendChild(countdownElement);
    
    setInterval(function() {
        countdown--;
        document.getElementById('countdown').textContent = countdown;
        if (countdown <= 0) {
            window.location.href = 'my-booking.php';
        }
    }, 1000);
</script>

</body>
</html>
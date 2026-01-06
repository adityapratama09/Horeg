<?php
session_start();
require_once('../../koneksi.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Ambil data dari form sebelumnya
$room_id = isset($_POST['room_id']) ? intval($_POST['room_id']) : 0;
$check_in = isset($_POST['check_in']) ? $_POST['check_in'] : '';
$check_out = isset($_POST['check_out']) ? $_POST['check_out'] : '';
$nights = isset($_POST['nights']) ? intval($_POST['nights']) : 1;
$total_price = isset($_POST['total_price']) ? floatval($_POST['total_price']) : 0;
$adults = isset($_POST['adults']) ? intval($_POST['adults']) : 2;
$children = isset($_POST['children']) ? intval($_POST['children']) : 0;
$special_requests = isset($_POST['special_requests']) ? $_POST['special_requests'] : '';

// Validasi data
if (!$room_id || !$check_in || !$check_out) {
    header('Location: rooms.php');
    exit();
}

// Ambil detail kamar
try {
    $sql = "
        SELECT r.*, rt.type_name, rt.price_per_night, rt.capacity, 
               rt.room_size, rt.bed_type, rt.image_url
        FROM rooms r 
        JOIN room_types rt ON r.room_type_id = rt.id 
        WHERE r.id = :room_id
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':room_id' => $room_id]);
    $room = $stmt->fetch();
    
    if (!$room) {
        header('Location: rooms.php');
        exit();
    }
    
    // Ambil data user
    $user_sql = "SELECT * FROM users WHERE id = :user_id";
    $user_stmt = $pdo->prepare($user_sql);
    $user_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $user = $user_stmt->fetch();
    
} catch(Exception $e) {
    die("Error: " . $e->getMessage());
}

// Proses booking jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'transfer';
    $guest_name = isset($_POST['guest_name']) ? $_POST['guest_name'] : $user['fullname'];
    $guest_email = isset($_POST['guest_email']) ? $_POST['guest_email'] : $user['email'];
    $guest_phone = isset($_POST['guest_phone']) ? $_POST['guest_phone'] : $user['phone'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Buat booking
        $booking_sql = "
            INSERT INTO bookings (
                user_id, room_id, check_in_date, check_out_date, 
                total_nights, total_price, adults, children,
                special_requests, guest_name, guest_email, guest_phone,
                payment_method, status, booking_date
            ) VALUES (
                :user_id, :room_id, :check_in, :check_out, 
                :nights, :total_price, :adults, :children,
                :special_requests, :guest_name, :guest_email, :guest_phone,
                :payment_method, 'pending', NOW()
            )
        ";
        
        $stmt = $pdo->prepare($booking_sql);
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':room_id' => $room_id,
            ':check_in' => $check_in,
            ':check_out' => $check_out,
            ':nights' => $nights,
            ':total_price' => $total_price,
            ':adults' => $adults,
            ':children' => $children,
            ':special_requests' => $special_requests,
            ':guest_name' => $guest_name,
            ':guest_email' => $guest_email,
            ':guest_phone' => $guest_phone,
            ':payment_method' => $payment_method
        ]);
        
        $booking_id = $pdo->lastInsertId();
        
        // 2. Update status kamar
        $update_room_sql = "UPDATE rooms SET status = 'booked' WHERE id = :room_id";
        $stmt = $pdo->prepare($update_room_sql);
        $stmt->execute([':room_id' => $room_id]);
        
        $pdo->commit();
        
        // Redirect ke halaman konfirmasi
        header("Location: booking-confirmation.php?id=$booking_id");
        exit();
        
    } catch(Exception $e) {
        $pdo->rollBack();
        $error_message = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail</title>
        <title>Detail Pembayaran - HoReg Hotel</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #b8860b;
            --secondary: #8b4513;
            --dark: #1a1a1a;
            --light: #f8f9fa;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f9f9f9;
            padding-top: 80px;
        }
        
        h1, h2, h3, h4, h5, .logo {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }
        
        .navbar {
            background: rgba(26, 26, 26, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 50px 0;
            margin-bottom: 40px;
        }
        
        .booking-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .booking-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .booking-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
        }
        
        .booking-body {
            padding: 30px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .form-section h5 {
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .form-section h5 i {
            margin-right: 10px;
        }
        
        .customer-info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .customer-info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ddd;
        }
        
        .customer-info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .info-label {
            color: #666;
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            color: #333;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .payment-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .payment-option:hover {
            border-color: var(--primary);
            background: #fffaf0;
        }
        
        .payment-option.selected {
            border-color: var(--primary);
            background: #fffaf0;
            box-shadow: 0 5px 15px rgba(184, 134, 11, 0.1);
        }
        
        .payment-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .payment-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ddd;
        }
        
        .summary-item.total {
            border-bottom: 2px solid var(--primary);
            font-weight: 600;
            font-size: 1.2rem;
            margin-top: 10px;
            padding-top: 10px;
        }
        
        .btn-confirm {
            background: var(--primary);
            color: white;
            padding: 15px 40px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
            display: block;
            width: 100%;
            font-size: 1.1rem;
            margin-top: 20px;
        }
        
        .btn-confirm:hover {
            background: #a0780a;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(184, 134, 11, 0.3);
        }
        
        .room-preview {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .room-preview img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .alert-info {
            background: #e7f1ff;
            border: 1px solid #b3d4fc;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
        }
        
        @media (max-width: 768px) {
            .payment-methods {
                grid-template-columns: 1fr;
            }
            
            .booking-body {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- NAVIGASI -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand logo" href="index.php">
                <i class="bi bi-building me-2"></i>
                <span class="text-warning">HoReg</span>Hotel
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="rooms.php">Kamar</a></li>
                    <li class="nav-item"><a class="nav-link active" href="check-availability.php">Cek Ketersediaan</a></li>
                    <li class="nav-item"><a class="nav-link" href="my-bookings.php">Pesanan Saya</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-2"></i>
                            <span><?php echo htmlspecialchars($user['fullname']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="my-bookings.php">
                                <i class="bi bi-calendar-check me-2"></i> Pesanan Saya
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- PAGE HEADER -->
    <section class="page-header">
        <div class="container text-center">
            <h1 class="mb-3">Detail Pembayaran</h1>
            <p class="lead mb-0">Langkah 2: Verifikasi data dan pilih metode pembayaran</p>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <div class="container booking-container">
        <form method="POST" action="">
            <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
            <input type="hidden" name="check_in" value="<?php echo $check_in; ?>">
            <input type="hidden" name="check_out" value="<?php echo $check_out; ?>">
            <input type="hidden" name="nights" value="<?php echo $nights; ?>">
            <input type="hidden" name="total_price" value="<?php echo $total_price; ?>">
            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
            <input type="hidden" name="children" value="<?php echo $children; ?>">
            <input type="hidden" name="special_requests" value="<?php echo htmlspecialchars($special_requests); ?>">
            
            <div class="row">
                <!-- LEFT COLUMN: Customer Details & Payment -->
                <div class="col-lg-8">
                    <div class="booking-card">
                        <div class="booking-header">
                            <h4 class="mb-2">Data Customer & Pembayaran</h4>
                            <p class="mb-0">Pastikan data Anda sudah benar</p>
                        </div>
                        
                        <div class="booking-body">
                            <!-- Customer Information -->
                            <div class="form-section">
                                <h5><i class="bi bi-person-badge"></i> Informasi Pemesan</h5>
                                
                                <div class="customer-info-box">
                                    <div class="customer-info-item">
                                        <span class="info-label">Nama Lengkap</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['fullname']); ?></span>
                                    </div>
                                    
                                    <div class="customer-info-item">
                                        <span class="info-label">Email</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                                    </div>
                                    
                                    <div class="customer-info-item">
                                        <span class="info-label">Telepon</span>
                                        <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?: '-'); ?></span>
                                    </div>
                                    
                                    <div class="customer-info-item">
                                        <span class="info-label">Status</span>
                                        <span class="info-value badge bg-success">Terverifikasi</span>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <strong>Informasi:</strong> Data di atas akan digunakan untuk konfirmasi booking dan invoice. 
                                    Pastikan email dan nomor telepon aktif.
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div class="form-section">
                                <h5><i class="bi bi-credit-card"></i> Metode Pembayaran *</h5>
                                <p class="text-muted mb-3">Pilih metode pembayaran yang Anda inginkan</p>
                                
                                <div class="payment-methods">
                                    <!-- Transfer Bank -->
                                    <div class="payment-option" data-method="transfer">
                                        <div class="payment-icon">
                                            <i class="bi bi-bank"></i>
                                        </div>
                                        <h6>Transfer Bank</h6>
                                        <small class="text-muted">BCA, Mandiri, BNI, BRI</small>
                                    </div>
                                    
                                    <!-- Virtual Account -->
                                    <div class="payment-option" data-method="va">
                                        <div class="payment-icon">
                                            <i class="bi bi-building"></i>
                                        </div>
                                        <h6>Virtual Account</h6>
                                        <small class="text-muted">Pembayaran via VA Bank</small>
                                    </div>
                                    
                                    <!-- E-Wallet -->
                                    <div class="payment-option" data-method="ewallet">
                                        <div class="payment-icon">
                                            <i class="bi bi-wallet2"></i>
                                        </div>
                                        <h6>E-Wallet</h6>
                                        <small class="text-muted">GoPay, OVO, Dana, LinkAja</small>
                                    </div>
                                    
                                    <!-- QRIS -->
                                    <div class="payment-option" data-method="qris">
                                        <div class="payment-icon">
                                            <i class="bi bi-qr-code"></i>
                                        </div>
                                        <h6>QRIS</h6>
                                        <small class="text-muted">Scan QR Code</small>
                                    </div>
                                </div>
                                
                                <input type="hidden" name="payment_method" id="payment_method" value="transfer" required>
                                
                                <!-- Payment Details -->
                                <div class="payment-details" id="transfer_details" style="display: block;">
                                    <h6><i class="bi bi-info-circle me-2"></i> Instruksi Pembayaran Transfer Bank:</h6>
                                    <ol class="mb-0">
                                        <li>Transfer ke rekening: <strong>BCA 123-456-7890 a.n. HoReg Hotel</strong></li>
                                        <li>Jumlah transfer: <strong>Rp <?php echo number_format($total_price, 0, ',', '.'); ?></strong></li>
                                        <li>Tambahkan kode unik: <strong><?php echo rand(100, 999); ?></strong></li>
                                        <li>Konfirmasi pembayaran maksimal 24 jam</li>
                                    </ol>
                                </div>
                                
                                <div class="payment-details" id="va_details" style="display: none;">
                                    <h6><i class="bi bi-info-circle me-2"></i> Instruksi Virtual Account:</h6>
                                    <ol class="mb-0">
                                        <li>Virtual Account akan dikirim via email setelah booking</li>
                                        <li>Bayar via ATM/mobile banking</li>
                                        <li>Pembayaran otomatis terverifikasi</li>
                                    </ol>
                                </div>
                                
                                <div class="payment-details" id="ewallet_details" style="display: none;">
                                    <h6><i class="bi bi-info-circle me-2"></i> Instruksi E-Wallet:</h6>
                                    <ol class="mb-0">
                                        <li>Pilih e-wallet di halaman berikutnya</li>
                                        <li>Scan QR atau input kode pembayaran</li>
                                        <li>Konfirmasi instan</li>
                                    </ol>
                                </div>
                                
                                <div class="payment-details" id="qris_details" style="display: none;">
                                    <h6><i class="bi bi-info-circle me-2"></i> Instruksi QRIS:</h6>
                                    <ol class="mb-0">
                                        <li>Scan QR code di halaman berikutnya</li>
                                        <li>Bayar via aplikasi bank/e-wallet</li>
                                        <li>Konfirmasi otomatis</li>
                                    </ol>
                                </div>
                            </div>

                            <!-- Guest Information -->
                            <div class="form-section">
                                <h5><i class="bi bi-person-plus"></i> Data Tamu Utama</h5>
                                
                                <div class="mb-3">
                                    <label class="form-label">Nama Tamu Utama *</label>
                                    <input type="text" 
                                           name="guest_name" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($user['fullname']); ?>"
                                           required>
                                    <small class="text-muted">Nama yang akan digunakan untuk check-in</small>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Tamu *</label>
                                        <input type="email" 
                                               name="guest_email" 
                                               class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>"
                                               required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Telepon Tamu *</label>
                                        <input type="tel" 
                                               name="guest_phone" 
                                               class="form-control" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?: ''); ?>"
                                               required
                                               placeholder="0812-3456-7890">
                                    </div>
                                </div>
                            </div>

                            <!-- Terms & Conditions -->
                            <div class="form-section">
                                <h5><i class="bi bi-file-text"></i> Syarat & Ketentuan</h5>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="terms" 
                                           required>
                                    <label class="form-check-label" for="terms">
                                        Saya setuju dengan <a href="#" class="text-primary">Syarat & Ketentuan</a> dan 
                                        <a href="#" class="text-primary">Kebijakan Privasi</a> HoReg Hotel
                                    </label>
                                </div>
                                
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="cancellation" 
                                           required>
                                    <label class="form-check-label" for="cancellation">
                                        Saya memahami bahwa pembatalan dapat dilakukan maksimal 24 jam sebelum check-in 
                                        dengan biaya administrasi 10%
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Summary & Actions -->
                <div class="col-lg-4">
                    <!-- Room Preview -->
                    <div class="room-preview">
                        <img src="<?php echo $room['image_url'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=400&h=300&fit=crop'; ?>" 
                             alt="<?php echo $room['type_name']; ?>">
                        <h5>Kamar <?php echo $room['room_number']; ?></h5>
                        <p class="text-primary mb-2"><?php echo $room['type_name']; ?></p>
                        <div class="mb-2">
                            <i class="bi bi-people text-muted me-1"></i>
                            <small>Kapasitas: <?php echo $room['capacity']; ?> orang</small>
                        </div>
                        <div class="mb-2">
                            <i class="bi bi-arrows-fullscreen text-muted me-1"></i>
                            <small>Luas: <?php echo $room['room_size']; ?>m²</small>
                        </div>
                        <div class="mb-2">
                            <i class="bi bi-bed text-muted me-1"></i>
                            <small>Tempat tidur: <?php echo $room['bed_type']; ?></small>
                        </div>
                    </div>

                    <!-- Booking Summary -->
                    <div class="booking-card">
                        <div class="booking-header">
                            <h4 class="mb-2">Ringkasan Booking</h4>
                        </div>
                        <div class="booking-body">
                            <div class="summary-item">
                                <span>Kamar</span>
                                <span><?php echo $room['type_name']; ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Check-in</span>
                                <span><?php echo date('d M Y', strtotime($check_in)); ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Check-out</span>
                                <span><?php echo date('d M Y', strtotime($check_out)); ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Durasi</span>
                                <span><?php echo $nights; ?> malam</span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Jumlah Tamu</span>
                                <span><?php echo $adults; ?> dewasa, <?php echo $children; ?> anak</span>
                            </div>
                            
                            <?php if(!empty($special_requests)): ?>
                            <div class="summary-item">
                                <span>Permintaan Khusus</span>
                                <span><i class="bi bi-check text-success"></i></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="summary-item">
                                <span>Harga per malam</span>
                                <span>Rp <?php echo number_format($room['price_per_night'], 0, ',', '.'); ?></span>
                            </div>
                            
                            <div class="summary-item total">
                                <span>Total Pembayaran</span>
                                <span>Rp <?php echo number_format($total_price, 0, ',', '.'); ?></span>
                            </div>
                            
                            <button type="submit" name="confirm_booking" class="btn-confirm">
                                <i class="bi bi-check-circle me-2"></i> Konfirmasi & Bayar
                            </button>
                            
                            <div class="mt-3 text-center">
                                <small class="text-muted">
                                    <i class="bi bi-shield-lock me-1"></i> Transaksi 100% aman
                                </small>
                            </div>
                            
                            <div class="mt-2 text-center">
                                <a href="booking.php?room_id=<?php echo $room_id; ?>&check_in=<?php echo $check_in; ?>&check_out=<?php echo $check_out; ?>" 
                                   class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Form
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- FOOTER -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <a class="navbar-brand logo mb-3 d-inline-block" href="index.php">
                        <i class="bi bi-building me-2"></i>
                        <span class="text-warning">HoReg</span>Hotel
                    </a>
                    <p class="text-light mb-0">
                        &copy; 2024 HoReg Hotel. Semua hak dilindungi.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <i class="bi bi-telephone text-warning me-2"></i>+62 21 1234 5678
                        <i class="bi bi-envelope text-warning ms-3 me-2"></i>info@horeghotel.com
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Payment method selection
            const paymentOptions = document.querySelectorAll('.payment-option');
            const paymentMethodInput = document.getElementById('payment_method');
            const paymentDetails = document.querySelectorAll('.payment-details');
            
            paymentOptions.forEach(option => {
                option.addEventListener('click', function() {
                    // Remove selected class from all options
                    paymentOptions.forEach(opt => opt.classList.remove('selected'));
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Update hidden input value
                    const method = this.getAttribute('data-method');
                    paymentMethodInput.value = method;
                    
                    // Show corresponding payment details
                    paymentDetails.forEach(detail => {
                        detail.style.display = 'none';
                    });
                    
                    document.getElementById(method + '_details').style.display = 'block';
                });
            });
            
            // Select first payment option by default
            if (paymentOptions.length > 0) {
                paymentOptions[0].click();
            }
            
            // Form validation
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const terms = document.getElementById('terms');
                const cancellation = document.getElementById('cancellation');
                
                if (!terms.checked || !cancellation.checked) {
                    e.preventDefault();
                    alert('Anda harus menyetujui syarat dan ketentuan!');
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>
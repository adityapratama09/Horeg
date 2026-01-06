<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<!-- ===== DEBUG INFO ===== -->\n";
echo "<!-- Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . " -->\n";
echo "<!-- Session role: " . ($_SESSION['role'] ?? 'NOT SET') . " -->\n";
require_once('../../koneksi.php');
date_default_timezone_set('Asia/Jakarta');

// CEK LOGIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: ../../login.php");
    exit();
}

// AMBIL DATA DARI SESSION ATAU POST
$customer_id = $_SESSION['user_id'];

if (isset($_POST['room_id'])) {
    $_SESSION['booking_data'] = [
        'room_id'   => $_POST['room_id'],
        'check_in'  => $_POST['check_in'],
        'check_out' => $_POST['check_out'],
        'price'     => $_POST['price'],
        'package'   => $_POST['package'],
        'breakfast' => $_POST['breakfast']
    ];
}

if (!isset($_SESSION['booking_data'])) {
    header("Location: index.php");
    exit();
}

$bd = $_SESSION['booking_data'];
$room_id = $bd['room_id']; 
$check_in_date = $bd['check_in']; 
$check_out_date = $bd['check_out'];
$package = $bd['package']; 
$price_per_night = $bd['price'];

// HITUNG MALAM
$date1 = new DateTime($check_in_date);
$date2 = new DateTime($check_out_date);
$nights = $date1->diff($date2)->days ?: 1;
$total_price = $price_per_night * $nights;

// AMBIL INFO KAMAR & USER
$stmt = $pdo->prepare("SELECT r.*, rt.type_name, rt.image_url FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.id = ?");
$stmt->execute([$room_id]);
$selected_room = $stmt->fetch();

$stmt = $pdo->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

// Data pembayaran
$banks = [
    ['code' => 'bca', 'name' => 'BCA', 'logo' => 'fa-university', 'color' => '#0066a1'],
    ['code' => 'mandiri', 'name' => 'Mandiri', 'logo' => 'fa-university', 'color' => '#0066a1'],
    ['code' => 'bni', 'name' => 'BNI', 'logo' => 'fa-university', 'color' => '#0066a1'],
    ['code' => 'bri', 'name' => 'BRI', 'logo' => 'fa-university', 'color' => '#0066a1']
];

$ewallets = [
    ['code' => 'ovo', 'name' => 'OVO', 'logo' => 'fa-mobile-alt', 'color' => '#4c2a86'],
    ['code' => 'gopay', 'name' => 'GoPay', 'logo' => 'fa-mobile-alt', 'color' => '#00a859'],
    ['code' => 'shopeepay', 'name' => 'ShopeePay', 'logo' => 'fa-mobile-alt', 'color' => '#ee4d2d']
];

// ======================================================
// PROSES PEMBAYARAN - DENGAN SOLUSI BARU
// ======================================================
$booking_success = false;
$booking_data = null;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    
    // VALIDASI METODE PEMBAYARAN
    if (!isset($_POST['payment_method']) || empty($_POST['payment_method'])) {
        $error_message = "Metode pembayaran belum dipilih.";
    } else {
        $payment_method = $_POST['payment_method'];
        $payment_detail = $_POST['payment_detail'] ?? '';
        
        // PROSES UPLOAD BUKTI PEMBAYARAN
        $payment_proof_path = null;
        $requires_proof = in_array($payment_method, ['Virtual Account', 'E-Wallet']);
        
        if ($requires_proof) {
            if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['payment_proof'];
                $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'];
                
                if (in_array($file_ext, $allowed_types)) {
                    $new_file_name = uniqid('payment_', true) . '.' . $file_ext;
                    $upload_dir = '../../uploads/payments/';
                    
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_file_name)) {
                        $payment_proof_path = 'uploads/payments/' . $new_file_name;
                    } else {
                        $error_message = "Gagal mengupload bukti pembayaran.";
                    }
                } else {
                    $error_message = "Format file tidak didukung. Gunakan JPG, PNG, atau PDF.";
                }
            } else {
                $error_message = "Silakan upload bukti pembayaran untuk metode ini.";
            }
        }
        
        if (!$error_message) {
            // **SOLUSI BARU: INSERT DENGAN VALIDASI FOREIGN KEY**
            try {
                // CEK APAKAH CUSTOMER_ID ADA DI TABEL USERS
                $check_customer = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $check_customer->execute([$customer_id]);
                if (!$check_customer->fetch()) {
                    throw new Exception("Customer tidak ditemukan di database!");
                }
                
                // CEK APAKAH ROOM_ID ADA DI TABEL ROOMS
                $check_room = $pdo->prepare("SELECT id FROM rooms WHERE id = ?");
                $check_room->execute([$room_id]);
                if (!$check_room->fetch()) {
                    throw new Exception("Kamar tidak ditemukan di database!");
                }
                
                // Generate booking code
                $booking_code = 'BK' . date('YmdHis') . rand(100, 999);
                
                // Tentukan payment method untuk database
                $payment_method_db = 'virtual_account';
                if (strpos($payment_method, 'Virtual Account') !== false) {
                    $payment_method_db = 'virtual_account';
                } elseif (strpos($payment_method, 'E-Wallet') !== false) {
                    $payment_method_db = 'ewallet';
                } elseif ($payment_method == 'Bayar di Hotel') {
                    $payment_method_db = 'pay_at_hotel';
                }
                
                // Tentukan payment status
                $payment_status_db = ($payment_method_db == 'pay_at_hotel') ? 'unpaid' : 'partially_paid';
                
                // **SOLUSI: INSERT DENGAN TRANSACTION DAN ERROR HANDLING**
                $pdo->beginTransaction();
                
                // Query INSERT dengan semua kolom yang diperlukan
                $sql = "INSERT INTO bookings (
                    booking_code,
                    customer_id,
                    room_id,
                    room_type,
                    check_in,
                    check_out,
                    nights,
                    num_guests,
                    total_price,
                    special_requests,
                    payment_method,
                    payment_fee,
                    grand_total,
                    customer_name,
                    email,
                    phone,
                    status,
                    breakfast_included,
                    payment_status,
                    payment_proof,
                    created_at
                ) VALUES (
                    :booking_code,
                    :customer_id,
                    :room_id,
                    :room_type,
                    :check_in,
                    :check_out,
                    :nights,
                    :num_guests,
                    :total_price,
                    :special_requests,
                    :payment_method,
                    :payment_fee,
                    :grand_total,
                    :customer_name,
                    :email,
                    :phone,
                    :status,
                    :breakfast_included,
                    :payment_status,
                    :payment_proof,
                    NOW()
                )";
                
                $stmt = $pdo->prepare($sql);
                
                $params = [
                    ':booking_code' => $booking_code,
                    ':customer_id' => $customer_id,
                    ':room_id' => $room_id,
                    ':room_type' => $selected_room['type_name'] ?? 'Standard Room',
                    ':check_in' => $check_in_date,
                    ':check_out' => $check_out_date,
                    ':nights' => $nights,
                    ':num_guests' => 2,
                    ':total_price' => $total_price,
                    ':special_requests' => '',
                    ':payment_method' => $payment_method_db,
                    ':payment_fee' => 0,
                    ':grand_total' => $total_price,
                    ':customer_name' => $customer['fullname'] ?? 'Guest',
                    ':email' => $customer['email'] ?? 'guest@email.com',
                    ':phone' => $customer['phone'] ?? '0000000000',
                    ':status' => 'pending',
                    ':breakfast_included' => ($bd['breakfast'] == 'yes') ? 'yes' : 'no',
                    ':payment_status' => $payment_status_db,
                    ':payment_proof' => $payment_proof_path
                ];
                
                $result = $stmt->execute($params);
                
                if ($result) {
                    $booking_id = $pdo->lastInsertId();
                    
                    // Update booking code dengan ID
                    $updated_booking_code = $booking_code . '-' . $booking_id;
                    $update_sql = "UPDATE bookings SET booking_code = :booking_code WHERE id = :id";
                    $update_stmt = $pdo->prepare($update_sql);
                    $update_stmt->execute([
                        ':booking_code' => $updated_booking_code,
                        ':id' => $booking_id
                    ]);
                    
                    $pdo->commit();
                    
                    // Ambil data booking untuk ditampilkan
                    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
                    $stmt->execute([$booking_id]);
                    $booking_data = $stmt->fetch();
                    
                    $booking_success = true;
                    
                    // Hapus session booking data
                    unset($_SESSION['booking_data']);
                    
                    // Set session untuk my-booking.php
                    $_SESSION['last_booking_id'] = $booking_id;
                    $_SESSION['booking_success'] = true;
                    
                } else {
                    $pdo->rollBack();
                    $error_info = $stmt->errorInfo();
                    $error_message = "Gagal menyimpan data. Error: " . $error_info[2];
                }
                
            } catch (PDOException $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                
                // ANALISA ERROR
                if ($e->getCode() == '23000') { // Foreign key violation
                    $error_message = "Data tidak valid. Pastikan customer dan kamar tersedia.";
                } elseif ($e->getCode() == 'HY000') { // General error
                    $error_message = "Error database: " . $e->getMessage();
                } else {
                    $error_message = "Terjadi kesalahan: " . $e->getMessage();
                }
                
            } catch (Exception $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error_message = $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Hotel Horeg</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS SAMA PERSIS DENGAN YANG SEBELUMNYA */
        body { background-color: #f7f9fa; font-family: 'Inter', -apple-system, sans-serif; color: #333; }
        .success-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; justify-content: center; align-items: center; z-index: 9999; }
        .success-content { background: white; padding: 40px; border-radius: 20px; text-align: center; max-width: 500px; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
        .checkmark { font-size: 80px; color: #28a745; margin-bottom: 20px; }
        .countdown { font-size: 14px; color: #666; margin-top: 20px; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); background: #fff; margin-bottom: 20px; }
        .card-header-custom { padding: 20px 25px; border-bottom: 1px solid #f0f0f0; font-weight: 700; font-size: 18px; display: flex; align-items: center; }
        .card-header-custom i { margin-right: 12px; color: #0d6efd; }
        .label-muted { color: #6c757d; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 5px; display: block; }
        .value-bold { font-weight: 700; font-size: 16px; margin-bottom: 0; }
        .method-category { border: 1px solid #e0e0e0; border-radius: 10px; padding: 18px 20px; margin-bottom: 15px; cursor: pointer; display: flex; align-items: center; transition: 0.2s; }
        .method-category:hover { background-color: #f8fbff; border-color: #0d6efd; }
        .method-category.active { border-color: #0d6efd; background-color: #f0f7ff; border-width: 2px; }
        .method-icon { width: 45px; font-size: 24px; color: #495057; }
        .method-text { flex-grow: 1; }
        .method-text .title { font-weight: 700; font-size: 15px; display: block; }
        .method-text .subtitle { color: #6c757d; font-size: 13px; }
        .method-options { display: none; padding: 15px; background-color: #f9f9f9; border-radius: 8px; margin-top: 10px; margin-bottom: 20px; }
        .method-options.show { display: block; }
        .option-item { display: flex; align-items: center; padding: 12px 15px; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 10px; cursor: pointer; transition: 0.2s; }
        .option-item:hover { background-color: #f0f7ff; border-color: #0d6efd; }
        .option-item.active { background-color: #e7f1ff; border-color: #0d6efd; border-width: 2px; }
        .option-icon { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 6px; margin-right: 15px; font-size: 20px; }
        .option-name { font-weight: 600; font-size: 14px; }
        .payment-proof-section { display: none; margin-top: 20px; padding: 20px; background-color: #f8f9fa; border-radius: 10px; border: 2px dashed #dee2e6; }
        .payment-proof-section.show { display: block; }
        .upload-area { border: 2px dashed #6c757d; border-radius: 10px; padding: 40px 20px; text-align: center; cursor: pointer; transition: 0.3s; background-color: white; }
        .upload-area:hover { border-color: #0d6efd; background-color: #f8fbff; }
        .upload-area i { font-size: 48px; color: #6c757d; margin-bottom: 15px; }
        .upload-area.dragover { border-color: #0d6efd; background-color: #e7f1ff; }
        .preview-image { max-width: 200px; max-height: 200px; border-radius: 8px; margin-top: 15px; display: none; }
        .file-info { margin-top: 10px; font-size: 14px; color: #6c757d; display: none; }
        .remove-file { color: #dc3545; cursor: pointer; font-size: 14px; margin-top: 10px; display: none; }
        .room-preview { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; }
        .badge-package { background-color: #0dcaf0; color: #fff; font-size: 11px; padding: 4px 10px; border-radius: 5px; font-weight: 600; }
        .total-box { background-color: #fff9e6; border: 1px dashed #ffc107; border-radius: 8px; padding: 15px; display: flex; justify-content: space-between; align-items: center; margin-top: 15px; }
        .btn-bayar { background-color: #cccccc; color: white; border: none; width: 100%; padding: 15px; border-radius: 8px; font-weight: 700; font-size: 16px; text-transform: uppercase; margin-top: 20px; transition: 0.3s; }
        .btn-bayar.enabled { background-color: #ff5e1f; cursor: pointer; }
        .btn-bayar.enabled:hover { background-color: #e04f1a; transform: translateY(-2px); }
        .selected-method { background-color: #f0f7ff; padding: 12px 15px; border-radius: 8px; margin-top: 10px; border-left: 4px solid #0d6efd; display: none; }
        .selected-method.show { display: block; }
        .selected-method .label { font-size: 12px; color: #6c757d; margin-bottom: 5px; }
        .selected-method .value { font-weight: 600; font-size: 14px; }
        .chevron { transition: transform 0.3s ease; }
        .chevron.rotated { transform: rotate(180deg); }
        .required { color: #dc3545; }
        .error-alert { animation: slideDown 0.3s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        /* Debug info */
        .debug-info {
            position: fixed;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 10px;
            border-radius: 5px;
            font-size: 12px;
            z-index: 10000;
            display: none;
            max-width: 300px;
        }
    </style>
</head>
<body>

<!-- Debug info (akan muncul jika ada error) -->
<div class="debug-info" id="debugInfo">
    <strong>Debug Info:</strong><br>
    Customer ID: <?= $customer_id ?><br>
    Room ID: <?= $room_id ?><br>
    Total Price: Rp <?= number_format($total_price, 0, ',', '.') ?>
</div>

<?php if($booking_success && $booking_data): ?>
    <!-- MODAL SUKSES -->
    <div id="successModal" class="success-modal">
        <div class="success-content">
            <div class="checkmark">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 class="mb-3">✅ Pembayaran Berhasil!</h2>
            <p class="text-muted mb-4">Booking Anda telah berhasil diproses.</p>
            
            <div class="alert alert-success mb-4">
                <h5>Kode Booking: <strong><?= htmlspecialchars($booking_data['booking_code']) ?></strong></h5>
                <p class="mb-2">Booking ID: <strong>#<?= htmlspecialchars($booking_data['id']) ?></strong></p>
                <p class="mb-0">Status: <span class="badge bg-warning">PENDING</span></p>
            </div>
            
            <div class="row mb-4">
                <div class="col-6 text-start">
                    <small class="text-muted">Kamar:</small>
                    <p class="mb-0"><strong><?= htmlspecialchars($booking_data['room_type']) ?></strong></p>
                </div>
                <div class="col-6 text-end">
                    <small class="text-muted">Total:</small>
                    <p class="mb-0"><strong>Rp <?= number_format($booking_data['total_price'], 0, ',', '.') ?></strong></p>
                </div>
            </div>
            
            <div class="countdown" id="countdown">
                Mengalihkan ke halaman My Booking dalam <span id="countdownNumber">5</span> detik...
            </div>
            
            <div class="mt-4">
                <a href="index.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-home me-1"></i>Ke Beranda
                </a>
                <a href="my-booking.php" class="btn btn-primary">
                    <i class="fas fa-calendar-alt me-1"></i>Lihat Booking Saya
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Countdown redirect
        let seconds = 5;
        const countdownElement = document.getElementById('countdownNumber');
        const countdownInterval = setInterval(() => {
            seconds--;
            countdownElement.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(countdownInterval);
                window.location.href = 'my-booking.php';
            }
        }, 1000);
    </script>

<?php else: ?>
    <!-- FORM PEMBAYARAN NORMAL -->
    <div class="container py-5">
        
        <?php if($error_message): ?>
            <div class="alert alert-danger error-alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn btn-sm btn-outline-danger float-end" onclick="showDebug()">
                    <i class="fas fa-bug me-1"></i>Debug
                </button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- LEFT COLUMN: Data Pemesan & Metode Pembayaran -->
            <div class="col-lg-8">
                
                <!-- Data Pemesan -->
                <div class="card card-custom">
                    <div class="card-header-custom">
                        <i class="fas fa-user-circle"></i> Data Pemesan
                    </div>
                    <div class="card-body p-4">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <span class="label-muted">NAMA LENGKAP</span>
                                <p class="value-bold"><?= htmlspecialchars($customer['fullname'] ?? 'Guest') ?></p>
                            </div>
                            <div class="col-md-6">
                                <span class="label-muted">NOMOR TELEPON</span>
                                <p class="value-bold"><?= htmlspecialchars($customer['phone'] ?? '0000000000') ?></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <span class="label-muted">ALAMAT EMAIL</span>
                                <p class="value-bold"><?= htmlspecialchars($customer['email'] ?? 'guest@email.com') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Metode Pembayaran -->
                <div class="card card-custom">
                    <div class="card-header-custom">
                        <i class="fas fa-wallet"></i> Metode Pembayaran
                    </div>
                    <div class="card-body p-4">
                        <p class="text-muted mb-4 small">Silakan pilih salah satu metode pembayaran di bawah ini:</p>
                        
                        <!-- Virtual Account -->
                        <div class="method-category" onclick="togglePaymentOptions('virtual_account')">
                            <div class="method-icon"><i class="fas fa-university"></i></div>
                            <div class="method-text">
                                <span class="title">Virtual Account (Transfer Bank)</span>
                                <span class="subtitle">BCA, Mandiri, BNI, BRI</span>
                            </div>
                            <i class="fas fa-chevron-down chevron" id="chevron_virtual_account"></i>
                        </div>
                        
                        <div id="virtual_account_options" class="method-options">
                            <?php foreach ($banks as $bank): ?>
                            <div class="option-item" onclick="selectBank('<?= $bank['code'] ?>', '<?= $bank['name'] ?>')">
                                <div class="option-icon" style="background-color: <?= $bank['color'] ?>; color: white;">
                                    <i class="fas <?= $bank['logo'] ?>"></i>
                                </div>
                                <div class="option-name"><?= $bank['name'] ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- E-Wallet -->
                        <div class="method-category" onclick="togglePaymentOptions('ewallet')">
                            <div class="method-icon"><i class="fas fa-mobile-alt"></i></div>
                            <div class="method-text">
                                <span class="title">E-Wallet</span>
                                <span class="subtitle">OVO, GoPay, ShopeePay</span>
                            </div>
                            <i class="fas fa-chevron-down chevron" id="chevron_ewallet"></i>
                        </div>
                        
                        <div id="ewallet_options" class="method-options">
                            <?php foreach ($ewallets as $ewallet): ?>
                            <div class="option-item" onclick="selectEwallet('<?= $ewallet['code'] ?>', '<?= $ewallet['name'] ?>')">
                                <div class="option-icon" style="background-color: <?= $ewallet['color'] ?>; color: white;">
                                    <i class="fas <?= $ewallet['logo'] ?>"></i>
                                </div>
                                <div class="option-name"><?= $ewallet['name'] ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Bayar di Hotel -->
                        <div class="method-category" onclick="selectHotelPayment()">
                            <div class="method-icon"><i class="fas fa-concierge-bell"></i></div>
                            <div class="method-text">
                                <span class="title">Bayar di Hotel</span>
                                <span class="subtitle">Bayar saat check-in di resepsionis</span>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </div>

                        <!-- Selected Method Display -->
                        <div id="selected_method_display" class="selected-method">
                            <div class="label">Metode Pembayaran Terpilih:</div>
                            <div class="value" id="selected_method_text"></div>
                        </div>

                        <!-- Bukti Pembayaran Section -->
                        <div id="payment_proof_section" class="payment-proof-section">
                            <h6 class="fw-bold mb-3"><i class="fas fa-receipt me-2"></i>Upload Bukti Pembayaran <span class="required">*</span></h6>
                            <p class="text-muted small mb-3">Silakan upload bukti transfer atau pembayaran untuk metode <span id="payment_method_name"></span>.</p>
                            
                            <div class="upload-area" id="uploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <h6 class="mb-2">Klik atau tarik file ke sini</h6>
                                <p class="text-muted small mb-2">Format yang didukung: JPG, PNG, PDF</p>
                                <p class="supported-formats">Maksimal ukuran: 5MB</p>
                                
                                <img id="previewImage" class="preview-image" alt="Preview">
                                <div id="fileInfo" class="file-info"></div>
                                <div id="removeFile" class="remove-file">
                                    <i class="fas fa-times me-1"></i> Hapus File
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Detail Pesanan -->
            <div class="col-lg-4">
                <div class="card card-custom sticky-top" style="top: 20px;">
                    <div class="card-header-custom">Detail Pesanan</div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-4">
                            <img src="<?= htmlspecialchars($selected_room['image_url'] ?? 'default.jpg') ?>" 
                                 class="room-preview me-3" 
                                 alt="Room"
                                 onerror="this.src='https://via.placeholder.com/80x80?text=Room+Image'">
                            <div>
                                <div class="fw-bold fs-5"><?= htmlspecialchars($selected_room['type_name'] ?? 'Standard Room') ?></div>
                                <span class="badge-package"><?= htmlspecialchars($package) ?></span>
                            </div>
                        </div>

                        <div class="py-3 border-top border-bottom mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted small">Check-in</span>
                                <span class="fw-bold small"><?= date('d M Y', strtotime($check_in_date)) ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted small">Check-out</span>
                                <span class="fw-bold small"><?= date('d M Y', strtotime($check_out_date)) ?></span>
                            </div>
                            <div class="text-center mt-3">
                                <span class="text-primary fw-bold small"><i class="fas fa-moon me-1"></i> <?= $nights ?> Malam</span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mb-2 small">
                            <span>Harga Kamar (x<?= $nights ?>)</span>
                            <span class="fw-bold">Rp <?= number_format($total_price, 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-4 small">
                            <span>Pajak & Layanan</span>
                            <span class="text-success fw-bold">Termasuk</span>
                        </div>

                        <div class="total-box">
                            <span class="fw-bold">Total Bayar</span>
                            <span class="fw-bold fs-4">Rp <?= number_format($total_price, 0, ',', '.') ?></span>
                        </div>

                        <!-- FORM UTAMA -->
                        <form action="" method="POST" enctype="multipart/form-data" id="bookingForm" onsubmit="return validateForm()">
                            <!-- Hidden inputs untuk data booking -->
                            <input type="hidden" name="room_id" value="<?= htmlspecialchars($room_id) ?>">
                            <input type="hidden" name="check_in" value="<?= htmlspecialchars($check_in_date) ?>">
                            <input type="hidden" name="check_out" value="<?= htmlspecialchars($check_out_date) ?>">
                            <input type="hidden" name="price" value="<?= htmlspecialchars($price_per_night) ?>">
                            <input type="hidden" name="package" value="<?= htmlspecialchars($package) ?>">
                            <input type="hidden" name="breakfast" value="<?= htmlspecialchars($bd['breakfast']) ?>">
                            
                            <!-- Hidden inputs untuk payment -->
                            <input type="hidden" name="payment_method" id="method_input" value="">
                            <input type="hidden" name="payment_detail" id="method_detail" value="">
                            
                            <!-- Hidden file input -->
                            <input type="file" name="payment_proof" id="hiddenFileInput" style="display: none;" accept=".jpg,.jpeg,.png,.pdf">
                            
                            <button type="submit" name="confirm_booking" id="btnSubmit" class="btn-bayar" disabled>
                                BAYAR SEKARANG
                            </button>
                        </form>
                        
                        <div class="text-center mt-3 small text-muted">
                            <i class="fas fa-shield-alt me-1"></i> Pembayaran Aman & Terenkripsi
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let selectedMethod = '';
        let selectedDetail = '';
        let currentOpenCategory = '';
        let paymentProofFile = null;
        let requiresPaymentProof = false;
        
        const uploadArea = document.getElementById('uploadArea');
        const hiddenFileInput = document.getElementById('hiddenFileInput');
        const btnSubmit = document.getElementById('btnSubmit');
        const methodInput = document.getElementById('method_input');
        const methodDetail = document.getElementById('method_detail');
        
        // Setup file upload
        uploadArea.addEventListener('click', function() {
            hiddenFileInput.click();
        });
        
        hiddenFileInput.addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const file = this.files[0];
                paymentProofFile = file;
                
                // Validasi ukuran file
                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    alert('Ukuran file terlalu besar. Maksimal 5MB.');
                    this.value = '';
                    paymentProofFile = null;
                    return;
                }
                
                // Validasi tipe file
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file tidak didukung. Gunakan JPG, PNG, atau PDF.');
                    this.value = '';
                    paymentProofFile = null;
                    return;
                }
                
                // Tampilkan preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('previewImage');
                    img.src = e.target.result;
                    img.style.display = 'block';
                    
                    document.getElementById('fileInfo').textContent = file.name + ' (' + formatFileSize(file.size) + ')';
                    document.getElementById('fileInfo').style.display = 'block';
                    document.getElementById('removeFile').style.display = 'inline-block';
                };
                
                if (file.type.startsWith('image/')) {
                    reader.readAsDataURL(file);
                } else {
                    document.getElementById('previewImage').style.display = 'none';
                    document.getElementById('fileInfo').textContent = file.name + ' (' + formatFileSize(file.size) + ')';
                    document.getElementById('fileInfo').style.display = 'block';
                    document.getElementById('removeFile').style.display = 'inline-block';
                }
                
                updateSubmitButton();
            }
        });
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
        
        document.getElementById('removeFile').addEventListener('click', function(e) {
            e.stopPropagation();
            hiddenFileInput.value = '';
            paymentProofFile = null;
            document.getElementById('previewImage').style.display = 'none';
            document.getElementById('fileInfo').style.display = 'none';
            document.getElementById('removeFile').style.display = 'none';
            updateSubmitButton();
        });
        
        function updateSubmitButton() {
            if (requiresPaymentProof) {
                if (paymentProofFile && selectedMethod) {
                    btnSubmit.disabled = false;
                    btnSubmit.classList.add('enabled');
                } else {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.remove('enabled');
                }
            } else {
                if (selectedMethod) {
                    btnSubmit.disabled = false;
                    btnSubmit.classList.add('enabled');
                } else {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.remove('enabled');
                }
            }
        }
        
        window.togglePaymentOptions = function(category) {
            const optionsId = category + '_options';
            const optionsElement = document.getElementById(optionsId);
            const chevronElement = document.getElementById('chevron_' + category);
            
            if (currentOpenCategory === category) {
                optionsElement.classList.remove('show');
                chevronElement.classList.remove('rotated');
                currentOpenCategory = '';
                document.querySelectorAll('.method-category').forEach(item => {
                    item.classList.remove('active');
                });
            } else {
                if (currentOpenCategory) {
                    const previousOptions = document.getElementById(currentOpenCategory + '_options');
                    const previousChevron = document.getElementById('chevron_' + currentOpenCategory);
                    if (previousOptions) previousOptions.classList.remove('show');
                    if (previousChevron) previousChevron.classList.remove('rotated');
                    document.querySelectorAll('.method-category').forEach(item => {
                        item.classList.remove('active');
                    });
                }
                
                optionsElement.classList.add('show');
                chevronElement.classList.add('rotated');
                currentOpenCategory = category;
                
                document.querySelectorAll('.method-category').forEach(item => {
                    if (item.getAttribute('onclick')?.includes(category)) {
                        item.classList.add('active');
                    }
                });
            }
        };
        
        window.selectBank = function(code, name) {
            selectedMethod = 'Virtual Account';
            selectedDetail = name;
            requiresPaymentProof = true;
            
            methodInput.value = selectedMethod;
            methodDetail.value = selectedDetail;
            
            document.getElementById('selected_method_text').textContent = `${selectedMethod} - ${selectedDetail}`;
            document.getElementById('selected_method_display').classList.add('show');
            
            document.getElementById('payment_method_name').textContent = name;
            document.getElementById('payment_proof_section').classList.add('show');
            
            document.querySelectorAll('#virtual_account_options .option-item').forEach(item => {
                item.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
            
            setTimeout(() => {
                const optionsElement = document.getElementById('virtual_account_options');
                const chevronElement = document.getElementById('chevron_virtual_account');
                if (optionsElement) optionsElement.classList.remove('show');
                if (chevronElement) chevronElement.classList.remove('rotated');
                currentOpenCategory = '';
                document.querySelectorAll('.method-category').forEach(item => {
                    item.classList.remove('active');
                });
            }, 300);
            
            updateSubmitButton();
        };
        
        window.selectEwallet = function(code, name) {
            selectedMethod = 'E-Wallet';
            selectedDetail = name;
            requiresPaymentProof = true;
            
            methodInput.value = selectedMethod;
            methodDetail.value = selectedDetail;
            
            document.getElementById('selected_method_text').textContent = `${selectedMethod} - ${selectedDetail}`;
            document.getElementById('selected_method_display').classList.add('show');
            
            document.getElementById('payment_method_name').textContent = name;
            document.getElementById('payment_proof_section').classList.add('show');
            
            document.querySelectorAll('#ewallet_options .option-item').forEach(item => {
                item.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
            
            setTimeout(() => {
                const optionsElement = document.getElementById('ewallet_options');
                const chevronElement = document.getElementById('chevron_ewallet');
                if (optionsElement) optionsElement.classList.remove('show');
                if (chevronElement) chevronElement.classList.remove('rotated');
                currentOpenCategory = '';
                document.querySelectorAll('.method-category').forEach(item => {
                    item.classList.remove('active');
                });
            }, 300);
            
            updateSubmitButton();
        };
        
        window.selectHotelPayment = function() {
            selectedMethod = 'Bayar di Hotel';
            selectedDetail = 'Bayar di Hotel';
            requiresPaymentProof = false;
            
            methodInput.value = selectedMethod;
            methodDetail.value = selectedDetail;
            
            document.getElementById('selected_method_text').textContent = `${selectedMethod} - ${selectedDetail}`;
            document.getElementById('selected_method_display').classList.add('show');
            
            document.getElementById('payment_proof_section').classList.remove('show');
            
            if (currentOpenCategory) {
                const previousOptions = document.getElementById(currentOpenCategory + '_options');
                const previousChevron = document.getElementById('chevron_' + currentOpenCategory);
                if (previousOptions) previousOptions.classList.remove('show');
                if (previousChevron) previousChevron.classList.remove('rotated');
                currentOpenCategory = '';
            }
            
            document.querySelectorAll('.method-category').forEach(item => {
                item.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
            
            updateSubmitButton();
        };
        
        window.validateForm = function() {
            if (!selectedMethod) {
                alert('Silakan pilih metode pembayaran terlebih dahulu!');
                return false;
            }
            
            if (requiresPaymentProof && !paymentProofFile) {
                alert('Silakan upload bukti pembayaran untuk metode ini!');
                return false;
            }
            
            // Tampilkan loading
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';
            
            // Konfirmasi
            const confirmed = confirm('Yakin ingin melanjutkan pembayaran?\n\nData akan disimpan ke database.');
            if (!confirmed) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = 'BAYAR SEKARANG';
                updateSubmitButton();
                return false;
            }
            
            return true;
        };
        
        window.showDebug = function() {
            document.getElementById('debugInfo').style.display = 'block';
        };
    });

    document.addEventListener('click', function(event) {
        const methodOptions = document.querySelectorAll('.method-options');
        const methodCategories = document.querySelectorAll('.method-category');
        
        let clickedInside = false;
        
        methodOptions.forEach(option => {
            if (option.contains(event.target)) clickedInside = true;
        });
        
        methodCategories.forEach(category => {
            if (category.contains(event.target)) clickedInside = true;
        });
        
        if (!clickedInside && window.currentOpenCategory) {
            const optionsElement = document.getElementById(window.currentOpenCategory + '_options');
            const chevronElement = document.getElementById('chevron_' + window.currentOpenCategory);
            if (optionsElement) optionsElement.classList.remove('show');
            if (chevronElement) chevronElement.classList.remove('rotated');
            window.currentOpenCategory = '';
            document.querySelectorAll('.method-category').forEach(item => {
                item.classList.remove('active');
            });
        }
    });
    </script>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
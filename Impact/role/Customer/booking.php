<?php
session_start();
require_once('../../koneksi.php');
date_default_timezone_set('Asia/Jakarta');

// 1. PROTEKSI: Harus login customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: ../../login.php");
    exit();
}

// 2. TANGKAP DATA POST
if (isset($_POST['room_id'])) {
    $_SESSION['booking_data'] = [
        'room_id'   => $_POST['room_id'],
        'check_in'  => $_POST['check_in'],
        'check_out' => $_POST['check_out'],
        'price'     => $_POST['price'],
        'package'   => $_POST['package'],
        'breakfast' => $_POST['breakfast'] ?? 'no'
    ];
}

// 3. CEK SESSION: Mencegah error 'Undefined variable'
if (!isset($_SESSION['booking_data'])) {
    header("Location: index.php?msg=session_expired");
    exit();
}

$bd = $_SESSION['booking_data'];
$customer_id = $_SESSION['user_id'];

try {
    // Ambil info kamar & customer
    $stmt = $pdo->prepare("SELECT r.*, rt.type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.id = ?");
    $stmt->execute([$bd['room_id']]);
    $selected_room = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();

    // Hitung Durasi & Total
    $date1 = new DateTime($bd['check_in']);
    $date2 = new DateTime($bd['check_out']);
    $nights = $date1->diff($date2)->days ?: 1;
    $total_price = $bd['price'] * $nights;
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

$booking_success = false;

// 4. PROSES SIMPAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    $payment_method = $_POST['payment_method'];
    $payment_proof_path = null;
    
    if ($payment_method != 'Bayar di Hotel' && isset($_FILES['payment_proof'])) {
        $upload_dir = '../../uploads/payments/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $new_file_name = 'PAY_' . time() . '.' . pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $upload_dir . $new_file_name)) {
            $payment_proof_path = 'uploads/payments/' . $new_file_name;
        }
    }

    try {
        $pdo->beginTransaction();
        $booking_code = 'HOREG' . date('YmdHis') . '-' . rand(10, 99);
        $sql = "INSERT INTO bookings (booking_code, customer_id, room_id, room_type, check_in, check_out, nights, total_price, payment_method, customer_name, email, phone, status, payment_proof, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())";
        $pdo->prepare($sql)->execute([$booking_code, $customer_id, $bd['room_id'], $selected_room['type_name'], $bd['check_in'], $bd['check_out'], $nights, $total_price, $payment_method, $customer['fullname'], $customer['email'], $customer['phone'], $payment_proof_path]);
        $pdo->commit();
        $booking_success = true;
        unset($_SESSION['booking_data']);
    } catch (Exception $e) {
        $pdo->rollBack();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran | HoReg Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #d4af37;
            --primary-dark: #b8941f;
            --secondary: #2c3e50;
            --light: #f8f9fa;
            --border: #eaeaea;
            --success: #28a745;
            --shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            --radius: 12px;
            --transition: all 0.3s ease;
        }
        
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding-top: 20px;
            padding-bottom: 50px;
        }
        
        .container-main {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-text {
            color: var(--secondary);
            font-weight: 700;
            font-size: 24px;
            letter-spacing: 1px;
        }
        
        .logo-text span {
            color: var(--primary);
        }
        
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 50px;
            right: 50px;
            height: 3px;
            background-color: var(--border);
            z-index: 1;
        }
        
        .step {
            position: relative;
            z-index: 2;
            text-align: center;
            flex: 1;
        }
        
        .step-icon {
            width: 44px;
            height: 44px;
            background-color: white;
            border: 3px solid var(--border);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            color: #999;
            transition: var(--transition);
        }
        
        .step.active .step-icon {
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        }
        
        .step-label {
            font-size: 14px;
            color: #777;
            font-weight: 600;
        }
        
        .step.active .step-label {
            color: var(--secondary);
        }
        
        .card-custom { 
            border: none; 
            border-radius: var(--radius); 
            box-shadow: var(--shadow); 
            background: #fff; 
            margin-bottom: 24px;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .card-custom:hover {
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        }
        
        .card-header-custom {
            background-color: white;
            border-bottom: 1px solid var(--border);
            padding: 20px 24px;
            font-weight: 700;
            font-size: 18px;
            color: var(--secondary);
        }
        
        .card-body-custom {
            padding: 24px;
        }
        
        .method-category { 
            border: 2px solid var(--border); 
            border-radius: 10px; 
            padding: 18px; 
            margin-bottom: 16px; 
            cursor: pointer; 
            transition: var(--transition);
            background-color: white;
        }
        
        .method-category:hover { 
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .method-category.active { 
            border-color: var(--primary); 
            background-color: rgba(212, 175, 55, 0.05);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.1);
        }
        
        .method-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #f5f5f5, #eaeaea);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 16px;
            color: var(--secondary);
            font-size: 22px;
        }
        
        .method-category.active .method-icon {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }
        
        .method-details { 
            display: none; 
            margin-top: 16px; 
            border-top: 1px solid var(--border); 
            padding-top: 16px; 
            animation: fadeIn 0.4s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .proof-section { 
            display: none; 
            margin-top: 24px; 
            padding: 20px; 
            border-radius: var(--radius); 
            background-color: rgba(248, 249, 250, 0.8);
            border: 2px dashed #d1d9e6;
            transition: var(--transition);
        }
        
        .proof-section:hover {
            border-color: var(--primary);
        }
        
        .file-upload-area {
            text-align: center;
            padding: 20px;
            cursor: pointer;
        }
        
        .file-upload-icon {
            font-size: 48px;
            color: #d1d9e6;
            margin-bottom: 12px;
            transition: var(--transition);
        }
        
        .file-upload-area:hover .file-upload-icon {
            color: var(--primary);
        }
        
        .file-name {
            font-size: 14px;
            color: #666;
            margin-top: 10px;
            word-break: break-word;
        }
        
        .btn-bayar { 
            width: 100%; 
            padding: 18px; 
            border-radius: var(--radius); 
            font-weight: 700; 
            background: linear-gradient(135deg, #ccc, #aaa); 
            border: none; 
            color: white; 
            transition: var(--transition);
            font-size: 16px;
            letter-spacing: 0.5px;
        }
        
        .btn-bayar.enabled { 
            background: linear-gradient(135deg, var(--primary), var(--primary-dark)); 
            color: white; 
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        }
        
        .btn-bayar.enabled:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(212, 175, 55, 0.4);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .summary-item:last-child {
            border-bottom: none;
            font-size: 18px;
        }
        
        .total-price {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
        }
        
        .qris-container {
            text-align: center;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            margin-top: 15px;
            border: 1px solid var(--border);
        }
        
        .qris-title {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .alert-success-custom {
            border-radius: var(--radius);
            border: none;
            box-shadow: var(--shadow);
            padding: 40px;
            text-align: center;
            background: white;
        }
        
        .success-icon {
            font-size: 72px;
            color: var(--success);
            margin-bottom: 20px;
        }
        
        .back-home-btn {
            background: linear-gradient(135deg, var(--secondary), #1a2530);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 20px;
            transition: var(--transition);
        }
        
        .back-home-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        
        .payment-info {
            font-size: 14px;
            color: #666;
            margin-top: 10px;
            line-height: 1.5;
        }
        
        .footer-text {
            text-align: center;
            margin-top: 40px;
            color: #777;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .progress-steps {
                padding: 0 20px;
            }
            
            .step-label {
                font-size: 12px;
            }
            
            .card-body-custom {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="container container-main py-4">
    <div class="header-logo">
        <div class="logo-text"><span>Ho</span>Reg Hotel</div>
        <p class="text-muted mt-2">Selesaikan pembayaran untuk mengonfirmasi booking Anda</p>
    </div>
    
    <div class="progress-steps">
        <div class="step active">
            <div class="step-icon">1</div>
            <div class="step-label">Pilih Kamar</div>
        </div>
        <div class="step active">
            <div class="step-icon">2</div>
            <div class="step-label">Data Diri</div>
        </div>
        <div class="step active">
            <div class="step-icon">3</div>
            <div class="step-label">Pembayaran</div>
        </div>
        <div class="step">
            <div class="step-icon">4</div>
            <div class="step-label">Selesai</div>
        </div>
    </div>

    <?php if ($booking_success): ?>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="alert-success-custom">
                    <i class="fas fa-check-circle success-icon"></i>
                    <h2 class="fw-bold mb-3">Booking Berhasil!</h2>
                    <p class="mb-4">Kode booking Anda: <strong><?= $booking_code ?? 'HOREG-XXXXXX' ?></strong></p>
                    <p class="text-muted mb-4">Detail booking telah dikirim ke email <?= $customer['email'] ?? '' ?>. Anda akan diarahkan ke halaman booking dalam 3 detik.</p>
                    <a href="my-booking.php" class="back-home-btn">
                        <i class="fas fa-calendar-alt me-2"></i>Lihat Booking Saya
                    </a>
                    <script>setTimeout(() => { window.location.href='my-booking.php'; }, 3000);</script>
                </div>
            </div>
        </div>
    <?php else: ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card card-custom">
                <div class="card-header-custom">
                    <i class="fas fa-credit-card me-2"></i>Metode Pembayaran
                </div>
                <div class="card-body-custom">
                    <p class="text-muted mb-4">Pilih metode pembayaran yang Anda inginkan untuk menyelesaikan booking.</p>
                    
                    <div class="method-category" onclick="selectMethod('Virtual Account', true, 'va_details')">
                        <div class="d-flex align-items-center">
                            <div class="method-icon">
                                <i class="fas fa-university"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">Transfer Bank</h6>
                                <p class="text-muted small mb-0">Bayar melalui Virtual Account bank pilihan Anda</p>
                            </div>
                            <i class="fas fa-chevron-down text-muted"></i>
                        </div>
                        <div id="va_details" class="method-details">
                            <label class="form-label fw-bold small">Pilih Bank:</label>
                            <select class="form-select form-select-lg" onchange="checkValidity()">
                                <option value="" disabled selected>Pilih bank tujuan</option>
                                <option>BCA Virtual Account - 88301234567</option>
                                <option>Mandiri Virtual Account - 12300456789</option>
                                <option>BNI Virtual Account - 881234567890</option>
                                <option>BRI Virtual Account - 88880123456789</option>
                            </select>
                            <div class="payment-info mt-2">
                                <i class="fas fa-info-circle me-1"></i> Virtual Account akan aktif selama 24 jam
                            </div>
                        </div>
                    </div>

                    <div class="method-category" onclick="selectMethod('E-Wallet', true, 'ewallet_details')">
                        <div class="d-flex align-items-center">
                            <div class="method-icon">
                                <i class="fas fa-qrcode"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">E-Wallet & QRIS</h6>
                                <p class="text-muted small mb-0">Bayar cepat dengan e-wallet atau scan QRIS</p>
                            </div>
                        </div>
                        <div id="ewallet_details" class="method-details">
                            <label class="form-label fw-bold small">Pilih Metode:</label>
                            <select id="ewallet_select" class="form-select form-select-lg mb-3" onchange="showQRIS()">
                                <option value="" disabled selected>Pilih metode pembayaran</option>
                                <option value="QRIS">QRIS (Semua E-Wallet)</option>
                                <option>DANA</option>
                                <option>OVO</option>
                                <option>GoPay</option>
                                <option>ShopeePay</option>
                            </select>
                            <div id="qris_container" class="qris-container" style="display:none;">
                                <div class="qris-title">Scan QR Code di bawah ini:</div>
                                <img id="qris_img" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=HOREG-<?= date('YmdHis') ?>" style="width:200px;" class="mx-auto mb-3">
                                <p class="small text-muted">Gunakan aplikasi e-wallet atau mobile banking untuk scan QRIS</p>
                            </div>
                        </div>
                    </div>

                    <div class="method-category" onclick="selectMethod('Bayar di Hotel', false, null)">
                        <div class="d-flex align-items-center">
                            <div class="method-icon">
                                <i class="fas fa-concierge-bell"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">Bayar di Resepsionis</h6>
                                <p class="text-muted small mb-0">Bayar langsung saat check-in di hotel</p>
                            </div>
                        </div>
                    </div>

                    <div id="proof_section" class="proof-section">
                        <h6 class="fw-bold mb-3"><i class="fas fa-upload me-2"></i>Upload Bukti Pembayaran</h6>
                        <p class="text-muted small mb-4">Upload screenshot bukti transfer pembayaran Anda (format: JPG, PNG, maks. 5MB)</p>
                        
                        <div class="file-upload-area" onclick="document.getElementById('file_input').click()">
                            <div class="file-upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <p class="mb-2">Klik untuk upload bukti pembayaran</p>
                            <p class="small text-muted">atau drag & drop file di sini</p>
                            <div id="file_name_display" class="file-name"></div>
                        </div>
                        <input type="file" id="file_input" class="d-none" accept="image/*" onchange="displayFileName()">
                    </div>
                </div>
            </div>
            
            <div class="card card-custom">
                <div class="card-body-custom">
                    <h6 class="fw-bold mb-3"><i class="fas fa-shield-alt me-2 text-primary"></i>Keamanan Transaksi</h6>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-2 me-3">
                                    <i class="fas fa-lock text-primary"></i>
                                </div>
                                <div>
                                    <small class="fw-bold d-block">Data Aman</small>
                                    <small class="text-muted">Terkunci dengan SSL</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-2 me-3">
                                    <i class="fas fa-user-check text-primary"></i>
                                </div>
                                <div>
                                    <small class="fw-bold d-block">Privasi Terjaga</small>
                                    <small class="text-muted">Data tidak dibagikan</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle p-2 me-3">
                                    <i class="fas fa-headset text-primary"></i>
                                </div>
                                <div>
                                    <small class="fw-bold d-block">Bantuan 24/7</small>
                                    <small class="text-muted">Tim support kami</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-custom sticky-top" style="top: 20px;">
                <div class="card-header-custom">
                    <i class="fas fa-receipt me-2"></i>Ringkasan Booking
                </div>
                <div class="card-body-custom">
                    <div class="summary-item">
                        <span>Kamar</span>
                        <b><?= htmlspecialchars($selected_room['type_name']) ?></b>
                    </div>
                    <div class="summary-item">
                        <span>Check-in</span>
                        <b><?= date('d M Y', strtotime($bd['check_in'])) ?></b>
                    </div>
                    <div class="summary-item">
                        <span>Check-out</span>
                        <b><?= date('d M Y', strtotime($bd['check_out'])) ?></b>
                    </div>
                    <div class="summary-item">
                        <span>Durasi</span>
                        <b><?= $nights ?> Malam</b>
                    </div>
                    <div class="summary-item">
                        <span>Harga per malam</span>
                        <b>Rp <?= number_format($bd['price'], 0, ',', '.') ?></b>
                    </div>
                    
                    <div class="summary-item pt-3 mt-2 border-top">
                        <span class="fs-5">Total Pembayaran</span>
                        <div class="total-price">Rp <?= number_format($total_price, 0, ',', '.') ?></div>
                    </div>
                    
                    <div class="mt-4 pt-3 border-top">
                        <form id="finalForm" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="payment_method" id="hidden_method">
                            <input type="file" name="payment_proof" id="hidden_file" class="d-none">
                            <button type="submit" name="confirm_booking" id="submit_btn" class="btn-bayar" disabled>
                                <i class="fas fa-lock me-2"></i>KONFIRMASI PEMBAYARAN
                            </button>
                        </form>
                        <p class="text-muted small text-center mt-3">
                            <i class="fas fa-exclamation-circle me-1"></i> Dengan mengklik tombol, Anda menyetujui <a href="#">syarat dan ketentuan</a> kami.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="footer-text">
        <p>&copy; <?= date('Y') ?> HoReg Hotel. Semua hak dilindungi.</p>
        <p class="small">Butuh bantuan? Hubungi <a href="mailto:support@horeghotel.com">support@horeghotel.com</a> atau WA: 0812-3456-7890</p>
    </div>
    <?php endif; ?>
</div>

<script>
    let reqProof = false;

    function selectMethod(name, needsProof, detailId) {
        document.getElementById('hidden_method').value = name;
        reqProof = needsProof;
        
        // Update UI untuk metode aktif
        document.querySelectorAll('.method-category').forEach(el => {
            el.classList.remove('active');
        });
        event.currentTarget.classList.add('active');
        
        // Sembunyikan semua detail metode
        document.querySelectorAll('.method-details').forEach(el => {
            el.style.display = 'none';
        });
        
        // Tampilkan detail metode yang dipilih jika ada
        if(detailId) {
            document.getElementById(detailId).style.display = 'block';
        }
        
        // Tampilkan/sembunyikan bagian upload bukti
        document.getElementById('proof_section').style.display = needsProof ? 'block' : 'none';
        
        // Reset file input jika metode tidak butuh bukti
        if(!needsProof) {
            document.getElementById('file_input').value = '';
            document.getElementById('file_name_display').textContent = '';
            document.getElementById('hidden_file').value = '';
        }
        
        checkValidity();
    }

    function showQRIS() {
        const ewalletSelect = document.getElementById('ewallet_select').value;
        const qrisContainer = document.getElementById('qris_container');
        
        if(ewalletSelect === 'QRIS') {
            qrisContainer.style.display = 'block';
        } else {
            qrisContainer.style.display = 'none';
        }
        
        checkValidity();
    }

    function displayFileName() {
        const fileInput = document.getElementById('file_input');
        const fileNameDisplay = document.getElementById('file_name_display');
        
        if(fileInput.files.length > 0) {
            const fileName = fileInput.files[0].name;
            fileNameDisplay.textContent = fileName;
            fileNameDisplay.className = 'file-name text-success fw-bold';
        } else {
            fileNameDisplay.textContent = '';
        }
        
        checkValidity();
    }

    function checkValidity() {
        const method = document.getElementById('hidden_method').value;
        const fileInput = document.getElementById('file_input');
        const hiddenFile = document.getElementById('hidden_file');
        const btn = document.getElementById('submit_btn');

        // Transfer file dari input tampilan ke input tersembunyi
        if(fileInput.files.length > 0) {
            // Buat DataTransfer untuk menyalin file
            const dt = new DataTransfer();
            dt.items.add(fileInput.files[0]);
            hiddenFile.files = dt.files;
        }

        const fileExists = hiddenFile.files.length > 0;

        if (method !== "") {
            if (!reqProof || (reqProof && fileExists)) {
                btn.disabled = false;
                btn.classList.add('enabled');
            } else {
                btn.disabled = true;
                btn.classList.remove('enabled');
            }
        } else {
            btn.disabled = true;
            btn.classList.remove('enabled');
        }
    }

    // Inisialisasi: pilih metode pertama secara default
    document.addEventListener('DOMContentLoaded', function() {
        // Pilih metode Transfer Bank secara default
        selectMethod('Virtual Account', true, 'va_details');
        
        // Tambahkan event listener untuk file input
        document.getElementById('file_input').addEventListener('change', checkValidity);
        
        // Tambahkan drag & drop untuk file upload
        const fileUploadArea = document.querySelector('.file-upload-area');
        fileUploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = 'var(--primary)';
            this.style.backgroundColor = 'rgba(212, 175, 55, 0.05)';
        });
        
        fileUploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.style.borderColor = '#d1d9e6';
            this.style.backgroundColor = '';
        });
        
        fileUploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '#d1d9e6';
            this.style.backgroundColor = '';
            
            if(e.dataTransfer.files.length) {
                document.getElementById('file_input').files = e.dataTransfer.files;
                displayFileName();
                checkValidity();
            }
        });
    });
</script>
</body>
</html>
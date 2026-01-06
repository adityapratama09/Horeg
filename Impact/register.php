<?php
session_start();
require_once 'koneksi.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }
    exit();
}

$error = '';
$success = '';

// Proses registrasi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $fullname = $_POST['fullname'] ?? '';
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';          // ⬅️ PLAINTEXT
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone    = $_POST['phone'] ?? '';
    $address  = $_POST['address'] ?? '';
    
    // Jika menggunakan format kode negara
    $country_code = $_POST['country_code'] ?? '+62';
    $phone_number = $_POST['phone_number'] ?? '';
    
    // Gabungkan kode negara dengan nomor telepon jika ada
    if (!empty($phone_number)) {
        $phone = $country_code . preg_replace('/\s+/', '', $phone_number);
    }

    // Validasi
    if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password) || empty($phone_number)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        try {
            // Cek email sudah terdaftar
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $error = "Email sudah terdaftar!";
            } else {
                // Insert user baru (PLAINTEXT PASSWORD)
                $stmt = $pdo->prepare(
                    "INSERT INTO users (fullname, email, password, phone, address, role)
                     VALUES (?, ?, ?, ?, ?, 'customer')"
                );

                if ($stmt->execute([$fullname, $email, $password, $phone, $address])) {
                    $success = "Registrasi berhasil! Silakan <a href='login.php'>login</a>.";
                } else {
                    $error = "Registrasi gagal! Silakan coba lagi.";
                }
            }
        } catch (Exception $e) {
            $error = "Terjadi kesalahan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - HoReg Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --gold: #c5a880;
            --light: #f8f9fa;
            --dark: #2c3e50;
            --gradient: linear-gradient(135deg, #2c3e50 0%, #4a6491 100%);
            --gradient-gold: linear-gradient(135deg, #c5a880 0%, #b08c5c 100%);
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            --radius: 16px;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(rgba(44, 62, 80, 0.9), rgba(44, 62, 80, 0.9)),
                        url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
            color: #333;
        }
        
        .register-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .register-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            width: 100%;
            max-width: 1000px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease;
        }
        
        .register-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
        }
        
        .register-left {
            background: var(--gradient);
            color: white;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .register-left:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none" opacity="0.05"><path d="M0,0 L100,0 L100,100 Z" fill="white"/></svg>');
            background-size: cover;
        }
        
        .hotel-logo {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 36px;
            margin-bottom: 15px;
            color: white;
            position: relative;
            z-index: 1;
        }
        
        .hotel-logo span {
            color: var(--gold);
        }
        
        .hotel-tagline {
            font-size: 14px;
            letter-spacing: 3px;
            text-transform: uppercase;
            opacity: 0.8;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }
        
        .features-list {
            list-style: none;
            padding: 0;
            margin: 40px 0 0;
            position: relative;
            z-index: 1;
        }
        
        .features-list li {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            font-size: 15px;
        }
        
        .features-list i {
            background: rgba(255, 255, 255, 0.15);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--gold);
            font-size: 16px;
        }
        
        .register-right {
            padding: 50px 40px;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .register-title {
            color: var(--dark);
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .register-subtitle {
            color: #666;
            font-size: 14px;
        }
        
        .form-label {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
            color: #444;
        }
        
        .form-control {
            border: 2px solid #e1e5eb;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 15px;
            transition: all 0.3s;
            background: #fff;
        }
        
        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(197, 168, 128, 0.2);
            transform: translateY(-1px);
        }
        
        .form-control.is-invalid {
            border-color: #e74c3c;
        }
        
        .password-container {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #95a5a6;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .toggle-password:hover {
            color: var(--dark);
        }
        
        .password-strength {
            height: 6px;
            margin-top: 8px;
            border-radius: 3px;
            background: #ecf0f1;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s;
            border-radius: 3px;
        }
        
        .strength-weak { background: #e74c3c; width: 25%; }
        .strength-medium { background: #f39c12; width: 50%; }
        .strength-good { background: #3498db; width: 75%; }
        .strength-strong { background: #27ae60; width: 100%; }
        
        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            text-align: right;
        }
        
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .terms-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            border: 2px solid #e9ecef;
            margin: 20px 0;
        }
        
        .terms-box label {
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        .terms-box input[type="checkbox"] {
            margin-top: 3px;
            cursor: pointer;
        }
        
        .terms-box a {
            color: var(--gold);
            font-weight: 600;
            text-decoration: none;
        }
        
        .terms-box a:hover {
            text-decoration: underline;
        }
        
        .btn-register {
            background: var(--gradient-gold);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 0.5px;
            width: 100%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(197, 168, 128, 0.3);
            background: linear-gradient(135deg, #b08c5c 0%, #9a7548 100%);
        }
        
        .btn-register:active {
            transform: translateY(-1px);
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .login-link a {
            color: var(--gold);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .login-link a:hover {
            color: var(--dark);
            text-decoration: underline;
        }
        
        .back-home {
            text-align: center;
            margin-top: 15px;
        }
        
        .back-home a {
            color: #95a5a6;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s;
        }
        
        .back-home a:hover {
            color: var(--dark);
        }
        
        /* Modal Terms */
        .modal-content {
            border-radius: var(--radius);
            border: none;
            box-shadow: var(--shadow);
        }
        
        .modal-header {
            background: var(--gradient);
            color: white;
            border-radius: var(--radius) var(--radius) 0 0;
            padding: 20px 30px;
        }
        
        .modal-title {
            font-weight: 700;
        }
        
        .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
        }
        
        /* Style untuk input group kode negara */
        .phone-input-container {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .phone-prefix-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        
        .phone-prefix-label {
            font-size: 13px;
            color: #666;
            background: #f8f9fa;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid #e1e5eb;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .phone-prefix-label:hover {
            background: #e9ecef;
            border-color: #c5a880;
        }
        
        .phone-prefix-label.active {
            background: #f0f7ff;
            border-color: #3498db;
        }
        
        .phone-prefix-label .flag {
            font-size: 16px;
        }
        
        .phone-prefix-label .chevron {
            font-size: 10px;
            transition: transform 0.3s;
        }
        
        .phone-prefix-label.active .chevron {
            transform: rotate(180deg);
        }
        
        .phone-input-wrapper {
            display: flex;
            gap: 10px;
        }
        
        .phone-input-wrapper .form-control {
            flex: 1;
            min-width: 0;
        }
        
        .phone-example {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
        }
        
        /* Dropdown untuk pilihan kode negara */
        .country-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            margin-top: 5px;
            background: white;
            border: 1px solid #e1e5eb;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            max-height: 200px;
            overflow-y: auto;
            display: none;
            min-width: 220px;
        }
        
        .country-dropdown.show {
            display: block;
            animation: fadeIn 0.2s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .country-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .country-option:hover {
            background: #f8f9fa;
        }
        
        .country-option.selected {
            background: #f0f7ff;
        }
        
        .country-option .flag {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        .country-option .code {
            font-weight: 600;
            min-width: 50px;
        }
        
        .country-option .name {
            flex: 1;
            font-size: 13px;
            color: #666;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .register-left {
                padding: 30px;
            }
            
            .register-right {
                padding: 30px;
            }
            
            .hotel-logo {
                font-size: 28px;
            }
            
            .features-list li {
                font-size: 14px;
            }
            
            .register-title {
                font-size: 24px;
            }
            
            .phone-input-wrapper {
                flex-direction: column;
                gap: 10px;
            }
            
            .phone-prefix-container {
                margin-bottom: 5px;
            }
            
            .country-dropdown {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 90%;
                max-width: 300px;
                max-height: 300px;
            }
        }
        
        /* Animation for form */
        .form-group {
            animation: fadeInUp 0.5s ease;
            animation-fill-mode: both;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Delay animations for each form group */
        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }
        .form-group:nth-child(5) { animation-delay: 0.5s; }
        .form-group:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <div class="register-wrapper">
        <div class="register-container">
            <div class="row g-0">
                <!-- Left Side - Hotel Info -->
                <div class="col-lg-5">
                    <div class="register-left">
                        <div class="hotel-logo">HOTEL <span>HOREG</span></div>
                        <div class="hotel-tagline">ALANGKAH INDAH</div>
                        
                        <h4 class="mb-4">Bergabung dengan Kami</h4>
                        <p class="mb-5">Daftarkan diri Anda untuk pengalaman menginap terbaik di Hotel Horeg. Nikmati kemewahan, kenyamanan, dan pelayanan kelas dunia.</p>
                        
                        <ul class="features-list">
                            <li><i class="fas fa-check-circle"></i> Booking kamar dengan mudah & cepat</li>
                            <li><i class="fas fa-check-circle"></i> Akses ke promo eksklusif member</li>
                            <li><i class="fas fa-check-circle"></i> Prioritas check-in & check-out</li>
                            <li><i class="fas fa-check-circle"></i> Dapatkan poin rewards setiap menginap</li>
                            <li><i class="fas fa-check-circle"></i> Notifikasi real-time untuk booking</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Right Side - Registration Form -->
                <div class="col-lg-7">
                    <div class="register-right">
                        <div class="register-header">
                            <h2 class="register-title">Buat Akun Baru</h2>
                            <p class="register-subtitle">Isi data diri Anda dengan lengkap</p>
                        </div>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-custom d-flex align-items-center">
                                <i class="fas fa-exclamation-circle me-3" style="font-size: 20px;"></i>
                                <div><?php echo $error; ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if($success): ?>
                            <div class="alert alert-success alert-custom d-flex align-items-center">
                                <i class="fas fa-check-circle me-3" style="font-size: 20px;"></i>
                                <div><?php echo $success; ?></div>
                            </div>
                        <?php else: ?>
                        
                        <form method="POST" action="" id="registerForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                        <input type="text" name="fullname" class="form-control" required 
                                               value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>"
                                               placeholder="Masukkan nama lengkap">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" class="form-control" required 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                               placeholder="xxx@email.com">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Password <span class="text-danger">*</span></label>
                                        <div class="password-container">
                                            <input type="password" name="password" class="form-control" required 
                                                   id="password" onkeyup="checkPasswordStrength()"
                                                   placeholder="Minimal 6 karakter">
                                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="password-strength">
                                            <div class="strength-bar" id="passwordStrengthBar"></div>
                                        </div>
                                        <div class="strength-text" id="passwordStrengthText"></div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                                        <div class="password-container">
                                            <input type="password" name="confirm_password" class="form-control" required 
                                                   id="confirmPassword" onkeyup="checkPasswordMatch()"
                                                   placeholder="Ketik ulang password">
                                            <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div id="passwordMatch" class="mt-2">
                                            <small></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">No. Telepon <span class="text-danger">*</span></label>
                                        <div class="phone-input-container">
                                            <!-- Input untuk kode negara (hidden) -->
                                            <input type="hidden" name="country_code" id="countryCode" value="+62">
                                            <input type="hidden" name="phone" id="fullPhone">
                                            
                                            <div class="phone-input-wrapper">
                                                <input type="tel" name="phone_number" class="form-control" required 
                                                       value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>"
                                                       placeholder="08xx xxxx xxxx" id="phoneNumber"
                                                       maxlength="14">
                                            </div>
                                            <div class="phone-example">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">Alamat</label>
                                        <input type="text" name="address" class="form-control"
                                               value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>"
                                               placeholder="Alamat lengkap (opsional)">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="terms-box">
                                <label>
                                    <input type="checkbox" class="form-check-input" id="terms" required>
                                    <div>
                                        Saya setuju dengan <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Syarat & Ketentuan</a> dan 
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Kebijakan Privasi</a> Hotel Horeg
                                    </div>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn-register">
                                <i class="fas fa-user-plus me-2"></i> Daftar Akun
                            </button>
                            
                            <div class="login-link">
                                Sudah punya akun? <a href="login.php">Login disini</a>
                            </div>
                            
                            <div class="back-home">
                                <a href="index.php">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Halaman Utama
                                </a>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Syarat & Ketentuan Penggunaan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 class="fw-bold mb-3">Ketentuan Umum:</h6>
                    <ul class="mb-4">
                        <li class="mb-2">Data yang Anda berikan akan digunakan untuk keperluan reservasi hotel dan pelayanan tamu</li>
                        <li class="mb-2">Anda bertanggung jawab penuh atas keamanan akun dan password Anda</li>
                        <li class="mb-2">Hotel berhak membatalkan reservasi jika ditemukan pelanggaran atau kecurangan</li>
                        <li class="mb-2">Kebijakan pembatalan dan perubahan mengikuti aturan hotel yang berlaku</li>
                        <li>Semua transaksi tunduk pada peraturan perundang-undangan yang berlaku</li>
                    </ul>
                    
                    <h6 class="fw-bold mb-3">Hak dan Kewajiban:</h6>
                    <ul>
                        <li class="mb-2">Member berhak mendapatkan informasi terbaru tentang promo dan penawaran khusus</li>
                        <li class="mb-2">Member berkewajiban memberikan data yang akurat dan valid</li>
                        <li class="mb-2">Hotel berhak mengubah syarat dan ketentuan dengan pemberitahuan sebelumnya</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Kebijakan Privasi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 class="fw-bold mb-3">Penggunaan Data Pribadi:</h6>
                    <p class="mb-3">Hotel Horeg berkomitmen untuk melindungi privasi dan data pribadi Anda. Data yang kami kumpulkan hanya digunakan untuk:</p>
                    <ul class="mb-4">
                        <li class="mb-2">Proses reservasi dan check-in</li>
                        <li class="mb-2">Pengiriman konfirmasi dan notifikasi</li>
                        <li class="mb-2">Peningkatan kualitas layanan</li>
                        <li>Kepatuhan terhadap regulasi yang berlaku</li>
                    </ul>
                    
                    <h6 class="fw-bold mb-3">Keamanan Data:</h6>
                    <p>Kami menerapkan standar keamanan tinggi untuk melindungi data Anda dari akses tidak sah, perubahan, atau penyalahgunaan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('passwordStrengthBar');
            const strengthText = document.getElementById('passwordStrengthText');
            
            // Reset
            strengthBar.className = 'strength-bar';
            strengthText.textContent = '';
            strengthText.className = 'strength-text';
            
            if (password.length === 0) {
                return;
            }
            
            let strength = 0;
            let text = '';
            let strengthClass = '';
            
            // Check length
            if (password.length >= 6) strength++;
            if (password.length >= 10) strength++;
            
            // Check for mixed case
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            
            // Check for numbers
            if (/\d/.test(password)) strength++;
            
            // Check for special characters
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Determine strength
            switch(strength) {
                case 1:
                    strengthClass = 'strength-weak';
                    text = 'Lemah';
                    strengthText.style.color = '#e74c3c';
                    break;
                case 2:
                    strengthClass = 'strength-medium';
                    text = 'Cukup';
                    strengthText.style.color = '#f39c12';
                    break;
                case 3:
                case 4:
                    strengthClass = 'strength-good';
                    text = 'Baik';
                    strengthText.style.color = '#3498db';
                    break;
                case 5:
                    strengthClass = 'strength-strong';
                    text = 'Sangat Kuat';
                    strengthText.style.color = '#27ae60';
                    break;
            }
            
            strengthBar.className = 'strength-bar ' + strengthClass;
            strengthText.textContent = text;
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const message = document.getElementById('passwordMatch').querySelector('small');
            
            if (confirmPassword.length === 0) {
                message.textContent = '';
                message.className = '';
            } else if (password !== confirmPassword) {
                message.textContent = '❌ Password tidak cocok';
                message.className = 'text-danger';
            } else {
                message.textContent = '✅ Password cocok';
                message.className = 'text-success';
            }
        }
        
        // Fungsi untuk mengupdate nomor telepon lengkap
        function updateFullPhone() {
            const countryCode = document.getElementById('countryCode').value;
            const phoneNumber = document.getElementById('phoneNumber').value.replace(/\s+/g, '');
            const fullPhone = countryCode + phoneNumber;
            document.getElementById('fullPhone').value = fullPhone;
            
            // Validasi sederhana nomor telepon
            const phoneInput = document.getElementById('phoneNumber');
            const phoneValue = phoneNumber.trim();
            
            if (phoneValue.length === 0) {
                phoneInput.classList.remove('is-invalid');
                return;
            }
            
            // Validasi hanya angka dan minimal 8 digit
            if (!/^\d+$/.test(phoneValue)) {
                phoneInput.classList.add('is-invalid');
                return;
            }
            
            if (phoneValue.length < 10 || phoneValue.length > 13) {
                phoneInput.classList.add('is-invalid');
                return;
            }
            
            phoneInput.classList.remove('is-invalid');
        }
        
        // Format nomor telepon saat input (08xx xxxx xxxx)
        document.getElementById('phoneNumber').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            
            // Format: 08xx xxxx xxxx
            if (value.length > 4 && value.length <= 8) {
                value = value.replace(/(\d{4})(\d{1,4})/, '$1 $2');
            } else if (value.length > 8) {
                value = value.replace(/(\d{4})(\d{4})(\d{1,})/, '$1 $2 $3');
            }
            
            this.value = value.substring(0, 14); // Maksimal 14 karakter termasuk spasi
            updateFullPhone();
        });
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const terms = document.getElementById('terms');
            const phoneNumber = document.getElementById('phoneNumber').value.replace(/\s+/g, '');
            
            // Update full phone sebelum submit
            updateFullPhone();
            
            // Check password match
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password tidak cocok! Silakan periksa kembali.');
                document.getElementById('confirmPassword').focus();
                return;
            }
            
            // Check terms agreement
            if (!terms.checked) {
                e.preventDefault();
                alert('Anda harus menyetujui Syarat & Ketentuan untuk melanjutkan.');
                terms.focus();
                return;
            }
            
            // Check password strength
            if (password.length < 6) {
                e.preventDefault();
                alert('Password minimal 6 karakter!');
                document.getElementById('password').focus();
                return;
            }
            
            // Validasi nomor telepon
            if (phoneNumber.length < 10 || phoneNumber.length > 13 || !/^\d+$/.test(phoneNumber)) {
                e.preventDefault();
                alert('Nomor telepon harus terdiri dari 10-13 digit angka! Contoh: 081234567890');
                document.getElementById('phoneNumber').focus();
                return;
            }
            
            // Validasi nomor telepon dimulai dengan 08
            if (!phoneNumber.startsWith('08')) {
                e.preventDefault();
                alert('Nomor telepon harus dimulai dengan 08! Contoh: 081234567890');
                document.getElementById('phoneNumber').focus();
                return;
            }
            
            // Show loading
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';
            submitBtn.disabled = true;
            
            // Re-enable after 3 seconds if form doesn't submit
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
        
        // Auto-advance to next field on Enter
        document.querySelectorAll('.form-control').forEach((input, index, inputs) => {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                }
            });
        });
        
        // Initialize full phone value
        updateFullPhone();
    </script>
</body>
</html>
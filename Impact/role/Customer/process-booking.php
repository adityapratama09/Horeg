<?php
session_start();
require_once '../../koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// 1. CEK LOGIN LEBIH KETAT
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    $_SESSION['error'] = "Silakan login sebagai customer terlebih dahulu.";
    header("Location: ../../login.php");
    exit();
}

// 2. CEK DATA BOOKING DI SESSION
if (!isset($_SESSION['booking_data'])) {
    $_SESSION['error'] = "Sesi booking tidak ditemukan. Silakan mulai ulang.";
    header("Location: index.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$bd = $_SESSION['booking_data'];

// 3. VALIDASI INPUT LEBIH AMAN
$required_fields = ['payment_method', 'payment_detail'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
        $_SESSION['error'] = "Metode pembayaran belum dipilih.";
        header("Location: booking.php");
        exit();
    }
}

// Sanitize input
$payment_method = htmlspecialchars(trim($_POST['payment_method']));
$payment_detail = htmlspecialchars(trim($_POST['payment_detail']));

// 4. VALIDASI TANGGAL (CEK TANGGAL TIDAK BOLEH LEWAT)
$today = new DateTime();
$check_in_date = new DateTime($bd['check_in']);

if ($check_in_date < $today) {
    $_SESSION['error'] = "Tanggal check-in tidak boleh sudah lewat.";
    header("Location: booking.php");
    exit();
}

// 5. PROSES UPLOAD BUKTI PEMBAYARAN
$payment_proof_path = null;
$requires_proof = in_array($payment_method, ['Virtual Account', 'E-Wallet', 'Transfer Bank']);

if ($requires_proof) {
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Bukti pembayaran diperlukan untuk metode " . $payment_method;
        header("Location: booking.php");
        exit();
    }
    
    $file = $_FILES['payment_proof'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    
    // Validasi tipe file dengan finfo (lebih aman)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file_tmp);
    finfo_close($finfo);
    
    $allowed_mimes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf'
    ];
    
    if (!in_array($mime_type, $allowed_mimes)) {
        $_SESSION['error'] = "Format file tidak valid. Gunakan JPG, PNG, GIF, atau PDF.";
        header("Location: booking.php");
        exit();
    }
    
    // Validasi ekstensi file
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    
    if (!in_array($file_ext, $allowed_exts)) {
        $_SESSION['error'] = "Ekstensi file tidak diizinkan.";
        header("Location: booking.php");
        exit();
    }
    
    // Maksimal 5MB
    $max_size = 5 * 1024 * 1024;
    if ($file_size > $max_size) {
        $_SESSION['error'] = "Ukuran file maksimal 5MB.";
        header("Location: booking.php");
        exit();
    }
    
    // Generate nama file yang aman
    $safe_file_name = preg_replace("/[^a-zA-Z0-9\._-]/", "_", $file_name);
    $new_file_name = time() . '_' . $customer_id . '_' . uniqid() . '.' . $file_ext;
    $upload_dir = '../../uploads/payments/';
    
    // Buat folder jika belum ada
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $upload_path = $upload_dir . $new_file_name;
    
    // Pindahkan file
    if (move_uploaded_file($file_tmp, $upload_path)) {
        $payment_proof_path = 'uploads/payments/' . $new_file_name;
        
        // Set permission file
        chmod($upload_path, 0644);
    } else {
        $_SESSION['error'] = "Gagal mengupload file.";
        header("Location: booking.php");
        exit();
    }
}

// 6. HITUNG TOTAL HARGA
$check_in = $bd['check_in'];
$check_out = $bd['check_out'];
$room_id = $bd['room_id'];
$price_per_night = (float) $bd['price'];

$date1 = new DateTime($check_in);
$date2 = new DateTime($check_out);
$nights = $date1->diff($date2)->days;

// Minimal 1 malam
if ($nights < 1) $nights = 1;

$total_price = $price_per_night * $nights;

// 7. CEK KETERSEDIAAN KAMAR (OPTIONAL TAPI DISARANKAN)
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM bookings 
        WHERE room_id = ? 
        AND status IN ('confirmed', 'pending')
        AND (
            (check_in_date <= ? AND check_out_date >= ?) OR
            (check_in_date <= ? AND check_out_date >= ?) OR
            (check_in_date >= ? AND check_out_date <= ?)
        )
    ");
    
    $stmt->execute([
        $room_id,
        $check_out, $check_in,
        $check_in, $check_out,
        $check_in, $check_out
    ]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        $_SESSION['error'] = "Maaf, kamar tidak tersedia untuk tanggal yang dipilih.";
        header("Location: booking.php");
        exit();
    }
} catch (PDOException $e) {
    // Jika query gagal, tetap lanjut (jangan stop proses)
    error_log("Error cek ketersediaan kamar: " . $e->getMessage());
}

// 8. SIMPAN KE DATABASE
try {
    $pdo->beginTransaction();
    
    // Generate booking code
    $booking_code = 'BK-' . strtoupper(uniqid()) . '-' . date('Ymd');
    
    // Insert booking
    $stmt = $pdo->prepare("
        INSERT INTO bookings 
        (customer_id, room_id, check_in_date, check_out_date, total_nights, total_price, 
         package, breakfast_included, payment_method, payment_detail, payment_proof, 
         status, booking_date, booking_code, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), ?, NOW())
    ");
    
    $stmt->execute([
        $customer_id,
        $room_id,
        $check_in,
        $check_out,
        $nights,
        $total_price,
        $bd['package'] ?? 'Standard',
        $bd['breakfast'] ?? 0,
        $payment_method,
        $payment_detail,
        $payment_proof_path,
        $booking_code
    ]);
    
    $booking_id = $pdo->lastInsertId();
    
    // Update booking code dengan ID untuk referensi mudah
    $updated_booking_code = $booking_code . '-' . str_pad($booking_id, 4, '0', STR_PAD_LEFT);
    
    $stmt = $pdo->prepare("UPDATE bookings SET booking_code = ? WHERE id = ?");
    $stmt->execute([$updated_booking_code, $booking_id]);
    
    $pdo->commit();
    
    // 9. CLEANUP & REDIRECT
    unset($_SESSION['booking_data']);
    
    // Simpan info booking untuk konfirmasi
    $_SESSION['last_booking'] = [
        'id' => $booking_id,
        'code' => $updated_booking_code,
        'total_price' => $total_price
    ];
    
    // Redirect ke halaman konfirmasi
    header("Location: booking-confirmation.php?id=" . $booking_id);
    exit();
    
} catch (PDOException $e) {
    $pdo->rollBack();
    
    // Hapus file jika ada error
    if ($payment_proof_path && file_exists('../../' . $payment_proof_path)) {
        unlink('../../' . $payment_proof_path);
    }
    
    // Log error untuk debugging (jangan tampilkan ke user)
    error_log("Booking Error: " . $e->getMessage() . " - User ID: " . $customer_id);
    
    // Pesan error yang user-friendly
    if ($e->getCode() == '23000') { // Foreign key violation
        $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan hubungi admin.";
    } else {
        $_SESSION['error'] = "Gagal melakukan booking. Silakan coba lagi.";
    }
    
    header("Location: booking.php?error=1");
    exit();
}
?>
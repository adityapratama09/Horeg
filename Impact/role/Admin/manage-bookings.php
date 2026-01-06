<?php
session_start();

// 1. PASTIKAN KONEKSI BENAR
if (file_exists('../../koneksi.php')) {
    require_once '../../koneksi.php';
} else {
    die("File koneksi.php tidak ditemukan di root!");
}

// 2. PROTEKSI ROLE (Hanya admin yang boleh akses folder ini)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

// 3. PROSES UPDATE STATUS
if (isset($_POST['update_status'])) {
    $stmt = $pdo->prepare("UPDATE bookings SET status = ?, payment_status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['payment_status'], $_POST['booking_id']]);
    
    // Jika status diubah menjadi checked_out, data akan hilang dari tampilan reservasi
    if ($_POST['status'] == 'checked_out') {
        header("Location: manage-bookings.php?msg=checked_out");
    } else {
        header("Location: manage-bookings.php?msg=success");
    }
    exit();
}

// 4. PROSES HAPUS DATA (HAPUS PERMANEN HANYA UNTUK CHECKED_OUT)
if (isset($_POST['delete_booking'])) {
    $booking_id = $_POST['booking_id'];
    
    // Cek apakah status sudah checked_out
    $stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    
    if ($booking && $booking['status'] == 'checked_out') {
        // Hapus permanen karena sudah checked_out dan tidak ditampilkan
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        
        header("Location: manage-bookings.php?msg=deleted");
        exit();
    } else {
        header("Location: manage-bookings.php?msg=not_checked_out");
        exit();
    }
}

// 5. PROSES CETAK PDF DATA TAMU
if (isset($_GET['action']) && $_GET['action'] == 'print_customers') {
    header("Location: print_customers.php");
    exit();
}

// 6. AMBIL DATA BOOKINGS AKTIF (HANYA pending, confirmed, checked_in)
$bookings = $pdo->query("SELECT * FROM bookings WHERE status IN ('pending', 'confirmed', 'checked_in') ORDER BY created_at DESC")->fetchAll();

// 7. AMBIL DATA BOOKINGS CHECKED_OUT (untuk tab riwayat)
$checked_out_bookings = $pdo->query("SELECT * FROM bookings WHERE status = 'checked_out' ORDER BY created_at DESC")->fetchAll();

// 8. AMBIL DATA TAMU HOTEL (CUSTOMERS) - Hitung dari SEMUA booking
$customers = [];
try {
    $stmt = $pdo->query("
        SELECT 
            u.id as user_id,
            u.fullname,
            u.email,
            u.phone,
            u.created_at as registered_date,
            COUNT(b.id) as total_bookings,
            SUM(b.total_price) as total_spent,
            MAX(b.created_at) as last_booking_date
        FROM users u
        LEFT JOIN bookings b ON u.id = b.customer_id
        WHERE u.role = 'customer'
        GROUP BY u.id, u.fullname, u.email, u.phone, u.created_at
        ORDER BY total_bookings DESC, u.fullname ASC
    ");
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    $customers = [];
}

// 9. AMBIL DETAIL TAMU JIKA ADA PARAMETER customer_id
$customer_detail = null;
$customer_bookings = [];
if (isset($_GET['customer_id']) && is_numeric($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];
    
    $stmt = $pdo->prepare("
        SELECT 
            u.*,
            COUNT(b.id) as total_bookings,
            SUM(b.total_price) as total_spent,
            MAX(b.created_at) as last_booking_date
        FROM users u
        LEFT JOIN bookings b ON u.id = b.customer_id
        WHERE u.id = ? AND u.role = 'customer'
        GROUP BY u.id
    ");
    $stmt->execute([$customer_id]);
    $customer_detail = $stmt->fetch();
    
    if ($customer_detail) {
        $stmt = $pdo->prepare("
            SELECT b.*, r.room_number, rt.type_name 
            FROM bookings b
            LEFT JOIN rooms r ON b.room_id = r.id
            LEFT JOIN room_types rt ON r.room_type_id = rt.id
            WHERE b.customer_id = ?
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$customer_id]);
        $customer_bookings = $stmt->fetchAll();
    }
}

// 10. HITUNG STATISTIK KAMAR
$total_rooms = $pdo->query("SELECT COUNT(*) as total FROM rooms")->fetch()['total'] ?? 0;

$available_rooms = 0;
try {
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT r.id) as available 
        FROM rooms r 
        LEFT JOIN bookings b ON r.id = b.room_id 
            AND b.status IN ('confirmed', 'checked_in') 
            AND CURDATE() BETWEEN b.check_in AND DATE_SUB(b.check_out, INTERVAL 1 DAY)
        WHERE b.id IS NULL AND r.status = 'available'
    ");
    $result = $stmt->fetch();
    $available_rooms = $result['available'] ?? 0;
} catch (Exception $e) {
    $available_rooms = 0;
}

$occupied_rooms = $total_rooms - $available_rooms;
if ($occupied_rooms < 0) $occupied_rooms = 0;

// 11. HITUNG PENDAPATAN DARI SEMUA BOOKING
$today_revenue = 0;
try {
    $stmt = $pdo->query("
        SELECT SUM(total_price) as revenue 
        FROM bookings 
        WHERE payment_status = 'paid' 
        AND DATE(created_at) = CURDATE()
    ");
    $result = $stmt->fetch();
    $today_revenue = $result['revenue'] ?? 0;
} catch (Exception $e) {
    $today_revenue = 0;
}

$monthly_revenue = 0;
try {
    $stmt = $pdo->query("
        SELECT SUM(total_price) as revenue 
        FROM bookings 
        WHERE payment_status = 'paid' 
        AND MONTH(created_at) = MONTH(CURDATE()) 
        AND YEAR(created_at) = YEAR(CURDATE())
    ");
    $result = $stmt->fetch();
    $monthly_revenue = $result['revenue'] ?? 0;
} catch (Exception $e) {
    $monthly_revenue = 0;
}

// 12. DATA UNTUK GRAFIK OKUPANSI
$occupancy_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime($date));
    
    $occupied = 0;
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT b.room_id) as occupied 
            FROM bookings b 
            WHERE b.status IN ('confirmed', 'checked_in') 
            AND :date BETWEEN b.check_in AND DATE_SUB(b.check_out, INTERVAL 1 DAY)
        ");
        $stmt->execute(['date' => $date]);
        $result = $stmt->fetch();
        $occupied = $result['occupied'] ?? 0;
    } catch (Exception $e) {
        $occupied = 0;
    }
    
    $occupancy_rate = $total_rooms > 0 ? round(($occupied / $total_rooms) * 100, 1) : 0;
    
    $occupancy_data[] = [
        'date' => $date,
        'day' => $day_name,
        'occupied' => $occupied,
        'available' => $total_rooms - $occupied,
        'rate' => $occupancy_rate
    ];
}

// 13. HITUNG STATISTIK BOOKING UNTUK DASHBOARD
$total_all_bookings = $pdo->query("SELECT COUNT(*) as total FROM bookings")->fetch()['total'] ?? 0;
$total_active_bookings = count($bookings);
$total_checked_out = count($checked_out_bookings);
$pending = 0;
$confirmed = 0;
$checked_in = 0;
$paid = 0;

foreach ($bookings as $b) {
    if ($b['status'] == 'pending') $pending++;
    if ($b['status'] == 'confirmed') $confirmed++;
    if ($b['status'] == 'checked_in') $checked_in++;
    if ($b['payment_status'] == 'paid') $paid++;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - HoReg Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --gradient: linear-gradient(135deg, #2c3e50 0%, #4a6491 100%);
            --shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            --radius: 12px;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding-bottom: 50px;
        }
        
        /* NAVBAR */
        .nav-admin {
            background: var(--gradient);
            color: white;
            padding: 20px 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .nav-brand i {
            font-size: 28px;
            color: #f1c40f;
        }
        
        .nav-brand h4 {
            margin: 0;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        
        .nav-subtitle {
            font-size: 14px;
            opacity: 0.9;
            font-weight: 300;
        }
        
        .report-btn {
            background: linear-gradient(135deg, #27ae60, #219653);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 20px;
            border-radius: 50px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-weight: 500;
        }
        
        .report-btn:hover {
            background: linear-gradient(135deg, #219653, #1e8449);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
            color: white;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 20px;
            border-radius: 50px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            color: white !important;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            color: white !important;
        }
        
        /* TAB NAVIGATION */
        .tab-navigation {
            background: white;
            border-radius: var(--radius);
            padding: 0;
            margin: 20px 0;
            box-shadow: var(--shadow);
            border: 1px solid #e0e0e0;
        }
        
        .tab-list {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            overflow-x: auto;
        }
        
        .tab-item {
            flex: 1;
            text-align: center;
            min-width: 150px;
        }
        
        .tab-link {
            display: block;
            padding: 18px 25px;
            text-decoration: none;
            color: #666;
            font-weight: 600;
            font-size: 15px;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .tab-link:hover {
            color: var(--secondary);
            background: #f8f9fa;
        }
        
        .tab-link.active {
            color: var(--secondary);
            border-bottom: 3px solid var(--secondary);
            background: linear-gradient(to bottom, #f8f9fa, #ffffff);
        }
        
        .tab-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            background: var(--accent);
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* HEADER CONTENT */
        .header-content {
            background: white;
            border-radius: var(--radius);
            padding: 25px 30px;
            margin: 30px 0 25px;
            box-shadow: var(--shadow);
            border-left: 5px solid var(--secondary);
        }
        
        /* STATS CARDS */
        .stats-section {
            margin-bottom: 30px;
        }
        
        .stats-card {
            background: white;
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            transition: transform 0.3s ease;
            border-top: 4px solid var(--secondary);
            height: 100%;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        
        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 15px;
        }
        
        .stats-icon.blue { background: #e3f2fd; color: #2196f3; }
        .stats-icon.green { background: #e8f5e9; color: #4caf50; }
        .stats-icon.orange { background: #fff3e0; color: #ff9800; }
        .stats-icon.red { background: #ffebee; color: #f44336; }
        .stats-icon.purple { background: #f3e5f5; color: #9c27b0; }
        .stats-icon.teal { background: #e0f2f1; color: #009688; }
        .stats-icon.indigo { background: #e8eaf6; color: #3f51b5; }
        .stats-icon.amber { background: #fff8e1; color: #ffa000; }
        .stats-icon.cyan { background: #e0f7fa; color: #00bcd4; }
        
        .stats-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin: 5px 0;
        }
        
        .stats-label {
            font-size: 14px;
            color: #7f8c8d;
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .stats-subtext {
            font-size: 12px;
            color: #95a5a6;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .revenue-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 600;
            display: inline-block;
            margin-top: 5px;
        }
        
        .badge-today { background: #d4edda; color: #155724; }
        .badge-monthly { background: #cce5ff; color: #004085; }
        
        /* TABLE STYLING */
        .table-container {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .table-title {
            color: var(--dark);
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f2f6;
        }
        
        .table-title i {
            color: var(--secondary);
        }
        
        .custom-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .custom-table thead tr {
            background: linear-gradient(to right, var(--primary), #3a506b);
            color: white;
        }
        
        .custom-table thead th {
            padding: 18px 15px;
            font-weight: 600;
            font-size: 15px;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .custom-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f1f2f6;
        }
        
        .custom-table tbody tr:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .custom-table tbody td {
            padding: 18px 15px;
            vertical-align: middle;
            border: none;
        }
        
        /* STATUS BADGES */
        .status-badge {
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 85px;
        }
        
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-confirmed { background: #d1ecf1; color: #0c5460; }
        .badge-checked_in { background: #d4edda; color: #155724; }
        .badge-checked_out { background: #e2e3e5; color: #383d41; }
        .badge-cancelled { background: #f8d7da; color: #721c24; }
        
        .badge-unpaid { background: #f8d7da; color: #721c24; }
        .badge-partially { background: #fff3cd; color: #856404; }
        .badge-paid { background: #d4edda; color: #155724; }
        .badge-refunded { background: #e2e3e5; color: #383d41; }
        
        /* FORM ELEMENTS */
        .form-select-sm {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 8px 12px;
            font-size: 13px;
            transition: all 0.3s;
            width: 100%;
        }
        
        .form-select-sm:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        /* BUTTONS */
        .save-btn {
            background: linear-gradient(to right, #2ecc71, #27ae60);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            justify-content: center;
        }
        
        .save-btn:hover {
            background: linear-gradient(to right, #27ae60, #219653);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        
        .delete-btn {
            background: linear-gradient(to right, #e74c3c, #c0392b);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            width: 100%;
            justify-content: center;
            margin-top: 5px;
        }
        
        .delete-btn:hover {
            background: linear-gradient(to right, #c0392b, #a93226);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .delete-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }
        
        .archive-btn {
            background: linear-gradient(to right, #6c757d, #5a6268);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            width: 100%;
            justify-content: center;
            margin-top: 5px;
            text-decoration: none;
        }
        
        .archive-btn:hover {
            background: linear-gradient(to right, #5a6268, #495057);
            transform: translateY(-2px);
            color: white;
        }
        
        .view-btn {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .view-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
            color: white;
        }
        
        .detail-btn {
            background: linear-gradient(to right, #9b59b6, #8e44ad);
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .detail-btn:hover {
            background: linear-gradient(to right, #8e44ad, #7d3c98);
            transform: translateY(-2px);
            color: white;
        }
        
        /* GUEST INFO CARD */
        .guest-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            border-left: 3px solid var(--secondary);
        }
        
        .guest-name {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
            font-size: 15px;
        }
        
        .booking-code {
            font-size: 12px;
            color: #7f8c8d;
            font-family: monospace;
            background: white;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
            border: 1px dashed #ddd;
        }
        
        /* CUSTOMER PROFILE CARD */
        .customer-card {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            border: 1px solid #e0e0e0;
        }
        
        .customer-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f2f6;
        }
        
        .customer-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--secondary), #2980b9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            flex-shrink: 0;
        }
        
        .customer-info h3 {
            margin: 0 0 5px 0;
            color: var(--dark);
            font-weight: 700;
        }
        
        .customer-info p {
            margin: 0;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .customer-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            border-left: 4px solid var(--secondary);
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* ALERT */
        .success-alert {
            background: linear-gradient(to right, #d4edda, #c3e6cb);
            border: none;
            border-left: 5px solid #28a745;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideIn 0.5s ease;
        }
        
        .warning-alert {
            background: linear-gradient(to right, #fff3cd, #ffeaa7);
            border: none;
            border-left: 5px solid #ffc107;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideIn 0.5s ease;
        }
        
        .danger-alert {
            background: linear-gradient(to right, #f8d7da, #f5c6cb);
            border: none;
            border-left: 5px solid #dc3545;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideIn 0.5s ease;
        }
        
        .info-alert {
            background: linear-gradient(to right, #d1ecf1, #bee5eb);
            border: none;
            border-left: 5px solid #17a2b8;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .nav-admin { padding: 15px; }
            .header-content { padding: 20px; }
            .table-container { padding: 15px; }
            .chart-container { padding: 15px; }
            .tab-list {
                flex-direction: column;
            }
            .tab-item {
                min-width: 100%;
            }
            .customer-header {
                flex-direction: column;
                text-align: center;
            }
            .custom-table thead { display: none; }
            .custom-table tbody tr {
                display: block;
                margin-bottom: 20px;
                border: 1px solid #ddd;
                border-radius: 10px;
                padding: 15px;
            }
            .custom-table tbody td {
                display: block;
                text-align: right;
                padding: 10px 15px;
                border-bottom: 1px solid #eee;
            }
            .custom-table tbody td:before {
                content: attr(data-label);
                float: left;
                font-weight: 700;
                color: var(--dark);
            }
            .custom-table tbody td:last-child {
                border-bottom: none;
            }
        }
        
        /* CHART & METER STYLES */
        .chart-container {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        
        .occupancy-meter {
            margin-top: 15px;
        }
        
        .meter-label {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .meter-bar {
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .meter-fill {
            height: 100%;
            background: linear-gradient(to right, #2ecc71, #3498db);
            border-radius: 4px;
            transition: width 1s ease;
        }
        
        .info-note {
            background: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 12px;
            border-radius: 6px;
            margin: 10px 0;
            font-size: 13px;
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<div class="nav-admin d-flex justify-content-between align-items-center">
    <div class="nav-brand">
        <i class="fas fa-hotel"></i>
        <div>
            <h4>HoReg Hotel Admin</h4>
            <div class="nav-subtitle">Dashboard Manajemen & Reservasi</div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a href="report_room_usage.php" target="_blank" class="report-btn">
            <i class="fas fa-chart-bar me-2"></i> Laporan Kamar
        </a>
        <a href="print_customers.php" target="_blank" class="report-btn">
            <i class="fas fa-print me-2"></i> Cetak Laporan
        </a>
        <a href="../../logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container-fluid px-4 px-lg-5">
    <!-- HEADER -->
    <div class="header-content">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3 class="fw-bold mb-2">Dashboard Manajemen Hotel</h3>
                <p class="text-muted mb-0">Monitor kinerja hotel, okupansi kamar, dan pendapatan</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="d-flex align-items-center justify-content-end gap-3">
                    <div class="text-end">
                        <div class="fw-bold"><?= date('l, d F Y') ?></div>
                        <small class="text-muted"><?= date('H:i:s') ?> WIB</small>
                    </div>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fas fa-user-shield"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- NOTIFICATION -->
    <?php if(isset($_GET['msg'])): ?>
        <?php if($_GET['msg'] == 'success'): ?>
        <div class="success-alert d-flex align-items-center">
            <i class="fas fa-check-circle me-3" style="color: #28a745; font-size: 24px;"></i>
            <div>
                <h6 class="mb-1 fw-bold">Perubahan Berhasil Disimpan!</h6>
                <p class="mb-0">Status reservasi telah diperbarui.</p>
            </div>
        </div>
        <?php elseif($_GET['msg'] == 'checked_out'): ?>
        <div class="info-alert d-flex align-items-center">
            <i class="fas fa-door-open me-3" style="color: #17a2b8; font-size: 24px;"></i>
            <div>
                <h6 class="mb-1 fw-bold">Status Diubah Menjadi Checked Out!</h6>
                <p class="mb-0">Data telah dipindahkan ke riwayat dan tidak ditampilkan di reservasi aktif.</p>
            </div>
        </div>
        <?php elseif($_GET['msg'] == 'deleted'): ?>
        <div class="success-alert d-flex align-items-center">
            <i class="fas fa-trash-alt me-3" style="color: #28a745; font-size: 24px;"></i>
            <div>
                <h6 class="mb-1 fw-bold">Data Berhasil Dihapus!</h6>
                <p class="mb-0">Data telah dihapus permanen dari sistem.</p>
            </div>
        </div>
        <?php elseif($_GET['msg'] == 'not_checked_out'): ?>
        <div class="warning-alert d-flex align-items-center">
            <i class="fas fa-exclamation-triangle me-3" style="color: #ffc107; font-size: 24px;"></i>
            <div>
                <h6 class="mb-1 fw-bold">Tidak Dapat Dihapus!</h6>
                <p class="mb-0">Hanya data dengan status "Checked Out" yang dapat dihapus.</p>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- TAB NAVIGATION -->
    <div class="tab-navigation">
        <ul class="tab-list">
            <li class="tab-item">
                <a href="#dashboard" class="tab-link active" data-tab="dashboard">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
            </li>
            <li class="tab-item">
                <a href="#bookings" class="tab-link" data-tab="bookings">
                    <i class="fas fa-calendar-alt me-2"></i>Reservasi Aktif
                    <?php if(count($bookings) > 0): ?>
                        <span class="tab-badge"><?= count($bookings) ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="tab-item">
                <a href="#history" class="tab-link" data-tab="history">
                    <i class="fas fa-history me-2"></i>Riwayat Check-out
                    <?php if(count($checked_out_bookings) > 0): ?>
                        <span class="tab-badge"><?= count($checked_out_bookings) ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="tab-item">
                <a href="#customers" class="tab-link" data-tab="customers">
                    <i class="fas fa-users me-2"></i>Data Tamu
                    <?php if(count($customers) > 0): ?>
                        <span class="tab-badge"><?= count($customers) ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </div>

    <!-- DASHBOARD TAB -->
    <div id="dashboard" class="tab-content active">
        <!-- STATISTICS SECTION -->
        <div class="stats-section">
            <div class="row">
                <!-- STATISTIK KAMAR -->
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon blue">
                            <i class="fas fa-bed"></i>
                        </div>
                        <div class="stats-number"><?= $total_rooms ?></div>
                        <div class="stats-label">Total Kamar</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon green">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stats-number"><?= $available_rooms ?></div>
                        <div class="stats-label">Kamar Tersedia</div>
                        <div class="stats-subtext">
                            <?= $total_rooms > 0 ? round(($available_rooms/$total_rooms)*100, 1) : 0 ?>% dari total
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon red">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        <div class="stats-number"><?= $occupied_rooms ?></div>
                        <div class="stats-label">Kamar Terisi</div>
                        <div class="stats-subtext">
                            <?= $total_rooms > 0 ? round(($occupied_rooms/$total_rooms)*100, 1) : 0 ?>% okupansi
                        </div>
                    </div>
                </div>
                
                <!-- STATISTIK PENDAPATAN -->
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon teal">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stats-number">Rp <?= number_format($monthly_revenue, 0, ',', '.') ?></div>
                        <div class="stats-label">Pendapatan Bulan Ini</div>
                        <div class="stats-subtext">
                            <i class="far fa-calendar"></i> <?= date('F Y') ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-3">
                <!-- PENDAPATAN HARI INI -->
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon amber">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stats-number">Rp <?= number_format($today_revenue, 0, ',', '.') ?></div>
                        <div class="stats-label">Pendapatan Hari Ini</div>
                        <div class="stats-subtext">
                            <i class="far fa-calendar-alt"></i> <?= date('d M Y') ?>
                        </div>
                    </div>
                </div>
                
                <!-- BOOKING STATS -->
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon indigo">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="stats-number"><?= $total_active_bookings ?></div>
                        <div class="stats-label">Reservasi Aktif</div>
                        <div class="stats-subtext">
                            <i class="fas fa-clock"></i> Pending: <?= $pending ?>, Check-in: <?= $checked_in ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon orange">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stats-number"><?= $pending ?></div>
                        <div class="stats-label">Menunggu Konfirmasi</div>
                        <div class="stats-subtext">
                            <i class="fas fa-hourglass-half"></i> Perlu tindakan admin
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-icon purple">
                            <i class="fas fa-door-closed"></i>
                        </div>
                        <div class="stats-number"><?= $total_checked_out ?></div>
                        <div class="stats-label">Selesai (Check-out)</div>
                        <div class="stats-subtext">
                            <i class="fas fa-check-double"></i> Transaksi selesai
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- INFO PENTING -->
        <div class="info-note">
            <i class="fas fa-info-circle text-primary me-2"></i>
            <strong>Catatan Penting:</strong> Data dengan status "Checked Out" tidak ditampilkan di tab Reservasi Aktif, 
            tetapi tetap tersimpan untuk statistik tamu dan dapat dilihat di tab "Riwayat Check-out".
        </div>
    </div>

    <!-- BOOKINGS TAB - HANYA AKTIF -->
    <div id="bookings" class="tab-content">
        <div class="table-container">
            <h4 class="table-title">
                <i class="fas fa-list-alt"></i>
                Daftar Reservasi Aktif
                <span class="badge bg-primary ms-2"><?= $total_active_bookings ?> Data</span>
                <small class="text-muted ms-3" style="font-size: 13px;">
                    <i class="fas fa-info-circle"></i> Hanya menampilkan: Pending, Confirmed, Checked In
                </small>
            </h4>
            
            <?php if(empty($bookings)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Tidak ada reservasi aktif</h5>
                <p class="text-muted">Semua reservasi sudah selesai (checked out) atau belum ada pemesanan</p>
                <a href="#history" class="tab-link archive-btn" onclick="switchToTab('history')" style="width: auto; display: inline-flex;">
                    <i class="fas fa-history me-2"></i> Lihat Riwayat Check-out
                </a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Tamu & Kode Booking</th>
                            <th>Kamar</th>
                            <th>Total Bayar</th>
                            <th>Bukti Bayar</th>
                            <th>Status Booking</th>
                            <th>Status Bayar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td data-label="Tamu & Kode">
                                <div class="guest-card">
                                    <div class="guest-name">
                                        <i class="fas fa-user me-2" style="color: #7f8c8d;"></i>
                                        <?= htmlspecialchars($b['customer_name']) ?>
                                    </div>
                                    <div class="mt-2">
                                        <span class="booking-code">
                                            <i class="fas fa-hashtag me-1"></i>
                                            <?= $b['booking_code'] ?>
                                        </span>
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        <i class="far fa-calendar me-1"></i>
                                        <?= date('d/m/Y', strtotime($b['created_at'])) ?>
                                    </small>
                                </div>
                            </td>
                            
                            <td data-label="Kamar">
                                <div class="fw-bold"><?= $b['room_type'] ?></div>
                                <small class="text-muted">
                                    <?= date('d/m', strtotime($b['check_in'])) ?> - 
                                    <?= date('d/m', strtotime($b['check_out'])) ?>
                                </small>
                            </td>
                            
                            <td data-label="Total Bayar">
                                <div class="fw-bold text-primary">Rp <?= number_format($b['total_price'], 0, ',', '.') ?></div>
                                <small class="text-muted">
                                    <?= $b['nights'] ?> malam
                                </small>
                            </td>
                            
                            <td data-label="Bukti Bayar">
                                <?php if($b['payment_proof']): ?>
                                    <a href="../../<?= $b['payment_proof'] ?>" target="_blank" class="view-btn">
                                        <i class="fas fa-eye me-1"></i> Lihat
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                            
                            <td data-label="Status Booking">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <select name="status" class="form-select-sm">
                                        <option value="pending" <?= $b['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="confirmed" <?= $b['status'] == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                        <option value="checked_in" <?= $b['status'] == 'checked_in' ? 'selected' : '' ?>>Checked In</option>
                                        <option value="checked_out" <?= $b['status'] == 'checked_out' ? 'selected' : '' ?>>Checked Out</option>
                                        <option value="cancelled" <?= $b['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                    <div class="mt-2">
                                        <?php 
                                        $badge_class = 'badge-'.$b['status'];
                                        $status_text = ucfirst(str_replace('_', ' ', $b['status']));
                                        ?>
                                        <span class="status-badge <?= $badge_class ?>">
                                            <?= $status_text ?>
                                        </span>
                                    </div>
                            </td>
                            
                            <td data-label="Status Bayar">
                                <select name="payment_status" class="form-select-sm">
                                    <option value="unpaid" <?= $b['payment_status'] == 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                    <option value="partially_paid" <?= $b['payment_status'] == 'partially_paid' ? 'selected' : '' ?>>Partially Paid</option>
                                    <option value="paid" <?= $b['payment_status'] == 'paid' ? 'selected' : '' ?>>Paid</option>
                                    <option value="refunded" <?= $b['payment_status'] == 'refunded' ? 'selected' : '' ?>>Refunded</option>
                                </select>
                                <div class="mt-2">
                                    <?php 
                                    $payment_badge = 'badge-'.str_replace('_', '', $b['payment_status']);
                                    $payment_text = ucfirst(str_replace('_', ' ', $b['payment_status']));
                                    ?>
                                    <span class="status-badge <?= $payment_badge ?>">
                                        <?= $payment_text ?>
                                    </span>
                                </div>
                            </td>
                            
                            <td data-label="Aksi">
                                <button type="submit" name="update_status" class="save-btn mb-2">
                                    <i class="fas fa-save"></i> Simpan Perubahan
                                </button>
                                </form>
                                
                                <div class="info-note p-2" style="font-size: 11px; margin-top: 8px;">
                                    <i class="fas fa-info-circle text-primary"></i> 
                                    <span>Jika diubah ke <strong>Checked Out</strong>, data akan pindah ke riwayat</span>
                                </div>
                                
                                <div class="mt-2 text-center">
                                    <small class="text-muted">
                                        ID: #<?= $b['id'] ?>
                                    </small>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <div class="text-muted small">
                    <i class="fas fa-info-circle me-1"></i>
                    Data dengan status "Checked Out" akan hilang dari daftar ini dan pindah ke tab Riwayat
                </div>
                <div class="text-end">
                    <small class="text-muted">
                        Diperbarui: <?= date('H:i:s') ?>
                    </small>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- HISTORY TAB - CHECKED OUT ONLY -->
    <div id="history" class="tab-content">
        <div class="table-container">
            <h4 class="table-title">
                <i class="fas fa-history me-2"></i>
                Riwayat Reservasi Selesai (Checked Out)
                <span class="badge bg-secondary ms-2"><?= $total_checked_out ?> Data</span>
                <small class="text-muted ms-3" style="font-size: 13px;">
                    <i class="fas fa-info-circle"></i> Data ini tidak ditampilkan di Reservasi Aktif
                </small>
            </h4>
            
            <?php if(empty($checked_out_bookings)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Belum ada riwayat check-out</h5>
                <p class="text-muted">Belum ada reservasi yang selesai (checked out)</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Tamu & Kode</th>
                            <th>Kamar & Tanggal</th>
                            <th>Total Bayar</th>
                            <th>Status Bayar</th>
                            <th>Tanggal Check-out</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($checked_out_bookings as $b): ?>
                        <tr>
                            <td data-label="Tamu & Kode">
                                <div class="guest-card">
                                    <div class="guest-name">
                                        <i class="fas fa-user me-2" style="color: #7f8c8d;"></i>
                                        <?= htmlspecialchars($b['customer_name']) ?>
                                    </div>
                                    <div class="mt-2">
                                        <span class="booking-code">
                                            <i class="fas fa-hashtag me-1"></i>
                                            <?= $b['booking_code'] ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            
                            <td data-label="Kamar & Tanggal">
                                <div class="fw-bold"><?= $b['room_type'] ?></div>
                                <small class="text-muted">
                                    <?= date('d/m', strtotime($b['check_in'])) ?> - 
                                    <?= date('d/m', strtotime($b['check_out'])) ?>
                                </small>
                            </td>
                            
                            <td data-label="Total Bayar">
                                <div class="fw-bold text-primary">Rp <?= number_format($b['total_price'], 0, ',', '.') ?></div>
                                <small class="text-muted">
                                    <?= $b['nights'] ?> malam
                                </small>
                            </td>
                            
                            <td data-label="Status Bayar">
                                <?php 
                                $payment_badge = 'badge-'.str_replace('_', '', $b['payment_status']);
                                $payment_text = ucfirst(str_replace('_', ' ', $b['payment_status']));
                                ?>
                                <span class="status-badge <?= $payment_badge ?>">
                                    <?= $payment_text ?>
                                </span>
                            </td>
                            
                            <td data-label="Tanggal Check-out">
                                <?= date('d/m/Y H:i', strtotime($b['created_at'])) ?>
                            </td>
                            
                            <td data-label="Aksi">
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <button type="submit" name="delete_booking" class="delete-btn" 
                                            onclick="return confirm('HAPUS PERMANEN!\\n\\nData booking ini akan dihapus selamanya.\\nData tamu tetap aman di database.\\n\\nYakin ingin menghapus?')">
                                        <i class="fas fa-trash-alt"></i> Hapus Permanen
                                    </button>
                                </form>
                                <div class="mt-2 text-center">
                                    <small class="text-muted">
                                        ID: #<?= $b['id'] ?>
                                    </small>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="info-alert mt-4">
                <i class="fas fa-exclamation-triangle me-3"></i>
                <div>
                    <h6 class="mb-1 fw-bold">Perhatian!</h6>
                    <p class="mb-0">Menghapus data di sini akan menghapus permanen dari database. 
                    Namun data tamu dan statistik tetap aman karena dihitung terpisah.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CUSTOMERS TAB -->
    <div id="customers" class="tab-content">
        <?php if(isset($customer_detail)): ?>
            <!-- DETAIL TAMU -->
            <div class="customer-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <a href="manage-bookings.php?tab=customers" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <span class="badge bg-secondary">
                        <i class="fas fa-id-card me-1"></i> ID: #<?= $customer_detail['id'] ?>
                    </span>
                </div>
                
                <div class="customer-header">
                    <div class="customer-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="customer-info">
                        <h3><?= htmlspecialchars($customer_detail['fullname']) ?></h3>
                        <p>Anggota sejak: <?= date('d M Y', strtotime($customer_detail['registered_date'] ?? $customer_detail['created_at'])) ?></p>
                    </div>
                </div>
                
                <div class="customer-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?= $customer_detail['total_bookings'] ?? 0 ?></div>
                        <div class="stat-label">Total Reservasi</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">Rp <?= number_format($customer_detail['total_spent'] ?? 0, 0, ',', '.') ?></div>
                        <div class="stat-label">Total Pengeluaran</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?= $customer_detail['last_booking_date'] ? date('d M Y', strtotime($customer_detail['last_booking_date'])) : '-' ?>
                        </div>
                        <div class="stat-label">Reservasi Terakhir</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $customer_bookings ? round(array_sum(array_column($customer_bookings, 'nights')) / count($customer_bookings), 1) : 0 ?></div>
                        <div class="stat-label">Rata-rata Menginap</div>
                    </div>
                </div>
                
                <div class="info-alert mt-4">
                    <i class="fas fa-database me-3"></i>
                    <div>
                        <h6 class="mb-1 fw-bold">Data Tetap Aman</h6>
                        <p class="mb-0">Statistik tamu ini dihitung dari SEMUA reservasi, termasuk yang sudah checked out dan dihapus.</p>
                    </div>
                </div>
            </div>
            
            <!-- RIWAYAT BOOKING TAMU -->
            <div class="table-container mt-4">
                <h4 class="table-title">
                    <i class="fas fa-history me-2"></i>
                    Riwayat Reservasi <?= htmlspecialchars($customer_detail['fullname']) ?>
                    <span class="badge bg-secondary ms-2"><?= count($customer_bookings) ?> Reservasi</span>
                </h4>
                
                <?php if(!empty($customer_bookings)): ?>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Kamar</th>
                                <th>Check-in / Check-out</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($customer_bookings as $booking): ?>
                            <tr>
                                <td><?= $booking['booking_code'] ?></td>
                                <td>
                                    <strong><?= $booking['type_name'] ?? $booking['room_type'] ?></strong>
                                    <?php if(isset($booking['room_number'])): ?>
                                    <br><small class="text-muted">Kamar #<?= $booking['room_number'] ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= date('d/m', strtotime($booking['check_in'])) ?> - <?= date('d/m', strtotime($booking['check_out'])) ?>
                                    <br><small><?= $booking['nights'] ?> malam</small>
                                </td>
                                <td class="fw-bold text-primary">Rp <?= number_format($booking['total_price'], 0, ',', '.') ?></td>
                                <td>
                                    <?php 
                                    $status_class = 'badge-'.$booking['status'];
                                    $status_text = ucfirst(str_replace('_', ' ', $booking['status']));
                                    ?>
                                    <span class="status-badge <?= $status_class ?>"><?= $status_text ?></span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($booking['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada riwayat reservasi</h5>
                </div>
                <?php endif; ?>
            </div>
            
        <?php else: ?>
            <!-- DAFTAR TAMU -->
            <div class="table-container">
                <h4 class="table-title">
                    <i class="fas fa-users me-2"></i>
                    Daftar Tamu Hotel
                    <span class="badge bg-secondary ms-2"><?= count($customers) ?> Tamu</span>
                </h4>
                
                <?php if(!empty($customers)): ?>
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>Nama Tamu</th>
                                <th>Kontak</th>
                                <th>Total Reservasi</th>
                                <th>Total Pengeluaran</th>
                                <th>Reservasi Terakhir</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_spent_all = 0;
                            foreach($customers as $customer): 
                                $total_spent_all += $customer['total_spent'] ?? 0;
                            ?>
                            <tr class="customer-row">
                                <td onclick="window.location.href='?customer_id=<?= $customer['user_id'] ?>'" style="cursor: pointer;">
                                    <div class="guest-name mb-1">
                                        <i class="fas fa-user me-2 text-muted"></i>
                                        <?= htmlspecialchars($customer['fullname']) ?>
                                    </div>
                                    <small class="text-muted">
                                        ID: #<?= $customer['user_id'] ?>
                                    </small>
                                </td>
                                
                                <td onclick="window.location.href='?customer_id=<?= $customer['user_id'] ?>'" style="cursor: pointer;">
                                    <div><small class="text-muted">Email:</small> <br><?= htmlspecialchars($customer['email']) ?></div>
                                    <?php if($customer['phone']): ?>
                                    <div class="mt-1"><small class="text-muted">Telp:</small> <br><?= htmlspecialchars($customer['phone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                
                                <td onclick="window.location.href='?customer_id=<?= $customer['user_id'] ?>'" style="cursor: pointer;">
                                    <div class="text-center">
                                        <div class="stats-number" style="font-size: 22px;"><?= $customer['total_bookings'] ?? 0 ?></div>
                                        <small class="text-muted">reservasi</small>
                                    </div>
                                </td>
                                
                                <td onclick="window.location.href='?customer_id=<?= $customer['user_id'] ?>'" style="cursor: pointer;">
                                    <div class="fw-bold text-primary">Rp <?= number_format($customer['total_spent'] ?? 0, 0, ',', '.') ?></div>
                                    <?php if($customer['total_bookings'] > 0): ?>
                                    <small class="text-muted">
                                        Rata-rata: Rp <?= number_format(($customer['total_spent'] ?? 0) / $customer['total_bookings'], 0, ',', '.') ?>
                                    </small>
                                    <?php endif; ?>
                                </td>
                                
                                <td onclick="window.location.href='?customer_id=<?= $customer['user_id'] ?>'" style="cursor: pointer;">
                                    <?php if($customer['last_booking_date']): ?>
                                        <?= date('d/m/Y', strtotime($customer['last_booking_date'])) ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Belum pernah</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td onclick="window.location.href='?customer_id=<?= $customer['user_id'] ?>'" style="cursor: pointer;">
                                    <?php if($customer['total_bookings'] > 0): ?>
                                        <span class="badge bg-success">Pelanggan Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Belum Reservasi</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <a href="?customer_id=<?= $customer['user_id'] ?>" class="detail-btn">
                                        <i class="fas fa-eye me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="info-alert mt-4">
                    <i class="fas fa-chart-line me-3"></i>
                    <div>
                        <h6 class="mb-1 fw-bold">Statistik Keseluruhan</h6>
                        <p class="mb-0">
                            Total pengeluaran semua tamu: <strong>Rp <?= number_format($total_spent_all, 0, ',', '.') ?></strong> | 
                            Rata-rata per tamu: <strong>Rp <?= count($customers) > 0 ? number_format($total_spent_all / count($customers), 0, ',', '.') : 0 ?></strong>
                        </p>
                    </div>
                </div>
                
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada data tamu</h5>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- FOOTER -->
<div class="container-fluid mt-4">
    <div class="text-center text-muted small py-3">
        <i class="fas fa-lock me-1"></i> Sistem Admin HoReg Hotel &copy; <?= date('Y') ?> 
        | Data tamu tetap aman meskipun booking dihapus
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fungsi untuk switch tab
function switchToTab(tabName) {
    document.querySelectorAll('.tab-link').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    
    document.querySelector(`.tab-link[data-tab="${tabName}"]`).classList.add('active');
    document.getElementById(tabName).classList.add('active');
    window.location.hash = tabName;
}

// Tab navigation
document.querySelectorAll('.tab-link').forEach(tab => {
    tab.addEventListener('click', function(e) {
        e.preventDefault();
        switchToTab(this.getAttribute('data-tab'));
    });
});

// Check URL hash on load
window.addEventListener('load', function() {
    const hash = window.location.hash.substring(1) || 'dashboard';
    const tab = document.querySelector(`.tab-link[data-tab="${hash}"]`);
    if (tab) {
        tab.click();
    }
});

// Highlight row on form focus
document.querySelectorAll('.form-select-sm').forEach(select => {
    select.addEventListener('focus', function() {
        this.closest('tr').style.backgroundColor = '#f0f7ff';
    });
    
    select.addEventListener('blur', function() {
        this.closest('tr').style.backgroundColor = '';
    });
});

// Konfirmasi sebelum cetak
document.querySelectorAll('.report-btn').forEach(btn => {
    if (btn.href.includes('print_customers')) {
        btn.addEventListener('click', function(e) {
            if (!confirm('Anda akan mencetak laporan data tamu. Lanjutkan?')) {
                e.preventDefault();
            }
        });
    }
});

// Update waktu real-time
function updateTime() {
    const now = new Date();
    document.querySelector('.text-end .fw-bold').textContent = now.toLocaleDateString('id-ID', { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    document.querySelector('.text-end small').textContent = now.toLocaleTimeString('id-ID') + ' WIB';
}
setInterval(updateTime, 1000);

// Warning saat pilih Checked Out
document.querySelectorAll('select[name="status"]').forEach(select => {
    select.addEventListener('change', function() {
        if (this.value === 'checked_out') {
            if (!confirm('PERHATIAN!\n\nStatus akan diubah menjadi "Checked Out".\nData akan HILANG dari daftar Reservasi Aktif dan pindah ke Riwayat.\n\nLanjutkan?')) {
                this.value = this.getAttribute('data-previous') || 'pending';
            }
        }
        this.setAttribute('data-previous', this.value);
    });
});
</script>
</body>
</html>
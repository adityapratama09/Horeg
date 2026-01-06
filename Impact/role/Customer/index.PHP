<?php
session_start();
require_once('../../koneksi.php');

date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

// QUERY UNTUK KAMAR TERSEDIA (6 KAMAR PERTAMA)
try {
    $stmt = $pdo->query("
        SELECT r.*, rt.type_name, rt.price_per_night, rt.capacity, rt.image_url
        FROM rooms r 
        JOIN room_types rt ON r.room_type_id = rt.id 
        WHERE r.status = 'available' 
        LIMIT 6
    ");
    $rooms = $stmt->fetchAll();
} catch(Exception $e) {
    $rooms = [];
}

// AMBIL DATA NOTIFIKASI DARI DATABASE
$booking_count = 0;
$has_pending_payment = false;
$upcoming_checkins = 0;
$recent_bookings = [];

if(isset($_SESSION['user_id'])) {
    $customer_id = $_SESSION['user_id'];
    $customer_name = $_SESSION['fullname'] ?? 'cintia wahyuni';
    
    // 1. Hitung jumlah booking aktif
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM bookings 
            WHERE customer_id = ? 
            AND status IN ('confirmed', 'pending', 'check_in', 'paid')
            AND check_out >= ?
        ");
        $stmt->execute([$customer_id, $today]);
        $result = $stmt->fetch();
        $booking_count = $result['count'] ?? 0;
        
        // 2. Cek apakah ada pending payment
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM bookings 
            WHERE customer_id = ? 
            AND payment_status = 'pending'
            AND status IN ('pending', 'confirmed')
            AND check_out >= ?
        ");
        $stmt->execute([$customer_id, $today]);
        $result = $stmt->fetch();
        $has_pending_payment = ($result['count'] ?? 0) > 0;
        
        // 3. Hitung check-in dalam 3 hari ke depan
        $next_3_days = date('Y-m-d', strtotime('+3 days'));
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM bookings 
            WHERE customer_id = ? 
            AND status IN ('confirmed', 'paid')
            AND check_in BETWEEN ? AND ?
        ");
        $stmt->execute([$customer_id, $today, $next_3_days]);
        $result = $stmt->fetch();
        $upcoming_checkins = $result['count'] ?? 0;
        
        // 4. Ambil 3 booking terbaru untuk notifikasi
        $stmt = $pdo->prepare("
            SELECT b.*, r.room_number, rt.type_name
            FROM bookings b
            JOIN rooms r ON b.room_id = r.id
            JOIN room_types rt ON r.room_type_id = rt.id
            WHERE b.customer_id = ?
            ORDER BY b.created_at DESC
            LIMIT 3
        ");
        $stmt->execute([$customer_id]);
        $recent_bookings = $stmt->fetchAll();
        
    } catch(Exception $e) {
        error_log("Notification error: " . $e->getMessage());
    }
}

// FUNGSI UNTUK MENDAPATKAN GAMBAR BERDASARKAN TYPE ROOM
function getRoomImage($type_name, $image_url = null) {
    // Jika ada image_url dari database, gunakan itu
    if (!empty($image_url) && file_exists("../../img/" . $image_url)) {
        return "../../img/" . $image_url;
    }
    
    // Default gambar berdasarkan type room
    $type_name = strtolower($type_name);
    $default_images = [
        'deluxe' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&h=500&fit=crop',
        'superior' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=800&h=500&fit=crop',
        'suite' => 'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=800&h=500&fit=crop',
        'executive' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&h=500&fit=crop',
        'presidential' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&h=500&fit=crop',
        'standard' => 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=800&h=500&fit=crop',
        'family' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=800&h=500&fit=crop',
        'honeymoon' => 'https://images.unsplash.com/photo-1591088398332-8a7791972843?w=800&h=500&fit=crop',
        'business' => 'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?w=800&h=500&fit=crop'
    ];
    
    // Cari gambar yang sesuai berdasarkan keyword dalam type_name
    foreach ($default_images as $key => $url) {
        if (strpos($type_name, $key) !== false) {
            return $url;
        }
    }
    
    // Jika tidak ditemukan, gunakan gambar default
    return 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&h=500&fit=crop';
}

// FUNGSI UNTUK MENDAPATKAN ICON BERDASARKAN TYPE ROOM
function getRoomIcon($type_name) {
    $type_name = strtolower($type_name);
    $icons = [
        'deluxe' => 'fas fa-star',
        'superior' => 'fas fa-crown',
        'suite' => 'fas fa-home',
        'executive' => 'fas fa-briefcase',
        'presidential' => 'fas fa-gem',
        'standard' => 'fas fa-bed',
        'family' => 'fas fa-users',
        'honeymoon' => 'fas fa-heart',
        'business' => 'fas fa-laptop-house'
    ];
    
    foreach ($icons as $key => $icon) {
        if (strpos($type_name, $key) !== false) {
            return $icon;
        }
    }
    
    return 'fas fa-bed';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOTEL HOREG - Luxury Stay</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        html, body { 
            font-family: 'Segoe UI', sans-serif; 
            background-color: #f5f5f5; 
            color: #333;
            max-width: 100%;
            overflow-x: hidden; 
        }

        .row { 
            --bs-gutter-x: 1.5rem;
            margin-right: calc(-.75 * var(--bs-gutter-x));
            margin-left: calc(-.75 * var(--bs-gutter-x));
        }
        
        .container {
            width: 100%;
            padding-right: var(--bs-gutter-x, .75rem);
            padding-left: var(--bs-gutter-x, .75rem);
            margin-right: auto;
            margin-left: auto;
        }
        
        .main-nav {
            background-color: rgba(0, 0, 0, 0.85) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
        }


        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .logo-main { 
            font-size: 32px; 
            font-weight: 300; 
            letter-spacing: 5px; 
            color: #b68a8aff; 
            text-transform: uppercase; 
        }
        .logo-main span { 
            font-weight: 700; 
        }
        .logo-subtitle { 
            font-size: 9px; 
            letter-spacing: 5px; 
            color: #666; 
            text-align: center; 
        }

        .nav-menu { 
            display: flex; 
            list-style: none; 
            gap: 30px; 
            margin: 0; 
            align-items: center; 
        }
        .nav-menu a {
            text-decoration: none;
            color: #dcc6c6ff;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: 0.3s;
        }
        .nav-menu a:hover, .nav-menu a.active { 
            color: #c5a880; 
        }

        .customer-btn {
            background-color: #000;
            color: white;
            border: none;
            padding: 8px 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            gap: 5px;
        }
        
        .customer-btn:hover { 
            background-color: #c5a880; 
            color: #fff; 
            text-decoration: none;
        }
        
        .btn-check { 
            background: #c5a880; 
        }
        .btn-check:hover { 
            background: #b08d57; 
        }
        
        .btn-booking {
            background: #007bff;
        }
        .btn-booking:hover {
            background: #0056b3;
        }
        
        .btn-logout { 
            background: #dc3545; 
            position: relative;
        }
        .btn-logout:hover { 
            background: #c82333; 
        }
        
        /* NOTIFICATION ICON STYLE */
        .notification-icon {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            margin-right: 10px;
            transition: 0.3s;
        }
        
        .notification-bell {
            font-size: 20px;
            color: #333;
            padding: 8px;
            border-radius: 50%;
            transition: 0.3s;
        }
        
        .notification-bell:hover {
            color: #c5a880;
            background: rgba(197, 168, 128, 0.1);
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            font-size: 10px;
            font-weight: bold;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
        }
        
        .notification-badge.pending-payment {
            background: #ffc107;
            color: #000;
            animation: pulse-warning 1.5s infinite;
        }
        
        .notification-badge.booking-count {
            background: #007bff;
        }
        
        .notification-badge.checkin-soon {
            background: #28a745;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        @keyframes pulse-warning {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); }
            70% { transform: scale(1.05); box-shadow: 0 0 0 5px rgba(255, 193, 7, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
        }
        
        /* DROPDOWN NOTIFICATION */
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            width: 350px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            z-index: 1001;
            display: none;
            margin-top: 10px;
        }
        
        .notification-dropdown.show {
            display: block;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .notification-header {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .notification-header h6 {
            margin: 0;
            font-weight: 600;
            color: #333;
        }
        
        .notification-items {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #f5f5f5;
            transition: 0.3s;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background: #f9f9f9;
        }
        
        .notification-item.unread {
            background: #f8f9fa;
            border-left: 3px solid #007bff;
        }
        
        .notification-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 13px;
        }
        
        .notification-message {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .notification-detail {
            font-size: 11px;
            color: #777;
            background: #f1f1f1;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
            margin-top: 3px;
        }
        
        .notification-time {
            font-size: 11px;
            color: #999;
        }
        
        .notification-empty {
            padding: 30px 15px;
            text-align: center;
            color: #999;
        }
        
        .notification-empty i {
            font-size: 40px;
            margin-bottom: 10px;
            color: #ddd;
        }
        
        .notification-footer {
            padding: 10px 15px;
            border-top: 1px solid #eee;
            text-align: center;
        }
        
        .notification-footer a {
            color: #007bff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }
        
        .notification-footer a:hover {
            text-decoration: underline;
        }
        
        .hero-section {
            height: 80vh;
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), 
                        url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1920&q=80');
            background-size: cover; 
            background-position: center;
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: white; 
            text-align: center;
            padding: 0 20px;
        }
        
        .hero-title { 
            font-size: 48px; 
            letter-spacing: 5px; 
            margin-bottom: 20px; 
            font-weight: 300; 
        }
        .hero-title span { 
            font-weight: 800; 
        }
        .hero-location {
            font-size: 14px;
            letter-spacing: 3px;
            margin-bottom: 20px;
            color: #ddd;
        }
        .hero-section .lead {
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto 30px;
            color: #eee;
        }

        /* ROOMS GRID SECTION */
        .rooms-grid-section {
            padding: 80px 20px;
            background: #f9f9f9;
        }

        .rooms-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 30px; 
            margin-top: 40px;
        }
        
        .room-card-grid { 
            background: white; 
            border-radius: 15px; 
            overflow: hidden; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.1); 
            transition: transform 0.3s, box-shadow 0.3s; 
            height: 100%;
        }
        .room-card-grid:hover { 
            transform: translateY(-10px); 
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .room-image-grid { 
            position: relative; 
            height: 220px; 
            overflow: hidden;
        }
        
        .room-image-grid img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transition: transform 0.5s ease;
        }
        
        .room-card-grid:hover .room-image-grid img {
            transform: scale(1.05);
        }
        
        .room-type-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(197, 168, 128, 0.9);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            z-index: 2;
        }
        
        .room-price-grid {
            position: absolute; 
            bottom: 15px; 
            right: 15px; 
            background: rgba(0,0,0,0.8); 
            color: #d4af37; 
            padding: 8px 20px; 
            border-radius: 5px; 
            font-weight: bold;
            font-size: 16px;
            z-index: 2;
        }
        
        .room-content-grid { 
            padding: 25px; 
        }
        
        .room-content-grid h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .room-content-grid h3 i {
            color: #c5a880;
            font-size: 18px;
        }
        
        .room-features-grid { 
            display: flex; 
            flex-wrap: wrap;
            gap: 15px; 
            margin: 15px 0; 
            color: #666; 
            font-size: 0.9em; 
        }
        
        .room-features-grid span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .room-features-grid i {
            color: #c5a880;
        }
        
        .btn-book-grid { 
            display: block; 
            text-align: center; 
            background: #2c3e50; 
            color: white; 
            padding: 12px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-weight: bold; 
            transition: background 0.3s;
            margin-top: 15px;
        }
        
        .btn-book-grid:hover {
            background: #c5a880;
            color: white;
            text-decoration: none;
        }
        
        /* DETAILED ROOMS SECTION */
        .rooms-section { 
            padding: 80px 20px; 
            background: #fff; 
        }
        
        .room-card { 
            background: white; 
            border-radius: 8px; 
            overflow: hidden; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
            transition: 0.3s; 
            margin-bottom: 30px; 
            border: 1px solid #eee;
            height: 100%;
        }
        .room-card:hover { 
            transform: translateY(-10px); 
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .room-image { 
            height: 230px; 
            position: relative; 
            overflow: hidden; 
        }
        .room-image img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transition: transform 0.5s ease;
        }
        .room-card:hover .room-image img {
            transform: scale(1.05);
        }
        
        .room-type-tag {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(197, 168, 128, 0.9);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            z-index: 2;
        }
        
        .room-price {
            position: absolute; 
            bottom: 15px; 
            left: 15px;
            background: rgba(255,255,255,0.9); 
            padding: 8px 20px;
            font-weight: bold; 
            color: #c5a880; 
            border-radius: 4px;
            font-size: 16px;
            letter-spacing: 1px;
            z-index: 2;
        }
        
        .room-details { 
            padding: 25px; 
        }
        .room-details h5 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .room-details h5 i {
            color: #c5a880;
        }
        
        .room-details .room-number {
            font-size: 13px;
            color: #888;
            margin-bottom: 15px;
        }
        
        .feature-item { 
            font-size: 13px; 
            color: #666; 
            margin-bottom: 8px; 
            display: flex;
            align-items: center;
        }
        .feature-item i { 
            color: #c5a880; 
            width: 20px; 
            margin-right: 10px;
        }

        .hotel-description-section { 
            padding: 80px 20px; 
            background: #fff; 
        }
        .description-content { 
            columns: 2; 
            column-gap: 50px; 
            text-align: justify; 
            color: #555; 
            font-size: 15px; 
            line-height: 1.8; 
        }
        .hotel-description-section h2 {
            font-size: 32px;
            font-weight: 300;
            text-align: center;
            margin-bottom: 40px;
            letter-spacing: 2px;
        }
        .hotel-description-section h2 span {
            font-weight: 700;
        }

        .stats-section {
            padding: 60px 20px;
            background: #fff;
        }
        .stat-card {
            text-align: center;
            padding: 30px;
            border: 1px solid #eee;
            transition: 0.3s;
        }
        .stat-card:hover {
            border-color: #c5a880;
        }
        .stat-icon {
            font-size: 36px;
            color: #c5a880;
            margin-bottom: 15px;
        }
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 13px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }
        .section-subtitle {
            color: #c5a880; 
            letter-spacing: 2px;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .section-title {
            font-weight: 300;
            font-size: 32px;
            letter-spacing: 2px;
        }
        .section-title span {
            font-weight: 700;
        }

        footer { 
            background: #111; 
            color: #ccc; 
            padding: 60px 20px 20px; 
            font-size: 14px; 
        }
        footer h4 { 
            color: #c5a880; 
            margin-bottom: 20px; 
            font-size: 16px; 
            letter-spacing: 1px;
        }
        footer a { 
            color: #888; 
            text-decoration: none; 
        }
        footer a:hover { 
            color: #c5a880; 
        }
        .footer-logo {
            font-size: 24px;
            font-weight: 300;
            letter-spacing: 3px;
            color: #fff;
            margin-bottom: 15px;
        }
        .footer-logo span {
            font-weight: 700;
        }

        /* USER INFO STYLE */
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-right: 15px;
        }
        .user-avatar {
            width: 35px;
            height: 35px;
            background: #c5a880;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }
        .user-details {
            line-height: 1.2;
        }
        .user-name {
            font-size: 13px;
            font-weight: 700;
            color: #333;
        }
        .user-role {
            font-size: 10px;
            color: #c5a880;
        }

        /* RESPONSIVE */
        @media (max-width: 1200px) {
            .nav-container {
                padding: 15px;
            }
        }
        
        @media (max-width: 992px) {
            .nav-menu { 
                display: none; 
            }
            .description-content { 
                columns: 1; 
            }
            .hero-title {
                font-size: 36px;
            }
            .hero-section {
                height: 60vh;
            }
            .rooms-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .customer-btn {
                padding: 6px 12px;
                font-size: 10px;
            }
            .user-info {
                display: none;
            }
            .notification-dropdown {
                position: fixed;
                top: 70px;
                left: 50%;
                transform: translateX(-50%);
                width: 90%;
                max-width: 350px;
            }
        }
        
        @media (max-width: 768px) {
            .nav-container {
                padding: 10px;
            }
            .logo-main {
                font-size: 24px;
                letter-spacing: 3px;
            }
            .hero-title {
                font-size: 28px;
            }
            .section-title {
                font-size: 24px;
            }
            .rooms-grid {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                justify-content: center;
            }
            
            .customer-btn {
                padding: 6px 10px;
                font-size: 9px;
            }
        }
        
        @media (max-width: 576px) {
            .logo-main {
                font-size: 20px;
            }
            .logo-subtitle {
                font-size: 8px;
                letter-spacing: 3px;
            }
            
            .button-group {
                flex-direction: column;
                width: 100%;
            }
            
            .customer-btn {
                width: 100%;
                justify-content: center;
                padding: 8px;
            }
            
            .notification-badge {
                width: 16px;
                height: 16px;
                font-size: 9px;
            }
        }
        /*  ===============================
                USER BADGE (YONZ) WARNA LOGO
            ================================ */

            /* Lingkaran avatar Y */
            .user-avatar,
            .avatar-circle,
            .profile-circle {
                background-color: #c5a880 !important;
                color: #000 !important;
                font-weight: 700;
            }

            /* Nama user (yonz) */
            .user-name,
            .profile-name,
            .username {
                color: #c5a880 !important;
                font-weight: 700;
                letter-spacing: 1px;
            }

            /* Role CUSTOMER */
            .user-role,
            .profile-role {
                color: #c5a880 !important;
                font-size: 11px;
                letter-spacing: 1.5px;
                text-transform: uppercase;
            }
            /* ICON NOTIFICATION (LONCENG) */
            .notification-icon,
            .notif-icon,
            .fa-bell {
                color: #c5a880 !important;
            }

            /* BADGE JUMLAH NOTIF */
            .notification-badge,
            .notif-badge,
            .badge-notification {
                background-color: #c5a880 !important;
                color: #000 !important;
                font-weight: 700;
            }

            /* HOVER EFFECT */
            .notification-icon:hover,
            .fa-bell:hover {
                color: #ffffff !important;
            }

    </style>
</head>
<body>

    <nav class="main-nav">
        <div class="nav-container">
            <div class="logo-container">
                <div class="logo-main">HOTEL <span>HOREG</span></div>
                <div class="logo-subtitle">ALANGKAH INDAH</div>
            </div>

            <ul class="nav-menu">
                <li><a href="index.php" class="active">HOME</a></li>
                <li><a href="#about">ABOUT</a></li>
                <li><a href="#rooms">ROOMS</a></li>
            </ul>
            
            <div class="d-flex align-items-center gap-2">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <!-- JIKA SUDAH LOGIN -->
                    <div class="user-info d-none d-lg-flex">
                        <div class="user-avatar">
                            <?= strtoupper(substr($_SESSION['fullname'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?= htmlspecialchars($_SESSION['fullname']) ?></div>
                            <div class="user-role">CUSTOMER</div>
                        </div>
                    </div>
                    
                    <div class="button-group d-flex gap-2 align-items-center">
                        <!-- NOTIFICATION ICON -->
                        <div class="notification-icon" id="notificationIcon">
                            <i class="fas fa-bell notification-bell"></i>
                            <?php if($booking_count > 0): ?>
                                <span class="notification-badge booking-count" id="bookingCountBadge">
                                    <?= $booking_count ?>
                                </span>
                            <?php endif; ?>
                            <?php if($has_pending_payment): ?>
                                <span class="notification-badge pending-payment" id="paymentBadge">
                                    <i class="fas fa-exclamation"></i>
                                </span>
                            <?php endif; ?>
                            <?php if($upcoming_checkins > 0): ?>
                                <span class="notification-badge checkin-soon" id="checkinBadge">
                                    <i class="fas fa-calendar-day"></i>
                                </span>
                            <?php endif; ?>
                        </div>
 
                        <!-- CEK PEMESANAN Button -->
                        <a href="check-availability.php" class="customer-btn btn-booking">
                            <i class="fas fa-calendar-check me-1"></i> BOOK NOW
                        </a>
            
                        <!-- LOGOUT Button -->
                        <a href="../../logout.php" class="customer-btn btn-logout">
                            <i class="fas fa-sign-out-alt"></i> EXIT
                        </a>
                    </div>
                    
                    <!-- NOTIFICATION DROPDOWN - DATA DARI DATABASE -->
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h6>📋 Notifikasi Pemesanan</h6>
                            <small style="color: #999; font-size: 11px;"><?= date('d M Y') ?></small>
                        </div>
                        
                        <div class="notification-items">
                            <?php if($has_pending_payment): ?>
                            <div class="notification-item unread" onclick="window.location.href='my-booking.php?filter=pending_payment'">
                                <div class="notification-title">
                                    <i class="fas fa-exclamation-circle text-warning me-2"></i>
                                    ⚠️ Pembayaran Tertunda
                                </div>
                                <div class="notification-message">
                                    Anda memiliki pemesanan yang menunggu pembayaran. Segera selesaikan pembayaran Anda.
                                </div>
                                <div class="notification-time">
                                    <i class="far fa-clock me-1"></i> Baru saja
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($upcoming_checkins > 0): ?>
                            <div class="notification-item unread" onclick="window.location.href='my-booking.php?filter=upcoming'">
                                <div class="notification-title">
                                    <i class="fas fa-calendar-day text-success me-2"></i>
                                    📅 Check-in Mendatang
                                </div>
                                <div class="notification-message">
                                    Anda memiliki <?= $upcoming_checkins ?> check-in dalam 3 hari ke depan.
                                </div>
                                <div class="notification-time">
                                    <i class="far fa-clock me-1"></i> Hari ini
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($booking_count > 0): ?>
                            <div class="notification-item unread" onclick="window.location.href='my-booking.php'">
                                <div class="notification-title">
                                    <i class="fas fa-calendar-check text-primary me-2"></i>
                                    ✅ <?= $booking_count ?> Pemesanan Aktif
                                </div>
                                <div class="notification-message">
                                    Anda memiliki <?= $booking_count ?> pemesanan aktif.
                                </div>
                                <div class="notification-time">
                                    <i class="far fa-clock me-1"></i> Update terbaru
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- TAMPILKAN BOOKING TERBARU DARI DATABASE -->
                            <?php if(count($recent_bookings) > 0): ?>
                                <?php foreach($recent_bookings as $booking): ?>
                                <div class="notification-item" onclick="window.location.href='my-booking.php#booking-<?= $booking['id'] ?>'">
                                    <div class="notification-title">
                                        <i class="fas fa-bed me-2" style="color: #c5a880;"></i>
                                        <?= htmlspecialchars($booking['type_name']) ?> - Room <?= htmlspecialchars($booking['room_number']) ?>
                                    </div>
                                    <div class="notification-message">
                                        Status: 
                                        <span class="status-badge" style="background: 
                                            <?= $booking['status'] == 'confirmed' ? '#d4edda' : 
                                               ($booking['status'] == 'pending' ? '#fff3cd' : 
                                               ($booking['status'] == 'check_in' ? '#d1ecf1' : '#f8d7da')) ?>; 
                                            color: 
                                            <?= $booking['status'] == 'confirmed' ? '#155724' : 
                                               ($booking['status'] == 'pending' ? '#856404' : 
                                               ($booking['status'] == 'check_in' ? '#0c5460' : '#721c24')) ?>;
                                            padding: 2px 8px; border-radius: 3px; font-size: 10px;">
                                            <?= strtoupper($booking['status']) ?>
                                        </span>
                                    </div>
                                    <div class="notification-detail">
                                        <?= date('d M Y', strtotime($booking['check_in'])) ?> - <?= date('d M Y', strtotime($booking['check_out'])) ?>
                                    </div>
                                    <div class="notification-time">
                                        <i class="far fa-clock me-1"></i> 
                                        <?= date('d M Y', strtotime($booking['created_at'])) ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            
                            <?php if($booking_count == 0 && !$has_pending_payment && $upcoming_checkins == 0): ?>
                            <div class="notification-empty">
                                <i class="far fa-bell"></i>
                                <p>Tidak ada notifikasi pemesanan</p>
                                <small>Booking kamar pertama Anda!</small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-footer">
                            <a href="my-booking.php">
                                <i class="fas fa-eye me-1"></i> Lihat Semua Pemesanan
                            </a>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <!-- JIKA BELUM LOGIN -->
                    <div class="button-group d-flex gap-2">
                        <a href="check-availability.php" class="customer-btn btn-check">
                            <i class="fas fa-search me-1"></i> CHECK ROOMS
                        </a>
                        <a href="../../login.php" class="customer-btn">
                            <i class="fas fa-user me-1"></i> LOGIN
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <section class="hero-section">
        <div class="container">
            <div class="hero-location">Discover Luxury in Jakarta</div>
            <h1 class="hero-title">HOTEL <span>HOREG</span></h1>
            <p class="lead">Experience the perfect blend of comfort, luxury, and exceptional service at Hotel Horeg. Your unforgettable stay begins here.</p>
            
            <?php if(isset($_SESSION['user_id'])): ?>
            <div class="mt-4">
                <a href="check-availability.php" class="customer-btn btn-check px-5 py-3" style="font-size: 14px;">
                    <i class="fas fa-search me-2"></i> CHECK ROOM AVAILABILITY
                </a>
            </div>
            <?php else: ?>
            <div class="mt-4">
                <a href="../../login.php" class="customer-btn btn-check px-5 py-3" style="font-size: 14px;">
                    <i class="fas fa-sign-in-alt me-2"></i> LOGIN TO BOOK ROOM
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- SECTION: KAMAR TERSEDIA (GRID LAYOUT) -->

    <section class="hotel-description-section" id="about">
        <div class="container">
            <h2>THE <span>HOTEL HOREG</span> EXPERIENCE</h2>
            <div class="description-content">
                <p>Terletak di jantung kota Jakarta, HOTEL HOREG menawarkan pengalaman menginap cerdas dan penuh gaya. Hanya 10 menit dari Bandara Internasional Soekarno-Hatta, kami menjadi rumah ideal bagi para pebisnis maupun wisatawan.</p>
                <p>Nikmati relaksasi sejati di salah satu dari 128 kamar tamu kami yang dirancang kontemporer. Dilengkapi dengan WiFi kecepatan tinggi, Smart TV, dan tempat tidur premium untuk memastikan istirahat Anda berkualitas.</p>
                <p>Manjakan lidah Anda di Rooftop Sky Dining kami yang menawarkan pemandangan panorama kota yang indah sambil menikangkan hidangan internasional terbaik.</p>
            </div>
        </div>
    </section>

    <section class="stats-section">
        <div class="container">
            <div class="section-header">
                <div class="section-subtitle">OUR ACHIEVEMENTS</div>
                <h3 class="section-title">HOTEL <span>STATISTICS</span></h3>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-bed"></i>
                        </div>
                        <div class="stat-number">128</div>
                        <div class="stat-label">Rooms & Suites</div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number">5,000+</div>
                        <div class="stat-label">Happy Guests</div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="stat-number">15</div>
                        <div class="stat-label">Years Experience</div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-number">5</div>
                        <div class="stat-label">Star Rating</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="rooms-section" id="rooms">
        <div class="container">
            <div class="section-header">
                <div class="section-subtitle">ACCOMMODATION</div>
                <h3 class="section-title">LUXURY <span>ROOMS & SUITES</span></h3>
            </div>

            <div class="row">
                <?php if(count($rooms) > 0): ?>
                    <?php foreach($rooms as $room): 
                        $room_image = getRoomImage($room['type_name'], $room['image_url']);
                        $room_icon = getRoomIcon($room['type_name']);
                    ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="room-card">
                            <div class="room-image">
                                <img src="<?= htmlspecialchars($room_image) ?>" alt="Room">
                                <div class="room-type-tag">
                                    <?= strtoupper($room['type_name']) ?>
                                </div>
                                <div class="room-price">Rp <?= number_format($room['price_per_night'], 0, ',', '.') ?></div>
                            </div>
                            <div class="room-details">
                                <h5 class="fw-bold"><i class="<?= $room_icon ?>"></i> <?= htmlspecialchars($room['type_name']) ?></h5>
                                <p class="room-number">No. Kamar: <?= htmlspecialchars($room['room_number']) ?></p>
                                <div class="features my-3">
                                    <div class="feature-item">
                                        <i class="fas fa-user-friends"></i> Capacity: <?= htmlspecialchars($room['capacity']) ?> persons
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-wifi"></i> Free High-Speed WiFi
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-tv"></i> 42" Smart TV
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-concierge-bell"></i> Room Service
                                    </div>
                                </div>
                                <?php if(isset($_SESSION['user_id'])): ?>
                                <a href="booking.php?room_id=<?= $room['id'] ?>" 
                                   class="customer-btn btn-check w-100 d-block text-center text-decoration-none py-2">
                                   <i class="fas fa-calendar-check me-1"></i> BOOK NOW
                                </a>
                                <?php else: ?>
                                <a href="../../login.php?redirect=booking&room_id=<?= $room['id'] ?>" 
                                   class="customer-btn w-100 d-block text-center text-decoration-none py-2">
                                   <i class="fas fa-lock me-1"></i> LOGIN TO BOOK
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <div class="alert alert-light" role="alert">
                            <i class="fas fa-bed fa-2x mb-3" style="color: #c5a880;"></i>
                            <h5 class="alert-heading">No Rooms Available</h5>
                            <p>Please check back later or contact our reception.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="check-availability.php" class="customer-btn btn-check px-5">
                    <i class="fas fa-search me-2"></i> VIEW ALL ROOMS
                </a>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="footer-logo">HOTEL <span>HOREG</span></div>
                    <p>Mendefinisikan ulang kemewahan di pusat Jakarta. Pengalaman menginap Anda adalah prioritas kami.</p>
                    <div class="mt-4">
                        <p><i class="fas fa-phone me-2"></i> +62 21 1234 5678</p>
                        <p><i class="fas fa-envelope me-2"></i> info@hotelhoreg.com</p>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h4>Links</h4>
                    <ul class="list-unstyled">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="#rooms">Rooms</a></li>
                        <li><a href="#about">About</a></li>                  
                        <li><a href="check-availability.php">Check Availability</a></li>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <li><a href="my-booking.php">My Bookings</a></li>
                            <li><a href="../../logout.php">Logout</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h4>Contact Info</h4>
                    <p><i class="fas fa-map-marker-alt me-2"></i> Jl. Kemewahan No. 123, Jakarta Pusat</p>
                    <p><i class="fas fa-clock me-2"></i> 24/7 Reception</p>
                    <p><i class="fas fa-concierge-bell me-2"></i> Room Service Available</p>
                </div>
                
                <div class="col-md-3">
                    <h4>Newsletter</h4>
                    <p>Subscribe to get special offers and updates</p>
                    <div class="input-group mb-3">
                        <input type="email" class="form-control form-control-sm bg-dark text-white border-secondary" 
                               placeholder="Email Anda" aria-label="Email">
                        <button class="btn btn-dark border-secondary" type="button">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    <a href="#" class="customer-btn btn-check w-100">SUBSCRIBE</a>
                </div>
            </div>
            
            <hr class="border-secondary mt-4">
            
            <div class="row">
                <div class="col-md-6">
                    <p class="text-muted small">&copy; 2024 HOTEL HOREG. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="social-links">
                        <a href="#" class="text-muted me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-muted me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-muted me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-tripadvisor"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // NOTIFICATION FUNCTIONALITY
            const notificationIcon = document.getElementById('notificationIcon');
            const notificationDropdown = document.getElementById('notificationDropdown');
            
            if(notificationIcon && notificationDropdown) {
                // Toggle dropdown notification
                notificationIcon.addEventListener('click', function(e) {
                    e.stopPropagation();
                    notificationDropdown.classList.toggle('show');
                    
                    // Update waktu notifikasi
                    const timeElements = notificationDropdown.querySelectorAll('.notification-time');
                    const now = new Date();
                    timeElements.forEach(el => {
                        if(el.textContent.includes('Baru saja')) {
                            el.innerHTML = '<i class="far fa-clock me-1"></i> ' + now.toLocaleTimeString('id-ID', {hour: '2-digit', minute:'2-digit'});
                        }
                    });
                });
                
                // Close dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if(!notificationIcon.contains(e.target) && !notificationDropdown.contains(e.target)) {
                        notificationDropdown.classList.remove('show');
                    }
                });
                
                // Close dropdown when clicking on a notification item
                const notificationItems = notificationDropdown.querySelectorAll('.notification-item');
                notificationItems.forEach(item => {
                    item.addEventListener('click', function() {
                        notificationDropdown.classList.remove('show');
                        // Redirect ke halaman yang sesuai
                        const onclickAttr = this.getAttribute('onclick');
                        if(onclickAttr) {
                            const match = onclickAttr.match(/window\.location\.href='([^']+)'/);
                            if(match) {
                                window.location.href = match[1];
                            }
                        }
                    });
                });
            }
            
            // Smooth scroll
            document.querySelectorAll('.nav-menu a, a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const targetId = this.getAttribute('href');
                    if(targetId.startsWith('#')) {
                        e.preventDefault();
                        const targetElement = document.querySelector(targetId);
                        if(targetElement) {
                            window.scrollTo({
                                top: targetElement.offsetTop - 80,
                                behavior: 'smooth'
                            });
                        }
                    }
                });
            });
            
            // Set active nav link
            const sections = document.querySelectorAll('section[id]');
            const navLinks = document.querySelectorAll('.nav-menu a');
            
            function setActiveLink() {
                let current = '';
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;
                    if(window.scrollY >= (sectionTop - 100)) {
                        current = section.getAttribute('id');
                    }
                });
                
                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if(link.getAttribute('href') === `#${current}`) {
                        link.classList.add('active');
                    }
                });
            }
            
            window.addEventListener('scroll', setActiveLink);
            
            // Mobile menu toggle
            const createMobileMenu = () => {
                if(window.innerWidth <= 992) {
                    // Sembunyikan menu desktop
                    const desktopMenu = document.querySelector('.nav-menu');
                    if(desktopMenu) desktopMenu.style.display = 'none';
                    
                    // Cek apakah sudah ada tombol toggle
                    if(!document.querySelector('.mobile-menu-toggle')) {
                        const toggleBtn = document.createElement('button');
                        toggleBtn.className = 'customer-btn mobile-menu-toggle';
                        toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
                        toggleBtn.style.marginRight = '10px';
                        
                        toggleBtn.addEventListener('click', function() {
                            const mobileMenu = document.querySelector('.mobile-menu');
                            if(mobileMenu) {
                                mobileMenu.style.display = mobileMenu.style.display === 'flex' ? 'none' : 'flex';
                            }
                        });
                        
                        // Insert before button group
                        const buttonGroup = document.querySelector('.button-group');
                        if(buttonGroup) {
                            document.querySelector('.nav-container .d-flex').insertBefore(toggleBtn, buttonGroup);
                        }
                        
                        // Buat mobile menu
                        const mobileMenu = document.createElement('div');
                        mobileMenu.className = 'mobile-menu';
                        mobileMenu.style.cssText = `
                            display: none;
                            flex-direction: column;
                            position: absolute;
                            top: 100%;
                            left: 0;
                            right: 0;
                            background: white;
                            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
                            z-index: 999;
                            padding: 10px 0;
                        `;
                        
                        const menuItems = document.querySelectorAll('.nav-menu li');
                        menuItems.forEach(item => {
                            const link = item.querySelector('a');
                            if(link) {
                                const mobileItem = document.createElement('a');
                                mobileItem.href = link.href;
                                mobileItem.textContent = link.textContent;
                                mobileItem.style.cssText = `
                                    padding: 12px 20px;
                                    text-decoration: none;
                                    color: #333;
                                    font-size: 14px;
                                    border-bottom: 1px solid #eee;
                                    font-weight: 600;
                                `;
                                mobileItem.addEventListener('click', function() {
                                    document.querySelector('.mobile-menu').style.display = 'none';
                                });
                                mobileMenu.appendChild(mobileItem);
                            }
                        });
                        
                        document.querySelector('.main-nav').appendChild(mobileMenu);
                    }
                } else {
                    // Tampilkan menu desktop
                    const desktopMenu = document.querySelector('.nav-menu');
                    if(desktopMenu) desktopMenu.style.display = 'flex';
                    
                    // Hapus mobile menu jika ada
                    const toggleBtn = document.querySelector('.mobile-menu-toggle');
                    if(toggleBtn) toggleBtn.remove();
                    
                    const mobileMenu = document.querySelector('.mobile-menu');
                    if(mobileMenu) mobileMenu.remove();
                }
            };
            
            // Panggil fungsi saat load dan resize
            createMobileMenu();
            window.addEventListener('resize', createMobileMenu);
            
            // Auto-refresh notifikasi setiap 30 detik
            setInterval(function() {
                const badge = document.querySelector('.notification-badge.booking-count');
                if(badge) {
                    // Animasikan badge
                    badge.style.animation = 'none';
                    setTimeout(() => {
                        badge.style.animation = 'pulse 2s infinite';
                    }, 10);
                }
            }, 30000);
        });
    </script>
</body>
</html>
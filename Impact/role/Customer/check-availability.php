<?php
session_start();

// 1. KONEKSI DATABASE
require_once('../../koneksi.php'); 

// 2. LOGIKA SESSION TANGGAL
if (isset($_POST['cari_kamar'])) {
    $_SESSION['check_in'] = $_POST['check_in'];
    $_SESSION['check_out'] = $_POST['check_out'];
}

// Ambil dari session atau default
$check_in  = $_SESSION['check_in'] ?? date('Y-m-d');
$check_out = $_SESSION['check_out'] ?? date('Y-m-d', strtotime('+1 day'));

// 3. QUERY DATA KAMAR TERSEDIA - DENGAN PENGECEKAN BENTROK TANGGAL
try {
    // Query untuk kamar yang tersedia tanpa konflik tanggal
    $sql = "SELECT rt.*, r.id as room_id, r.room_number, r.floor
            FROM room_types rt
            JOIN rooms r ON r.room_type_id = rt.id
            WHERE r.status = 'available'
            AND r.id NOT IN (
                SELECT room_id 
                FROM bookings 
                WHERE status != 'cancelled' 
                AND (
                    (check_in < :check_out AND check_out > :check_in)
                )
            )
            ORDER BY rt.price_per_night DESC, r.room_number ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'check_in' => $check_in,
        'check_out' => $check_out
    ]);
    $allRooms = $stmt->fetchAll();
    
    // Kelompokkan kamar berdasarkan tipe dan limit 8 per tipe
    $roomsByType = [];
    
    foreach ($allRooms as $room) {
        $typeId = $room['id'];
        
        if (!isset($roomsByType[$typeId])) {
            $roomsByType[$typeId] = [];
        }
        
        $roomsByType[$typeId][] = $room;
    }
    
    // Ambil maksimal 8 kamar per tipe untuk ditampilkan
    $displayRooms = [];
    foreach ($roomsByType as $typeId => $rooms) {
        // Ambil 8 kamar pertama dari setiap tipe
        $limitedRooms = array_slice($rooms, 0, 8);
        $displayRooms = array_merge($displayRooms, $limitedRooms);
    }
    
    // Hitung sisa kamar per tipe
    $remainingCounts = [];
    foreach ($roomsByType as $typeId => $rooms) {
        $totalAvailable = count($rooms);
        $displayed = min(8, $totalAvailable);
        $remainingCounts[$typeId] = [
            'displayed' => $displayed,
            'total_available' => $totalAvailable
        ];
    }
    
    $results = $displayRooms;
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Hitung jumlah malam
$check_in_obj = new DateTime($check_in);
$check_out_obj = new DateTime($check_out);
$interval = $check_in_obj->diff($check_out_obj);
$nights = $interval->days;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Availability - Hotel Horeg</title>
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
            --gradient-accent: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            --radius: 16px;
            --radius-sm: 10px;
            --radius-xs: 8px;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(rgba(248, 249, 250, 0.95), rgba(248, 249, 250, 0.95)),
                        url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1920&q=80&blur=50');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* HEADER ELEGANT */
        .page-header {
            background: var(--gradient);
            border-radius: var(--radius);
            padding: 30px 35px;
            margin-bottom: 30px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none" opacity="0.05"><path d="M0,0 L100,0 L100,100 Z" fill="white"/></svg>');
            background-size: cover;
        }
        
        .hotel-title {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 5px;
            position: relative;
            z-index: 1;
        }
        
        .hotel-title span {
            color: var(--gold);
        }
        
        .page-subtitle {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }
        
        /* SEARCH BOX ELEGANT */
        .search-container {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: var(--radius);
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .search-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-title i {
            color: var(--gold);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .form-control {
            border: 2px solid #e1e5eb;
            border-radius: var(--radius-xs);
            padding: 12px 15px;
            font-size: 0.95rem;
            height: 48px;
            transition: all 0.3s;
            background: #fff;
        }
        
        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(197, 168, 128, 0.2);
            transform: translateY(-1px);
        }
        
        .btn-search {
            background: var(--gradient-gold);
            color: white;
            border: none;
            border-radius: var(--radius-xs);
            padding: 13px 20px;
            font-weight: 600;
            font-size: 0.95rem;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-search:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(197, 168, 128, 0.3);
            background: linear-gradient(135deg, #b08c5c 0%, #9a7548 100%);
        }
        
        /* ROOM CARD ELEGANT */
        .rooms-section {
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i {
            color: var(--gold);
        }
        
        .rooms-count {
            background: var(--gold);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
        }
        
        .room-card {
            background: white;
            border-radius: var(--radius-sm);
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
            height: 100%;
        }
        
        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            border-color: var(--gold);
        }
        
        .room-image {
            height: 200px;
            overflow: hidden;
            position: relative;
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
        
        /* ROOM AVAILABILITY BADGE */
        .room-availability {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(52, 152, 219, 0.95);
            color: white;
            padding: 5px 10px;
            border-radius: var(--radius-xs);
            font-weight: 600;
            font-size: 0.8rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            z-index: 2;
        }
        
        .room-availability.low {
            background: rgba(231, 76, 60, 0.95);
        }
        
        .room-availability.medium {
            background: rgba(241, 196, 15, 0.95);
        }
        
        .room-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.95);
            color: var(--dark);
            padding: 5px 10px;
            border-radius: var(--radius-xs);
            font-weight: 600;
            font-size: 0.8rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 2;
        }
        
        .room-price {
            position: absolute;
            bottom: 15px;
            left: 15px;
            background: var(--gradient);
            color: white;
            padding: 8px 15px;
            border-radius: var(--radius-xs);
            font-weight: 700;
            font-size: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 2;
        }
        
        .room-content {
            padding: 20px;
        }
        
        .room-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .room-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .room-number {
            font-size: 0.85rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .room-features {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            color: #666;
        }
        
        .feature i {
            color: var(--gold);
            font-size: 0.9rem;
        }
        
        /* REMAINING ROOMS INFO */
        .remaining-info {
            margin-top: 10px;
            padding: 8px 12px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--radius-xs);
            font-size: 0.85rem;
            color: #666;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        
        .remaining-count {
            font-weight: 700;
            color: var(--secondary);
        }
        
        .remaining-count.low {
            color: var(--accent);
        }
        
        .remaining-count.medium {
            color: #f39c12;
        }
        
        .packages-container {
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
        
        .packages-title {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 12px;
            font-weight: 600;
        }
        
        .package-option {
            background: #f8f9fa;
            border-radius: var(--radius-xs);
            padding: 15px;
            margin-bottom: 10px;
            border: 2px solid transparent;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .package-option:hover {
            border-color: var(--gold);
            background: white;
            transform: translateY(-2px);
        }
        
        .package-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        
        .package-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }
        
        .package-price {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gold);
            margin-bottom: 5px;
        }
        
        .btn-select {
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: var(--radius-xs);
            padding: 8px 15px;
            font-size: 0.85rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-select:hover {
            background: var(--primary);
            transform: translateY(-2px);
        }
        
        /* BOOKING SIDEBAR ELEGANT */
        .booking-sidebar {
            background: white;
            border-radius: var(--radius-sm);
            padding: 25px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 30px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .sidebar-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-title i {
            color: var(--gold);
        }
        
        .date-summary {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--radius-xs);
            padding: 20px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid #e1e5eb;
        }
        
        .date-range {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .nights-count {
            font-size: 0.9rem;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .selected-room-container {
            min-height: 100px;
            margin-bottom: 20px;
        }
        
        .selected-room-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--radius-xs);
            padding: 20px;
            border-left: 4px solid var(--gold);
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .selected-room-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .selected-package {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .total-price {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--gold);
            text-align: right;
        }
        
        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: #adb5bd;
        }
        
        .empty-cart i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }
        
        .empty-cart p {
            font-size: 0.95rem;
            margin-bottom: 5px;
        }
        
        .empty-cart small {
            font-size: 0.85rem;
            color: #ced4da;
        }
        
        #bookingForm {
            margin-top: 20px;
        }
        
        .btn-book-now {
            background: var(--gradient-accent);
            color: white;
            border: none;
            border-radius: var(--radius-xs);
            padding: 15px;
            font-weight: 700;
            font-size: 1rem;
            width: 100%;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }
        
        .btn-book-now:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.4);
            background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
        }
        
        .btn-book-now:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }
        
        .security-info {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .security-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 0.85rem;
            color: #666;
        }
        
        .security-item i {
            color: var(--gold);
            font-size: 0.9rem;
        }
        
        /* NO ROOMS MESSAGE */
        .no-rooms {
            background: white;
            border-radius: var(--radius-sm);
            padding: 60px 30px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        
        .no-rooms-icon {
            font-size: 4rem;
            color: #e9ecef;
            margin-bottom: 20px;
        }
        
        .no-rooms-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .no-rooms-text {
            color: #666;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        
        /* BACK BUTTON */
        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--radius-xs);
            padding: 8px 16px;
            font-size: 0.85rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            position: relative;
            z-index: 1;
        }
        
        .btn-back:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateX(-3px);
        }
        
        /* LIMIT INFO BOX */
        .limit-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
            border-radius: var(--radius-xs);
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 992px) {
            .main-container {
                padding: 0 15px;
            }
            
            .page-header {
                padding: 25px;
            }
            
            .hotel-title {
                font-size: 2rem;
            }
            
            .room-image {
                height: 180px;
            }
            
            .booking-sidebar {
                position: static;
                margin-top: 30px;
            }
        }
        
        @media (max-width: 768px) {
            .page-header {
                padding: 20px;
                margin-bottom: 20px;
            }
            
            .search-container {
                padding: 20px;
            }
            
            .room-card {
                margin-bottom: 20px;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .packages-container {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .main-container {
                padding: 0 10px;
            }
            
            .hotel-title {
                font-size: 1.8rem;
            }
            
            .room-image {
                height: 160px;
            }
            
            .room-content {
                padding: 15px;
            }
            
            .date-summary {
                padding: 15px;
            }
        }
    </style>
</head>
<body>

<div class="main-container">
    <!-- HEADER -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h1 class="hotel-title">HOTEL <span>HOREG</span></h1>
                <p class="page-subtitle">Check Room Availability & Book Your Stay</p>
            </div>
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>
    
    <!-- SEARCH BOX -->
    <div class="search-container">
        <h3 class="search-title">
            <i class="fas fa-calendar-alt"></i> Select Your Dates
        </h3>
        <form method="POST" class="row g-3 align-items-end">
            <div class="col-lg-4">
                <label class="form-label">Check-In Date</label>
                <input type="date" name="check_in" class="form-control" 
                       value="<?php echo $check_in; ?>" 
                       min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="col-lg-4">
                <label class="form-label">Check-Out Date</label>
                <input type="date" name="check_out" class="form-control" 
                       value="<?php echo $check_out; ?>" 
                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
            </div>
            <div class="col-lg-4">
                <button type="submit" name="cari_kamar" class="btn-search">
                    <i class="fas fa-search"></i> Check Availability
                </button>
            </div>
        </form>
    </div>
    
    <!-- MAIN CONTENT -->
    <div class="row">
        <!-- ROOMS LIST -->
        <div class="col-lg-8">
            <?php if(count($results) > 0): ?>
                <div class="rooms-section">
                    <div class="section-header">
                        <h3 class="section-title">
                            <i class="fas fa-concierge-bell"></i> Available Rooms
                            <span class="rooms-count"><?php echo count($results); ?> Rooms</span>
                        </h3>
                        <div class="nights-count">
                            <i class="fas fa-moon"></i> <?php echo $nights; ?> night(s)
                        </div>
                    </div>
                    
                    <!-- INFO BOX ABOUT LIMIT -->
                    <?php if(count($allRooms) > count($results)): ?>
                    <div class="alert alert-info limit-info" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle me-3 fs-4"></i>
                            <div>
                                <h6 class="alert-heading mb-1"><i class="fas fa-filter me-2"></i>Display Limited to 8 Rooms Per Type</h6>
                                <p class="mb-0">Showing <strong>maximum 8 rooms per room type</strong> for better comparison. 
                                Total available rooms for your dates: <strong><?php echo count($allRooms); ?> rooms</strong>.
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <?php 
                        $displayedTypes = [];
                        foreach($results as $room): 
                            $typeId = $room['id'];
                            
                            // Get remaining count for this room type
                            $displayed = isset($remainingCounts[$typeId]) ? $remainingCounts[$typeId]['displayed'] : 0;
                            $totalAvailable = isset($remainingCounts[$typeId]) ? $remainingCounts[$typeId]['total_available'] : 0;
                            
                            $availabilityClass = '';
                            if ($displayed <= 2) {
                                $availabilityClass = 'low';
                            } elseif ($displayed <= 4) {
                                $availabilityClass = 'medium';
                            }
                        ?>
                        <div class="col-12">
                            <div class="room-card">
                                <div class="row g-0">
                                    <div class="col-md-5">
                                        <div class="room-image">
                                            <?php 
                                            $image_url = !empty($room['image_url']) ? '/absen2/img/' . $room['image_url'] : 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=600&h=400&fit=crop';
                                            ?>
                                            <img src="<?php echo $image_url; ?>" alt="<?php echo $room['type_name']; ?>">
                                            
                                            <!-- AVAILABILITY BADGE -->
                                            <div class="room-availability <?php echo $availabilityClass; ?>">
                                                <i class="fas fa-bed me-1"></i> 
                                                <?php echo $displayed; ?> left
                                            </div>
                                            
                                            <div class="room-badge">
                                                <i class="fas fa-door-closed me-1"></i> Room <?php echo $room['room_number']; ?>
                                            </div>
                                            <div class="room-price">
                                                Rp <?php echo number_format($room['price_per_night'], 0, ',', '.'); ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-7">
                                        <div class="room-content">
                                            <div class="room-header">
                                                <div>
                                                    <h4 class="room-title"><?php echo $room['type_name']; ?></h4>
                                                    <div class="room-number">
                                                        <i class="fas fa-layer-group"></i> Floor <?php echo $room['floor']; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="room-features">
                                                <div class="feature">
                                                    <i class="fas fa-users"></i>
                                                    <span><?php echo $room['capacity'] ?? 'N/A'; ?> Guests</span>
                                                </div>
                                                <div class="feature">
                                                    <i class="fas fa-expand-arrows-alt"></i>
                                                    <span><?php echo isset($room['size']) && $room['size'] !== '' ? $room['size'] . ' m²' : 'Size N/A'; ?></span>
                                                </div>
                                                <div class="feature">
                                                    <i class="fas fa-bed"></i>
                                                    <span><?php echo isset($room['bed_type']) && $room['bed_type'] !== '' ? $room['bed_type'] : 'Bed Type N/A'; ?></span>
                                                </div>
                                            </div>
                                            
                                            <!-- REMAINING ROOMS INFO -->
                                            <div class="remaining-info">
                                                <i class="fas fa-info-circle me-1"></i>
                                                <span class="remaining-count <?php echo $availabilityClass; ?>"><?php echo $displayed; ?></span> 
                                                of <strong><?php echo $totalAvailable; ?></strong> <?php echo $room['type_name']; ?> rooms available
                                                <?php if($displayed <= 2): ?>
                                                    <span class="text-danger ms-1"><i class="fas fa-exclamation-triangle"></i> Almost full!</span>
                                                <?php elseif($displayed <= 4): ?>
                                                    <span class="text-warning ms-1"><i class="fas fa-clock"></i> Selling fast!</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="packages-container">
                                                <div class="packages-title">Select Package:</div>
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <div class="package-option">
                                                            <div class="package-header">
                                                                <div class="package-name">Room Only</div>
                                                            </div>
                                                            <div class="package-price">
                                                                Rp <?php echo number_format($room['price_per_night'], 0, ',', '.'); ?>
                                                            </div>
                                                            <p class="mb-2" style="font-size: 0.8rem; color: #666;">
                                                                <i class="fas fa-utensils text-muted"></i> Breakfast not included
                                                            </p>
                                                            <button class="btn-select btn-pilih-kamar" 
                                                                    data-room-id="<?php echo $room['room_id']; ?>"
                                                                    data-room-number="<?php echo $room['room_number']; ?>"
                                                                    data-room-type="<?php echo $room['type_name']; ?>"
                                                                    data-price="<?php echo $room['price_per_night']; ?>"
                                                                    data-package="Room Only"
                                                                    data-breakfast="no">
                                                                <i class="fas fa-check me-1"></i> Select Package
                                                            </button>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="col-md-6">
                                                        <div class="package-option">
                                                            <div class="package-header">
                                                                <div class="package-name">Room + Breakfast</div>
                                                            </div>
                                                            <?php $breakfast_price = $room['price_per_night'] + 150000; ?>
                                                            <div class="package-price">
                                                                Rp <?php echo number_format($breakfast_price, 0, ',', '.'); ?>
                                                            </div>
                                                            <p class="mb-2" style="font-size: 0.8rem; color: #666;">
                                                                <i class="fas fa-utensils text-warning"></i> Free breakfast included
                                                            </p>
                                                            <button class="btn-select btn-pilih-kamar" 
                                                                    data-room-id="<?php echo $room['room_id']; ?>"
                                                                    data-room-number="<?php echo $room['room_number']; ?>"
                                                                    data-room-type="<?php echo $room['type_name']; ?>"
                                                                    data-price="<?php echo $breakfast_price; ?>"
                                                                    data-package="Room + Breakfast"
                                                                    data-breakfast="yes">
                                                                <i class="fas fa-check me-1"></i> Select Package
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="no-rooms">
                    <div class="no-rooms-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <h3 class="no-rooms-title">No Rooms Available</h3>
                    <p class="no-rooms-text">Sorry, there are no available rooms for your selected dates.<br>Please try different dates.</p>
                    <a href="index.php" class="btn-search" style="width: auto; padding: 10px 25px;">
                        <i class="fas fa-home me-1"></i> Back to Home
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- BOOKING SIDEBAR -->
        <div class="col-lg-4">
            <div class="booking-sidebar">
                <h3 class="sidebar-title">
                    <i class="fas fa-shopping-cart"></i> Your Booking Summary
                </h3>
                
                <div class="date-summary">
                    <div class="date-range">
                        <i class="fas fa-calendar-check"></i>
                        <?php echo date('d M', strtotime($check_in)); ?> - <?php echo date('d M Y', strtotime($check_out)); ?>
                    </div>
                    <div class="nights-count">
                        <i class="fas fa-moon"></i> <?php echo $nights; ?> night(s)
                    </div>
                </div>
                
                <div id="selected-room-container" class="selected-room-container">
                    <div class="empty-cart">
                        <i class="fas fa-bed"></i>
                        <p>No room selected yet</p>
                        <small>Select a room from the list</small>
                    </div>
                </div>
                
                <form id="bookingForm" method="POST" action="booking.php" style="display: none;">
                    <input type="hidden" name="room_id" id="form_room_id">
                    <input type="hidden" name="check_in" value="<?php echo $check_in; ?>">
                    <input type="hidden" name="check_out" value="<?php echo $check_out; ?>">
                    <input type="hidden" name="price" id="form_price">
                    <input type="hidden" name="package" id="form_package">
                    <input type="hidden" name="breakfast" id="form_breakfast">
                    
                    <button type="submit" class="btn-book-now" id="bookNowBtn">
                        <i class="fas fa-calendar-check"></i> Proceed to Booking
                    </button>
                </form>
                
                <div class="security-info">
                    <div class="security-item">
                        <i class="fas fa-shield-alt"></i>
                        <span>Secure SSL Encryption</span>
                    </div>
                    <div class="security-item">
                        <i class="fas fa-headset"></i>
                        <span>24/7 Customer Support</span>
                    </div>
                    <div class="security-item">
                        <i class="fas fa-lock"></i>
                        <span>Best Price Guarantee</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedRoom = null;
    
    document.querySelectorAll('.btn-pilih-kamar').forEach(button => {
        button.addEventListener('click', function() {
            // Remove active state from all buttons
            document.querySelectorAll('.btn-pilih-kamar').forEach(btn => {
                btn.classList.remove('active');
                btn.innerHTML = '<i class="fas fa-check me-1"></i> Select Package';
                btn.style.background = 'var(--gradient)';
            });
            
            // Add active state to clicked button
            this.classList.add('active');
            this.innerHTML = '<i class="fas fa-check-circle me-1"></i> Selected';
            this.style.background = 'var(--gradient-accent)';
            
            // Get room data
            const roomId = this.getAttribute('data-room-id');
            const roomType = this.getAttribute('data-room-type');
            const roomNumber = this.getAttribute('data-room-number');
            const price = parseInt(this.getAttribute('data-price'));
            const packageName = this.getAttribute('data-package');
            const breakfast = this.getAttribute('data-breakfast');
            const nights = <?php echo $nights; ?>;
            const totalPrice = price * nights;
            
            // Fill hidden form fields
            document.getElementById('form_room_id').value = roomId;
            document.getElementById('form_price').value = price;
            document.getElementById('form_package').value = packageName;
            document.getElementById('form_breakfast').value = breakfast;
            
            // Format prices
            const formattedPrice = new Intl.NumberFormat('id-ID').format(price);
            const formattedTotalPrice = new Intl.NumberFormat('id-ID').format(totalPrice);
            
            // Update sidebar
            document.getElementById('selected-room-container').innerHTML = `
                <div class="selected-room-card">
                    <div class="selected-room-title">
                        ${roomType} - Room ${roomNumber}
                    </div>
                    <div class="selected-package">
                        <i class="fas fa-tag"></i> ${packageName}
                    </div>
                    <div class="row align-items-center">
                        <div class="col-6">
                            <div style="font-size: 0.85rem; color: #666;">Price per night:</div>
                            <div style="font-weight: 600; color: var(--dark);">Rp ${formattedPrice}</div>
                        </div>
                        <div class="col-6 text-end">
                            <div style="font-size: 0.85rem; color: #666;">Total (${nights} nights):</div>
                            <div class="total-price">Rp ${formattedTotalPrice}</div>
                        </div>
                    </div>
                </div>
            `;
            
            // Show book now button
            document.getElementById('bookingForm').style.display = 'block';
            
            // Scroll to sidebar
            document.querySelector('.booking-sidebar').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            
            // Store selected room
            selectedRoom = {
                roomId,
                roomType,
                roomNumber,
                price,
                packageName,
                breakfast,
                nights,
                totalPrice
            };
        });
    });
    
    // Form validation before submit
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        if (!selectedRoom) {
            e.preventDefault();
            alert('Please select a room first!');
            return;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('bookNowBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitBtn.disabled = true;
        
        // Re-enable after 3 seconds if form doesn't submit
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
});
</script>
</body>
</html>
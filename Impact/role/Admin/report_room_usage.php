<?php
session_start();

// 1. PASTIKAN KONEKSI BENAR
if (file_exists('../../koneksi.php')) {
    require_once '../../koneksi.php';
} else {
    die("File koneksi.php tidak ditemukan di root!");
}

// 2. PROTEKSI ROLE (Hanya admin yang boleh akses)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

// 3. SET FILTER TANGGAL
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// 4. TENTUKAN MODE TAMPILAN
$view_mode = isset($_GET['mode']) ? $_GET['mode'] : 'full'; // 'full' atau 'simple'

// 5. QUERY BERDASARKAN MODE
if ($view_mode == 'simple') {
    // QUERY SEDERHANA UNTUK PDF/SIMPLE VIEW
    $stmt = $pdo->prepare("
        SELECT 
            r.room_number,
            rt.type_name,
            r.status as room_status,
            COUNT(b.id) as total_booking,
            SUM(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.nights ELSE 0 END) as total_nights,
            SUM(CASE WHEN b.payment_status = 'paid' AND b.status != 'cancelled' THEN b.total_price ELSE 0 END) as total_revenue
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        LEFT JOIN bookings b ON r.id = b.room_id 
            AND b.check_in BETWEEN :start_date AND :end_date
            AND b.check_out BETWEEN :start_date AND :end_date
        GROUP BY r.id, r.room_number, rt.type_name, r.status
        ORDER BY r.room_number ASC
    ");
} else {
    // QUERY LENGKAP UNTUK FULL VIEW
    $stmt = $pdo->prepare("
        SELECT 
            r.id,
            r.room_number,
            rt.type_name,
            rt.price_per_night,
            r.status as room_status,
            
            -- Statistik Booking
            COUNT(b.id) as total_booking,
            SUM(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN 1 ELSE 0 END) as successful_booking,
            SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_booking,
            
            -- Statistik Durasi
            SUM(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.nights ELSE 0 END) as total_nights,
            AVG(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.nights ELSE NULL END) as avg_nights,
            
            -- Statistik Pendapatan
            SUM(CASE WHEN b.payment_status = 'paid' AND b.status != 'cancelled' THEN b.total_price ELSE 0 END) as total_revenue,
            AVG(CASE WHEN b.payment_status = 'paid' AND b.status != 'cancelled' THEN b.total_price ELSE NULL END) as avg_revenue,
            
            -- Tanggal booking
            MIN(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.check_in ELSE NULL END) as first_booking_date,
            MAX(CASE WHEN b.status IN ('confirmed', 'checked_in', 'checked_out') THEN b.check_in ELSE NULL END) as last_booking_date
            
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        LEFT JOIN bookings b ON r.id = b.room_id 
            AND b.check_in BETWEEN :start_date AND :end_date
            AND b.check_out BETWEEN :start_date AND :end_date
        
        GROUP BY r.id, r.room_number, rt.type_name, rt.price_per_night, r.status
        ORDER BY r.room_number ASC
    ");
}

$stmt->execute([
    'start_date' => $start_date,
    'end_date' => $end_date
]);

$room_usage = $stmt->fetchAll();

// 6. HITUNG STATISTIK
$total_rooms = count($room_usage);
$total_bookings = array_sum(array_column($room_usage, 'total_booking'));
$total_nights = array_sum(array_column($room_usage, 'total_nights'));
$total_revenue = array_sum(array_column($room_usage, 'total_revenue'));

// 7. HITUNG UTILISASI
$start = new DateTime($start_date);
$end = new DateTime($end_date);
$interval = $start->diff($end);
$total_days_in_period = $interval->days + 1;

// Hitung kategori utilisasi
$high = $medium = $low = $none = 0;

foreach ($room_usage as &$room) {
    if ($room['total_nights'] > 0) {
        $room['utilization_rate'] = round(($room['total_nights'] / $total_days_in_period) * 100, 1);
    } else {
        $room['utilization_rate'] = 0;
    }
    
    // Kategorikan
    $rate = $room['utilization_rate'];
    if ($rate >= 70) $high++;
    elseif ($rate >= 30) $medium++;
    elseif ($rate > 0) $low++;
    else $none++;
    
    // Hanya untuk full view
    if ($view_mode == 'full') {
        if ($room['total_booking'] > 0) {
            $room['success_rate'] = round(($room['successful_booking'] / $room['total_booking']) * 100, 2);
        } else {
            $room['success_rate'] = 0;
        }
        
        if ($room['total_nights'] > 0) {
            $room['revenue_per_night'] = round($room['total_revenue'] / $room['total_nights'], 0);
        } else {
            $room['revenue_per_night'] = 0;
        }
    }
}

// 8. SORTIR DAN AMBIL TOP/BOTTOM (hanya untuk full view)
if ($view_mode == 'full') {
    usort($room_usage, function($a, $b) {
        return $b['utilization_rate'] <=> $a['utilization_rate'];
    });
    
    $top_5_rooms = array_slice($room_usage, 0, 5);
    $bottom_5_rooms = array_slice($room_usage, -5, 5);
    $bottom_5_rooms = array_reverse($bottom_5_rooms);
    
    $avg_utilization = $total_rooms > 0 ? round(array_sum(array_column($room_usage, 'utilization_rate')) / $total_rooms, 2) : 0;
}

// 9. AUTO PRINT JIKA MODE SIMPLE DAN ADA PARAMETER PRINT
$auto_print = ($view_mode == 'simple' && isset($_GET['print']) && $_GET['print'] == 'true');
?>

<?php if ($view_mode == 'simple'): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penggunaan Kamar - HoReg Hotel</title>
    <style>
        /* STYLE SEDERHANA UNTUK PDF/PRINT */
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 15px;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 18px;
            margin: 0;
        }
        
        .header h2 {
            color: #3498db;
            font-size: 14px;
            margin: 5px 0;
        }
        
        .info-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .info-label {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 11px;
        }
        
        .table th {
            background-color: #2c3e50;
            color: white;
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
            font-weight: bold;
        }
        
        .table td {
            padding: 8px;
            border: 1px solid #ddd;
            text-align: center;
            vertical-align: middle;
        }
        
        .table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .room-number {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .utilization-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            min-width: 50px;
        }
        
        .high { background: #d4edda; color: #155724; }
        .medium { background: #fff3cd; color: #856404; }
        .low { background: #f8d7da; color: #721c24; }
        .none { background: #e2e3e5; color: #383d41; }
        
        .status {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
        }
        
        .available { background: #d4edda; color: #155724; }
        .occupied { background: #f8d7da; color: #721c24; }
        .maintenance { background: #fff3cd; color: #856404; }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #6c757d;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
        
        @media print {
            body {
                font-size: 11px;
                margin: 0;
                padding: 10px;
            }
            
            .table {
                font-size: 10px;
            }
            
            .table th,
            .table td {
                padding: 6px;
            }
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-bold {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <div class="header">
        <h1>LAPORAN PENGGUNAAN KAMAR</h1>
        <h2>HoReg Hotel Management System</h2>
        <div style="color: #6c757d; font-size: 11px;">
            Periode: <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?>
        </div>
    </div>

    <!-- INFO PERIODE -->
    <div class="info-box">
        <div class="info-row">
            <span class="info-label">Tanggal Laporan:</span>
            <span><?= date('d F Y H:i:s') ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Kamar:</span>
            <span><?= $total_rooms ?> kamar</span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Booking:</span>
            <span><?= $total_bookings ?> booking</span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Malam:</span>
            <span><?= $total_nights ?> malam</span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Pendapatan:</span>
            <span>Rp <?= number_format($total_revenue, 0, ',', '.') ?></span>
        </div>
    </div>

    <!-- TABEL DATA KAMAR -->
    <table class="table">
        <thead>
            <tr>
                <th width="10%">Kamar</th>
                <th width="20%">Tipe Kamar</th>
                <th width="10%">Status</th>
                <th width="12%">Booking</th>
                <th width="12%">Malam</th>
                <th width="15%">Utilisasi</th>
                <th width="21%">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($room_usage)): ?>
                <?php foreach($room_usage as $room): ?>
                <tr>
                    <td>
                        <div class="room-number">#<?= $room['room_number'] ?></div>
                    </td>
                    <td>
                        <?= $room['type_name'] ?>
                    </td>
                    <td>
                        <?php 
                        $status_class = strtolower($room['room_status']);
                        $status_text = ucfirst($room['room_status']);
                        ?>
                        <span class="status <?= $status_class ?>"><?= $status_text ?></span>
                    </td>
                    <td>
                        <?= $room['total_booking'] ?>
                    </td>
                    <td>
                        <?= $room['total_nights'] ?> malam
                    </td>
                    <td>
                        <?php 
                        $util_class = '';
                        if ($room['utilization_rate'] >= 70) $util_class = 'high';
                        elseif ($room['utilization_rate'] >= 30) $util_class = 'medium';
                        elseif ($room['utilization_rate'] > 0) $util_class = 'low';
                        else $util_class = 'none';
                        ?>
                        <span class="utilization-badge <?= $util_class ?>">
                            <?= $room['utilization_rate'] ?>%
                        </span>
                    </td>
                    <td class="text-right">
                        Rp <?= number_format($room['total_revenue'], 0, ',', '.') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">
                        Tidak ada data kamar dalam periode ini
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- LEGENDA -->
    <div style="font-size: 10px; color: #6c757d; margin-top: 15px; padding: 8px; border: 1px dashed #ddd; border-radius: 5px;">
        <strong>Keterangan Utilisasi:</strong>
        <span style="display: inline-block; margin: 0 10px;">
            <span style="background: #d4edda; padding: 2px 6px; border-radius: 3px; margin-right: 5px;"></span>
            Tinggi (≥70%)
        </span>
        <span style="display: inline-block; margin: 0 10px;">
            <span style="background: #fff3cd; padding: 2px 6px; border-radius: 3px; margin-right: 5px;"></span>
            Sedang (30-69%)
        </span>
        <span style="display: inline-block; margin: 0 10px;">
            <span style="background: #f8d7da; padding: 2px 6px; border-radius: 3px; margin-right: 5px;"></span>
            Rendah (1-29%)
        </span>
        <span style="display: inline-block; margin: 0 10px;">
            <span style="background: #e2e3e5; padding: 2px 6px; border-radius: 3px; margin-right: 5px;"></span>
            Kosong (0%)
        </span>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        Laporan ini dicetak secara otomatis dari Sistem HoReg Hotel<br>
        Dicetak pada: <?= date('d/m/Y H:i:s') ?> | Halaman 1 dari 1<br>
        Akses terbatas untuk staf administrasi hotel
    </div>

    <script>
        // Auto print jika diperlukan
        <?php if ($auto_print): ?>
        window.onload = function() {
            setTimeout(() => {
                window.print();
                setTimeout(() => {
                    if (window.opener) {
                        window.close();
                    }
                }, 500);
            }, 500);
        };
        <?php endif; ?>
        
        // Print manual dengan Ctrl+P
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>

<?php else: ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penggunaan Kamar - HoReg Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #17a2b8;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .report-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .header-report {
            border-bottom: 3px solid var(--secondary);
            padding-bottom: 20px;
            margin-bottom: 25px;
        }
        
        .mode-switcher {
            margin-bottom: 15px;
            text-align: center;
        }
        
        .mode-btn {
            margin: 0 5px;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .mode-btn.active {
            background: var(--secondary);
            color: white;
        }
        
        .mode-btn:not(.active) {
            background: #f8f9fa;
            color: #6c757d;
            border: 1px solid #dee2e6;
        }
        
        .mode-btn:not(.active):hover {
            background: #e9ecef;
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border-top: 4px solid;
        }
        
        .stats-card.primary { border-top-color: var(--primary); }
        .stats-card.success { border-top-color: var(--success); }
        .stats-card.warning { border-top-color: var(--warning); }
        .stats-card.danger { border-top-color: var(--danger); }
        .stats-card.info { border-top-color: var(--info); }
        
        .stats-value {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stats-label {
            font-size: 13px;
            color: #6c757d;
        }
        
        /* GRAFIK KECIL */
        .chart-container-small {
            max-width: 320px;
            margin: 0 auto;
        }
        
        .chart-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 15px;
        }
        
        .chart-stat-item {
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            background: #f8f9fa;
        }
        
        .chart-stat-value {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        
        .chart-stat-label {
            font-size: 11px;
            color: #6c757d;
        }
        
        /* ROOM TABLE */
        .room-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 15px;
            font-size: 13px;
        }
        
        .room-table thead {
            background: linear-gradient(135deg, var(--primary), #3a506b);
            color: white;
        }
        
        .room-table th {
            padding: 12px 10px;
            font-weight: 600;
            text-align: center;
            border: none;
        }
        
        .room-table tbody tr {
            transition: all 0.2s;
            border-bottom: 1px solid #f1f2f6;
        }
        
        .room-table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .room-table td {
            padding: 12px 10px;
            vertical-align: middle;
            text-align: center;
            border: none;
        }
        
        .room-number {
            font-weight: 700;
            color: var(--primary);
            font-size: 14px;
        }
        
        .room-type {
            color: #6c757d;
            font-size: 12px;
        }
        
        .badge-utilization {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            min-width: 60px;
            display: inline-block;
        }
        
        .badge-high { background: #d4edda; color: #155724; }
        .badge-medium { background: #fff3cd; color: #856404; }
        .badge-low { background: #f8d7da; color: #721c24; }
        .badge-none { background: #e2e3e5; color: #383d41; }
        
        .progress-bar-custom {
            height: 6px;
            border-radius: 3px;
            background: #e9ecef;
            overflow: hidden;
            margin-top: 3px;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.5s ease;
        }
        
        .progress-high { background: linear-gradient(to right, #27ae60, #2ecc71); }
        .progress-medium { background: linear-gradient(to right, #f39c12, #f1c40f); }
        .progress-low { background: linear-gradient(to right, #e74c3c, #c0392b); }
        
        .room-status {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .status-available { background: #d4edda; color: #155724; }
        .status-occupied { background: #f8d7da; color: #721c24; }
        .status-maintenance { background: #fff3cd; color: #856404; }
        
        /* TOP/BOTTOM ROOMS */
        .top-room, .bottom-room {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
            border-left: 4px solid;
        }
        
        .top-room { border-left-color: var(--success); }
        .bottom-room { border-left-color: var(--danger); }
        
        .rank-badge {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 10px;
            font-size: 12px;
        }
        
        .rank-1 { background: #ffd700; color: #856404; }
        .rank-2 { background: #c0c0c0; color: #333; }
        .rank-3 { background: #cd7f32; color: #fff; }
        
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .report-container { box-shadow: none !important; }
        }
        
        /* FILTER */
        .filter-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid var(--info);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- HEADER DENGAN MODE SWITCHER -->
        <div class="report-container header-report">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 style="font-size: 22px; color: var(--primary); margin-bottom: 5px;">
                        <i class="fas fa-chart-bar me-2"></i>Laporan Penggunaan Kamar
                    </h1>
                    <p class="text-muted mb-0" style="font-size: 14px;">
                        HoReg Hotel Management System | 
                        Periode: <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="no-print">
                        <div class="btn-group">
                            <a href="manage-bookings.php" class="btn btn-sm btn-outline-secondary me-2">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <a href="?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&mode=simple&print=true" 
                               target="_blank" 
                               class="btn btn-sm btn-danger">
                                <i class="fas fa-file-pdf"></i> PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- MODE SWITCHER -->
            <div class="mode-switcher mt-3">
                <div class="btn-group">
                    <a href="?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&mode=full" 
                       class="mode-btn <?= $view_mode == 'full' ? 'active' : '' ?>">
                        <i class="fas fa-chart-line me-1"></i>Tampilan Lengkap
                    </a>
                    <a href="?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&mode=simple" 
                       class="mode-btn <?= $view_mode == 'simple' ? 'active' : '' ?>">
                        <i class="fas fa-file-alt me-1"></i>Tampilan Sederhana
                    </a>
                </div>
            </div>
        </div>

        <!-- FILTER -->
        <div class="report-container filter-card no-print">
            <h5 class="mb-3" style="font-size: 15px;">
                <i class="fas fa-filter me-2"></i>Filter Periode
            </h5>
            <form method="GET" class="row g-2">
                <input type="hidden" name="mode" value="full">
                <div class="col-md-3">
                    <label class="form-label" style="font-size: 13px;">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $start_date ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" style="font-size: 13px;">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= $end_date ?>" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Filter
                    </button>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="?mode=full" class="btn btn-sm btn-outline-secondary w-100">
                        <i class="fas fa-redo me-1"></i> Reset
                    </a>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&mode=simple" 
                       target="_blank" 
                       class="btn btn-sm btn-outline-info w-100">
                        <i class="fas fa-eye me-1"></i> Preview
                    </a>
                </div>
            </form>
        </div>

        <!-- STATISTIK UTAMA -->
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card primary">
                    <div class="stats-value"><?= $total_rooms ?></div>
                    <div class="stats-label">Total Kamar</div>
                    <small class="text-muted" style="font-size: 11px;">Semua tipe kamar</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card success">
                    <div class="stats-value"><?= $total_bookings ?></div>
                    <div class="stats-label">Total Booking</div>
                    <small class="text-muted" style="font-size: 11px;">Dalam periode ini</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card warning">
                    <div class="stats-value"><?= $total_nights ?></div>
                    <div class="stats-label">Total Malam</div>
                    <small class="text-muted" style="font-size: 11px;">Terisi</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card danger">
                    <div class="stats-value"><?= $avg_utilization ?>%</div>
                    <div class="stats-label">Rata Utilisasi</div>
                    <small class="text-muted" style="font-size: 11px;">Seluruh kamar</small>
                </div>
            </div>
        </div>

        <!-- GRAFIK UTILISASI (KECIL) -->
        <div class="report-container">
            <div class="row">
                <div class="col-md-5">
                    <h5 class="mb-3" style="font-size: 15px;">
                        <i class="fas fa-chart-pie me-2"></i>Distribusi Utilisasi Kamar
                    </h5>
                    <div class="chart-container-small">
                        <canvas id="utilizationChart" height="180"></canvas>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="chart-stats">
                        <div class="chart-stat-item" style="border: 1px solid #d4edda;">
                            <div class="chart-stat-value" style="color: #155724;"><?= $high ?></div>
                            <div class="chart-stat-label">Tinggi (≥70%)</div>
                        </div>
                        <div class="chart-stat-item" style="border: 1px solid #fff3cd;">
                            <div class="chart-stat-value" style="color: #856404;"><?= $medium ?></div>
                            <div class="chart-stat-label">Sedang (30-69%)</div>
                        </div>
                        <div class="chart-stat-item" style="border: 1px solid #f8d7da;">
                            <div class="chart-stat-value" style="color: #721c24;"><?= $low ?></div>
                            <div class="chart-stat-label">Rendah (1-29%)</div>
                        </div>
                        <div class="chart-stat-item" style="border: 1px solid #e2e3e5;">
                            <div class="chart-stat-value" style="color: #383d41;"><?= $none ?></div>
                            <div class="chart-stat-label">Kosong (0%)</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <h5 class="mb-3" style="font-size: 15px;">
                        <i class="fas fa-info-circle me-2"></i>Keterangan
                    </h5>
                    <div style="font-size: 12px; color: #6c757d;">
                        <p><strong>Utilisasi</strong> = (total malam terisi ÷ hari dalam periode) × 100%</p>
                        <div class="d-flex align-items-center mb-2">
                            <div style="width: 12px; height: 12px; background: #d4edda; border-radius: 2px; margin-right: 8px;"></div>
                            <span><strong>≥70%</strong> - Sangat baik, pertahankan</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div style="width: 12px; height: 12px; background: #fff3cd; border-radius: 2px; margin-right: 8px;"></div>
                            <span><strong>30-69%</strong> - Standar, optimalkan</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <div style="width: 12px; height: 12px; background: #f8d7da; border-radius: 2px; margin-right: 8px;"></div>
                            <span><strong>&lt;30%</strong> - Perlu evaluasi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TOP 5 & BOTTOM 5 -->
        <div class="row">
            <div class="col-md-6">
                <div class="report-container">
                    <h5 class="mb-3" style="font-size: 15px; color: var(--success);">
                        <i class="fas fa-trophy me-2"></i>Top 5 Kamar Paling Produktif
                    </h5>
                    <?php if(!empty($top_5_rooms)): ?>
                        <?php $rank = 1; foreach($top_5_rooms as $room): ?>
                        <div class="top-room">
                            <div class="d-flex align-items-center">
                                <div class="rank-badge rank-<?= $rank ?>"><?= $rank ?></div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong class="room-number">Kamar #<?= $room['room_number'] ?></strong>
                                            <div class="room-type"><?= $room['type_name'] ?></div>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge-utilization badge-high"><?= $room['utilization_rate'] ?>%</span>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <?= $room['total_booking'] ?> booking
                                            </div>
                                        </div>
                                    </div>
                                    <div class="progress-bar-custom mt-2">
                                        <div class="progress-fill progress-high" 
                                             style="width: <?= min($room['utilization_rate'], 100) ?>%"></div>
                                    </div>
                                    <div class="row mt-2" style="font-size: 10px;">
                                        <div class="col-6">
                                            <i class="fas fa-moon text-warning me-1"></i>
                                            <?= $room['total_nights'] ?> malam
                                        </div>
                                        <div class="col-6 text-end">
                                            <i class="fas fa-money-bill-wave text-success me-1"></i>
                                            Rp <?= number_format($room['total_revenue'], 0, ',', '.') ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php $rank++; endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bed fa-2x text-muted mb-3"></i>
                            <p class="text-muted" style="font-size: 13px;">Tidak ada data kamar</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="report-container">
                    <h5 class="mb-3" style="font-size: 15px; color: var(--danger);">
                        <i class="fas fa-exclamation-triangle me-2"></i>5 Kamar Paling Sepi
                    </h5>
                    
                    <?php if(!empty($bottom_5_rooms)): ?>
                        <?php $rank = 1; foreach($bottom_5_rooms as $room): ?>
                        <div class="bottom-room">
                            <div class="d-flex align-items-center">
                                <div class="rank-badge"><?= $rank ?></div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong class="room-number">Kamar #<?= $room['room_number'] ?></strong>
                                            <div class="room-type"><?= $room['type_name'] ?></div>
                                        </div>
                                        <div class="text-end">
                                            <?php 
                                            $util_class = 'badge-';
                                            if ($room['utilization_rate'] >= 70) $util_class .= 'high';
                                            elseif ($room['utilization_rate'] >= 30) $util_class .= 'medium';
                                            elseif ($room['utilization_rate'] > 0) $util_class .= 'low';
                                            else $util_class .= 'none';
                                            ?>
                                            <span class="badge-utilization <?= $util_class ?>"><?= $room['utilization_rate'] ?>%</span>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <?= $room['total_booking'] ?> booking
                                            </div>
                                        </div>
                                    </div>
                                    <div class="progress-bar-custom mt-2">
                                        <div class="progress-fill progress-low" 
                                             style="width: <?= min($room['utilization_rate'], 100) ?>%"></div>
                                    </div>
                                    <div class="row mt-2" style="font-size: 10px;">
                                        <div class="col-6">
                                            <i class="fas fa-calendar-times text-danger me-1"></i>
                                            <?php 
                                            if ($room['last_booking_date']) {
                                                echo date('d/m/y', strtotime($room['last_booking_date']));
                                            } else {
                                                echo 'Belum pernah';
                                            }
                                            ?>
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php if($room['utilization_rate'] == 0): ?>
                                                <span class="text-danger">
                                                    <i class="fas fa-ban me-1"></i>Belum terpakai
                                                </span>
                                            <?php else: ?>
                                                <i class="fas fa-money-bill-wave text-muted me-1"></i>
                                                Rp <?= number_format($room['total_revenue'], 0, ',', '.') ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php $rank++; endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bed fa-2x text-muted mb-3"></i>
                            <p class="text-muted" style="font-size: 13px;">Tidak ada data kamar</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TABEL DETAIL KAMAR -->
        <div class="report-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 style="font-size: 15px;">
                    <i class="fas fa-table me-2"></i>Detail Penggunaan Per Kamar
                    <small class="text-muted ms-2">(<?= $total_rooms ?> kamar)</small>
                </h5>
                <div class="no-print">
                    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-print me-1"></i> Cetak
                    </button>
                </div>
            </div>
            
            <?php if(!empty($room_usage)): ?>
            <div class="table-responsive">
                <table class="room-table">
                    <thead>
                        <tr>
                            <th>Kamar</th>
                            <th>Tipe</th>
                            <th>Status</th>
                            <th>Total Booking</th>
                            <th>Malam</th>
                            <th>Utilisasi</th>
                            <th>Pendapatan</th>
                            <th>Rata Pendapatan/Malam</th>
                            <th>Terakhir Digunakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($room_usage as $room): ?>
                        <tr>
                            <td>
                                <div class="room-number">#<?= $room['room_number'] ?></div>
                            </td>
                            <td>
                                <div class="room-type"><?= $room['type_name'] ?></div>
                                <small class="text-muted">Rp <?= number_format($room['price_per_night'], 0, ',', '.') ?>/malam</small>
                            </td>
                            <td>
                                <?php 
                                $status_class = 'status-' . $room['room_status'];
                                $status_text = ucfirst($room['room_status']);
                                ?>
                                <span class="room-status <?= $status_class ?>"><?= $status_text ?></span>
                            </td>
                            <td>
                                <div class="fw-bold"><?= $room['total_booking'] ?></div>
                                <div style="font-size: 11px;">
                                    <span class="text-success"><?= $room['successful_booking'] ?> sukses</span>
                                    <?php if($room['cancelled_booking'] > 0): ?>
                                    <br><span class="text-danger"><?= $room['cancelled_booking'] ?> batal</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold"><?= $room['total_nights'] ?></div>
                                <small class="text-muted" style="font-size: 11px;">
                                    Rata: <?= round($room['avg_nights'], 1) ?> malam
                                </small>
                            </td>
                            <td>
                                <?php 
                                $util_class = 'badge-';
                                if ($room['utilization_rate'] >= 70) $util_class .= 'high';
                                elseif ($room['utilization_rate'] >= 30) $util_class .= 'medium';
                                elseif ($room['utilization_rate'] > 0) $util_class .= 'low';
                                else $util_class .= 'none';
                                ?>
                                <span class="badge-utilization <?= $util_class ?>">
                                    <?= $room['utilization_rate'] ?>%
                                </span>
                                <div class="progress-bar-custom">
                                    <div class="progress-fill <?= str_replace('badge-', 'progress-', $util_class) ?>" 
                                         style="width: <?= min($room['utilization_rate'], 100) ?>%"></div>
                                </div>
                                <small class="text-muted" style="font-size: 10px;">
                                    <?= $room['success_rate'] ?>% sukses
                                </small>
                            </td>
                            <td>
                                <div class="fw-bold text-primary">Rp <?= number_format($room['total_revenue'], 0, ',', '.') ?></div>
                            </td>
                            <td>
                                <div class="text-success">Rp <?= number_format($room['revenue_per_night'], 0, ',', '.') ?></div>
                                <small class="text-muted" style="font-size: 10px;">per malam</small>
                            </td>
                            <td>
                                <?php if($room['last_booking_date']): ?>
                                    <?= date('d/m/y', strtotime($room['last_booking_date'])) ?>
                                    <?php 
                                    $days_ago = floor((strtotime('now') - strtotime($room['last_booking_date'])) / (60*60*24));
                                    if ($days_ago > 0): ?>
                                    <div class="text-muted" style="font-size: 10px;"><?= $days_ago ?> hari lalu</div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted fst-italic" style="font-size: 11px;">Belum pernah</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- TIPS OPTIMASI -->
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="alert alert-info" style="font-size: 13px; padding: 12px;">
                        <i class="fas fa-lightbulb me-2"></i>
                        <strong>Tips Optimasi:</strong>
                        <ul class="mb-0 mt-2" style="padding-left: 20px;">
                            <li>Kamar dengan utilisasi >70%: Pertahankan performa</li>
                            <li>Kamar dengan utilisasi 30-70%: Optimalkan dengan promo</li>
                            <li>Kamar dengan utilisasi <30%: Evaluasi harga & promosi</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="alert alert-success" style="font-size: 13px; padding: 12px;">
                        <i class="fas fa-chart-line me-2"></i>
                        <strong>Statistik Periode:</strong>
                        <ul class="mb-0 mt-2" style="padding-left: 20px;">
                            <li>Periode: <?= $total_days_in_period ?> hari</li>
                            <li>Rata-rata utilisasi: <?= $avg_utilization ?>%</li>
                            <li>Total pendapatan: Rp <?= number_format($total_revenue, 0, ',', '.') ?></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-bed fa-3x text-muted mb-3"></i>
                <h5 class="text-muted" style="font-size: 16px;">Tidak ada data kamar</h5>
                <p class="text-muted" style="font-size: 13px;">
                    Tidak ada kamar yang terdaftar atau tidak ada booking dalam periode ini
                </p>
                <a href="manage-rooms.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus me-1"></i> Tambah Kamar
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- FOOTER -->
        <div class="text-center mt-4 mb-4 no-print" style="color: #6c757d; font-size: 12px;">
            <i class="fas fa-info-circle me-1"></i>
            Laporan ini hanya dapat diakses oleh administrator hotel
        </div>
    </div>
</div>

<script>
// Grafik Distribusi Utilisasi (Donut Chart)
const ctx = document.getElementById('utilizationChart').getContext('2d');
const high = <?= $high ?>;
const medium = <?= $medium ?>;
const low = <?= $low ?>;
const none = <?= $none ?>;

const utilizationChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Tinggi (≥70%)', 'Sedang (30-69%)', 'Rendah (1-29%)', 'Kosong (0%)'],
        datasets: [{
            data: [high, medium, low, none],
            backgroundColor: ['#27ae60', '#f39c12', '#e74c3c', '#95a5a6'],
            borderWidth: 2,
            borderColor: '#fff',
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { 
                position: 'right',
                labels: {
                    font: { size: 11 },
                    padding: 15
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        if (label) {
                            label = label.split(' (')[0];
                        }
                        const value = context.parsed;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = Math.round((value / total) * 100);
                        return `${label}: ${value} kamar (${percentage}%)`;
                    }
                }
            }
        },
        cutout: '65%'
    }
});

// Tooltip untuk progress bar
document.querySelectorAll('.progress-bar-custom').forEach(bar => {
    bar.addEventListener('mouseenter', function(e) {
        const fill = this.querySelector('.progress-fill');
        const width = fill.style.width;
        const tooltip = document.createElement('div');
        tooltip.className = 'custom-tooltip';
        tooltip.textContent = width;
        tooltip.style.position = 'absolute';
        tooltip.style.background = '#333';
        tooltip.style.color = 'white';
        tooltip.style.padding = '3px 8px';
        tooltip.style.borderRadius = '4px';
        tooltip.style.fontSize = '10px';
        tooltip.style.zIndex = '1000';
        
        const rect = this.getBoundingClientRect();
        tooltip.style.top = (rect.top - 25) + 'px';
        tooltip.style.left = (rect.left + rect.width/2 - 15) + 'px';
        
        document.body.appendChild(tooltip);
        fill._tooltip = tooltip;
    });
    
    bar.addEventListener('mouseleave', function(e) {
        const fill = this.querySelector('.progress-fill');
        if (fill._tooltip) {
            fill._tooltip.remove();
            delete fill._tooltip;
        }
    });
});

// Reset filter
function resetFilter() {
    window.location.href = '?mode=full';
}

// Date range presets
function setDateRange(range) {
    const today = new Date();
    let startDate, endDate;
    
    switch(range) {
        case 'today':
            startDate = endDate = today.toISOString().split('T')[0];
            break;
        case 'week':
            startDate = new Date(today.setDate(today.getDate() - 7)).toISOString().split('T')[0];
            endDate = new Date().toISOString().split('T')[0];
            break;
        case 'month':
            startDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
            endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0).toISOString().split('T')[0];
            break;
        case 'year':
            startDate = new Date(today.getFullYear(), 0, 1).toISOString().split('T')[0];
            endDate = new Date(today.getFullYear(), 11, 31).toISOString().split('T')[0];
            break;
    }
    
    document.querySelector('input[name="start_date"]').value = startDate;
    document.querySelector('input[name="end_date"]').value = endDate;
}

// Print function
function printReport() {
    window.print();
}
</script>

</body>
</html>

<?php endif; ?>
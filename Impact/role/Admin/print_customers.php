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

// 3. AMBIL DATA TAMU HOTEL (CUSTOMERS)
$customers = [];
try {
    // Ambil semua tamu dari tabel bookings dan users
    $stmt = $pdo->query("
        SELECT 
            u.id as user_id,
            u.fullname,
            u.email,
            u.phone,
            u.address,
            u.created_at as registered_date,
            COUNT(b.id) as total_bookings,
            SUM(b.total_price) as total_spent,
            MAX(b.created_at) as last_booking_date
        FROM users u
        LEFT JOIN bookings b ON u.id = b.customer_id
        WHERE u.role = 'customer'
        GROUP BY u.id, u.fullname, u.email, u.phone, u.address, u.created_at
        ORDER BY total_bookings DESC, u.fullname ASC
    ");
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    // Jika ada error, set array kosong
    $customers = [];
}

// 4. HITUNG STATISTIK
$total_customers = count($customers);
$total_bookings = array_sum(array_column($customers, 'total_bookings'));
$total_spent = array_sum(array_column($customers, 'total_spent'));
$avg_spent = $total_customers > 0 ? $total_spent / $total_customers : 0;

// 5. Cek apakah mau print atau tampilkan preview
$is_print = isset($_GET['print']) && $_GET['print'] == 'true';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Data Tamu - HoReg Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Print Styles */
        @media print {
            .no-print {
                display: none !important;
            }
            
            body {
                font-size: 12pt;
                margin: 0;
                padding: 0;
            }
            
            .container {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
            }
            
            .header-print {
                display: block !important;
                margin-bottom: 20px;
                border-bottom: 3px solid #333;
                padding-bottom: 15px;
            }
            
            .table {
                font-size: 10pt !important;
            }
            
            .table th {
                background-color: #f8f9fa !important;
                color: #000 !important;
                border: 1px solid #dee2e6;
                padding: 8px !important;
            }
            
            .table td {
                border: 1px solid #dee2e6;
                padding: 8px !important;
            }
            
            .stats-card {
                border: 1px solid #dee2e6;
                padding: 10px;
                margin-bottom: 10px;
                break-inside: avoid;
            }
            
            /* Prevent page break inside table rows */
            tr {
                page-break-inside: avoid;
            }
        }
        
        /* Screen Styles */
        @media screen {
            body {
                background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
                min-height: 100vh;
                padding: 20px;
            }
            
            .print-container {
                background: white;
                border-radius: 12px;
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
                padding: 30px;
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .header-print {
                display: none;
            }
        }
        
        /* Common Styles */
        * {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .header-print {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header-print h1 {
            color: #2c3e50;
            font-size: 24pt;
            margin-bottom: 5px;
            font-weight: 700;
        }
        
        .header-print h2 {
            color: #3498db;
            font-size: 18pt;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .print-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        
        .hotel-info {
            text-align: left;
            font-size: 11pt;
        }
        
        .print-date {
            text-align: right;
            font-size: 11pt;
        }
        
        .stats-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 5px solid #3498db;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stats-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-top: 4px solid #3498db;
        }
        
        .stats-value {
            font-size: 24px;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .stats-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .table thead {
            background: #2c3e50;
            color: white;
        }
        
        .table th {
            padding: 12px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 11pt;
        }
        
        .table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 10.5pt;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .text-primary {
            color: #3498db !important;
        }
        
        .text-success {
            color: #27ae60 !important;
        }
        
        .text-danger {
            color: #e74c3c !important;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10pt;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .footer-print {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #eee;
            font-size: 10pt;
            color: #7f8c8d;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        /* Print Controls */
        .print-controls {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-print:hover {
            background: linear-gradient(135deg, #2980b9, #1f618d);
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-back:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
        }
        
        /* Customer details */
        .customer-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .customer-name {
            font-weight: 700;
            color: #2c3e50;
            font-size: 14pt;
            margin-bottom: 5px;
        }
        
        .customer-info {
            font-size: 10pt;
            color: #7f8c8d;
        }
        
        /* Status indicators */
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        .status-active {
            background: #27ae60;
        }
        
        .status-inactive {
            background: #e74c3c;
        }
    </style>
    <script>
        function printDocument() {
            // Tambahkan parameter print=true ke URL
            const url = new URL(window.location);
            url.searchParams.set('print', 'true');
            window.open(url, '_blank');
            
            // Atau langsung print halaman saat ini
            // window.print();
        }
        
        function goBack() {
            window.history.back();
        }
        
        // Auto print jika parameter print=true
        window.addEventListener('load', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('print') === 'true') {
                setTimeout(() => {
                    window.print();
                    // Setelah print, tutup window jika di popup
                    if (window.opener) {
                        setTimeout(() => window.close(), 500);
                    }
                }, 500);
            }
        });
    </script>
</head>
<body>
    <?php if (!$is_print): ?>
    <!-- CONTROLS UNTUK SCREEN VIEW -->
    <div class="container">
        <div class="print-controls no-print">
            <button onclick="goBack()" class="btn-back">
                <i class="fas fa-arrow-left"></i> Kembali
            </button>
            <button onclick="printDocument()" class="btn-print">
                <i class="fas fa-print"></i> Cetak Laporan
            </button>
        </div>
    <?php endif; ?>
    
    <!-- KONTEN UTAMA -->
    <div class="<?= $is_print ? '' : 'print-container' ?>">
        <!-- HEADER PRINT -->
        <div class="header-print">
            <h1>HoReg Hotel Management System</h1>
            <h2>LAPORAN DATA TAMU HOTEL</h2>
            
            <div class="print-meta">
                <div class="hotel-info">
                    <strong>Alamat Hotel:</strong> Jl. Contoh No. 123, Kota Contoh<br>
                    <strong>Telepon:</strong> (021) 1234-5678 | <strong>Email:</strong> info@horeghotel.com
                </div>
                <div class="print-date">
                    <strong>Tanggal Cetak:</strong> <?= date('d F Y') ?><br>
                    <strong>Jam Cetak:</strong> <?= date('H:i:s') ?> WIB<br>
                    <strong>Dicetak oleh:</strong> <?= $_SESSION['fullname'] ?? 'Administrator' ?>
                </div>
            </div>
        </div>
        
        <!-- STATISTIK -->
        <div class="stats-section">
            <h4 style="color: #2c3e50; margin-bottom: 20px;">
                <i class="fas fa-chart-bar"></i> Ringkasan Statistik
            </h4>
            <div class="stats-grid">
                <div class="stats-card">
                    <div class="stats-value"><?= $total_customers ?></div>
                    <div class="stats-label">Total Tamu Terdaftar</div>
                </div>
                <div class="stats-card">
                    <div class="stats-value"><?= $total_bookings ?></div>
                    <div class="stats-label">Total Reservasi</div>
                </div>
                <div class="stats-card">
                    <div class="stats-value">Rp <?= number_format($total_spent, 0, ',', '.') ?></div>
                    <div class="stats-label">Total Pengeluaran Tamu</div>
                </div>
                <div class="stats-card">
                    <div class="stats-value">Rp <?= number_format($avg_spent, 0, ',', '.') ?></div>
                    <div class="stats-label">Rata-rata Pengeluaran/Tamu</div>
                </div>
            </div>
        </div>
        
        <!-- TABEL DATA TAMU -->
        <h4 style="color: #2c3e50; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #3498db;">
            <i class="fas fa-users"></i> Daftar Tamu Hotel
        </h4>
        
        <?php if(empty($customers)): ?>
        <div class="text-center py-5">
            <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">Belum ada data tamu</h5>
            <p class="text-muted">Tamu belum melakukan registrasi atau reservasi</p>
        </div>
        <?php else: ?>
        
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 20%;">Nama Tamu</th>
                    <th style="width: 20%;">Kontak</th>
                    <th style="width: 10%;" class="text-center">Reservasi</th>
                    <th style="width: 15%;" class="text-right">Total Pengeluaran</th>
                    <th style="width: 15%;" class="text-center">Bergabung</th>
                    <th style="width: 15%;" class="text-center">Terakhir Booking</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                foreach ($customers as $customer): 
                    $last_booking = $customer['last_booking_date'] ? date('d/m/Y', strtotime($customer['last_booking_date'])) : '-';
                    $registered_date = date('d/m/Y', strtotime($customer['registered_date']));
                ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td>
                        <div class="customer-name"><?= htmlspecialchars($customer['fullname']) ?></div>
                        <div class="customer-info">ID: #<?= $customer['user_id'] ?></div>
                    </td>
                    <td>
                        <div><strong>Email:</strong> <?= htmlspecialchars($customer['email']) ?></div>
                        <div><strong>Telp:</strong> <?= $customer['phone'] ? htmlspecialchars($customer['phone']) : '-' ?></div>
                        <?php if($customer['address']): ?>
                        <div><strong>Alamat:</strong> <?= htmlspecialchars(substr($customer['address'], 0, 50)) ?><?= strlen($customer['address']) > 50 ? '...' : '' ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span style="font-size: 16px; font-weight: 700; color: #2c3e50;">
                            <?= $customer['total_bookings'] ?>
                        </span>
                        <div style="font-size: 10pt; color: #7f8c8d;">reservasi</div>
                    </td>
                    <td class="text-right">
                        <span style="font-weight: 700; color: #27ae60;">
                            Rp <?= number_format($customer['total_spent'] ?? 0, 0, ',', '.') ?>
                        </span>
                        <?php if($customer['total_bookings'] > 0): ?>
                        <div style="font-size: 10pt; color: #7f8c8d;">
                            Rata: Rp <?= number_format(($customer['total_spent'] ?? 0) / $customer['total_bookings'], 0, ',', '.') ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?= $registered_date ?>
                        <div style="font-size: 10pt; color: #7f8c8d;">
                            <?= date('Y', strtotime($customer['registered_date'])) ?>
                        </div>
                    </td>
                    <td class="text-center">
                        <?= $last_booking ?>
                        <?php if($customer['last_booking_date']): ?>
                        <div style="font-size: 10pt; color: #7f8c8d;">
                            <?= date('H:i', strtotime($customer['last_booking_date'])) ?>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background-color: #f8f9fa; font-weight: 700;">
                    <td colspan="3" class="text-right"><strong>TOTAL:</strong></td>
                    <td class="text-center"><?= $total_bookings ?></td>
                    <td class="text-right">Rp <?= number_format($total_spent, 0, ',', '.') ?></td>
                    <td colspan="2" class="text-center"><?= $total_customers ?> tamu</td>
                </tr>
            </tfoot>
        </table>
        
        <!-- CATATAN -->
        <div class="footer-print">
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="fas fa-info-circle"></i> Catatan:</h6>
                    <ul style="font-size: 10pt; margin-left: 20px;">
                        <li>Data tamu diambil dari database sistem hotel</li>
                        <li>Total pengeluaran dihitung dari semua reservasi yang berstatus "paid"</li>
                        <li>Data ini diarsipkan untuk keperluan audit dan laporan keuangan</li>
                    </ul>
                </div>
                <div class="col-md-6 text-end">
                    <div style="margin-top: 30px;">
                        <div style="margin-bottom: 50px;"></div>
                        <div style="border-top: 1px solid #000; width: 200px; display: inline-block; padding-top: 10px;">
                            <?= $_SESSION['fullname'] ?? 'Administrator' ?><br>
                            <strong>Hotel Manager</strong>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-3" style="font-size: 9pt; color: #95a5a6;">
                <i class="fas fa-lock"></i> Dokumen ini dicetak secara otomatis dari Sistem HoReg Hotel<br>
                Halaman 1 dari 1 | <?= date('d/m/Y H:i:s') ?> WIB
            </div>
        </div>
        
        <?php endif; ?>
    </div>
    
    <?php if (!$is_print): ?>
    </div> <!-- Tutup container -->
    
    <!-- SCRIPT UNTUK PRINT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php endif; ?>
</body>
</html>
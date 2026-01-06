<?php
// print_customers.php
session_start();

if (file_exists('../../koneksi.php')) {
    require_once '../../koneksi.php';
} else {
    die("File koneksi.php tidak ditemukan di root!");
}

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

// Ambil data tamu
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

$total_customers = count($customers);
$total_bookings = array_sum(array_column($customers, 'total_bookings'));
$total_spent = array_sum(array_column($customers, 'total_spent'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Data Tamu - HoReg Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12px; }
            .table td, .table th { padding: 5px; }
        }
        body { padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .summary { margin-bottom: 20px; background: #f8f9fa; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>LAPORAN DATA TAMU HOTEL</h1>
            <h3>HoReg Hotel Management System</h3>
            <p>Tanggal Cetak: <?= date('d F Y H:i:s') ?></p>
        </div>
        
        <!-- Tombol cetak -->
        <div class="no-print text-center mb-4">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Cetak Halaman
            </button>
            <a href="manage-bookings.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <!-- Ringkasan -->
        <div class="summary">
            <div class="row">
                <div class="col-md-4">
                    <strong>Jumlah Tamu:</strong> <?= $total_customers ?>
                </div>
                <div class="col-md-4">
                    <strong>Total Reservasi:</strong> <?= $total_bookings ?>
                </div>
                <div class="col-md-4">
                    <strong>Total Pengeluaran:</strong> Rp <?= number_format($total_spent, 0, ',', '.') ?>
                </div>
            </div>
        </div>
        
        <!-- Tabel data -->
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Nama Tamu</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Reservasi</th>
                    <th>Total Pengeluaran</th>
                    <th>Bergabung</th>
                    <th>Terakhir Booking</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; ?>
                <?php foreach($customers as $customer): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($customer['fullname']) ?></td>
                    <td><?= htmlspecialchars($customer['email']) ?></td>
                    <td><?= $customer['phone'] ?: '-' ?></td>
                    <td class="text-center"><?= $customer['total_bookings'] ?></td>
                    <td class="text-end">Rp <?= number_format($customer['total_spent'] ?? 0, 0, ',', '.') ?></td>
                    <td><?= date('d/m/Y', strtotime($customer['registered_date'])) ?></td>
                    <td><?= $customer['last_booking_date'] ? date('d/m/Y', strtotime($customer['last_booking_date'])) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Footer -->
        <div class="mt-5 pt-3 border-top text-center">
            <p><strong>HoReg Hotel Management System</strong></p>
            <p>Laporan ini dicetak secara otomatis pada <?= date('d F Y H:i:s') ?></p>
            <p class="text-muted">Data tamu diarsipkan permanen untuk keperluan audit</p>
        </div>
    </div>
    
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script>
        window.onload = function() {
            // Auto print jika diinginkan
            // window.print();
        };
    </script>
</body>
</html>
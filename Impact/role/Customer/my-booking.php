<?php
session_start();
require_once '../../koneksi.php';

// Proteksi: Jika belum login, tendang ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Ambil data dari session login
$customer_id = $_SESSION['user_id'];
$user_fullname = $_SESSION['fullname'] ?? 'Tamu';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Hotel Horeg</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #d4af37;
            --primary-dark: #b8941f;
            --secondary: #2c3e50;
            --light: #f8f9fa;
            --border: #eaeaea;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            --radius: 16px;
            --transition: all 0.3s ease;
        }
        
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .container-main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 15px;
        }
        
        .header-main {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .logo-text {
            color: var(--secondary);
            font-weight: 800;
            font-size: 32px;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        
        .logo-text span {
            color: var(--primary);
        }
        
        .subtitle {
            color: #6b7280;
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .sidebar-card { 
            background: white; 
            border-radius: var(--radius); 
            padding: 30px; 
            box-shadow: var(--shadow);
            height: 100%;
            transition: var(--transition);
            border: 1px solid var(--border);
        }
        
        .sidebar-card:hover {
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12);
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 40px;
            border: 4px solid white;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        }
        
        .stats-card {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 12px;
            padding: 20px;
            margin-top: 25px;
            border-left: 4px solid var(--primary);
        }
        
        .stats-number {
            font-size: 28px;
            font-weight: 800;
            color: var(--secondary);
            line-height: 1;
        }
        
        .stats-label {
            font-size: 14px;
            color: #6b7280;
            margin-top: 5px;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            transition: var(--transition);
            width: 100%;
            margin-bottom: 10px;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(212, 175, 55, 0.4);
            color: white;
        }
        
        .btn-outline-custom {
            border: 2px solid var(--border);
            color: var(--secondary);
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            transition: var(--transition);
            width: 100%;
        }
        
        .btn-outline-custom:hover {
            border-color: var(--primary);
            background-color: rgba(212, 175, 55, 0.05);
            color: var(--secondary);
        }
        
        .booking-card { 
            background: white; 
            border-radius: var(--radius); 
            padding: 25px; 
            margin-bottom: 20px; 
            transition: var(--transition); 
            border: 1px solid var(--border);
            position: relative;
            overflow: hidden;
        }
        
        .booking-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 12px 28px rgba(0,0,0,0.1); 
            border-color: var(--primary);
        }
        
        .booking-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary), var(--primary-dark));
        }
        
        .status-badge { 
            padding: 8px 16px; 
            border-radius: 50px; 
            font-size: 12px; 
            font-weight: 700; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .booking-id {
            font-size: 13px;
            color: #6b7280;
            background: #f9fafb;
            padding: 4px 12px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .booking-title {
            color: var(--secondary);
            font-weight: 700;
            font-size: 20px;
            margin: 10px 0 5px;
        }
        
        .booking-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            margin: 15px 0;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6b7280;
            font-size: 14px;
        }
        
        .meta-icon {
            width: 32px;
            height: 32px;
            background: #f3f4f6;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
        }
        
        .price-tag {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            text-align: right;
        }
        
        .btn-dark-custom {
            background: linear-gradient(135deg, var(--secondary), #1a2530);
            border: none;
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-dark-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
            color: white;
        }
        
        .btn-disabled {
            background: linear-gradient(135deg, #9ca3af, #6b7280);
            border: none;
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            opacity: 0.7;
            cursor: not-allowed;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .empty-state {
            background: white;
            border-radius: var(--radius);
            padding: 60px 40px;
            text-align: center;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        
        .empty-icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            color: #9ca3af;
            font-size: 60px;
        }
        
        .section-title {
            color: var(--secondary);
            font-weight: 800;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .section-subtitle {
            color: #6b7280;
            font-size: 16px;
            margin-bottom: 30px;
            max-width: 600px;
        }
        
        .footer-text {
            text-align: center;
            margin-top: 50px;
            color: #6b7280;
            font-size: 14px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }
        
        .status-success { background: linear-gradient(135deg, var(--success), #059669); color: white; }
        .status-warning { background: linear-gradient(135deg, var(--warning), #d97706); color: white; }
        .status-primary { background: linear-gradient(135deg, var(--info), #2563eb); color: white; }
        .status-danger { background: linear-gradient(135deg, var(--danger), #dc2626); color: white; }
        .status-secondary { background: linear-gradient(135deg, #6b7280, #4b5563); color: white; }
        
        @media (max-width: 768px) {
            .container-main {
                padding: 20px 15px;
            }
            
            .booking-card {
                padding: 20px;
            }
            
            .price-tag {
                text-align: left;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>

<div class="container-main">
    <div class="header-main">
        <div class="logo-text"><span>Ho</span>Reg Hotel</div>
        <p class="subtitle">Kelola dan pantau semua pesanan hotel Anda di satu tempat</p>
    </div>

    <div class="row">
        <!-- Sidebar Profil -->
        <div class="col-lg-4 col-xl-3 mb-4">
            <div class="sidebar-card">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <h5 class="fw-bold text-center mb-2"><?= htmlspecialchars($user_fullname) ?></h5>
                <p class="text-muted text-center mb-4">Pelanggan Setia HoReg Hotel</p>
                
                <div class="d-grid gap-2 mb-4">
                    <a href="index.php" class="btn-primary-custom">
                        <i class="fas fa-plus-circle me-2"></i>Booking Kamar Baru
                    </a>
                    <a href="index.php" class="btn-outline-custom">
                        <i class="fas fa-home me-2"></i>Kembali ke Beranda
                    </a>
                </div>
                
                <div class="stats-card">
                    <?php
                    try {
                        $stmt = $pdo->prepare("SELECT 
                            COUNT(*) as total_bookings,
                            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                            FROM bookings WHERE customer_id = ?");
                        $stmt->execute([$customer_id]);
                        $stats = $stmt->fetch();
                    } catch (PDOException $e) {
                        $stats = ['total_bookings' => 0, 'confirmed' => 0, 'pending' => 0];
                    }
                    ?>
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stats-number"><?= $stats['total_bookings'] ?></div>
                            <div class="stats-label">Total</div>
                        </div>
                        <div class="col-4">
                            <div class="stats-number text-success"><?= $stats['confirmed'] ?></div>
                            <div class="stats-label">Dikonfirmasi</div>
                        </div>
                        <div class="col-4">
                            <div class="stats-number text-warning"><?= $stats['pending'] ?></div>
                            <div class="stats-label">Menunggu</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Pesanan -->
        <div class="col-lg-8 col-xl-9">
            <div class="mb-4">
                <h2 class="section-title">Riwayat Pesanan Saya</h2>
                <p class="section-subtitle">Berikut adalah daftar semua reservasi yang pernah Anda buat di Hotel Horeg</p>
            </div>

            <?php
            try {
                $stmt = $pdo->prepare("SELECT * FROM bookings WHERE customer_id = ? ORDER BY created_at DESC");
                $stmt->execute([$customer_id]);
                $bookings = $stmt->fetchAll();

                if (count($bookings) > 0) {
                    foreach ($bookings as $row) {
                        // Tentukan kelas status dan ikon
                        $status_config = match($row['status']) {
                            'confirmed'  => ['class' => 'status-success', 'icon' => 'fa-check-circle', 'label' => 'Dikonfirmasi'],
                            'pending'    => ['class' => 'status-warning', 'icon' => 'fa-clock', 'label' => 'Menunggu'],
                            'checked_in' => ['class' => 'status-primary', 'icon' => 'fa-door-open', 'label' => 'Check-in'],
                            'cancelled'  => ['class' => 'status-danger', 'icon' => 'fa-times-circle', 'label' => 'Dibatalkan'],
                            default      => ['class' => 'status-secondary', 'icon' => 'fa-question-circle', 'label' => $row['status']]
                        };
                        ?>
                        <div class="booking-card">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <span class="status-badge <?= $status_config['class'] ?>">
                                            <i class="fas <?= $status_config['icon'] ?>"></i>
                                            <?= $status_config['label'] ?>
                                        </span>
                                        <span class="booking-id">
                                            <i class="fas fa-hashtag me-1"></i>ID: <?= $row['booking_code'] ?>
                                        </span>
                                        <span class="booking-id">
                                            <i class="fas fa-calendar me-1"></i><?= date('d/m/Y', strtotime($row['created_at'])) ?>
                                        </span>
                                    </div>
                                    
                                    <h4 class="booking-title"><?= htmlspecialchars($row['room_type']) ?></h4>
                                    
                                    <div class="booking-meta">
                                        <div class="meta-item">
                                            <div class="meta-icon">
                                                <i class="fas fa-calendar-alt"></i>
                                            </div>
                                            <div>
                                                <div class="small text-muted">Check-in</div>
                                                <div class="fw-bold"><?= date('d M Y', strtotime($row['check_in'])) ?></div>
                                            </div>
                                        </div>
                                        <div class="meta-item">
                                            <div class="meta-icon">
                                                <i class="fas fa-calendar-check"></i>
                                            </div>
                                            <div>
                                                <div class="small text-muted">Check-out</div>
                                                <div class="fw-bold"><?= date('d M Y', strtotime($row['check_out'])) ?></div>
                                            </div>
                                        </div>
                                        <div class="meta-item">
                                            <div class="meta-icon">
                                                <i class="fas fa-moon"></i>
                                            </div>
                                            <div>
                                                <div class="small text-muted">Durasi</div>
                                                <div class="fw-bold"><?= $row['nights'] ?> Malam</div>
                                            </div>
                                        </div>
                                        <div class="meta-item">
                                            <div class="meta-icon">
                                                <i class="fas fa-users"></i>
                                            </div>
                                            <div>
                                                <div class="small text-muted">Tamu</div>
                                                <div class="fw-bold"><?= $row['guests'] ?? 2 ?> Orang</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <?php if ($row['status'] == 'confirmed' || $row['status'] == 'checked_in'): ?>
                                            <a href="print_booking.php?code=<?= $row['booking_code'] ?>" class="btn-dark-custom">
                                                <i class="fas fa-file-invoice me-1"></i> Lihat Invoice
                                            </a>
                                        <?php else: ?>
                                            <button class="btn-disabled" title="Bukti tersedia setelah konfirmasi admin" disabled>
                                                <i class="fas fa-lock me-1"></i> Menunggu Verifikasi
                                            </button>
                                            <p class="text-muted small mt-2">
                                                <i class="fas fa-info-circle me-1"></i>Invoice akan tersedia setelah admin mengonfirmasi pembayaran
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 text-md-end mt-4 mt-md-0">
                                    <div class="price-tag">Rp <?= number_format($row['total_price'], 0, ',', '.') ?></div>
                                    <div class="text-muted small mb-3">Termasuk pajak & fasilitas</div>
                                    
                                    <?php if ($row['payment_method']): ?>
                                        <div class="d-inline-block bg-light rounded-pill px-3 py-1 mb-3">
                                            <i class="fas fa-credit-card me-1 text-primary"></i>
                                            <span class="small"><?= $row['payment_method'] ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($row['status'] == 'confirmed' || $row['status'] == 'checked_in'): ?>
                                        <div class="text-success small">
                                            <i class="fas fa-check-circle me-1"></i>Pembayaran Terverifikasi
                                        </div>
                                    <?php elseif ($row['status'] == 'pending'): ?>
                                        <div class="text-warning small">
                                            <i class="fas fa-clock me-1"></i>Menunggu Konfirmasi
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <h3 class="fw-bold mb-3">Belum Ada Pesanan</h3>
                        <p class="text-muted mb-4">Anda belum melakukan reservasi di Hotel Horeg. Mulailah pengalaman menginap yang tak terlupakan!</p>
                        <a href="index.php" class="btn-primary-custom" style="width: auto; display: inline-block; padding: 12px 40px;">
                            <i class="fas fa-search me-2"></i>Cari Kamar Tersedia
                        </a>
                    </div>
                    <?php
                }
            } catch (PDOException $e) {
                echo '<div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="fas fa-exclamation-triangle me-3 fa-2x"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Gagal Memuat Data</h5>
                            <p class="mb-0">' . htmlspecialchars($e->getMessage()) . '</p>
                        </div>
                      </div>';
            }
            ?>
        </div>
    </div>
    
    <div class="footer-text">
        <p>&copy; <?= date('Y') ?> HoReg Hotel. Semua hak dilindungi undang-undang.</p>
        <p class="small">Butuh bantuan? Hubungi <a href="mailto:support@horeghotel.com" class="text-decoration-none">support@horeghotel.com</a> atau WhatsApp: 0812-3456-7890</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Animasi untuk kartu booking
    document.addEventListener('DOMContentLoaded', function() {
        const bookingCards = document.querySelectorAll('.booking-card');
        bookingCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
        
        // Tambahkan efek hover pada sidebar
        const sidebarCard = document.querySelector('.sidebar-card');
        if (sidebarCard) {
            sidebarCard.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            sidebarCard.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        }
    });
</script>
</body>
</html>
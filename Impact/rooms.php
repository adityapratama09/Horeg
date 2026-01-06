    <?php
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    session_start();
    require_once 'koneksi.php';

    // Data kamar statis
    $room_types = [
        [
            'id' => 1,
            'type_name' => 'Standard Room',
            'code' => 'STD',
            'description' => 'Kamar dengan fasilitas dasar, ukuran paling kecil. Ideal untuk tamu yang mengutamakan kenyamanan sederhana.',
            'price_per_night' => 500000,
            'capacity' => 2,
            'size' => '20m²',
            'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600&h=400&fit=crop',
            'amenities' => 'AC, TV 32", WiFi Gratis, Kamar Mandi Pribadi, Air Mineral, Perlengkapan Mandi Dasar'
        ],
        [
            'id' => 2,
            'type_name' => 'Superior Room',
            'code' => 'SUP',
            'description' => 'Lebih luas dari standard, fasilitas lebih lengkap dengan view yang lebih baik.',
            'price_per_night' => 750000,
            'capacity' => 2,
            'size' => '25m²',
            'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600&h=400&fit=crop',
            'amenities' => 'AC, TV 40", WiFi Gratis, Kamar Mandi Pribadi, Mini Bar, Coffee Maker, Safe Deposit Box'
        ],
        [
            'id' => 3,
            'type_name' => 'Deluxe Room',
            'code' => 'DLX',
            'description' => 'Kamar lebih besar, interior dan fasilitas lebih premium dengan view kota atau taman.',
            'price_per_night' => 1200000,
            'capacity' => 2,
            'size' => '30m²',
            'image_url' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=600&h=400&fit=crop',
            'amenities' => 'AC, TV 43" Smart TV, WiFi Premium, Kamar Mandi Lux, Bathtub, Mini Bar, Coffee Maker, Safe Deposit Box, Bathrobe'
        ],
        [
            'id' => 4,
            'type_name' => 'Executive Room',
            'code' => 'EXE',
            'description' => 'Ditujukan untuk tamu bisnis, sering termasuk akses executive lounge dengan fasilitas kerja lengkap.',
            'price_per_night' => 1800000,
            'capacity' => 2,
            'size' => '35m²',
            'image_url' => 'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=600&h=400&fit=crop',
            'amenities' => 'AC, TV 50" Smart TV, WiFi Premium, Kamar Mandi Lux, Executive Lounge Access, Work Desk, Printer/Scanner Access, Mini Bar, Coffee Maker, Safe Deposit Box'
        ],
        [
            'id' => 5,
            'type_name' => 'Junior Suite',
            'code' => 'JS',
            'description' => 'Kamar luas dengan area duduk, tanpa pemisah ruang. Memberikan kenyamanan ekstra dengan ruang yang lebih lega.',
            'price_per_night' => 2500000,
            'capacity' => 3,
            'size' => '45m²',
            'image_url' => 'https://images.unsplash.com/photo-1616046229478-9901c5536a45?w=600&h=400&fit=crop',
            'amenities' => 'AC, TV 55" Smart TV, WiFi Premium, Kamar Mandi Lux dengan Bathtub, Living Area, Mini Kitchen, Mini Bar, Coffee Maker, Safe Deposit Box, Bathrobe & Slippers'
        ],
        [
            'id' => 6,
            'type_name' => 'Suite Room',
            'code' => 'STE',
            'description' => 'Memiliki ruang tidur dan ruang tamu terpisah. Pengalaman menginap mewah dengan privasi maksimal.',
            'price_per_night' => 3500000,
            'capacity' => 4,
            'size' => '60m²',
            'image_url' => 'https://images.unsplash.com/photo-1564501049418-3c27787d01e8?w=600&h=400&fit=crop',
            'amenities' => 'AC, TV 65" Smart TV di kedua ruang, WiFi Premium, Kamar Mandi Master dengan Jacuzzi, Living Room Terpisah, Kitchenette, Dining Area, Mini Bar, Coffee Maker, Safe Deposit Box, Butler Service'
        ],
        [
            'id' => 7,
            'type_name' => 'Presidential Suite',
            'code' => 'PRS',
            'description' => 'Kamar paling eksklusif dengan fasilitas mewah, layanan butler pribadi, dan pengalaman menginap tak terlupakan.',
            'price_per_night' => 8000000,
            'capacity' => 6,
            'size' => '150m²',
            'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600&h=400&fit=crop',
            'amenities' => 'AC, Multiple TV 75" Smart TV, WiFi Premium Enterprise, Kamar Mandi Master dengan Jacuzzi & Sauna, Multiple Bedrooms, Living Room Besar, Full Kitchen, Dining Room, Private Bar, Private Gym, Butler Service 24/7, Private Check-in/out, Limousine Service'
        ]
    ];

    $total_rooms = count($room_types);
    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Daftar Kamar - HoReg Hotel</title>
        
        <!-- Bootstrap 5 -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
        
        <!-- Google Fonts -->
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
        
        <style>
            :root {
                --primary: #b8860b;
                --secondary: #8b4513;
                --dark: #1a1a1a;
                --light: #f8f9fa;
            }
            
            body {
                font-family: 'Poppins', sans-serif;
                color: #333;
                padding-top: 80px;
                background: #f9f9f9;
                line-height: 1.6;
            }
            
            h1, h2, h3, h4, h5, .logo {
                font-family: 'Playfair Display', serif;
                font-weight: 700;
            }
            
            /* NAVBAR */
            .navbar {
                background: rgba(26, 26, 26, 0.95) !important;
                backdrop-filter: blur(10px);
            }
            
            .logo {
                font-size: 1.8rem;
            }
            
            .nav-link {
                color: white !important;
            }
            
            .btn-warning {
                background-color: var(--primary);
                border-color: var(--primary);
                color: white;
            }
            
            .btn-warning:hover {
                background-color: #a0780a;
                border-color: #a0780a;
            }
            
            /* HEADER HALAMAN */
            .page-header {
                background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), 
                            url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1600&h=400&fit=crop');
                background-size: cover;
                background-position: center;
                color: white;
                padding: 80px 0;
                margin-bottom: 30px;
            }
            
            .page-header h1 {
                font-size: 3rem;
                text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            }
            
            /* KARTU KAMAR - LAYOUT SERAGAM */
            .room-card {
                background: white;
                border-radius: 15px;
                overflow: hidden;
                box-shadow: 0 10px 30px rgba(0,0,0,0.08);
                transition: all 0.3s ease;
                height: 100%;
                margin-bottom: 30px;
                border: none;
                display: flex;
                flex-direction: column;
            }
            
            .room-card:hover {
                transform: translateY(-10px);
                box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            }
            
            .room-image {
                height: 200px;
                overflow: hidden;
                position: relative;
                flex-shrink: 0;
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
            
            .room-type-badge {
                position: absolute;
                top: 12px;
                left: 12px;
                background: var(--primary);
                color: white;
                padding: 6px 15px;
                border-radius: 15px;
                font-size: 0.8rem;
                font-weight: 600;
            }
            
            .room-code-badge {
                position: absolute;
                top: 15px;
                right: 15px;
                background: rgba(0,0,0,0.7);
                color: white;
                padding: 5px 15px;
                border-radius: 15px;
                font-size: 0.8rem;
                font-weight: 600;
            }
            
            .room-price {
                position: absolute;
                bottom: 15px;
                right: 15px;
                background: white;
                color: var(--primary);
                padding: 10px 20px;
                border-radius: 8px;
                font-weight: 700;
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            .room-price span {
                font-size: 1.5rem;
            }
            
            .room-price small {
                font-size: 0.9rem;
                opacity: 0.8;
            }
            
            .room-details {
                padding: 25px;
                flex-grow: 1;
                display: flex;
                flex-direction: column;
            }
            
            .room-header {
                margin-bottom: 20px;
            }
            
            .room-title {
                font-size: 1.4rem;
                margin-bottom: 8px;
                color: var(--dark);
                font-weight: 700;
            }
            
            .room-code {
                color: #666;
                font-size: 0.9rem;
                margin-bottom: 15px;
            }
            
            .room-description {
                color: #666;
                margin-bottom: 20px;
                font-size: 0.95rem;
                line-height: 1.6;
                flex-grow: 1;
            }
            
            /* FASILITAS SECTION - POSISI SERAGAM */
            .facilities-section {
                margin: 20px 0;
                padding: 20px;
                background: #f8f9fa;
                border-radius: 10px;
                border-left: 4px solid var(--primary);
                flex-shrink: 0;
            }
            
            .facilities-title {
                color: var(--primary);
                margin-bottom: 15px;
                font-weight: 600;
                font-size: 1.1rem;
                display: flex;
                align-items: center;
            }
            
            .facilities-title i {
                margin-right: 10px;
            }
            
            .facilities-list {
                margin: 0;
                padding: 0;
            }
            
            .facility-item {
                display: flex;
                align-items: center;
                margin-bottom: 8px;
                font-size: 0.9rem;
                color: #555;
            }
            
            .facility-item i {
                color: #28a745;
                margin-right: 10px;
                font-size: 0.9rem;
                min-width: 16px;
            }
            
            .more-facilities {
                margin-top: 10px;
                color: var(--primary);
                font-size: 0.85rem;
                font-style: italic;
            }
            
            /* SPECIFICATIONS SECTION - POSISI SERAGAM DI BAWAH */
            .specifications-section {
                margin-top: auto;
                padding-top: 20px;
                border-top: 1px solid #eee;
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-shrink: 0;
            }
            
            .spec-item {
                text-align: center;
                flex: 1;
            }
            
            .spec-icon {
                font-size: 1.5rem;
                color: var(--primary);
                margin-bottom: 5px;
                display: block;
            }
            
            .spec-value {
                font-weight: 700;
                color: var(--dark);
                font-size: 1.1rem;
                display: block;
            }
            
            .spec-label {
                font-size: 0.85rem;
                color: #666;
                display: block;
            }

            /* TOMBOL BOOKING - TAMBAHAN BARU */
            .booking-section {
                margin-top: 20px;
                padding-top: 20px;
                border-top: 1px dashed #ddd;
            }

            .booking-btn {
                width: 100%;
                padding: 12px;
                font-weight: 600;
                font-size: 1rem;
            }

            .user-info {
                font-size: 0.8rem;
                color: #666;
                margin-top: 5px;
                text-align: center;
            }
            
            /* PEMISAH ANTAR KAMAR */
            .room-divider {
                height: 2px;
                background: linear-gradient(to right, transparent, var(--primary), transparent);
                margin: 40px 0;
                border: none;
            }
            
            /* RESPONSIVE */
            @media (max-width: 768px) {
                .page-header h1 {
                    font-size: 2.2rem;
                }
                
                .room-image {
                    height: 200px;
                }
                
                .specifications-section {
                    flex-direction: column;
                    gap: 15px;
                    text-align: center;
                }
                
                .spec-item {
                    width: 100%;
                }
            }
            
            /* ANIMASI */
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
            
            .room-card {
                animation: fadeInUp 0.5s ease-out;
            }
        </style>
    </head>
    <body>
        <!-- NAVIGASI -->
        <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
            <div class="container">
                <a class="navbar-brand logo" href="index.php">
                    <i class="bi bi-building me-2"></i>
                    <span class="text-warning">HoReg</span>Hotel
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                        <li class="nav-item"><a class="nav-link active" href="rooms.php">Kamar</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php#facilities">Fasilitas</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php#about">Tentang</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php#contact">Kontak</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- HEADER HALAMAN -->
        <section class="page-header">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h1>Daftar Kamar Hotel Mewah</h1>
                        <p class="lead">Jelajahi berbagai pilihan kamar mewah kami dengan informasi lengkap dan terstruktur</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="d-inline-block bg-warning text-dark p-4 rounded">
                            <h4 class="mb-0"><?php echo $total_rooms; ?> Tipe Kamar</h4>
                            <small>Informasi lengkap dan terperinci</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- DAFTAR KAMAR -->
        <section class="py-4">
            <div class="container">
                <!-- INFO HASIL -->
                <div class="row mb-5">
                    <div class="col-12 text-center">
                        <h2>Pilihan Kamar Eksklusif</h2>
                        <p class="text-muted">Semua kamar memiliki layout informasi yang konsisten dan seimbang</p>
                    </div>
                </div>

                <!-- KARTU KAMAR -->
                <div class="row">
                    <?php foreach($room_types as $index => $room): 
                        $amenities = explode(',', $room['amenities']);
                        $display_amenities = array_slice($amenities, 0, 4);
                        $remaining_count = count($amenities) - 4;
                    ?>
                                        <div class="col-lg-6 col-md-6 mb-5">
                        <div class="room-card">
                            <!-- GAMBAR KAMAR -->
                            <div class="room-image">
                                <img src="<?php echo $room['image_url']; ?>" alt="<?php echo $room['type_name']; ?>">
                                <div class="room-type-badge">
                                    <?php echo $room['type_name']; ?>
                                </div>
                                <div class="room-code-badge">
                                    Kode: <?php echo $room['code']; ?>
                                </div>
                                <div class="room-price">
                                    <span>Rp <?php echo number_format($room['price_per_night'], 0, ',', '.'); ?></span>
                                    <small>/malam</small>
                                </div>
                            </div>
                            
                            <!-- DETAIL KAMAR -->
                            <div class="room-details">
                                <!-- HEADER KAMAR -->
                                <div class="room-header">
                                    <h3 class="room-title"><?php echo $room['type_name']; ?></h3>
                                    <div class="room-code">Kode: <?php echo $room['code']; ?></div>
                                    <p class="room-description">
                                        <?php echo $room['description']; ?>
                                    </p>
                                </div>
                                
                                <!-- FASILITAS UTAMA - POSISI SERAGAM -->
                                <div class="facilities-section">
                                    <h4 class="facilities-title">
                                        <i class="bi bi-list-check"></i> Fasilitas Utama
                                    </h4>
                                    <ul class="facilities-list">
                                        <?php foreach($display_amenities as $amenity): ?>
                                        <li class="facility-item">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <?php echo trim($amenity); ?>
                                        </li>
                                        <?php endforeach; ?>
                                        <?php if($remaining_count > 0): ?>
                                        <li class="more-facilities">
                                            <i class="bi bi-three-dots"></i>
                                            <?php echo $remaining_count; ?> fasilitas lainnya...
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                
                                <!-- SPESIFIKASI - POSISI SERAGAM DI BAWAH -->
                                <div class="specifications-section">
                                    <div class="spec-item">
                                        <i class="bi bi-people spec-icon"></i>
                                        <span class="spec-value"><?php echo $room['capacity']; ?> Orang</span>
                                        <span class="spec-label">Kapasitas</span>
                                    </div>
                                    <div class="spec-item">
                                        <i class="bi bi-square spec-icon"></i>
                                        <span class="spec-value"><?php echo $room['size']; ?></span>
                                        <span class="spec-label">Luas Kamar</span>
                                    </div>
                                    <div class="spec-item">
                                        <i class="bi bi-star spec-icon"></i>
                                        <span class="spec-value">
                                            <?php 
                                                switch($room['id']) {
                                                    case 1: echo '⭐⭐⭐'; break;
                                                    case 2: echo '⭐⭐⭐⭐'; break;
                                                    case 3: echo '⭐⭐⭐⭐'; break;
                                                    case 4: echo '⭐⭐⭐⭐⭐'; break;
                                                    case 5: echo '⭐⭐⭐⭐⭐'; break;
                                                    case 6: echo '⭐⭐⭐⭐⭐⭐'; break;
                                                    case 7: echo '⭐⭐⭐⭐⭐⭐⭐'; break;
                                                    default: echo '⭐⭐⭐⭐';
                                                }
                                            ?>
                                        </span>
                                        <span class="spec-label">Rating</span>
                                    </div>
                                </div>
                                
                                <!-- TOMBOL PESAN KAMAR - INI YANG DITAMBAHKAN -->
                                <div class="booking-section">
                                    <?php if(isset($_SESSION['user_id'])): ?>
                                        <!-- Jika sudah login -->
                                        <a href="booking.php?room_id=<?php echo $room['id']; ?>&room_type=<?php echo urlencode($room['type_name']); ?>&price=<?php echo $room['price_per_night']; ?>" 
                                        class="btn btn-warning booking-btn">
                                            <i class="bi bi-calendar-check me-2"></i> Pesan Kamar Ini
                                        </a>
                                        <div class="user-info">
                                            <small>Login sebagai: <strong><?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User'; ?></strong></small>
                                        </div>
                                    <?php else: ?>
                                        <!-- Jika belum login -->
                                        <a href="login.php?redirect=rooms.php" class="btn btn-warning booking-btn">
                                            <i class="bi bi-person-lock me-2"></i> Login untuk Memesan
                                        </a>
                                        <div class="user-info">
                                            <small>Anda harus login terlebih dahulu</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div> <!-- TUTUP div.room-details -->
                        </div> <!-- TUTUP div.room-card -->
                    </div> <!-- TUTUP div.col-lg-6 -->
                    
                    <!-- PEMISAH ANTAR BARIS -->
                            
                    <!-- PEMISAH ANTAR BARIS -->    
                            
                    <!-- PEMISAH ANTAR BARIS -->
                    <?php if(($index + 1) % 2 == 0 && ($index + 1) < count($room_types)): ?>
                    <div class="col-12">
                        <hr class="room-divider">
                    </div>
                    <?php endif; ?>
                    
                    <?php endforeach; ?>
                </div>

                <!-- TABEL PERBANDINGAN -->
                <div class="comparison-table mt-5">
                    <div class="row mb-5">
                        <div class="col-12">
                            <h3 class="text-center mb-4">Perbandingan Semua Kamar</h3>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Tipe Kamar</th>
                                            <th>Kode</th>
                                            <th>Harga / Malam</th>
                                            <th>Kapasitas</th>
                                            <th>Luas Kamar</th>
                                            <th>Fasilitas Utama</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($room_types as $room): 
                                            $amenities = explode(',', $room['amenities']);
                                            $main_facilities = array_slice($amenities, 0, 3);
                                        ?>
                                        <tr>
                                            <td><strong><?php echo $room['type_name']; ?></strong></td>
                                            <td><span class="badge bg-secondary"><?php echo $room['code']; ?></span></td>
                                            <td>
                                                <span class="price-tag bg-light text-dark p-2 rounded">
                                                    Rp <?php echo number_format($room['price_per_night'], 0, ',', '.'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $room['capacity']; ?> orang</td>
                                            <td><?php echo $room['size']; ?></td>
                                            <td>
                                                <?php foreach($main_facilities as $facility): ?>
                                                <div class="mb-1">
                                                    <i class="bi bi-check text-success me-1"></i>
                                                    <small><?php echo trim($facility); ?></small>
                                                </div>
                                                <?php endforeach; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATISTIK -->
                <div class="row mt-5">
                    <div class="col-12">
                        <h4 class="text-center mb-4">Ringkasan Kamar</h4>
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <div class="p-4 bg-white rounded border shadow-sm">
                                    <h2 class="text-warning mb-1">7</h2>
                                    <p class="mb-0 text-dark">
                                        <i class="bi bi-house-door me-1"></i> Tipe Kamar
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-4 bg-white rounded border shadow-sm">
                                    <h2 class="text-warning mb-1">2-6</h2>
                                    <p class="mb-0 text-dark">
                                        <i class="bi bi-people me-1"></i> Rentang Kapasitas
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-4 bg-white rounded border shadow-sm">
                                    <h2 class="text-warning mb-1">20-150m²</h2>
                                    <p class="mb-0 text-dark">
                                        <i class="bi bi-square me-1"></i> Rentang Luas
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-4 bg-white rounded border shadow-sm">
                                    <h2 class="text-warning mb-1">Rp 500K-8JT</h2>
                                    <p class="mb-0 text-dark">
                                        <i class="bi bi-cash-stack me-1"></i> Rentang Harga
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="bg-dark text-white py-5 mt-5">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <a class="navbar-brand logo mb-3" href="index.php">
                            <i class="bi bi-building me-2"></i>
                            <span class="text-warning">HoReg</span>Hotel
                        </a>
                        <p class="text-light mb-4">Hotel bintang 5 dengan pengalaman menginap tak terlupakan. Fasilitas lengkap dan pelayanan terbaik.</p>
                    </div>
                    
                    <div class="col-lg-4 mb-4">
                        <h4 class="text-warning mb-4">Kontak Kami</h4>
                        <p class="text-light mb-3">
                            <i class="bi bi-geo-alt text-warning me-2"></i>
                            Jl. Kemewahan No. 123, Jakarta Pusat
                        </p>
                        <p class="text-light mb-3">
                            <i class="bi bi-telephone text-warning me-2"></i>
                            +62 21 1234 5678
                        </p>
                        <p class="text-light">
                            <i class="bi bi-envelope text-warning me-2"></i>
                            info@horeghotel.com
                        </p>
                    </div>
                    
                    <div class="col-lg-4 mb-4">
                        <h4 class="text-warning mb-4">Jam Operasional</h4>
                        <p class="text-light mb-2">Check-in: 14:00 WIB</p>
                        <p class="text-light mb-2">Check-out: 12:00 WIB</p>
                        <p class="text-light">Resepsionis 24 jam</p>
                    </div>
                </div>
                
                <hr class="border-warning my-4">
                
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0">&copy; 2024 HoReg Hotel. Semua hak dilindungi.</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-0">Desain dengan <i class="bi bi-heart-fill text-danger"></i> untuk kenyamanan Anda</p>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        
        <script>
            // Animasi untuk kartu kamar
            document.addEventListener('DOMContentLoaded', function() {
                const roomCards = document.querySelectorAll('.room-card');
                
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.style.animation = 'fadeInUp 0.5s ease-out forwards';
                        }
                    });
                }, { threshold: 0.1 });
                
                roomCards.forEach(card => {
                    card.style.opacity = '0';
                    observer.observe(card);
                });
            });
        </script>
    </body>
    </html>
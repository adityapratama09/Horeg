<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Cek akses langsung
$has_parameters = count($_GET) > 0;
$current_script = basename($_SERVER['PHP_SELF']);
$is_direct_homepage_access = ($current_script == 'index.php' && !$has_parameters);
$wants_to_stay = isset($_GET['stay']) && $_GET['stay'] == 'true';

// Redirect jika sudah login & bukan akses langsung ke home
if (!$is_direct_homepage_access && !$wants_to_stay && isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'customer': header("Location: role/Customer/index.php"); exit();
        case 'admin': header("Location: role/Admin/index.php"); exit();
        case 'receptionist': header("Location: role/Receptionist/index.php"); exit();
    }
}

require_once 'koneksi.php';

// Query data kamar dengan gambar default yang menarik
try {
    $stmt = $pdo->query("SELECT r.*, rt.type_name, rt.description, rt.price_per_night, rt.capacity, rt.image_url 
                        FROM rooms r 
                        JOIN room_types rt ON r.room_type_id = rt.id 
                        WHERE r.status = 'available' LIMIT 6");
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    $rooms = [];
}

// Array gambar-gambar hotel yang premium untuk setiap tipe kamar
$roomImages = [
    'Standard Room' => [
        'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=800&auto=format&fit=crop', // Standard 1
        'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800&auto=format&fit=crop', // Standard 2
        'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=800&auto=format&fit=crop'  // Standard 3
    ],
    'Deluxe Room' => [
        'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&auto=format&fit=crop', // Deluxe 1
        'https://images.unsplash.com/photo-1564574662336-88c9f5a6c8d9?w=800&auto=format&fit=crop', // Deluxe 2
        'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop'  // Deluxe 3
    ],
    'Suite' => [
        'https://images.unsplash.com/photo-1519710164239-da123dc03ef4?w-800&auto=format&fit=crop', // Suite 1
        'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=800&auto=format&fit=crop', // Suite 2
        'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=800&auto=format&fit=crop'  // Suite 3
    ]
];

// Default images jika type_name tidak cocok
$defaultImages = [
    'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1496417263034-38ec4f0b665a?w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1439130490301-25e322d88054?w=800&auto=format&fit=crop'
];

// Fungsi untuk mendapatkan gambar yang sesuai dengan tipe kamar
function getRoomImage($roomType, $index) {
    global $roomImages, $defaultImages;
    
    $roomTypeKey = '';
    if (stripos($roomType, 'standard') !== false) {
        $roomTypeKey = 'Standard Room';
    } elseif (stripos($roomType, 'deluxe') !== false) {
        $roomTypeKey = 'Deluxe Room';
    } elseif (stripos($roomType, 'suite') !== false) {
        $roomTypeKey = 'Suite';
    }
    
    if ($roomTypeKey && isset($roomImages[$roomTypeKey])) {
        $images = $roomImages[$roomTypeKey];
        return $images[$index % count($images)];
    }
    
    // Fallback ke default images
    return $defaultImages[$index % count($defaultImages)];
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
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #f5f5f5; color: #333; }

        /* NAVBAR HITAM TRANSPARAN (GLASSMORPHISM) */
        .main-nav {
            background-color: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 10px 40px;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* LOGO */
        .logo-area { text-decoration: none; display: block; }
        .logo-main {
            font-size: 24px;
            font-weight: 300;
            letter-spacing: 4px;
            color: #fff;
            text-transform: uppercase;
            line-height: 1;
        }
        .logo-main span { font-weight: 800; color: #c5a880; }
        .logo-subtitle { font-size: 8px; letter-spacing: 4px; color: #aaa; text-transform: uppercase; margin-top: 2px; }

        /* MENU & AUTH SEJAJAR */
        .nav-right-side {
            display: flex;
            align-items: center;
        }

        .nav-menu { 
            display: flex; 
            list-style: none; 
            gap: 25px; 
            margin: 0; 
            padding: 0;
            align-items: center; 
        }

        .nav-menu li a {
            text-decoration: none;
            color: rgba(255, 255, 255, 0.85);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: 0.3s;
        }

        .nav-menu li a:hover, .nav-menu li a.active { color: #c5a880; }

        /* AUTH LINKS (LOGIN/DAFTAR) - Menempel di samping Gallery */
        .auth-item-box {
            margin-left: 25px;
            padding-left: 25px;
            border-left: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .btn-login-nav { 
            color: #fff; 
            text-decoration: none; 
            font-size: 11px; 
            font-weight: 600; 
            text-transform: uppercase; 
            transition: 0.3s;
        }
        .btn-login-nav:hover { color: #c5a880; }

        .btn-register-nav {
            background-color: #c5a880;
            color: #000 !important;
            padding: 7px 18px;
            border-radius: 2px;
            text-decoration: none;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            transition: 0.3s;
        }
        .btn-register-nav:hover { background-color: #fff; }

        /* HERO SECTION */
        .hero-section {
            height: 85vh;
            background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=1920&q=80');
            background-size: cover; background-position: center;
            display: flex; align-items: center; justify-content: center; color: white; text-align: center;
        }
        .hero-title { font-size: 54px; letter-spacing: 5px; margin-bottom: 20px; }
        .hero-title span { font-weight: 800; }

        /* IMPROVED ROOM CARDS */
        .room-card {
            background: white; 
            border-radius: 10px; 
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            margin-bottom: 30px; 
            border: none;
            position: relative;
        }
        .room-card:hover { 
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 20px 40px rgba(197, 168, 128, 0.15); 
        }
        .room-card:hover .room-image img {
            transform: scale(1.1);
        }
        
        .room-image { 
            height: 280px; 
            position: relative; 
            overflow: hidden; 
            border-radius: 10px 10px 0 0;
        }
        .room-image img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover;
            transition: transform 0.8s ease;
        }
        
        .room-price {
            position: absolute; 
            top: 15px; 
            right: 15px;
            background: linear-gradient(135deg, #c5a880, #b08c5c);
            color: white; 
            padding: 8px 20px;
            font-weight: 700; 
            font-size: 16px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(197, 168, 128, 0.3);
            z-index: 2;
        }
        
        .room-type-badge {
            position: absolute;
            bottom: 15px;
            left: 15px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 6px 15px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            border-radius: 4px;
            z-index: 2;
        }
        
        .room-details {
            padding: 25px;
            position: relative;
        }
        
        .room-details h5 {
            font-weight: 700;
            color: #222;
            margin-bottom: 10px;
            font-size: 18px;
        }
        
        .room-features {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 15px 0;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #666;
        }
        
        .feature-item i {
            color: #c5a880;
            width: 16px;
            text-align: center;
        }
        
        .btn-card-book {
            background: linear-gradient(to right, #000, #333);
            color: white; 
            border: none; 
            padding: 14px;
            font-size: 12px; 
            font-weight: 700; 
            letter-spacing: 1px;
            text-transform: uppercase;
            text-decoration: none; 
            display: block; 
            text-align: center; 
            transition: all 0.3s ease;
            border-radius: 6px;
            margin-top: 15px;
        }
        .btn-card-book:hover { 
            background: linear-gradient(to right, #c5a880, #b08c5c);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(197, 168, 128, 0.3);
            color: white;
        }

        /* GALLERY STYLES - Tetap sama */
        .gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 250px;
        }

        .gallery-item:hover {
            transform: scale(1.03);
            box-shadow: 0 10px 25px rgba(197, 168, 128, 0.3);
        }

        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }

        .gallery-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .gallery-item:hover .gallery-img {
            transform: scale(1.1);
        }

        .gallery-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            color: white;
            padding: 20px 15px 15px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .gallery-category {
            font-size: 10px;
            letter-spacing: 1.5px;
            color: #c5a880;
            text-transform: uppercase;
            font-weight: 600;
        }

        .gallery-title {
            font-size: 14px;
            font-weight: 600;
            margin-top: 5px;
        }

        /* Modal custom styling */
        .modal-content.bg-dark {
            background-color: rgba(20, 20, 20, 0.95) !important;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(197, 168, 128, 0.2);
        }

        .modal-title {
            color: #c5a880;
            letter-spacing: 2px;
            font-size: 14px;
        }

        /* Lightbox close button */
        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 1060;
            background: rgba(0,0,0,0.7);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .lightbox-close:hover {
            background: rgba(197, 168, 128, 0.8);
            transform: rotate(90deg);
        }

        /* Additional room styling */
        .rooms-section-title {
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }
        
        .rooms-section-title h2 {
            font-weight: 300;
            font-size: 36px;
            color: #222;
            position: relative;
            display: inline-block;
            padding-bottom: 15px;
        }
        
        .rooms-section-title h2:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: #c5a880;
        }
        
        .rooms-section-title h6 {
            color: #c5a880;
            letter-spacing: 3px;
            font-weight: 600;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        @media (max-width: 992px) {
            .nav-menu, .auth-item-box { display: none; }
            .room-image { height: 220px; }
            .rooms-section-title h2 { font-size: 28px; }
        }
    </style>
</head>
<body>

    <nav class="main-nav">
        <div class="nav-container">
            <a href="index.php" class="logo-area">
                <div class="logo-main">HOTEL <span>HOREG</span></div>
                <div class="logo-subtitle">ALANGKAH INDAH</div>
            </a>
            
            <div class="nav-right-side">
                <ul class="nav-menu">
                    <li><a href="#" class="active">HOME</a></li>
                    <li><a href="#about">ABOUT</a></li>
                    <li><a href="#rooms">ROOMS</a></li>
                    <li><a href="#" onclick="openGallery(); return false;">GALLERY</a></li>
                </ul>

                <div class="auth-item-box">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <span style="color: #c5a880; font-size: 10px; font-weight: 700; letter-spacing: 1px;">
                            HI,  <?= strtoupper($_SESSION['role']) ?>
                        </span>
                        <a href="logout.php" class="btn-login-nav" style="color: #ff4d4d;"><i class="fas fa-power-off"></i></a>
                    <?php else: ?>
                        <a href="login.php" class="btn-login-nav">LOGIN</a>
                        <a href="register.php" class="btn-register-nav">DAFTAR</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- GALLERY MODAL -->
    <div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark text-white">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Hotel Gallery</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" onclick="closeGalleryModal()"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-4" id="galleryGrid">
                        <!-- Gambar akan dimuat disini -->
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-light" onclick="closeGalleryModal()">Tutup Gallery</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Lightbox Modal -->
    <div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-transparent border-0">
                <button type="button" class="lightbox-close" onclick="closeLightboxModal()">
                    <i class="fas fa-times"></i>
                </button>
                <div class="modal-body text-center p-0">
                    <img id="lightboxImage" src="" class="img-fluid rounded shadow-lg" alt="" style="max-height: 80vh; object-fit: contain;">
                    <p id="lightboxCaption" class="text-white mt-3 bg-dark bg-opacity-50 py-2 px-3 rounded d-inline-block"></p>
                </div>
            </div>
        </div>
    </div>

    <section class="hero-section">
        <div class="container">
            <div style="letter-spacing: 3px; font-size: 14px; margin-bottom: 10px;">WELCOME TO JAKARTA</div>
            <h1 class="hero-title">HOTEL <span>HOREG</span></h1>
            <p class="lead" style="font-weight: 300;">Experience the definition of luxury and comfort.</p>
        </div>
    </section>

    <section class="py-5 bg-white" id="about">
        <div class="container py-5 text-center">
            <h2 class="mb-4" style="letter-spacing: 2px;">THE <span>EXPERIENCE</span></h2>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <p class="text-muted">Terletak di jantung kota Jakarta, HOTEL HOREG menawarkan pengalaman menginap cerdas dan penuh gaya. Dilengkapi dengan WiFi kecepatan tinggi, Smart TV, dan Rooftop Sky Dining dengan pemandangan panorama kota yang indah.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light" id="rooms">
        <div class="container">
            <div class="rooms-section-title">
                <h6>ACCOMMODATION</h6>
                <h2>LUXURY ROOMS & SUITES</h2>
            </div>

            <div class="row">
                <?php if(empty($rooms)): ?>
                    <div class="col-12 text-center">
                        <div class="py-5">
                            <i class="fas fa-bed fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Maaf, saat ini tidak ada kamar yang tersedia.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach($rooms as $index => $room): ?>
                    <div class="col-lg-4 col-md-6 mb-5">
                        <div class="room-card">
                            <div class="room-image">
                                <?php 
                                // Gunakan gambar dari database jika ada, jika tidak gunakan gambar premium
                                if (!empty($room['image_url'])) {
                                    $img = $room['image_url'];
                                } else {
                                    $img = getRoomImage($room['type_name'], $index);
                                }
                                ?>
                                <img src="<?= $img ?>" alt="<?= htmlspecialchars($room['type_name']) ?>">
                                <div class="room-price">Rp <?= number_format($room['price_per_night'], 0, ',', '.') ?>/malam</div>
                                <div class="room-type-badge"><?= htmlspecialchars($room['type_name']) ?></div>
                            </div>
                            <div class="room-details">
                                <h5><?= htmlspecialchars($room['type_name']) ?></h5>
                                <p class="text-muted small mb-3"><?= htmlspecialchars(substr($room['description'], 0, 80)) ?>...</p>
                                
                                <div class="room-features">
                                    <div class="feature-item">
                                        <i class="fas fa-user-friends"></i>
                                        <span><?= $room['capacity'] ?> Orang</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-wifi"></i>
                                        <span>Free WiFi</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-tv"></i>
                                        <span>Smart TV</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-shower"></i>
                                        <span>Private Bath</span>
                                    </div>
                                </div>
                                
                                <a href="<?= isset($_SESSION['user_id']) ? 'role/Customer/booking.php?room='.$room['id'] : 'login.php' ?>" 
                                   class="btn-card-book">
                                   <i class="fas fa-calendar-check me-2"></i>
                                   <?= isset($_SESSION['user_id']) ? 'BOOK THIS ROOM' : 'LOGIN TO BOOK' ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <?php if(!empty($rooms)): ?>
            <div class="text-center mt-4">
                <a href="<?= isset($_SESSION['user_id']) ? 'role/Customer/rooms.php' : 'login.php' ?>" class="btn btn-outline-dark px-5 py-3" style="letter-spacing: 1px;">
                    <i class="fas fa-eye me-2"></i> VIEW ALL ROOMS
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="bg-dark py-5 text-white">
        <div class="container text-center">
            <h4 style="color: #c5a880; letter-spacing: 2px;">HOTEL HOREG</h4>
            <p class="small text-secondary mt-3">&copy; 2026 HOTEL HOREG Jakarta. All rights reserved.</p>
            <div class="mt-3">
                <a href="#" class="text-secondary mx-2"><i class="fab fa-instagram"></i></a>
                <a href="#" class="text-secondary mx-2"><i class="fab fa-facebook"></i></a>
                <a href="#" class="text-secondary mx-2"><i class="fab fa-twitter"></i></a>
                <a href="#" class="text-secondary mx-2"><i class="fab fa-tripadvisor"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Data gambar hotel untuk gallery
    const hotelImages = [
        {
            url: "https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop",
            category: "LOBBY",
            title: "Grand Lobby Entrance"
        },
        {
            url: "https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&auto=format&fit=crop",
            category: "SUITES",
            title: "Executive Suite"
        },
        {
            url: "https://images.unsplash.com/photo-1584132967334-10e028bd69f7?w=800&auto=format&fit=crop",
            category: "ROOMS",
            title: "Deluxe Room Interior"
        },
        {
            url: "https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=800&auto=format&fit=crop",
            category: "RESTAURANT",
            title: "Fine Dining Restaurant"
        },
        {
            url: "https://images.unsplash.com/photo-1540496905036-5937c10647cc?w=800&auto=format&fit=crop",
            category: "POOL",
            title: "Infinity Pool & Bar"
        },
        {
            url: "https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?w=800&auto=format&fit=crop",
            category: "SPA",
            title: "Wellness & Spa Center"
        },
        {
            url: "https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=800&auto=format&fit=crop",
            category: "VIEW",
            title: "City Skyline View"
        },
        {
            url: "https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=800&auto=format&fit=crop",
            category: "EVENT",
            title: "Conference Hall"
        },
        {
            url: "https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=800&auto=format&fit=crop",
            category: "EXTERIOR",
            title: "Hotel Building"
        },
        {
            url: "https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop",
            category: "BATHROOM",
            title: "Luxury Bathroom"
        },
        {
            url: "https://images.unsplash.com/photo-1496417263034-38ec4f0b665a?w=800&auto=format&fit=crop",
            category: "BEDROOM",
            title: "King Size Bed"
        },
        {
            url: "https://images.unsplash.com/photo-1439130490301-25e322d88054?w=800&auto=format&fit=crop",
            category: "LOUNGE",
            title: "Executive Lounge"
        }
    ];

    let galleryModal = null;
    let lightboxModal = null;

    function renderGallery() {
        const galleryGrid = document.getElementById('galleryGrid');
        if(!galleryGrid) return;
        
        galleryGrid.innerHTML = '';
        
        hotelImages.forEach((image, index) => {
            const col = document.createElement('div');
            col.className = 'col-md-4 col-sm-6';
            
            col.innerHTML = `
                <div class="gallery-item" onclick="openLightbox(${index})">
                    <img src="${image.url}" class="gallery-img" alt="${image.title}" loading="lazy">
                    <div class="gallery-overlay">
                        <div class="gallery-category">${image.category}</div>
                        <div class="gallery-title">${image.title}</div>
                    </div>
                </div>
            `;
            
            galleryGrid.appendChild(col);
        });
    }

    function openGallery() {
        renderGallery();
        
        // Clean up any existing modals
        cleanupModals();
        
        // Get modal element
        const galleryModalEl = document.getElementById('galleryModal');
        if (!galleryModalEl) return;
        
        // Create new modal instance
        galleryModal = new bootstrap.Modal(galleryModalEl, {
            backdrop: true,
            keyboard: true,
            focus: true
        });
        
        // Add event listener for when modal is hidden
        galleryModalEl.addEventListener('hidden.bs.modal', function() {
            cleanupModalState();
        });
        
        // Show the modal
        galleryModal.show();
        
        // Set focus to close button
        setTimeout(() => {
            const closeBtn = galleryModalEl.querySelector('[data-bs-dismiss="modal"]');
            if (closeBtn) closeBtn.focus();
        }, 100);
    }

    function closeGalleryModal() {
        if (galleryModal) {
            galleryModal.hide();
        }
        cleanupModalState();
    }

    function openLightbox(index) {
        if (galleryModal) {
            galleryModal.hide();
        }
        
        // Show lightbox after a short delay
        setTimeout(() => {
            showLightbox(index);
        }, 200);
    }

    function showLightbox(index) {
        const image = hotelImages[index];
        const lightboxImage = document.getElementById('lightboxImage');
        const lightboxCaption = document.getElementById('lightboxCaption');
        
        if(!lightboxImage || !lightboxCaption) return;
        
        lightboxImage.src = image.url;
        lightboxCaption.textContent = `${image.category} - ${image.title}`;
        
        // Clean up any existing modals
        cleanupModals();
        
        // Get lightbox modal element
        const lightboxModalEl = document.getElementById('lightboxModal');
        if (!lightboxModalEl) return;
        
        // Create new modal instance
        lightboxModal = new bootstrap.Modal(lightboxModalEl, {
            backdrop: true,
            keyboard: true,
            focus: true
        });
        
        // Add event listener for when modal is hidden
        lightboxModalEl.addEventListener('hidden.bs.modal', function() {
            cleanupModalState();
            // Reopen gallery after lightbox closes
            setTimeout(() => {
                openGallery();
            }, 200);
        });
        
        // Show the modal
        lightboxModal.show();
        
        // Set focus to close button
        setTimeout(() => {
            const closeBtn = lightboxModalEl.querySelector('.lightbox-close');
            if (closeBtn) closeBtn.focus();
        }, 100);
    }

    function closeLightboxModal() {
        if (lightboxModal) {
            lightboxModal.hide();
        }
        cleanupModalState();
    }

    function cleanupModals() {
        // Remove any existing modal backdrops
        const backdrops = document.querySelectorAll('.modal-backdrop');
        backdrops.forEach(backdrop => backdrop.remove());
        
        // Remove modal-open class from body
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
    }

    function cleanupModalState() {
        // Reset body styles
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        document.body.classList.remove('modal-open');
        
        // Remove modal backdrops
        cleanupModals();
    }

    // Event listener for ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (lightboxModal) {
                closeLightboxModal();
            } else if (galleryModal) {
                closeGalleryModal();
            }
        }
    });

    // Event listener for clicks outside modal (on backdrop)
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal-backdrop')) {
            if (lightboxModal) {
                closeLightboxModal();
            } else if (galleryModal) {
                closeGalleryModal();
            }
        }
    });

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        // Set up gallery menu item
        const galleryMenuItems = document.querySelectorAll('.nav-menu a');
        galleryMenuItems.forEach(item => {
            if(item.textContent.trim() === 'GALLERY') {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    openGallery();
                });
            }
        });
        
        // Prevent body scroll when modals are open
        const galleryModalEl = document.getElementById('galleryModal');
        const lightboxModalEl = document.getElementById('lightboxModal');
        
        if (galleryModalEl) {
            galleryModalEl.addEventListener('show.bs.modal', function() {
                document.body.style.overflow = 'hidden';
            });
        }
        
        if (lightboxModalEl) {
            lightboxModalEl.addEventListener('show.bs.modal', function() {
                document.body.style.overflow = 'hidden';
            });
        }
        
        // Add hover effect for room cards
        const roomCards = document.querySelectorAll('.room-card');
        roomCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.zIndex = '10';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.zIndex = '';
            });
        });
    });
    </script>
</body>
</html>
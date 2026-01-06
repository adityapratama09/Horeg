    <?php
    session_start();
    require_once(__DIR__ . '/../../koneksi.php');

    // Ambil ID kamar dari parameter URL
    $room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;
    $check_in = isset($_GET['check_in']) ? $_GET['check_in'] : date('Y-m-d');
    $check_out = isset($_GET['check_out']) ? $_GET['check_out'] : date('Y-m-d', strtotime('+1 day'));

    // Validasi tanggal
    if ($check_out <= $check_in) {
        $check_out = date('Y-m-d', strtotime($check_in . ' +1 day'));
    }

    // Hitung jumlah malam
    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $nights = $date1->diff($date2)->days;

    if (!$room_id) {
        header('Location: rooms.php');
        exit();
    }

    // Ambil detail kamar dan opsi
    try {
        $sql = "
            SELECT r.*, 
                rt.type_name, 
                rt.description,
                rt.price_per_night,
                rt.capacity,
                rt.room_size,
                rt.bed_type,
                rt.amenities,
                rt.image_url,
                rt.rating
            FROM rooms r 
            JOIN room_types rt ON r.room_type_id = rt.id 
            WHERE r.id = :room_id
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':room_id' => $room_id]);
        $room = $stmt->fetch();
        
        if (!$room) {
            header('Location: rooms.php');
            exit();
        }
        
        // Data opsi kamar (hardcoded contoh, bisa dari database)
        $room_options = [
            [
                'id' => 1,
                'title' => 'Room Only',
                'description' => 'Basic room without additional services',
                'features' => [
                    'Non-refundable',
                    'Non-reschedulable',
                    'Without Breakfast'
                ],
                'payment_option' => 'Pay now',
                'price_per_night' => 777635,
                'includes_taxes' => true,
                'breakfast_included' => false,
                'refundable' => false,
                'reschedulable' => false
            ],
            [
                'id' => 2,
                'title' => 'Room with Breakfast',
                'description' => 'Room with complimentary breakfast',
                'features' => [
                    'Non-refundable',
                    'Include Breakfast',
                    'Non-reschedulable'
                ],
                'payment_option' => 'Pay now',
                'price_per_night' => 921475,
                'includes_taxes' => true,
                'breakfast_included' => true,
                'refundable' => false,
                'reschedulable' => false
            ],
            [
                'id' => 3,
                'title' => 'Flexible Rate',
                'description' => 'Room with flexible cancellation policy',
                'features' => [
                    'Free Cancellation (24 hours)',
                    'Include Breakfast',
                    'Reschedulable'
                ],
                'payment_option' => 'Pay at hotel',
                'price_per_night' => 1050000,
                'includes_taxes' => true,
                'breakfast_included' => true,
                'refundable' => true,
                'reschedulable' => true
            ]
        ];
        
    } catch(Exception $e) {
        die("Error: " . $e->getMessage());
    }

    // Jika form disubmit
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_option'])) {
        $selected_option_id = $_POST['option_id'];
        
        // Redirect ke booking page dengan opsi yang dipilih
        header("Location: booking.php?room_id=$room_id&check_in=$check_in&check_out=$check_out&option=$selected_option_id");
        exit();
    }
    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pilih Opsi Kamar - HoReg Hotel</title>
        
        <!-- Bootstrap CSS -->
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
                --success: #28a745;
                --danger: #dc3545;
                --warning: #ffc107;
            }
            
            body {
                font-family: 'Poppins', sans-serif;
                background-color: #f9f9f9;
                padding-top: 80px;
            }
            
            h1, h2, h3, h4, h5, .logo {
                font-family: 'Playfair Display', serif;
                font-weight: 700;
            }
            
            .navbar {
                background: rgba(26, 26, 26, 0.95) !important;
                backdrop-filter: blur(10px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            }
            
            .page-header {
                background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
                color: white;
                padding: 50px 0;
                margin-bottom: 40px;
            }
            
            .room-options-container {
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .room-info-card {
                background: white;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.08);
                padding: 30px;
                margin-bottom: 30px;
            }
            
            .room-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 25px;
                padding-bottom: 20px;
                border-bottom: 2px solid #f0f0f0;
            }
            
            .room-image {
                width: 300px;
                height: 200px;
                border-radius: 10px;
                overflow: hidden;
                flex-shrink: 0;
            }
            
            .room-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            
            .room-details {
                flex: 1;
                margin-left: 30px;
            }
            
            .room-title {
                font-size: 1.8rem;
                color: var(--dark);
                margin-bottom: 10px;
            }
            
            .room-meta {
                display: flex;
                gap: 20px;
                margin-bottom: 15px;
            }
            
            .meta-item {
                display: flex;
                align-items: center;
                color: #666;
                font-size: 0.9rem;
            }
            
            .meta-item i {
                margin-right: 8px;
                color: var(--primary);
            }
            
            .room-rating {
                background: var(--warning);
                color: white;
                padding: 5px 10px;
                border-radius: 5px;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
            }
            
            /* OPTION CARDS */
            .option-cards {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
                gap: 25px;
                margin-top: 20px;
            }
            
            .option-card {
                background: white;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 8px 25px rgba(0,0,0,0.08);
                border: 2px solid #e9ecef;
                transition: all 0.3s ease;
                position: relative;
            }
            
            .option-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 35px rgba(0,0,0,0.12);
                border-color: var(--primary);
            }
            
            .option-card.selected {
                border-color: var(--primary);
                box-shadow: 0 0 0 3px rgba(184, 134, 11, 0.2);
            }
            
            .option-header {
                padding: 20px;
                background: #f8f9fa;
                border-bottom: 1px solid #e9ecef;
            }
            
            .option-title {
                font-size: 1.3rem;
                color: var(--dark);
                margin-bottom: 8px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .option-badge {
                background: var(--primary);
                color: white;
                padding: 4px 10px;
                border-radius: 20px;
                font-size: 0.8rem;
                font-weight: 600;
            }
            
            .option-description {
                color: #666;
                font-size: 0.9rem;
                margin-bottom: 15px;
            }
            
            .option-features {
                padding: 20px;
            }
            
            .feature-list {
                list-style: none;
                padding: 0;
                margin: 0 0 20px 0;
            }
            
            .feature-item {
                display: flex;
                align-items: center;
                margin-bottom: 10px;
                padding: 8px 0;
            }
            
            .feature-icon {
                width: 24px;
                height: 24px;
                border-radius: 50%;
                background: #e8f5e9;
                color: var(--success);
                display: flex;
                align-items: center;
                justify-content: center;
                margin-right: 12px;
                flex-shrink: 0;
            }
            
            .feature-icon.warning {
                background: #fff3e0;
                color: var(--warning);
            }
            
            .feature-icon.danger {
                background: #ffebee;
                color: var(--danger);
            }
            
            .feature-text {
                color: #555;
                font-size: 0.95rem;
            }
            
            .payment-option {
                display: flex;
                align-items: center;
                padding: 12px 15px;
                background: #f8f9fa;
                border-radius: 8px;
                margin-top: 15px;
            }
            
            .payment-icon {
                color: var(--primary);
                font-size: 1.2rem;
                margin-right: 10px;
            }
            
            .payment-text {
                font-weight: 600;
                color: var(--dark);
            }
            
            .option-price {
                padding: 20px;
                background: #f8f9fa;
                border-top: 1px solid #e9ecef;
            }
            
            .price-label {
                font-size: 0.9rem;
                color: #666;
                margin-bottom: 5px;
            }
            
            .price-amount {
                font-size: 1.8rem;
                font-weight: 700;
                color: var(--dark);
                margin-bottom: 5px;
            }
            
            .price-note {
                font-size: 0.85rem;
                color: #28a745;
                display: flex;
                align-items: center;
            }
            
            .price-note i {
                margin-right: 5px;
            }
            
            .total-price {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 15px;
                border-radius: 10px;
                margin-top: 15px;
                text-align: center;
            }
            
            .total-label {
                font-size: 0.9rem;
                opacity: 0.9;
                margin-bottom: 5px;
            }
            
            .total-amount {
                font-size: 1.5rem;
                font-weight: 700;
            }
            
            .select-button {
                width: 100%;
                padding: 15px;
                background: var(--primary);
                color: white;
                border: none;
                border-radius: 8px;
                font-weight: 600;
                font-size: 1.1rem;
                cursor: pointer;
                transition: all 0.3s ease;
                margin-top: 15px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .select-button:hover {
                background: #a0780a;
                transform: translateY(-2px);
            }
            
            .select-button.selected {
                background: var(--success);
            }
            
            .select-button i {
                margin-right: 10px;
            }
            
            .booking-summary {
                background: white;
                border-radius: 15px;
                padding: 25px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.08);
                margin-top: 30px;
                position: sticky;
                top: 100px;
            }
            
            .summary-header {
                color: var(--primary);
                margin-bottom: 20px;
                padding-bottom: 10px;
                border-bottom: 2px solid #eee;
            }
            
            .summary-item {
                display: flex;
                justify-content: space-between;
                margin-bottom: 12px;
                padding-bottom: 12px;
                border-bottom: 1px dashed #eee;
            }
            
            .summary-item.total {
                border-bottom: 2px solid var(--primary);
                font-weight: 600;
                font-size: 1.1rem;
                margin-top: 10px;
                padding-top: 10px;
            }
            
            .no-option-selected {
                text-align: center;
                padding: 40px 20px;
                background: #f8f9fa;
                border-radius: 10px;
                color: #666;
            }
            
            /* RESPONSIVE */
            @media (max-width: 992px) {
                .room-header {
                    flex-direction: column;
                }
                
                .room-image {
                    width: 100%;
                    height: 250px;
                    margin-bottom: 20px;
                }
                
                .room-details {
                    margin-left: 0;
                }
                
                .option-cards {
                    grid-template-columns: 1fr;
                }
            }
            
            @media (max-width: 768px) {
                .room-meta {
                    flex-wrap: wrap;
                    gap: 10px;
                }
                
                .booking-summary {
                    position: static;
                    margin-top: 30px;
                }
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
                        <li class="nav-item"><a class="nav-link" href="rooms.php">Kamar</a></li>
                        <li class="nav-item"><a class="nav-link active" href="check-availability.php">Cek Ketersediaan</a></li>
                        <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item"><a class="nav-link" href="my-bookings.php">Pesanan Saya</a></li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-2"></i>
                                <span>Akun</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="my-bookings.php">
                                    <i class="bi bi-calendar-check me-2"></i> Pesanan Saya
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </a></li>
                            </ul>
                        </li>
                        <?php else: ?>
                        <li class="nav-item">
                            <a href="login.php" class="btn btn-outline-warning ms-2">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Masuk
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- PAGE HEADER -->
        <section class="page-header">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h1 class="mb-3">Pilih Opsi Kamar</h1>
                        <p class="lead mb-0">Pilih paket yang sesuai dengan kebutuhan Anda</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="text-light">
                            <div class="mb-2">
                                <i class="bi bi-calendar-check me-2"></i>
                                <?php echo date('d F Y', strtotime($check_in)); ?>
                            </div>
                            <div>
                                <i class="bi bi-calendar-x me-2"></i>
                                <?php echo date('d F Y', strtotime($check_out)); ?>
                                <span class="ms-3">(<?php echo $nights; ?> malam)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- MAIN CONTENT -->
        <div class="container room-options-container">
            <form method="POST" id="optionForm">
                <input type="hidden" name="option_id" id="selectedOptionId">
                
                <div class="row">
                    <!-- LEFT COLUMN: Room Options -->
                    <div class="col-lg-8">
                        <!-- Room Information -->
                        <div class="room-info-card">
                            <div class="room-header">
                                <div class="room-image">
                                    <img src="<?php echo $room['image_url'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=400&h=300&fit=crop'; ?>" 
                                        alt="<?php echo $room['type_name']; ?>">
                                </div>
                                <div class="room-details">
                                    <h2 class="room-title"><?php echo $room['type_name']; ?></h2>
                                    
                                    <div class="room-meta">
                                        <div class="meta-item">
                                            <i class="bi bi-people"></i>
                                            <span>Kapasitas: <?php echo $room['capacity']; ?> orang</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="bi bi-arrows-fullscreen"></i>
                                            <span>Luas: <?php echo $room['room_size']; ?>m²</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="bi bi-bed"></i>
                                            <span><?php echo $room['bed_type']; ?></span>
                                        </div>
                                        <div class="room-rating">
                                            <i class="bi bi-star-fill me-1"></i>
                                            <?php echo number_format($room['rating'], 1); ?>
                                        </div>
                                    </div>
                                    
                                    <p class="mb-0"><?php echo substr($room['description'], 0, 150); ?>...</p>
                                </div>
                            </div>
                            
                            <h4 class="mb-4">Pilih Paket Kamar</h4>
                            
                            <div class="option-cards">
                                <?php foreach($room_options as $index => $option): ?>
                                <div class="option-card" data-option-id="<?php echo $option['id']; ?>">
                                    <div class="option-header">
                                        <div class="option-title">
                                            <span><?php echo $option['title']; ?></span>
                                            <?php if($index === 0): ?>
                                            <span class="option-badge">Paling Populer</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="option-description">
                                            <?php echo $option['description']; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="option-features">
                                        <h6 class="mb-3">Rate Details</h6>
                                        
                                        <ul class="feature-list">
                                            <?php foreach($option['features'] as $feature): 
                                                $icon_class = 'success';
                                                $icon = 'bi-check-circle';
                                                
                                                if (strpos($feature, 'Non-refundable') !== false) {
                                                    $icon_class = 'danger';
                                                    $icon = 'bi-x-circle';
                                                } elseif (strpos($feature, 'Non-reschedulable') !== false) {
                                                    $icon_class = 'warning';
                                                    $icon = 'bi-exclamation-circle';
                                                }
                                            ?>
                                            <li class="feature-item">
                                                <div class="feature-icon <?php echo $icon_class; ?>">
                                                    <i class="bi <?php echo $icon; ?>"></i>
                                                </div>
                                                <span class="feature-text"><?php echo $feature; ?></span>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                        
                                        <div class="payment-option">
                                            <i class="bi bi-credit-card payment-icon"></i>
                                            <span class="payment-text"><?php echo $option['payment_option']; ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="option-price">
                                        <div class="price-label">Price for 1 night</div>
                                        <div class="price-amount">
                                            IDR <?php echo number_format($option['price_per_night'], 0, ',', '.'); ?>
                                        </div>
                                        <div class="price-note">
                                            <i class="bi bi-check-circle"></i>
                                            Includes Taxes & Fees
                                        </div>
                                        
                                        <div class="total-price">
                                            <div class="total-label">Total untuk <?php echo $nights; ?> malam</div>
                                            <div class="total-amount">
                                                IDR <?php echo number_format($option['price_per_night'] * $nights, 0, ',', '.'); ?>
                                            </div>
                                        </div>
                                        
                                        <button type="button" class="select-button" data-option-id="<?php echo $option['id']; ?>">
                                            <i class="bi bi-check-lg"></i> Select
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Booking Summary -->
                    <div class="col-lg-4">
                        <div class="booking-summary">
                            <h4 class="summary-header"><i class="bi bi-receipt me-2"></i> Ringkasan Booking</h4>
                            
                            <div class="summary-item">
                                <span>Kamar</span>
                                <span><?php echo $room['type_name']; ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Check-in</span>
                                <span><?php echo date('d M Y', strtotime($check_in)); ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Check-out</span>
                                <span><?php echo date('d M Y', strtotime($check_out)); ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Durasi</span>
                                <span><?php echo $nights; ?> malam</span>
                            </div>
                            
                            <div id="selectedOptionSummary" class="no-option-selected">
                                <i class="bi bi-mouse display-4 text-muted mb-3"></i>
                                <p>Pilih salah satu opsi kamar di sebelah kiri</p>
                            </div>
                            
                            <div class="summary-item" id="optionPriceSummary" style="display: none;">
                                <span>Harga per malam</span>
                                <span id="pricePerNight">-</span>
                            </div>
                            
                            <div class="summary-item total" id="totalPriceSummary" style="display: none;">
                                <span>Total Pembayaran</span>
                                <span id="totalPrice">-</span>
                            </div>
                            
                            <button type="submit" name="select_option" id="continueButton" 
                                    class="btn btn-primary w-100 py-3 mt-3" disabled>
                                <i class="bi bi-arrow-right me-2"></i> Lanjutkan ke Pembayaran
                            </button>
                            
                            <div class="mt-3 text-center">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Anda dapat membatalkan atau mengubah pemesanan sesuai ketentuan yang berlaku
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- FOOTER -->
        <footer class="bg-dark text-white py-4 mt-5">
            <div class="container">
                <div class="row">
                    <div class="col-md-6">
                        <a class="navbar-brand logo mb-3 d-inline-block" href="index.php">
                            <i class="bi bi-building me-2"></i>
                            <span class="text-warning">HoReg</span>Hotel
                        </a>
                        <p class="text-light mb-0">
                            &copy; 2024 HoReg Hotel. Semua hak dilindungi.
                        </p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-0">
                            <i class="bi bi-telephone text-warning me-2"></i>+62 21 1234 5678
                            <i class="bi bi-envelope text-warning ms-3 me-2"></i>info@horeghotel.com
                        </p>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const optionCards = document.querySelectorAll('.option-card');
                const selectButtons = document.querySelectorAll('.select-button');
                const selectedOptionIdInput = document.getElementById('selectedOptionId');
                const continueButton = document.getElementById('continueButton');
                const selectedOptionSummary = document.getElementById('selectedOptionSummary');
                const optionPriceSummary = document.getElementById('optionPriceSummary');
                const totalPriceSummary = document.getElementById('totalPriceSummary');
                const pricePerNightSpan = document.getElementById('pricePerNight');
                const totalPriceSpan = document.getElementById('totalPrice');
                
                const nights = <?php echo $nights; ?>;
                let selectedOption = null;
                
                // Data opsi dari PHP (dikonversi ke JavaScript)
                const roomOptions = <?php echo json_encode($room_options); ?>;
                
                // Fungsi untuk format currency
                function formatCurrency(amount) {
                    return 'IDR ' + amount.toLocaleString('id-ID');
                }
                
                // Fungsi untuk memilih opsi
                function selectOption(optionId) {
                    // Reset semua card
                    optionCards.forEach(card => {
                        card.classList.remove('selected');
                    });
                    
                    // Reset semua button
                    selectButtons.forEach(button => {
                        button.classList.remove('selected');
                        button.innerHTML = '<i class="bi bi-check-lg"></i> Select';
                    });
                    
                    // Temukan card dan button yang dipilih
                    const selectedCard = document.querySelector(`.option-card[data-option-id="${optionId}"]`);
                    const selectedButton = selectedCard.querySelector('.select-button');
                    
                    // Tambah class selected
                    selectedCard.classList.add('selected');
                    selectedButton.classList.add('selected');
                    selectedButton.innerHTML = '<i class="bi bi-check-circle-fill"></i> Selected';
                    
                    // Update input hidden
                    selectedOptionIdInput.value = optionId;
                    
                    // Enable continue button
                    continueButton.disabled = false;
                    continueButton.classList.remove('btn-secondary');
                    continueButton.classList.add('btn-primary');
                    
                    // Temukan data opsi
                    const optionData = roomOptions.find(opt => opt.id == optionId);
                    if (optionData) {
                        selectedOption = optionData;
                        
                        // Update summary
                        selectedOptionSummary.style.display = 'none';
                        optionPriceSummary.style.display = 'flex';
                        totalPriceSummary.style.display = 'flex';
                        
                        pricePerNightSpan.textContent = formatCurrency(optionData.price_per_night);
                        
                        const totalPrice = optionData.price_per_night * nights;
                        totalPriceSpan.textContent = formatCurrency(totalPrice);
                    }
                }
                
                // Event listener untuk card
                optionCards.forEach(card => {
                    card.addEventListener('click', function(e) {
                        if (!e.target.classList.contains('select-button')) {
                            const optionId = this.getAttribute('data-option-id');
                            selectOption(optionId);
                        }
                    });
                });
                
                // Event listener untuk button select
                selectButtons.forEach(button => {
                    button.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const optionId = this.getAttribute('data-option-id');
                        selectOption(optionId);
                    });
                });
                
                // Pilih opsi pertama secara default
                if (roomOptions.length > 0) {
                    selectOption(roomOptions[0].id);
                }
                
                // Form validation
                document.getElementById('optionForm').addEventListener('submit', function(e) {
                    if (!selectedOptionIdInput.value) {
                        e.preventDefault();
                        alert('Silakan pilih opsi kamar terlebih dahulu!');
                        return false;
                    }
                    return true;
                });
            });
        </script>
    </body>
    </html>
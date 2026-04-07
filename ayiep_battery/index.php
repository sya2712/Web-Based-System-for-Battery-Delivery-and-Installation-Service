<?php

// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Dapatkan beberapa bateri untuk ditunjuk dekat homepage
$conn = connectDB();
$popular_batteries = $conn->query("SELECT * FROM batteries ORDER BY RAND() LIMIT 4");

// Get reviews data
$reviews_query = $conn->query("
    SELECT f.*, u.full_name 
    FROM feedback f
    JOIN users u ON f.user_id = u.user_id
    ORDER BY f.created_at DESC 
    LIMIT 6
");

// Kira jumlah feedback dan average rating
$stats_query = $conn->query("
    SELECT 
        COUNT(*) as total_reviews,
        AVG(rating) as avg_rating
    FROM feedback
");
$stats = $stats_query->fetch_assoc();
$total_reviews = $stats['total_reviews'] ?? 0;
$avg_rating = round($stats['avg_rating'] ?? 0, 1);

// Get user's completed bookings for feedback modal (if logged in)
$user_bookings = null;
if(isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    $user_bookings = $conn->query("
        SELECT booking_id, booking_no, booking_date 
        FROM bookings 
        WHERE user_id = $user_id 
        AND booking_status = 'completed'
        AND booking_id NOT IN (SELECT booking_id FROM feedback WHERE user_id = $user_id)
        ORDER BY booking_date DESC
    ");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayiep Battery - Delivery & Installation</title>
    
    <!-- Tailwind CSS - saya guna untuk design cepat -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome untuk icon-icon cantik -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts - Inter font yang saya suka -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Font utama saya set Inter */
        body { font-family: 'Inter', sans-serif; }
        
        /* Smooth scroll untuk anchor links */
        html {
            scroll-behavior: smooth;
        }
        
        /* Animation untuk messages */
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .message-toast {
            animation: slideIn 0.3s ease-out;
        }
        
        /* ===== NOTIFICATION STYLES ===== */
        .notification-bell {
            position: relative;
        }
        
        #notificationPanel {
            transition: all 0.3s ease;
        }
        
        .notification-item {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .notification-item:hover {
            background: #f3f4f6;
        }
        
        .notification-item.unread {
            background: #eff6ff;
            border-left: 3px solid #FFB347;
        }
        
        .notification-message {
            font-size: 14px;
            color: #1f2937;
        }
        
        .notification-time {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 5px;
        }
        
        .notification-empty {
            padding: 20px;
            text-align: center;
            color: #9ca3af;
        }
        
        /* Toast notification */
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #333;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            z-index: 1001;
            animation: slideIn 0.3s ease-out;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body class="bg-gray-50">

    <!-- ===== DISPLAY SUCCESS/ERROR MESSAGES ===== -->
    <?php if(isset($_SESSION['success'])): ?>
        <div class="fixed top-24 right-4 z-50 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg message-toast">
            <i class="fas fa-check-circle mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
        <script>
            setTimeout(function() {
                let msg = document.querySelector('.fixed.top-24.right-4');
                if(msg) msg.style.display = 'none';
            }, 3000);
        </script>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="fixed top-24 right-4 z-50 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg message-toast">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
        <script>
            setTimeout(function() {
                let msg = document.querySelector('.fixed.top-24.right-4');
                if(msg) msg.style.display = 'none';
            }, 5000);
        </script>
    <?php endif; ?>

    <!-- ===== NAVBAR ===== -->
    <!-- Saya buat navbar sticky dengan background biru gelap -->
    <nav class="bg-[#0B1E33] text-white py-4 sticky top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <!-- Logo dengan warna oren untuk span -->
            <a href="index.php" class="text-2xl font-bold">Ayiep<span class="text-[#FFB347]">Battery</span></a>
            
            <!-- Menu navigation - dengan notifikasi -->
            <ul class="flex space-x-8 items-center">
                <li><a href="index.php" class="hover:text-[#FFB347] transition">Home</a></li>
                <li><a href="batteries.php" class="hover:text-[#FFB347] transition">Bateri</a></li>
                
                <!-- Kalau user dah login, tunjuk menu berbeza -->
                <?php if(isLoggedIn()): ?>
                    <li><a href="my_bookings.php" class="hover:text-[#FFB347] transition">Tempahan Saya</a></li>
                    
                    <!-- ICON NOTIFIKASI - TAMBAH NI -->
                    <li class="relative">
                        <div class="notification-bell cursor-pointer" onclick="toggleNotification()">
                            <i class="fas fa-bell text-2xl hover:text-[#FFB347] transition"></i>
                            <span id="notifCount" class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">0</span>
                        </div>
                    </li>
                    
                    <li><a href="logout.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="hover:text-[#FFB347] transition">Login</a></li>
                    <li><a href="register.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- ===== PANEL NOTIFIKASI ===== -->
    <div id="notificationPanel" class="fixed top-20 right-4 w-80 bg-white rounded-lg shadow-xl z-50 hidden border border-gray-200">
        <div class="bg-[#0B1E33] text-white p-3 rounded-t-lg">
            <h3 class="font-bold"><i class="fas fa-bell mr-2"></i> Notification</h3>
        </div>
        <div id="notificationList" class="max-h-96 overflow-y-auto">
            <div class="p-4 text-center text-gray-500">Loading...</div>
        </div>
    </div>

    <!-- ===== HERO SECTION ===== -->
    <section class="bg-gradient-to-r from-[#0B1E33] to-[#1C3B5F] text-white py-20">
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-5xl font-bold mb-6">Bateri Kereta <span class="text-[#FFB347]"> Habis ?</span></h1>
            <p class="text-xl max-w-2xl mx-auto">Kita hantar dan install terus dekat rumah anda. Area KL & Selangor je. Cash on Delivery - bayar bila dah siap!</p>
        </div>
    </section>

    <!-- ===== FEATURES SECTION ===== -->
    <!-- Saya letak 4 features utama servis kami -->
    <section class="py-20">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#0B1E33] mb-4">Kenapa Pilih Ayiep Battery?</h2>
                <p class="text-gray-600 text-lg">Kami bagi servis yang cepat, mudah dan trusted</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Feature 1: Hantar Cepat -->
                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-xl transition text-center">
                    <div class="bg-[#0B1E33] w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-truck text-3xl text-[#FFB347]"></i>
                    </div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Hantar Cepat</h3>
                    <p class="text-gray-600">Dalam masa 1-2 jam lepas booking, kami sampai. Area KL & Selangor je.</p>
                </div>
                
                <!-- Feature 2: Install Percuma -->
                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-xl transition text-center">
                    <div class="bg-[#0B1E33] w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-tools text-3xl text-[#FFB347]"></i>
                    </div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Install Percuma</h3>
                    <p class="text-gray-600">Tak payah pening, kami tolong install kan. Free je untuk semua tempahan.</p>
                </div>
                
                <!-- Feature 3: Cash on Delivery -->
                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-xl transition text-center">
                    <div class="bg-[#0B1E33] w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-hand-holding-usd text-3xl text-[#FFB347]"></i>
                    </div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Cash on Delivery</h3>
                    <p class="text-gray-600">Bayar bila bateri dah sampai dan puas hati. Senang, kan?</p>
                </div>
                
                <!-- Feature 4: Bateri Original -->
                <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-xl transition text-center">
                    <div class="bg-[#0B1E33] w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-shield-alt text-3xl text-[#FFB347]"></i>
                    </div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Bateri Original</h3>
                    <p class="text-gray-600">Semua bateri yang kami jual adalah dry cell original dengan warranty.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== CUSTOMER REVIEWS ===== -->
    <section id="reviews" class="py-20 bg-gray-100">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#0B1E33] mb-4">Apa Kata Pelanggan?</h2>
                <p class="text-gray-600 text-lg">Lebih 1,000+ pelanggan puas hati dengan servis kami</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php if($reviews_query && $reviews_query->num_rows > 0): ?>
                    <?php while($review = $reviews_query->fetch_assoc()): ?>
                        <div class="bg-white p-8 rounded-2xl shadow-lg hover:shadow-xl transition transform hover:-translate-y-1">
                            <div class="flex items-center mb-4">
                                <div class="w-12 h-12 bg-[#FFB347] rounded-full flex items-center justify-center text-white font-bold text-xl">
                                    <?php echo strtoupper(substr($review['full_name'], 0, 1)); ?>
                                </div>
                                <div class="ml-4">
                                    <h4 class="font-bold text-[#0B1E33]"><?php echo htmlspecialchars($review['full_name']); ?></h4>
                                    <div class="flex text-[#FFB347]">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <?php if($i <= $review['rating']): ?>
                                                <i class="fas fa-star text-sm"></i>
                                            <?php else: ?>
                                                <i class="far fa-star text-sm"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <p class="text-gray-600 italic">"<?php echo htmlspecialchars($review['comment']); ?>"</p>
                            <p class="text-sm text-gray-400 mt-4">
                                - <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                            </p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Jika belum ada feedback, tunjuk sample -->
                    <div class="col-span-3 text-center py-12">
                        <i class="fas fa-comment-dots text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg">Belum ada feedback lagi. Jadilah yang pertama!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Rating ringkasan -->
            <div class="mt-12 text-center">
                <div class="inline-block bg-white px-8 py-4 rounded-full shadow-md">
                    <div class="flex items-center gap-4">
                        <div class="flex text-[#FFB347] text-2xl">
                            <?php if($total_reviews > 0): ?>
                                <?php 
                                $full_stars = floor($avg_rating);
                                $half_star = ($avg_rating - $full_stars) >= 0.5;
                                for($i = 1; $i <= 5; $i++): 
                                    if($i <= $full_stars): 
                                ?>
                                    <i class="fas fa-star"></i>
                                <?php elseif($half_star && $i == $full_stars + 1): ?>
                                    <i class="fas fa-star-half-alt"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; endfor; ?>
                            <?php else: ?>
                                <i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="font-bold text-2xl text-[#0B1E33]"><?php echo $avg_rating ?: '0'; ?></span>
                            <span class="text-gray-500">/5 (<?php echo $total_reviews; ?> ulasan)</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Button untuk tambah feedback (hanya untuk user yang login) -->
            <div class="text-center mt-8">
                <?php if(isLoggedIn()): ?>
                    <button onclick="openFeedbackModal()" class="bg-[#FFB347] text-[#0B1E33] px-6 py-3 rounded-full font-semibold hover:bg-[#FFA726] transition inline-flex items-center gap-2">
                        <i class="fas fa-pen"></i> Beri Feedback
                    </button>
                <?php else: ?>
                    <a href="login.php" class="inline-block bg-gray-200 text-gray-600 px-6 py-3 rounded-full font-semibold hover:bg-gray-300 transition inline-flex items-center gap-2">
                        <i class="fas fa-lock"></i> Login untuk beri feedback
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ===== CARA BOOKING ===== -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#0B1E33] mb-4">Cara Nak Booking</h2>
                <p class="text-gray-600 text-lg">Senang je, 3 step je</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Step 1 -->
                <div class="text-center">
                    <div class="bg-[#FFB347] w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold text-[#0B1E33]">1</div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Pilih Bateri</h3>
                    <p class="text-gray-600">Tengok senarai bateri, pilih yang sesuai dengan kereta anda.</p>
                </div>
                
                <!-- Step 2 -->
                <div class="text-center">
                    <div class="bg-[#FFB347] w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold text-[#0B1E33]">2</div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Isi Form Booking</h3>
                    <p class="text-gray-600">Masukkan tarikh, masa, lokasi and detail kereta.</p>
                </div>
                
                <!-- Step 3 -->
                <div class="text-center">
                    <div class="bg-[#FFB347] w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold text-[#0B1E33]">3</div>
                    <h3 class="text-xl font-bold text-[#0B1E33] mb-3">Tunggu Kami Sampai</h3>
                    <p class="text-gray-600">Dapat confirmation, kami datang install, lepas tu bayar.</p>
                </div>
            </div>
            
            <!-- CTA Button -->
            <div class="text-center mt-12">
                <a href="batteries.php" class="inline-block bg-[#0B1E33] text-white px-8 py-4 rounded-full font-semibold hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-shopping-cart mr-2"></i> Booking Sekarang
                </a>
            </div>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <!-- Saya buat footer dengan info ringkas -->
    <footer class="bg-[#0B1E33] text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
                <!-- About -->
                <div>
                    <h3 class="text-xl font-bold mb-4">Ayiep<span class="text-[#FFB347]">Battery</span></h3>
                    <p class="text-gray-400">Servis hantar dan install bateri kereta area KL & Selangor. Cash on Delivery, bayar bila puas hati.</p>
                </div>
                
                <!-- Contact -->
                <div>
                    <h4 class="font-bold mb-4 text-[#FFB347]">Hubungi Kami</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><i class="fas fa-phone w-6"></i> +60 11-6281 2424</li>
                        <li><i class="fas fa-envelope w-6"></i> arelif569@gmail.com</li>
                        <li><i class="fas fa-map-marker-alt w-6"></i> Servis Area: KL & Selangor</li>
                    </ul>
                </div>
                
                <!-- Social Media -->
                <div>
                    <h4 class="font-bold mb-4 text-[#FFB347]">Ikuti Kami</h4>
                    <div class="flex space-x-4">
                        <!-- TikTok -->
                        <a href="https://www.tiktok.com/@ayiepcarbattery" target="_blank" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-[#FFB347] transition">
                            <i class="fab fa-tiktok"></i>
                        </a>
                        
                        <!-- WhatsApp -->
                        <a href="https://wa.me/601162812424" target="_blank" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-[#FFB347] transition">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                    <p class="text-gray-400 text-sm mt-2">Follow kami untuk info terkini!</p>
                </div>
            </div>
            
            <!-- Copyright -->
            <div class="border-t border-gray-700 pt-8 text-center text-gray-400">
                <p>&copy; 2026 Ayiep Battery. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- ===== FEEDBACK MODAL ===== -->
    <div id="feedbackModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full mx-4 shadow-2xl">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-[#0B1E33]">Beri Feedback</h3>
                <button onclick="closeFeedbackModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <form action="submit_feedback.php" method="POST">
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Rating</label>
                    <div class="flex gap-2 text-3xl text-gray-300" id="starRating">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="far fa-star cursor-pointer hover:text-[#FFB347] transition transform hover:scale-110" data-rating="<?php echo $i; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingValue" required>
                    <p class="text-xs text-gray-500 mt-1">*Klik pada bintang untuk rating</p>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Pilih Tempahan (Booking)</label>
                    <select name="booking_id" class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-[#FFB347] focus:ring-2 focus:ring-[#FFB347] focus:ring-opacity-20" required>
                        <option value="">Pilih tempahan yang ingin diberi feedback</option>
                        <?php if($user_bookings && $user_bookings->num_rows > 0): ?>
                            <?php while($booking = $user_bookings->fetch_assoc()): ?>
                                <option value="<?php echo $booking['booking_id']; ?>">
                                    Tempahan #<?php echo $booking['booking_no']; ?> - <?php echo date('d M Y', strtotime($booking['booking_date'])); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>Tiada tempahan selesai untuk diberi feedback</option>
                        <?php endif; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">*Hanya tempahan yang telah siap (completed) boleh diberi feedback</p>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Komen Anda</label>
                    <textarea name="comment" rows="4" class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-[#FFB347] focus:ring-2 focus:ring-[#FFB347] focus:ring-opacity-20" placeholder="Ceritakan pengalaman anda dengan servis kami..." required></textarea>
                </div>
                
                <button type="submit" class="w-full bg-[#FFB347] text-[#0B1E33] py-3 rounded-full font-semibold hover:bg-[#FFA726] transition transform hover:scale-105">
                    <i class="fas fa-paper-plane mr-2"></i> Hantar Feedback
                </button>
            </form>
        </div>
    </div>

    <script>
        // JavaScript untuk star rating
        document.querySelectorAll('#starRating i').forEach(star => {
            star.addEventListener('click', function() {
                let rating = this.getAttribute('data-rating');
                document.getElementById('ratingValue').value = rating;
                
                // Update star display
                document.querySelectorAll('#starRating i').forEach((s, index) => {
                    if(index < rating) {
                        s.classList.remove('far');
                        s.classList.add('fas');
                        s.classList.add('text-[#FFB347]');
                    } else {
                        s.classList.remove('fas');
                        s.classList.add('far');
                        s.classList.remove('text-[#FFB347]');
                    }
                });
            });
            
            // Hover effect
            star.addEventListener('mouseenter', function() {
                let rating = this.getAttribute('data-rating');
                document.querySelectorAll('#starRating i').forEach((s, index) => {
                    if(index < rating) {
                        s.classList.add('text-[#FFB347]');
                    }
                });
            });
            
            star.addEventListener('mouseleave', function() {
                let currentRating = document.getElementById('ratingValue').value;
                document.querySelectorAll('#starRating i').forEach((s, index) => {
                    if(index < currentRating) {
                        s.classList.add('text-[#FFB347]');
                    } else {
                        s.classList.remove('text-[#FFB347]');
                    }
                });
            });
        });
        
        function openFeedbackModal() {
            document.getElementById('feedbackModal').classList.remove('hidden');
            document.getElementById('feedbackModal').classList.add('flex');
            document.body.style.overflow = 'hidden'; // Prevent scrolling
        }
        
        function closeFeedbackModal() {
            document.getElementById('feedbackModal').classList.add('hidden');
            document.getElementById('feedbackModal').classList.remove('flex');
            document.body.style.overflow = 'auto'; // Restore scrolling
        }
        
        // Close modal bila klik luar
        window.onclick = function(event) {
            let modal = document.getElementById('feedbackModal');
            if (event.target == modal) {
                closeFeedbackModal();
            }
        }
        
        // Handle ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeFeedbackModal();
            }
        });
        
        // ===== NOTIFICATION FUNCTIONS =====
        <?php if(isLoggedIn()): ?>
        // Function to get notifications
        function getNotifications() {
            fetch('get_notification.php')
                .then(response => response.json())
                .then(data => {
                    const notifList = document.getElementById('notificationList');
                    const notifCount = document.getElementById('notifCount');
                    
                    // Update badge count
                    const unreadCount = data.length;
                    notifCount.textContent = unreadCount;
                    
                    // Hide badge if 0
                    if(unreadCount === 0) {
                        notifCount.style.display = 'none';
                    } else {
                        notifCount.style.display = 'flex';
                    }
                    
                    // Display notifications
                    if(data.length === 0) {
                        notifList.innerHTML = '<div class="notification-empty"><i class="fas fa-bell-slash text-2xl mb-2"></i><br>Tiada notifikasi baru</div>';
                        return;
                    }
                    
                    let html = '';
                    data.forEach(notif => {
                        html += `
                            <div class="notification-item unread" onclick="markRead(${notif.id})">
                                <div class="notification-message">${notif.message}</div>
                                <div class="notification-time">${notif.created_at}</div>
                            </div>
                        `;
                    });
                    notifList.innerHTML = html;
                    
                    // Show toast for new notifications
                    if(unreadCount > 0) {
                        showToast('Anda ada ' + unreadCount + ' notifikasi baru!');
                    }
                })
                .catch(error => console.log('Error:', error));
        }
        
        // Function to mark notification as read
        function markRead(notifId) {
            fetch('mark_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notif_id=' + notifId
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    getNotifications(); // Refresh notifications
                }
            });
        }
        
        // Function to toggle notification panel
        function toggleNotification() {
            const panel = document.getElementById('notificationPanel');
            if(panel.classList.contains('hidden')) {
                panel.classList.remove('hidden');
                getNotifications(); // Refresh when opened
            } else {
                panel.classList.add('hidden');
            }
        }
        
        // Function to show toast notification
        function showToast(message) {
            // Remove existing toast if any
            const existingToast = document.querySelector('.toast-notification');
            if(existingToast) existingToast.remove();
            
            // Create new toast
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.innerHTML = '<i class="fas fa-bell mr-2"></i> ' + message;
            document.body.appendChild(toast);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
        
        // Check notifications every 30 seconds
        setInterval(getNotifications, 30000);
        
        // Get notifications immediately when page loads
        document.addEventListener('DOMContentLoaded', function() {
            getNotifications();
        });
        
        // Close panel when clicking outside
        document.addEventListener('click', function(event) {
            const panel = document.getElementById('notificationPanel');
            const bell = document.querySelector('.notification-bell');
            
            if(panel && !panel.classList.contains('hidden')) {
                if(!panel.contains(event.target) && !bell.contains(event.target)) {
                    panel.classList.add('hidden');
                }
            }
        });
        <?php endif; ?>
    </script>

</body>
</html>
<?php
// ============================================
// FEEDBACK PAGE - AYIEP BATTERY
// Customer boleh beri rating untuk tempahan selesai
// ============================================

// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check user dah login belum
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Sila login dulu untuk bagi feedback';
    redirect('login.php');
}

$conn = connectDB();
$error = '';
$success = '';

// Dapatkan tempahan selesai untuk user ni
$user_id = $_SESSION['user_id'];
$completed_bookings = $conn->query("
    SELECT b.*, 
           bat.brand, bat.model, bat.size
    FROM bookings b
    JOIN batteries bat ON b.battery_id = bat.battery_id
    WHERE b.user_id = $user_id 
    AND b.booking_status = 'completed'
    AND b.booking_id NOT IN (SELECT booking_id FROM feedback WHERE user_id = $user_id)
    ORDER BY b.created_at DESC
");

// Proses form bila submit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $booking_id = $_POST['booking_id'];
    $rating = $_POST['rating'];
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);
    
    // Validation
    if(empty($booking_id) || empty($rating) || empty($comment)) {
        $error = 'Sila pilih tempahan, beri rating dan tulis ulasan';
    } else {
        // Check jika sudah pernah feedback
        $check = $conn->query("SELECT feedback_id FROM feedback WHERE booking_id = $booking_id");
        if($check->num_rows > 0) {
            $error = 'Anda sudah memberi feedback untuk tempahan ini';
        } else {
            // Simpan feedback
            $insert = $conn->prepare("INSERT INTO feedback (user_id, booking_id, rating, comment) VALUES (?, ?, ?, ?)");
            $insert->bind_param("iiis", $user_id, $booking_id, $rating, $comment);
            
            if($insert->execute()) {
                $success = 'Terima kasih! Feedback anda telah disimpan.';
            } else {
                $error = 'Gagal simpan feedback: ' . $conn->error;
            }
            $insert->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beri Feedback - Ayiep Battery</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .rating-star {
            cursor: pointer;
            transition: all 0.2s;
        }
        .rating-star:hover,
        .rating-star.active {
            color: #FFB347 !important;
            transform: scale(1.1);
        }
    </style>
</head>
<body class="bg-gray-50">

    <!-- NAVBAR -->
    <nav class="bg-[#0B1E33] text-white py-4 sticky top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold">Ayiep<span class="text-[#FFB347]">Battery</span></a>
            
            <ul class="flex space-x-8">
                <li><a href="index.php" class="hover:text-[#FFB347] transition">Home</a></li>
                <li><a href="batteries.php" class="hover:text-[#FFB347] transition">Bateri</a></li>
                <li><a href="my_bookings.php" class="hover:text-[#FFB347] transition">Tempahan Saya</a></li>
                <li><a href="feedback.php" class="text-[#FFB347] font-semibold">Feedback</a></li>
                <li><a href="logout.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- PAGE HEADER -->
    <section class="bg-gradient-to-r from-[#0B1E33] to-[#1C3B5F] text-white py-16">
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Beri Feedback</h1>
            <p class="text-lg max-w-2xl mx-auto">Kongsi pengalaman anda menggunakan servis Ayiep Battery</p>
        </div>
    </section>

    <!-- FEEDBACK SECTION -->
    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="max-w-3xl mx-auto">
                
                <!-- Messages -->
                <?php if($error != ''): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-6">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success != ''): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-6">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
                        <div class="mt-3">
                            <a href="index.php" class="inline-block bg-green-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-800 transition">Kembali ke Home</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if($completed_bookings->num_rows == 0 && $success == ''): ?>
                    <!-- Tiada tempahan untuk feedback -->
                    <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                        <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-star text-4xl text-gray-400"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-700 mb-3">Tiada Tempahan Selesai</h2>
                        <p class="text-gray-500 mb-6">Anda belum ada tempahan yang selesai untuk diberi feedback.</p>
                        <a href="batteries.php" class="inline-block bg-[#FFB347] text-[#0B1E33] px-6 py-3 rounded-xl font-semibold hover:bg-[#FFA726] transition">
                            <i class="fas fa-search mr-2"></i>Cari Bateri
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if($completed_bookings->num_rows > 0 && $success == ''): ?>
                
                <!-- Pilih Tempahan -->
                <div class="bg-white rounded-2xl shadow-lg p-8 mb-6">
                    <h2 class="text-xl font-bold text-[#0B1E33] mb-4 flex items-center">
                        <i class="fas fa-shopping-bag mr-3 text-[#FFB347]"></i>
                        Pilih Tempahan
                    </h2>
                    
                    <form method="POST" id="feedbackForm">
                        <div class="mb-4">
                            <select name="booking_id" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                                <option value="">-- Sila pilih tempahan yang telah selesai --</option>
                                <?php while($booking = $completed_bookings->fetch_assoc()): ?>
                                <option value="<?php echo $booking['booking_id']; ?>">
                                    <?php echo $booking['booking_no']; ?> - 
                                    <?php echo $booking['brand'] . ' ' . $booking['model']; ?> 
                                    (<?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            Anda hanya boleh memberi feedback untuk tempahan yang telah selesai.
                        </div>
                    </form>
                </div>
                
                <!-- Form Feedback -->
                <div class="bg-white rounded-2xl shadow-lg p-8">
                    <h2 class="text-xl font-bold text-[#0B1E33] mb-6 flex items-center">
                        <i class="fas fa-star mr-3 text-[#FFB347]"></i>
                        Penilaian Anda
                    </h2>
                    
                    <form method="POST">
                        <input type="hidden" name="booking_id" id="selectedBooking">
                        <input type="hidden" name="rating" id="ratingValue" value="0">
                        
                        <!-- Rating Bintang -->
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-3">Kadaran (Rating)</label>
                            <div class="flex gap-2 text-4xl text-gray-300 justify-center" id="ratingStars">
                                <i class="fas fa-star rating-star" data-rating="1"></i>
                                <i class="fas fa-star rating-star" data-rating="2"></i>
                                <i class="fas fa-star rating-star" data-rating="3"></i>
                                <i class="fas fa-star rating-star" data-rating="4"></i>
                                <i class="fas fa-star rating-star" data-rating="5"></i>
                            </div>
                            <p class="text-sm text-gray-500 text-center mt-2">Klik bintang untuk memberi rating</p>
                        </div>
                        
                        <!-- Ulasan -->
                        <div class="mb-6">
                            <label class="block text-gray-700 font-medium mb-2">Ulasan (Review)</label>
                            <textarea name="comment" rows="5" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Kongsi pengalaman anda..." required></textarea>
                        </div>
                        
                        <!-- Butang Hantar -->
                        <button type="submit" class="w-full bg-[#FFB347] text-[#0B1E33] py-4 rounded-xl font-bold text-lg hover:bg-[#FFA726] transition flex items-center justify-center gap-2">
                            <i class="fas fa-paper-plane"></i>
                            Hantar Feedback
                        </button>
                        
                        <p class="text-center text-gray-500 text-sm mt-4">
                            <i class="fas fa-lock mr-1"></i>
                            Feedback anda akan membantu kami meningkatkan kualiti servis
                        </p>
                    </form>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="bg-[#0B1E33] text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">Ayiep<span class="text-[#FFB347]">Battery</span></h3>
                    <p class="text-gray-400">Servis hantar dan install bateri kereta area KL & Selangor. Cash on Delivery, bayar bila puas hati.</p>
                </div>
                <div>
                    <h4 class="font-bold mb-4 text-[#FFB347]">Hubungi Kami</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><i class="fas fa-phone w-6"></i> +60 11-6281 2424</li>
                        <li><i class="fas fa-envelope w-6"></i> arelif569@gmail.com</li>
                        <li><i class="fas fa-map-marker-alt w-6"></i> Servis Area: KL & Selangor</li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-4 text-[#FFB347]">Ikuti Kami</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-[#FFB347] transition"><i class="fab fa-tiktok"></i></a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-[#FFB347] transition"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 pt-8 text-center text-gray-400">
                <p>&copy; 2026 Ayiep Battery. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript untuk Rating Stars -->
    <script>
        // Sync booking ID
        document.querySelector('select[name="booking_id"]').addEventListener('change', function() {
            document.getElementById('selectedBooking').value = this.value;
        });
        
        // Rating Stars
        const stars = document.querySelectorAll('.rating-star');
        const ratingInput = document.getElementById('ratingValue');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.dataset.rating;
                ratingInput.value = rating;
                
                stars.forEach((s, index) => {
                    if(index < rating) {
                        s.classList.add('active');
                        s.classList.remove('text-gray-300');
                    } else {
                        s.classList.remove('active');
                        s.classList.add('text-gray-300');
                    }
                });
            });
        });
    </script>

</body>
</html>
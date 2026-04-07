<?php
// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check user dah login belum
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Sila login dulu untuk lihat tempahan';
    redirect('login.php');
}

// Sambung database
$conn = connectDB();

// Dapatkan semua booking user ni
$user_id = $_SESSION['user_id'];
$bookings = $conn->query("
    SELECT b.*, 
           bat.brand, bat.model, bat.size,
           loc.area, loc.state
    FROM bookings b
    JOIN batteries bat ON b.battery_id = bat.battery_id
    JOIN locations loc ON b.location_id = loc.location_id
    WHERE b.user_id = $user_id
    ORDER BY b.created_at DESC
");

$total_bookings = $bookings->num_rows;

$conn->close();

// Function untuk dapatkan badge status
function getStatusBadge($status) {
    switch($status) {
        case 'pending':
            return '<span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-semibold">Menunggu</span>';
        case 'confirmed':
            return '<span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Disahkan</span>';
        case 'completed':
            return '<span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">Selesai</span>';
        case 'cancelled':
            return '<span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Batal</span>';
        default:
            return '<span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">' . $status . '</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tempahan Saya - Ayiep Battery</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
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
                <li><a href="logout.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- PAGE HEADER -->
    <section class="bg-gradient-to-r from-[#0B1E33] to-[#1C3B5F] text-white py-16">
        <div class="container mx-auto px-4">
            <h1 class="text-4xl font-bold mb-4">Tempahan Saya</h1>
            <p class="text-lg">Senarai tempahan bateri yang telah anda buat</p>
        </div>
    </section>

    <!-- BOOKINGS SECTION -->
    <section class="py-16">
        <div class="container mx-auto px-4">
            
            <?php if($total_bookings > 0): ?>
                
                <!-- Desktop View - Table (TANPA KOLUM TINDAKAN) -->
                <div class="hidden md:block bg-white rounded-2xl shadow-lg overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-[#0B1E33] text-white">
                            <tr>
                                <th class="px-6 py-4 text-left">No. Booking</th>
                                <th class="px-6 py-4 text-left">Tarikh</th>
                                <th class="px-6 py-4 text-left">Bateri</th>
                                <th class="px-6 py-4 text-left">Lokasi</th>
                                <th class="px-6 py-4 text-left">Jumlah</th>
                                <th class="px-6 py-4 text-left">Status</th>
                                <!-- KOLUM TINDAKAN DAH DI BUANG -->
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while($booking = $bookings->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <span class="font-semibold"><?php echo $booking['booking_no']; ?></span>
                                    <br>
                                    <span class="text-sm text-gray-500"><?php echo date('d/m/Y', strtotime($booking['created_at'])); ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?>
                                    <br>
                                    <span class="text-sm text-gray-500"><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-semibold"><?php echo $booking['brand']; ?></span>
                                    <br>
                                    <span class="text-sm text-gray-500"><?php echo $booking['model']; ?> (<?php echo $booking['size']; ?>)</span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php echo $booking['area']; ?>, <?php echo $booking['state']; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-bold text-[#FFB347]">RM<?php echo number_format($booking['total_amount'], 2); ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php echo getStatusBadge($booking['booking_status']); ?>
                                </td>
                                <!-- TAKDE TD UNTUK TINDAKAN -->
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Mobile View - Cards (TANPA BUTTON) -->
                <div class="md:hidden space-y-4">
                    <?php 
                    // Reset pointer
                    $bookings->data_seek(0);
                    while($booking = $bookings->fetch_assoc()): 
                    ?>
                    <div class="bg-white rounded-2xl shadow-lg p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <span class="font-bold text-[#0B1E33]"><?php echo $booking['booking_no']; ?></span>
                                <p class="text-sm text-gray-500"><?php echo date('d/m/Y', strtotime($booking['created_at'])); ?></p>
                            </div>
                            <?php echo getStatusBadge($booking['booking_status']); ?>
                        </div>
                        
                        <div class="space-y-2 mb-2">
                            <p><i class="fas fa-calendar w-6 text-[#FFB347]"></i> <?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?> - <?php echo date('h:i A', strtotime($booking['booking_time'])); ?></p>
                            <p><i class="fas fa-battery-full w-6 text-[#FFB347]"></i> <?php echo $booking['brand']; ?> <?php echo $booking['model']; ?> (<?php echo $booking['size']; ?>)</p>
                            <p><i class="fas fa-map-marker-alt w-6 text-[#FFB347]"></i> <?php echo $booking['area']; ?>, <?php echo $booking['state']; ?></p>
                            <p><i class="fas fa-money-bill w-6 text-[#FFB347]"></i> <span class="font-bold">RM<?php echo number_format($booking['total_amount'], 2); ?></span></p>
                        </div>
                        
                        <!-- BUTTON LIHAT DETAIL DAH DI BUANG -->
                    </div>
                    <?php endwhile; ?>
                </div>
                
            <?php else: ?>
                <!-- TAKDE TEMPAHAN -->
                <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
                    <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-2xl font-bold text-gray-500 mb-2">Belum Ada Tempahan</h3>
                    <p class="text-gray-400 mb-6">Anda belum membuat sebarang tempahan. Jom booking bateri sekarang!</p>
                    <a href="batteries.php" class="inline-block bg-[#FFB347] text-[#0B1E33] px-8 py-3 rounded-xl font-semibold hover:bg-[#FFA726] transition">
                        <i class="fas fa-search mr-2"></i> Cari Bateri Sekarang
                    </a>
                </div>
            <?php endif; ?>
            
        </div>
    </section>

    <!-- FOOTER -->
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

</body>
</html>
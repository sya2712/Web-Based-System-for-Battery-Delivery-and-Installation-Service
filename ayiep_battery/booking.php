<?php
// ============================================
// BOOKING PAGE - AYIEP BATTERY
// Form untuk buat tempahan baru
// ============================================

// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check user dah login belum
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Sila login dulu untuk buat tempahan';
    redirect('login.php');
}

$error = '';
$success = '';
$battery = null;

// Dapatkan battery_id dari URL
$battery_id = isset($_GET['battery_id']) ? (int)$_GET['battery_id'] : 0;

// Sambung database
$conn = connectDB();

// Ambil data bateri
if($battery_id > 0) {
    $battery = getBatteryById($battery_id);
}

// Ambil semua lokasi untuk dropdown
$locations = getAllLocations();

// Dapatkan user info
$user = getUserById($_SESSION['user_id']);

// Proses form bila submit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data dari form
    $battery_id = $_POST['battery_id'];
    $location_id = $_POST['location_id'];
    $booking_date = $_POST['booking_date'];
    $booking_time = $_POST['booking_time'];
    $vehicle_model = mysqli_real_escape_string($conn, $_POST['vehicle_model']);
    $vehicle_plate = mysqli_real_escape_string($conn, $_POST['vehicle_plate']);
    $full_address = mysqli_real_escape_string($conn, $_POST['full_address']);
    
    // Validation
    if(empty($battery_id) || empty($location_id) || empty($booking_date) || empty($booking_time) || empty($vehicle_model) || empty($vehicle_plate) || empty($full_address)) {
        $error = 'Sila isi semua maklumat yang diperlukan';
    } else {
        // Dapatkan semula bateri untuk semak stock
        $battery = getBatteryById($battery_id);
        
        // Check stock
        if($battery['stock'] <= 0) {
            $error = 'Maaf, stok bateri ini habis';
        } else {
            // Buat booking baru
            $booking = createBooking(
                $_SESSION['user_id'],
                $battery_id,
                $location_id,
                $booking_date,
                $booking_time,
                $vehicle_model,
                $vehicle_plate,
                $full_address
            );
            
            if($booking['success']) {
                $success = 'Tempahan berjaya! Nombor booking anda: ' . $booking['booking_no'];
                
                // Refresh data bateri
                $battery = getBatteryById($battery_id);
            } else {
                $error = $booking['message'];
            }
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
    <title> Tempahan - Ayiep Battery</title>
    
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
            <h1 class="text-4xl font-bold mb-4">Tempahan</h1>
            <p class="text-lg">Isi maklumat lengkap untuk tempahan bateri</p>
        </div>
    </section>

    <!-- BOOKING FORM SECTION -->
    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                
                <!-- Message Error/Success -->
                <?php if($error != ''): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-6">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success != ''): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-6">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
                        <div class="mt-3">
                            <a href="my_bookings.php" class="inline-block bg-green-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-800 transition">Lihat Tempahan Saya</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if($success == ''): ?>
                
                <!-- Progress Bar -->
                <div class="flex items-center justify-center mb-12">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-[#FFB347] rounded-full flex items-center justify-center font-bold text-[#0B1E33]">1</div>
                        <span class="ml-3 font-semibold text-[#0B1E33]">Pilih Bateri</span>
                    </div>
                    <div class="w-16 h-1 bg-gray-300 mx-4"></div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-[#FFB347] rounded-full flex items-center justify-center font-bold text-[#0B1E33]">2</div>
                        <span class="ml-3 font-semibold text-[#0B1E33]">Isi Maklumat</span>
                    </div>
                    <div class="w-16 h-1 bg-gray-300 mx-4"></div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-gray-300 rounded-full flex items-center justify-center font-bold text-gray-600">3</div>
                        <span class="ml-3 font-semibold text-gray-500">Sahkan</span>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    
                    <!-- Battery Summary (Kiri) -->
                    <div class="md:flex">
                        <div class="md:w-1/3 bg-gradient-to-br from-[#0B1E33] to-[#1C3B5F] text-white p-8">
                            <h3 class="text-xl font-bold mb-6 flex items-center">
                                <i class="fas fa-shopping-cart mr-3 text-[#FFB347]"></i> 
                                Ringkasan Tempahan
                            </h3>
                            
                            <!-- Info Bateri Dipilih -->
                            <?php if($battery): ?>
                            <div class="mb-6">
                                <p class="text-sm text-gray-300 mb-2">Bateri Dipilih:</p>
                                <div class="bg-white/10 rounded-xl p-4">
                                    <h4 class="font-bold text-xl"><?php echo $battery['brand']; ?></h4>
                                    <p class="text-gray-300 text-sm"><?php echo $battery['model']; ?> - <?php echo $battery['type']; ?></p>
                                    <div class="flex justify-between items-center mt-3">
                                        <span class="text-sm">Size: <?php echo $battery['size']; ?></span>
                                        <span class="text-[#FFB347] font-bold">RM<?php echo number_format($battery['price'], 2); ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Info Ringkasan Harga -->
                            <div class="space-y-3 pt-4 border-t border-white/20">
                                <div class="flex justify-between">
                                    <span class="text-gray-300">Harga Bateri:</span>
                                    <span class="font-semibold">RM<?php echo number_format($battery['price'], 2); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-300">Service Fee:</span>
                                    <span class="font-semibold" id="serviceFee">RM15.00</span>
                                </div>
                                <div class="flex justify-between text-lg font-bold pt-3 border-t border-white/20">
                                    <span>Jumlah:</span>
                                    <span class="text-[#FFB347]" id="totalAmount">RM<?php echo number_format($battery['price'] + 15, 2); ?></span>
                                </div>
                            </div>
                            
                            <!-- Info COD -->
                            <div class="mt-6 bg-white/10 rounded-xl p-4 text-sm">
                                <i class="fas fa-info-circle text-[#FFB347] mr-2"></i>
                                Bayaran secara <strong>Cash on Delivery (COD)</strong> apabila technician sampai.
                            </div>
                            <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-exclamation-triangle text-4xl text-[#FFB347] mb-3"></i>
                                <p>Tiada bateri dipilih. Sila pilih bateri dahulu.</p>
                                <a href="batteries.php" class="inline-block mt-4 bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-lg">Pilih Bateri</a>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Form Booking (Kanan) -->
                        <div class="md:w-2/3 p-8">
                            <h3 class="text-xl font-bold text-[#0B1E33] mb-6 flex items-center">
                                <i class="fas fa-edit mr-3 text-[#FFB347]"></i>
                                Maklumat Tempahan
                            </h3>
                            
                            <?php if($battery): ?>
                            <form method="POST" action="">
                                <!-- Hidden input untuk battery_id -->
                                <input type="hidden" name="battery_id" value="<?php echo $battery['battery_id']; ?>">
                                
                                <!-- Lokasi Servis -->
                                <div class="mb-5">
                                    <label class="block text-gray-700 font-medium mb-2">
                                        <i class="fas fa-map-marker-alt mr-2 text-[#FFB347]"></i>Lokasi Servis
                                    </label>
                                    <select name="location_id" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" id="location" onchange="updateTotal(<?php echo $battery['price']; ?>)" required>
                                        <option value="">Pilih Lokasi</option>
                                        <?php 
                                        $current_state = '';
                                        foreach($locations as $location): 
                                            if($current_state != $location['state']):
                                                if($current_state != '') echo '</optgroup>';
                                                $current_state = $location['state'];
                                                echo '<optgroup label="' . $location['state'] . '">';
                                            endif;
                                        ?>
                                            <option value="<?php echo $location['location_id']; ?>" data-fee="<?php echo $location['service_fee']; ?>">
                                                <?php echo $location['area']; ?> - RM<?php echo $location['service_fee']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if($current_state != '') echo '</optgroup>'; ?>
                                    </select>
                                </div>
                                
                                <!-- Tarikh dan Masa -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                                    <div>
                                        <label class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-calendar mr-2 text-[#FFB347]"></i>Tarikh
                                        </label>
                                        <input type="date" name="booking_date" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-clock mr-2 text-[#FFB347]"></i>Masa
                                        </label>
                                        <select name="booking_time" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                                            <option value="">Pilih Masa</option>
                                            <option value="09:00:00">9:00 AM</option>
                                            <option value="10:00:00">10:00 AM</option>
                                            <option value="11:00:00">11:00 AM</option>
                                            <option value="14:00:00">2:00 PM</option>
                                            <option value="15:00:00">3:00 PM</option>
                                            <option value="16:00:00">4:00 PM</option>
                                            <option value="17:00:00">5:00 PM</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Maklumat Kereta -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                                    <div>
                                        <label class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-car mr-2 text-[#FFB347]"></i>Model Kereta
                                        </label>
                                        <input type="text" name="vehicle_model" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Contoh: Myvi, Vios, Saga" required>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-id-card mr-2 text-[#FFB347]"></i>Nombor Plat
                                        </label>
                                        <input type="text" name="vehicle_plate" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Contoh: ABC 1234" required>
                                    </div>
                                </div>
                                
                                <!-- Full Address (wajib isi) -->
                                <div class="mb-5">
                                    <label class="block text-gray-700 font-medium mb-2">
                                        <i class="fas fa-map-pin mr-2 text-[#FFB347]"></i>Alamat
                                    </label>
                                    <textarea name="full_address" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" rows="3" placeholder="Contoh: No 123, Jalan SS2/1, 47300 Petaling Jaya, Selangor (rumah warna biru, tepi masjid)" required></textarea>
                                </div>
                                
                                <!-- Maklumat Contact (dari profile) -->
                                <div class="bg-gray-50 rounded-xl p-5 mb-6">
                                    <p class="font-semibold text-[#0B1E33] mb-3 flex items-center">
                                        <i class="fas fa-user-circle mr-2 text-[#FFB347] text-xl"></i>
                                        Maklumat Contact
                                    </p>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-500">Nama</p>
                                            <p class="font-medium"><?php echo $user['full_name']; ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Telefon</p>
                                            <p class="font-medium"><?php echo $user['phone']; ?></p>
                                        </div>
                                        <div class="md:col-span-2">
                                            <p class="text-sm text-gray-500">Alamat (Rujukan)</p>
                                            <p class="font-medium"><?php echo $user['address']; ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Butang Submit -->
                                <button type="submit" class="w-full bg-[#FFB347] text-[#0B1E33] py-4 rounded-xl font-bold text-lg hover:bg-[#FFA726] transition flex items-center justify-center gap-2">
                                    <i class="fas fa-check-circle"></i>
                                    Confirm Booking
                                </button>
                                
                                <p class="text-center text-gray-500 text-sm mt-4">
                                    <i class="fas fa-lock mr-1"></i>
                                    Maklumat anda selamat dan terjamin
                                </p>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php endif; ?>
                
                <!-- Info Tambahan -->
                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600">
                            <i class="fas fa-truck"></i>
                        </div>
                        <div>
                            <p class="font-semibold">Hantar Percuma</p>
                            <p class="text-sm text-gray-500">Dalam 1-2 jam</p>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div>
                            <p class="font-semibold">Install Percuma</p>
                            <p class="text-sm text-gray-500">Technician profesional</p>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center text-yellow-600">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <p class="font-semibold">Warranty</p>
                            <p class="text-sm text-gray-500">12-24 bulan</p>
                        </div>
                    </div>
                </div>
                
            </div>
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
    
    <!-- JavaScript untuk update total harga -->
    <script>
        function updateTotal(batteryPrice) {
            var locationSelect = document.getElementById('location');
            var selectedOption = locationSelect.options[locationSelect.selectedIndex];
            var serviceFee = selectedOption.getAttribute('data-fee');
            
            if(serviceFee) {
                document.getElementById('serviceFee').innerHTML = 'RM' + parseFloat(serviceFee).toFixed(2);
                var total = parseFloat(batteryPrice) + parseFloat(serviceFee);
                document.getElementById('totalAmount').innerHTML = 'RM' + total.toFixed(2);
            }
        }
    </script>

</body>
</html>
<?php

// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Sambung database
$conn = connectDB();

// Filter
$brand_filter = isset($_GET['brand']) ? $_GET['brand'] : '';
$size_filter = isset($_GET['size']) ? $_GET['size'] : '';

// Query base
$sql = "SELECT * FROM batteries WHERE 1=1";

// Tambah filter kalau ada
if($brand_filter && $brand_filter != 'Semua Brand') {
    $sql .= " AND brand = '" . mysqli_real_escape_string($conn, $brand_filter) . "'";
}
if($size_filter && $size_filter != 'Semua Size') {
    $sql .= " AND size = '" . mysqli_real_escape_string($conn, $size_filter) . "'";
}

// Order
$sql .= " ORDER BY brand, price";

// Dapatkan semua bateri
$batteries = $conn->query($sql);
$total_batteries = $batteries->num_rows;

// Dapatkan unique brands untuk filter dropdown
$brands = $conn->query("SELECT DISTINCT brand FROM batteries ORDER BY brand");

// Dapatkan unique sizes untuk filter dropdown
$sizes = $conn->query("SELECT DISTINCT size FROM batteries ORDER BY size");

// Pagination (simple)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Query dengan limit
$sql_paginated = $sql . " LIMIT $offset, $limit";
$batteries_paginated = $conn->query($sql_paginated);

// Kira total pages
$total_pages = ceil($total_batteries / $limit);

$conn->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Bateri - Ayiep Battery</title>
    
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

    <!-- NAVBAR (sama macam index) -->
    <nav class="bg-[#0B1E33] text-white py-4 sticky top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold">Ayiep<span class="text-[#FFB347]">Battery</span></a>
            
            <ul class="flex space-x-8">
                <li><a href="index.php" class="hover:text-[#FFB347] transition">Home</a></li>
                <li><a href="batteries.php" class="hover:text-[#FFB347] transition">Bateri</a></li>
                
                <?php if(isLoggedIn()): ?>
                    <li><a href="my_bookings.php" class="hover:text-[#FFB347] transition">Tempahan Saya</a></li>
                    <li><a href="logout.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="hover:text-[#FFB347] transition">Login</a></li>
                    <li><a href="register.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- PAGE HEADER -->
    <section class="bg-gradient-to-r from-[#0B1E33] to-[#1C3B5F] text-white py-16">
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-4xl font-bold mb-4">Senarai Bateri</h1>
            <p class="text-lg max-w-2xl mx-auto">Pilih bateri yang sesuai untuk kereta anda. Semua dry cell dengan warranty.</p>
        </div>
    </section>

    <!-- FILTER SECTION -->
    <section class="py-8 bg-white shadow-sm">
        <div class="container mx-auto px-4">
            <form method="GET" action="batteries.php" class="flex flex-wrap gap-4 items-center justify-between">
                <div class="flex gap-4">
                    <!-- Filter Brand -->
                    <select name="brand" class="px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#FFB347]">
                        <option value="Semua Brand">Semua Brand</option>
                        <?php while($brand = $brands->fetch_assoc()): ?>
                            <option value="<?php echo $brand['brand']; ?>" 
                                <?php echo ($brand_filter == $brand['brand']) ? 'selected' : ''; ?>>
                                <?php echo $brand['brand']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    
                    <!-- Filter Size -->
                    <select name="size" class="px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-[#FFB347]">
                        <option value="Semua Size">Semua Size</option>
                        <?php 
                        // Reset pointer
                        $sizes->data_seek(0);
                        while($size = $sizes->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $size['size']; ?>"
                                <?php echo ($size_filter == $size['size']) ? 'selected' : ''; ?>>
                                <?php echo $size['size']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    
                    <button type="submit" class="px-6 py-2 bg-[#0B1E33] text-white rounded-xl hover:bg-[#1C3B5F] transition">
                        Filter
                    </button>
                </div>
                
                <div class="text-gray-600">
                    <span class="font-semibold"><?php echo $total_batteries; ?></span> bateri dijumpai
                </div>
            </form>
        </div>
    </section>

    <!-- BATTERIES GRID -->
    <section class="py-16">
        <div class="container mx-auto px-4">
            <?php if($batteries_paginated->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                
                <?php while($battery = $batteries_paginated->fetch_assoc()): ?>
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition">
                    <div class="h-48 bg-gradient-to-br from-[#1C3B5F] to-[#0B1E33] flex items-center justify-center">
                        <i class="fas fa-car-battery text-6xl text-[#FFB347]"></i>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-[#0B1E33]"><?php echo $battery['brand']; ?></h3>
                        <p class="text-gray-500 text-sm mb-2"><?php echo $battery['model']; ?></p>
                        <span class="inline-block bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-xs mb-4">Size: <?php echo $battery['size']; ?></span>
                        <div class="text-2xl font-bold text-[#FFB347] mb-4">
                            RM<?php echo number_format($battery['price'], 2); ?> 
                            <span class="text-sm text-gray-400 font-normal">termasuk install</span>
                        </div>
                        <a href="booking.php?battery_id=<?php echo $battery['battery_id']; ?>" class="block w-full bg-[#0B1E33] text-white text-center py-3 rounded-xl hover:bg-[#1C3B5F] transition">
                            Booking
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
                
            </div>
            <?php else: ?>
                <!-- Kalau takde bateri -->
                <div class="text-center py-16">
                    <i class="fas fa-battery-empty text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-2xl font-bold text-gray-500 mb-2">Tiada bateri dijumpai</h3>
                    <p class="text-gray-400">Cuba tukar filter anda</p>
                </div>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="flex justify-center gap-2 mt-12">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&brand=<?php echo urlencode($brand_filter); ?>&size=<?php echo urlencode($size_filter); ?>" 
                       class="px-4 py-2 <?php echo ($page == $i) ? 'bg-[#0B1E33] text-white' : 'border border-gray-300 hover:bg-gray-100'; ?> rounded-xl transition">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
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
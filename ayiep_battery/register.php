<?php
// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Kalau dah login, pergi ke homepage
if(isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';
$full_name = $email = $phone = $address = '';

// Proses form bila user submit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $full_name = mysqli_real_escape_string(connectDB(), $_POST['full_name']);
    $email = mysqli_real_escape_string(connectDB(), $_POST['email']);
    $phone = mysqli_real_escape_string(connectDB(), $_POST['phone']);
    $address = mysqli_real_escape_string(connectDB(), $_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if(empty($full_name) || empty($email) || empty($phone) || empty($address) || empty($password)) {
        $error = 'Sila isi semua maklumat';
    }
    elseif($password != $confirm_password) {
        $error = 'Password dan confirm password tak sama';
    }
    elseif(strlen($password) < 6) {
        $error = 'Password mesti至少有 6 karakter';
    }
    else {
        // Cuba register
        $register = registerUser($full_name, $email, $password, $phone, $address);
        
        if($register['success']) {
            $success = 'Pendaftaran berjaya! Sila login.';
            
            // Kosongkan form
            $full_name = $email = $phone = $address = '';
        } else {
            $error = $register['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akaun - Ayiep Battery</title>
    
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

    <!-- NAVBAR - TAMBAH LINK BATERI -->
    <nav class="bg-[#0B1E33] text-white py-4 sticky top-0 z-50 shadow-lg">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold">Ayiep<span class="text-[#FFB347]">Battery</span></a>
            
            <ul class="flex space-x-8">
                <li><a href="index.php" class="hover:text-[#FFB347] transition">Home</a></li>
                
                <!-- TAMBAH LINK BATERI -->
                <li><a href="batteries.php" class="hover:text-[#FFB347] transition">Bateri</a></li>
                
                <li><a href="login.php" class="hover:text-[#FFB347] transition">Login</a></li>
                <li><a href="register.php" class="bg-[#FFB347] text-[#0B1E33] px-4 py-2 rounded-full font-semibold hover:bg-[#FFA726] transition">Daftar</a></li>
            </ul>
        </div>
    </nav>

    <!-- REGISTER FORM -->
    <section class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="bg-white rounded-3xl shadow-xl max-w-lg w-full p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-[#0B1E33] mb-2">Daftar Akaun Baru 🚀</h2>
                <p class="text-gray-500">Isi maklumat anda untuk mula booking</p>
            </div>
            
            <!-- Error message -->
            <?php if($error != ''): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Success message -->
            <?php if($success != ''): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?> <a href="login.php" class="font-semibold underline">Login sekarang</a>
                </div>
            <?php endif; ?>
            
            <!-- Form -->
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-user mr-2 text-[#FFB347]"></i>Nama Penuh
                    </label>
                    <input type="text" name="full_name" value="<?php echo $full_name; ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder=" Ahmad bin Ali" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-envelope mr-2 text-[#FFB347]"></i>Email
                    </label>
                    <input type="email" name="email" value="<?php echo $email; ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="contoh@email.com" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-phone mr-2 text-[#FFB347]"></i>No Telefon
                    </label>
                    <input type="tel" name="phone" value="<?php echo $phone; ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="012-3456789" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-map-marker-alt mr-2 text-[#FFB347]"></i>Alamat
                    </label>
                    <textarea name="address" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" rows="3" placeholder="Masukkan alamat lengkap" required><?php echo $address; ?></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-lock mr-2 text-[#FFB347]"></i>Password
                    </label>
                    <input type="password" name="password" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Minimum 6 karakter" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-lock mr-2 text-[#FFB347]"></i>Confirm Password
                    </label>
                    <input type="password" name="confirm_password" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Taip semula password" required>
                </div>
                
                <button type="submit" class="w-full bg-[#0B1E33] text-white py-3 rounded-xl font-semibold text-lg hover:bg-[#1C3B5F] transition mb-4">
                    Daftar Akaun <i class="fas fa-user-plus ml-2"></i>
                </button>
            </form>
            
            <!-- Login Link -->
            <div class="text-center pt-4 border-t border-gray-200">
                <p class="text-gray-600">Sudah ada akaun? <a href="login.php" class="text-[#FFB347] font-semibold hover:underline">Login sini</a></p>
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

</body>
</html>
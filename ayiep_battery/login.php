<?php
// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Kalau dah login, pergi ke homepage
if(isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$email = '';

// Proses form bila user submit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $email = mysqli_real_escape_string(connectDB(), $_POST['email']);
    $password = $_POST['password'];
    
    if(empty($email) || empty($password)) {
        $error = 'Sila isi email dan password';
    } else {
        $login = loginUser($email, $password);
        
        if($login['success']) {
            $_SESSION['user_id'] = $login['user']['user_id'];
            $_SESSION['user_name'] = $login['user']['full_name'];
            $_SESSION['user_email'] = $login['user']['email'];
            $_SESSION['user_type'] = $login['user']['user_type'];
            
            if($login['user']['user_type'] == 'admin') {
                redirect('admin/dashboard.php');
            } else {
                redirect('index.php');
            }
        } else {
            $error = $login['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ayiep Battery</title>
    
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

    <!-- LOGIN FORM -->
    <section class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="bg-white rounded-3xl shadow-xl max-w-md w-full p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-[#0B1E33] mb-2">Selamat Datang Kembali! 👋</h2>
                <p class="text-gray-500">Sila login untuk teruskan booking</p>
            </div>
            
            <!-- Error message -->
            <?php if($error != ''): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Form -->
            <form method="POST" action="">
                <div class="mb-5">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-envelope mr-2 text-[#FFB347]"></i>Email
                    </label>
                    <input type="email" name="email" value="<?php echo $email; ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Masukkan email anda" required>
                </div>
                
                <div class="mb-5">
                    <label class="block text-gray-700 font-medium mb-2">
                        <i class="fas fa-lock mr-2 text-[#FFB347]"></i>Password
                    </label>
                    <input type="password" name="password" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Masukkan password" required>
                </div>
                
                <button type="submit" class="w-full bg-[#0B1E33] text-white py-3 rounded-xl font-semibold text-lg hover:bg-[#1C3B5F] transition mb-4">
                    Login <i class="fas fa-arrow-right ml-2"></i>
                </button>
            </form>
            
            <!-- Register Link -->
            <div class="text-center pt-4 border-t border-gray-200">
                <p class="text-gray-600">Takde akaun? <a href="register.php" class="text-[#FFB347] font-semibold hover:underline">Daftar sini</a></p>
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
<?php

// Panggil config dari folder atas
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Kalau dah login sebagai admin, pergi ke dashboard
if(isAdmin()) {
    redirect('dashboard.php');
}

$error = '';
$email = '';

// Proses form bila submit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $email = mysqli_real_escape_string(connectDB(), $_POST['email']);
    $password = $_POST['password'];
    
    if(empty($email) || empty($password)) {
        $error = 'Sila isi email dan password';
    } else {
        // Cuba login
        $login = loginUser($email, $password);
        
        if($login['success']) {
            // Check kalau dia admin
            if($login['user']['user_type'] == 'admin') {
                $_SESSION['user_id'] = $login['user']['user_id'];
                $_SESSION['user_name'] = $login['user']['full_name'];
                $_SESSION['user_email'] = $login['user']['email'];
                $_SESSION['user_type'] = $login['user']['user_type'];
                
                redirect('dashboard.php');
            } else {
                $error = 'Akaun ini bukan admin';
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
    <title>Admin Login - Ayiep Battery</title>
    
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
<body class="bg-gray-100">

    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full">
            <!-- Logo -->
            <div class="text-center mb-8">
                <a href="../index.php" class="text-3xl font-bold text-[#0B1E33]">Ayiep<span class="text-[#FFB347]">Battery</span></a>
                <p class="text-gray-600 mt-2">Admin Panel</p>
            </div>
            
            <!-- Login Card -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <h2 class="text-2xl font-bold text-[#0B1E33] mb-6 text-center">Login Admin</h2>
                
                <!-- Error Message -->
                <?php if($error != ''): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <!-- Email -->
                    <div class="mb-5">
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-envelope mr-2 text-[#FFB347]"></i>Email
                        </label>
                        <input type="email" name="email" value="<?php echo $email; ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="admin@ayiep.com" required>
                    </div>
                    
                    <!-- Password -->
                    <div class="mb-6">
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-lock mr-2 text-[#FFB347]"></i>Password
                        </label>
                        <input type="password" name="password" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="••••••••" required>
                    </div>
                    
                    <!-- Login Button -->
                    <button type="submit" class="w-full bg-[#0B1E33] text-white py-3 rounded-xl font-semibold hover:bg-[#1C3B5F] transition">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </button>
                </form>
                
                
                <!-- Back to Website -->
                <div class="text-center mt-6">
                    <a href="../index.php" class="text-gray-500 hover:text-[#0B1E33] transition">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Website
                    </a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
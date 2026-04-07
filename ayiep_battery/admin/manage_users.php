<?php
// Panggil config
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check login dan admin
if(!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak! Sila login sebagai admin';
    redirect('login.php');
}

$conn = connectDB();
$message = '';
$error = '';

// TAMBAH USER BARU
if(isset($_POST['add_user'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $user_type = $_POST['user_type'];
    $password = $_POST['password'];
    
    // Check email dah ada ke belum
    $check = $conn->query("SELECT user_id FROM users WHERE email = '$email'");
    if($check->num_rows > 0) {
        $_SESSION['error'] = 'Email sudah didaftarkan!';
    }
    elseif(empty($full_name) || empty($email) || empty($password)) {
        $_SESSION['error'] = 'Sila isi maklumat yang diperlukan';
    }
    else {
        // Hash password
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        $insert = $conn->prepare("INSERT INTO users (full_name, email, password, phone, address, user_type) VALUES (?, ?, ?, ?, ?, ?)");
        $insert->bind_param("ssssss", $full_name, $email, $hashed, $phone, $address, $user_type);
        
        if($insert->execute()) {
            $_SESSION['success'] = 'User baru berjaya ditambah!';
        } else {
            $_SESSION['error'] = 'Gagal tambah user: ' . $conn->error;
        }
        $insert->close();
    }
    redirect('manage_users.php');
}

// EDIT USER
if(isset($_POST['edit_user'])) {
    $user_id = $_POST['user_id'];
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $user_type = $_POST['user_type'];
    
    $update = $conn->prepare("UPDATE users SET full_name=?, phone=?, address=?, user_type=? WHERE user_id=?");
    $update->bind_param("ssssi", $full_name, $phone, $address, $user_type, $user_id);
    
    if($update->execute()) {
        $_SESSION['success'] = 'User berjaya dikemaskini!';
    } else {
        $_SESSION['error'] = 'Gagal update user: ' . $conn->error;
    }
    $update->close();
    redirect('manage_users.php');
}

// ============================================
// RESET PASSWORD USER
// ============================================
if(isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = $_POST['new_password'];
    
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    
    $update = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
    $update->bind_param("si", $hashed, $user_id);
    
    if($update->execute()) {
        $_SESSION['success'] = 'Password berjaya direset!';
    } else {
        $_SESSION['error'] = 'Gagal reset password: ' . $conn->error;
    }
    $update->close();
    redirect('manage_users.php');
}

// PADAM USER
if(isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Jangan bagi padam diri sendiri
    if($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = 'Anda tidak boleh padam akaun sendiri!';
    } else {
        // Check kalau user ada booking
        $check = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE user_id = $user_id");
        $bookings = $check->fetch_assoc()['total'];
        
        if($bookings > 0) {
            $_SESSION['error'] = 'User ini tidak boleh dipadam kerana ada tempahan';
        } else {
            $delete = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $delete->bind_param("i", $user_id);
            
            if($delete->execute()) {
                $_SESSION['success'] = 'User berjaya dipadam!';
            } else {
                $_SESSION['error'] = 'Gagal padam user: ' . $conn->error;
            }
            $delete->close();
        }
    }
    redirect('manage_users.php');
}


// PAGINATION & FILTER
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? $_GET['search'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Build WHERE clause
$where = "WHERE 1=1";
if(!empty($search)) {
    $where .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
if(!empty($type_filter)) {
    $where .= " AND user_type = '$type_filter'";
}

// Dapatkan jumlah rekod
$total_result = $conn->query("SELECT COUNT(*) as total FROM users $where");
$total_row = $total_result->fetch_assoc();
$total_users = $total_row['total'];
$total_pages = ceil($total_users / $limit);

// Dapatkan data users
$sql = "SELECT * FROM users $where ORDER BY created_at DESC LIMIT $offset, $limit";
$users = $conn->query($sql);

// Dapatkan stats
$total_customers = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'customer'")->fetch_assoc()['total'];
$total_admins = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'admin'")->fetch_assoc()['total'];
$new_today = $conn->query("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Urus Users - Ayiep Battery</title>
    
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

    <div class="flex h-screen">
        <!-- SIDEBAR -->
        <div class="w-64 bg-[#0B1E33] text-white flex flex-col">
            <div class="p-6">
                <h2 class="text-xl font-bold">Ayiep<span class="text-[#FFB347]">Battery</span></h2>
                <p class="text-sm text-gray-400 mt-1">Admin Panel</p>
            </div>
            
            <nav class="flex-1">
                <a href="dashboard.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-tachometer-alt w-6"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage_bookings.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-calendar-check w-6"></i>
                    <span>Urus Tempahan</span>
                </a>
                <a href="manage_batteries.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-battery-full w-6"></i>
                    <span>Urus Bateri</span>
                </a>
                <a href="manage_users.php" class="flex items-center px-6 py-3 bg-[#1C3B5F] border-l-4 border-[#FFB347]">
                    <i class="fas fa-users w-6"></i>
                    <span>Urus Users</span>
                </a>
                <a href="reports.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-chart-line w-6"></i>
                    <span>Laporan</span>
                </a>
            </nav>
            
            <!-- Logout Button -->
            <div class="p-4 border-t border-gray-700">
                <a href="logout.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition rounded-lg">
                    <i class="fas fa-sign-out-alt w-6"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- MAIN CONTENT -->
        <div class="flex-1 overflow-y-auto">
            <!-- Top Bar -->
            <div class="bg-white shadow-sm p-4 flex justify-between items-center sticky top-0 z-10">
                <h1 class="text-xl font-bold text-[#0B1E33]">Urus Users</h1>
                <div class="flex items-center gap-3">
                    <span class="text-gray-600"><?php echo $_SESSION['user_name']; ?></span>
                    <div class="w-10 h-10 bg-[#FFB347] rounded-full flex items-center justify-center text-[#0B1E33] font-bold">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-6">
                
                <!-- Session Messages -->
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Mini Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Jumlah Users</p>
                                <h3 class="text-2xl font-bold text-[#0B1E33]"><?php echo $total_customers + $total_admins; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Customer</p>
                                <h3 class="text-2xl font-bold text-[#0B1E33]"><?php echo $total_customers; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center text-green-600">
                                <i class="fas fa-user text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Admin</p>
                                <h3 class="text-2xl font-bold text-[#0B1E33]"><?php echo $total_admins; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center text-purple-600">
                                <i class="fas fa-user-shield text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Daftar Hari Ini</p>
                                <h3 class="text-2xl font-bold text-green-600">+<?php echo $new_today; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center text-yellow-600">
                                <i class="fas fa-calendar-plus text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Add Button & Search & Filter -->
                <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                    <div class="flex flex-wrap justify-between items-center gap-4">
                        <button onclick="openAddModal()" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                            <i class="fas fa-user-plus mr-2"></i>Tambah User Baru
                        </button>
                        
                        <form method="GET" class="flex gap-2">
                            <select name="type" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                                <option value="">Semua User</option>
                                <option value="customer" <?php echo $type_filter == 'customer' ? 'selected' : ''; ?>>Customer</option>
                                <option value="admin" <?php echo $type_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                            
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari nama, email atau telefon..." class="px-4 py-2 border border-gray-300 rounded-lg w-64 focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                            <button type="submit" class="px-4 py-2 bg-[#0B1E33] text-white rounded-lg hover:bg-[#1C3B5F] transition">
                                <i class="fas fa-search"></i>
                            </button>
                            <?php if(!empty($search) || !empty($type_filter)): ?>
                                <a href="manage_users.php" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <!-- Users Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Telefon</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alamat</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Daftar</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                
                                <?php if($users->num_rows > 0): ?>
                                    <?php while($user = $users->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium">#<?php echo str_pad($user['user_id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        <td class="px-6 py-4">
                                            <span class="font-medium"><?php echo $user['full_name']; ?></span>
                                        </td>
                                        <td class="px-6 py-4"><?php echo $user['email']; ?></td>
                                        <td class="px-6 py-4"><?php echo $user['phone'] ?: '-'; ?></td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm"><?php echo $user['address'] ? substr($user['address'], 0, 30) . '...' : '-'; ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if($user['user_type'] == 'admin'): ?>
                                                <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded-full text-xs">Admin</span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Customer</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <button onclick='openEditModal(<?php echo json_encode($user); ?>)' class="text-blue-600 hover:text-blue-800 mr-2" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button onclick="openResetModal(<?php echo $user['user_id']; ?>, '<?php echo $user['full_name']; ?>')" class="text-yellow-600 hover:text-yellow-800 mr-2" title="Reset Password">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            
                                            <?php if($user['user_id'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=<?php echo $user['user_id']; ?>" onclick="return confirm('Anda pasti nak padam user <?php echo $user['full_name']; ?>?')" class="text-red-600 hover:text-red-800" title="Padam">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 cursor-not-allowed" title="Tidak boleh padam sendiri">
                                                    <i class="fas fa-trash"></i>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-16 text-center">
                                            <div class="flex flex-col items-center">
                                                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                                    <i class="fas fa-users-slash text-4xl text-gray-400"></i>
                                                </div>
                                                <h3 class="text-lg font-semibold text-gray-700 mb-2">Tiada Rekod User</h3>
                                                <p class="text-gray-500 mb-4">Belum ada user dalam sistem.</p>
                                                <button onclick="openAddModal()" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                                                    <i class="fas fa-user-plus mr-2"></i>Tambah User Pertama
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if($total_pages > 1): ?>
                    <div class="px-6 py-4 border-t flex items-center justify-between">
                        <div class="text-sm text-gray-500">
                            Showing <span class="font-medium"><?php echo $offset + 1; ?></span> to <span class="font-medium"><?php echo min($offset + $limit, $total_users); ?></span> of <span class="font-medium"><?php echo $total_users; ?></span> results
                        </div>
                        <div class="flex gap-2">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo $page-1; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Previous</a>
                            <?php else: ?>
                                <button class="px-3 py-1 border border-gray-300 rounded-lg opacity-50 cursor-not-allowed" disabled>Previous</button>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if($i == $page): ?>
                                    <span class="px-3 py-1 bg-[#0B1E33] text-white rounded-lg"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $total_pages): ?>
                                <a href="?page=<?php echo $page+1; ?>&type=<?php echo $type_filter; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Next</a>
                            <?php else: ?>
                                <button class="px-3 py-1 border border-gray-300 rounded-lg opacity-50 cursor-not-allowed" disabled>Next</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODAL TAMBAH USER -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#0B1E33]">Tambah User Baru</h3>
                <button onclick="closeAddModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" action="manage_users.php">
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Nama Penuh</label>
                    <input type="text" name="full_name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Mac: Ahmad bin Ali" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Email</label>
                    <input type="email" name="email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="contoh@email.com" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Password</label>
                    <input type="text" name="password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" value="password123" required>
                    <p class="text-xs text-gray-500 mt-1">Default: password123</p>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Telefon</label>
                    <input type="text" name="phone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="012-3456789">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Alamat</label>
                    <textarea name="address" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" rows="2" placeholder="Masukkan alamat"></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">User Type</label>
                    <select name="user_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                        <option value="customer">Customer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="add_user" class="flex-1 bg-[#0B1E33] text-white py-2 rounded-lg hover:bg-[#1C3B5F] transition">Simpan</button>
                    <button type="button" onclick="closeAddModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50 transition">Batal</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- MODAL EDIT USER -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#0B1E33]">Edit User</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" action="manage_users.php">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Nama Penuh</label>
                    <input type="text" name="full_name" id="edit_full_name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Email</label>
                    <input type="email" id="edit_email_display" class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100" readonly>
                    <p class="text-xs text-gray-500 mt-1">Email tidak boleh diubah</p>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Telefon</label>
                    <input type="text" name="phone" id="edit_phone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Alamat</label>
                    <textarea name="address" id="edit_address" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" rows="2"></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">User Type</label>
                    <select name="user_type" id="edit_user_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                        <option value="customer">Customer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="edit_user" class="flex-1 bg-[#0B1E33] text-white py-2 rounded-lg hover:bg-[#1C3B5F] transition">Update</button>
                    <button type="button" onclick="closeEditModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50 transition">Batal</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- MODAL RESET PASSWORD -->
    <div id="resetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#0B1E33]">Reset Password</h3>
                <button onclick="closeResetModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <p id="resetUserName" class="text-gray-600 mb-4">Reset password untuk: <span class="font-semibold"></span></p>
            
            <form method="POST" action="manage_users.php">
                <input type="hidden" name="user_id" id="resetUserId">
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Password Baru</label>
                    <input type="text" name="new_password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" value="password123" required>
                    <p class="text-xs text-gray-500 mt-1">Default: password123</p>
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="reset_password" class="flex-1 bg-yellow-600 text-white py-2 rounded-lg hover:bg-yellow-700 transition">Reset Password</button>
                    <button type="button" onclick="closeResetModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50 transition">Batal</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal Add
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
            document.getElementById('addModal').classList.add('flex');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            document.getElementById('addModal').classList.remove('flex');
        }
        
        // Modal Edit
        function openEditModal(user) {
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
            
            document.getElementById('edit_user_id').value = user.user_id;
            document.getElementById('edit_full_name').value = user.full_name;
            document.getElementById('edit_email_display').value = user.email;
            document.getElementById('edit_phone').value = user.phone || '';
            document.getElementById('edit_address').value = user.address || '';
            document.getElementById('edit_user_type').value = user.user_type;
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
        
        // Modal Reset
        function openResetModal(id, name) {
            document.getElementById('resetModal').classList.remove('hidden');
            document.getElementById('resetModal').classList.add('flex');
            document.getElementById('resetUserId').value = id;
            document.getElementById('resetUserName').innerHTML = 'Reset password untuk: <span class="font-semibold">' + name + '</span>';
        }
        
        function closeResetModal() {
            document.getElementById('resetModal').classList.add('hidden');
            document.getElementById('resetModal').classList.remove('flex');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var modals = ['addModal', 'editModal', 'resetModal'];
            modals.forEach(function(modalId) {
                var modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        }
    </script>

</body>
</html>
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

// TAMBAH BATERI BARU

if(isset($_POST['add_battery'])) {
    $brand = mysqli_real_escape_string($conn, $_POST['brand']);
    $model = mysqli_real_escape_string($conn, $_POST['model']);
    $size = mysqli_real_escape_string($conn, $_POST['size']);
    $warranty = mysqli_real_escape_string($conn, $_POST['warranty']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
    
    if(empty($brand) || empty($model) || empty($size) || empty($price) || empty($stock)) {
        $_SESSION['error'] = 'Sila isi semua maklumat yang diperlukan';
    } else {
        $insert = $conn->prepare("INSERT INTO batteries (brand, model, size, type, warranty, price, stock, image_url) VALUES (?, ?, ?, 'Dry Cell', ?, ?, ?, ?)");
        $insert->bind_param("ssssdis", $brand, $model, $size, $warranty, $price, $stock, $image_url);
        
        if($insert->execute()) {
            $_SESSION['success'] = 'Bateri baru berjaya ditambah!';
        } else {
            $_SESSION['error'] = 'Gagal tambah bateri: ' . $conn->error;
        }
        $insert->close();
    }
    redirect('manage_batteries.php');
}

// EDIT BATERI
if(isset($_POST['edit_battery'])) {
    $battery_id = $_POST['battery_id'];
    $brand = mysqli_real_escape_string($conn, $_POST['brand']);
    $model = mysqli_real_escape_string($conn, $_POST['model']);
    $size = mysqli_real_escape_string($conn, $_POST['size']);
    $warranty = mysqli_real_escape_string($conn, $_POST['warranty']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
    
    $update = $conn->prepare("UPDATE batteries SET brand=?, model=?, size=?, warranty=?, price=?, stock=?, image_url=? WHERE battery_id=?");
    $update->bind_param("ssssdiss", $brand, $model, $size, $warranty, $price, $stock, $image_url, $battery_id);
    
    if($update->execute()) {
        $_SESSION['success'] = 'Bateri berjaya dikemaskini!';
    } else {
        $_SESSION['error'] = 'Gagal update bateri: ' . $conn->error;
    }
    $update->close();
    redirect('manage_batteries.php');
}

// PADAM BATERI
if(isset($_GET['delete'])) {
    $battery_id = $_GET['delete'];
    
    // Check kalau bateri ada dalam booking
    $check = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE battery_id = $battery_id");
    $used = $check->fetch_assoc()['total'];
    
    if($used > 0) {
        $_SESSION['error'] = 'Bateri ini tidak boleh dipadam kerana ada dalam tempahan';
    } else {
        $delete = $conn->prepare("DELETE FROM batteries WHERE battery_id = ?");
        $delete->bind_param("i", $battery_id);
        
        if($delete->execute()) {
            $_SESSION['success'] = 'Bateri berjaya dipadam!';
        } else {
            $_SESSION['error'] = 'Gagal padam bateri: ' . $conn->error;
        }
        $delete->close();
    }
    redirect('manage_batteries.php');
}


// PAGINATION & SEARCH
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build WHERE clause
$where = "WHERE 1=1";
if(!empty($search)) {
    $where .= " AND (brand LIKE '%$search%' OR model LIKE '%$search%' OR size LIKE '%$search%')";
}

// Dapatkan jumlah rekod
$total_result = $conn->query("SELECT COUNT(*) as total FROM batteries $where");
$total_row = $total_result->fetch_assoc();
$total_batteries = $total_row['total'];
$total_pages = ceil($total_batteries / $limit);

// Dapatkan data bateri
$sql = "SELECT * FROM batteries $where ORDER BY brand, price LIMIT $offset, $limit";
$batteries = $conn->query($sql);

// Dapatkan stats
$total_stock = $conn->query("SELECT SUM(stock) as total FROM batteries")->fetch_assoc()['total'];
$low_stock_count = $conn->query("SELECT COUNT(*) as total FROM batteries WHERE stock < 5")->fetch_assoc()['total'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Urus Bateri - Ayiep Battery</title>
    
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
                <a href="manage_batteries.php" class="flex items-center px-6 py-3 bg-[#1C3B5F] border-l-4 border-[#FFB347]">
                    <i class="fas fa-battery-full w-6"></i>
                    <span>Urus Bateri</span>
                </a>
                <a href="manage_users.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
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
                <h1 class="text-xl font-bold text-[#0B1E33]">Urus Bateri</h1>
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
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Jumlah Bateri</p>
                                <h3 class="text-2xl font-bold text-[#0B1E33]"><?php echo $total_batteries; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">
                                <i class="fas fa-battery-full text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Jumlah Stok</p>
                                <h3 class="text-2xl font-bold text-[#0B1E33]"><?php echo $total_stock; ?></h3>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center text-green-600">
                                <i class="fas fa-boxes text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-gray-500 text-sm">Stok Rendah</p>
                                <h3 class="text-2xl font-bold <?php echo $low_stock_count > 0 ? 'text-red-600' : 'text-green-600'; ?>">
                                    <?php echo $low_stock_count; ?>
                                </h3>
                            </div>
                            <div class="w-12 h-12 <?php echo $low_stock_count > 0 ? 'bg-red-100 text-red-600' : 'bg-green-100 text-green-600'; ?> rounded-lg flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Add Button & Search -->
                <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                    <div class="flex flex-wrap justify-between items-center gap-4">
                        <button onclick="openAddModal()" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                            <i class="fas fa-plus-circle mr-2"></i>Tambah Bateri Baru
                        </button>
                        
                        <form method="GET" class="flex gap-2">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari brand, model atau size..." class="px-4 py-2 border border-gray-300 rounded-lg w-64 focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                            <button type="submit" class="px-4 py-2 bg-[#0B1E33] text-white rounded-lg hover:bg-[#1C3B5F] transition">
                                <i class="fas fa-search"></i>
                            </button>
                            <?php if(!empty($search)): ?>
                                <a href="manage_batteries.php" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <!-- Batteries Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Brand</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Warranty</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga (RM)</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                
                                <?php if($batteries->num_rows > 0): ?>
                                    <?php while($battery = $batteries->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50 <?php echo $battery['stock'] < 5 ? 'bg-red-50' : ''; ?>">
                                        <td class="px-6 py-4 font-medium">#<?php echo str_pad($battery['battery_id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        <td class="px-6 py-4">
                                            <span class="font-medium"><?php echo $battery['brand']; ?></span>
                                        </td>
                                        <td class="px-6 py-4"><?php echo $battery['model']; ?></td>
                                        <td class="px-6 py-4"><?php echo $battery['size']; ?></td>
                                        <td class="px-6 py-4"><?php echo $battery['warranty']; ?></td>
                                        <td class="px-6 py-4">
                                            <span class="font-bold text-[#FFB347]">RM<?php echo number_format($battery['price'], 2); ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 <?php echo $battery['stock'] < 5 ? 'bg-red-100 text-red-800 font-bold' : 'bg-green-100 text-green-800'; ?> rounded-full text-xs">
                                                <?php echo $battery['stock']; ?> unit
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <button onclick='openEditModal(<?php echo json_encode($battery); ?>)' class="text-blue-600 hover:text-blue-800 mr-2" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?php echo $battery['battery_id']; ?>" onclick="return confirmDelete()" class="text-red-600 hover:text-red-800" title="Padam">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-16 text-center">
                                            <div class="flex flex-col items-center">
                                                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                                    <i class="fas fa-battery-empty text-4xl text-gray-400"></i>
                                                </div>
                                                <h3 class="text-lg font-semibold text-gray-700 mb-2">Tiada Rekod Bateri</h3>
                                                <p class="text-gray-500 mb-4">Belum ada bateri dalam katalog.</p>
                                                <button onclick="openAddModal()" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                                                    <i class="fas fa-plus-circle mr-2"></i>Tambah Bateri Pertama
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
                            Showing <span class="font-medium"><?php echo $offset + 1; ?></span> to <span class="font-medium"><?php echo min($offset + $limit, $total_batteries); ?></span> of <span class="font-medium"><?php echo $total_batteries; ?></span> results
                        </div>
                        <div class="flex gap-2">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Previous</a>
                            <?php else: ?>
                                <button class="px-3 py-1 border border-gray-300 rounded-lg opacity-50 cursor-not-allowed" disabled>Previous</button>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if($i == $page): ?>
                                    <span class="px-3 py-1 bg-[#0B1E33] text-white rounded-lg"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $total_pages): ?>
                                <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Next</a>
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
    
    <!-- MODAL TAMBAH BATERI -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#0B1E33]">Tambah Bateri Baru</h3>
                <button onclick="closeAddModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" action="manage_batteries.php">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Brand</label>
                        <input type="text" name="brand" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Contoh: Yuasa" required>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Model</label>
                        <input type="text" name="model" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="Contoh: NS40" required>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Size</label>
                        <select name="size" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                            <option value="">Pilih Size</option>
                            <option value="NS40">NS40</option>
                            <option value="NS60">NS60</option>
                            <option value="N70">N70</option>
                            <option value="55D23">55D23</option>
                            <option value="75D31">75D31</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Warranty</label>
                        <select name="warranty" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                            <option value="12 months">12 months</option>
                            <option value="18 months">18 months</option>
                            <option value="24 months">24 months</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Harga (RM)</label>
                        <input type="number" step="0.01" name="price" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="0.00" required>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Stok</label>
                        <input type="number" name="stock" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="0" required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Gambar (URL) - Optional</label>
                    <input type="text" name="image_url" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" placeholder="https://...">
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="add_battery" class="flex-1 bg-[#0B1E33] text-white py-2 rounded-lg hover:bg-[#1C3B5F] transition">Simpan</button>
                    <button type="button" onclick="closeAddModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50 transition">Batal</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- MODAL EDIT BATERI -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 max-h-screen overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#0B1E33]">Edit Bateri</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" action="manage_batteries.php">
                <input type="hidden" name="battery_id" id="edit_battery_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Brand</label>
                        <input type="text" name="brand" id="edit_brand" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Model</label>
                        <input type="text" name="model" id="edit_model" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Size</label>
                        <select name="size" id="edit_size" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                            <option value="NS40">NS40</option>
                            <option value="NS60">NS60</option>
                            <option value="N70">N70</option>
                            <option value="55D23">55D23</option>
                            <option value="75D31">75D31</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Warranty</label>
                        <select name="warranty" id="edit_warranty" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                            <option value="12 months">12 months</option>
                            <option value="18 months">18 months</option>
                            <option value="24 months">24 months</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Harga (RM)</label>
                        <input type="number" step="0.01" name="price" id="edit_price" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">Stok</label>
                        <input type="number" name="stock" id="edit_stock" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]" required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Gambar (URL) - Optional</label>
                    <input type="text" name="image_url" id="edit_image_url" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="submit" name="edit_battery" class="flex-1 bg-[#0B1E33] text-white py-2 rounded-lg hover:bg-[#1C3B5F] transition">Update</button>
                    <button type="button" onclick="closeEditModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50 transition">Batal</button>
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
        function openEditModal(battery) {
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
            
            document.getElementById('edit_battery_id').value = battery.battery_id;
            document.getElementById('edit_brand').value = battery.brand;
            document.getElementById('edit_model').value = battery.model;
            document.getElementById('edit_size').value = battery.size;
            document.getElementById('edit_warranty').value = battery.warranty;
            document.getElementById('edit_price').value = battery.price;
            document.getElementById('edit_stock').value = battery.stock;
            document.getElementById('edit_image_url').value = battery.image_url || '';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
        
        // Confirm Delete
        function confirmDelete() {
            return confirm('Anda pasti nak padam bateri ini?');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var addModal = document.getElementById('addModal');
            var editModal = document.getElementById('editModal');
            
            if (event.target == addModal) closeAddModal();
            if (event.target == editModal) closeEditModal();
        }
    </script>

</body>
</html>
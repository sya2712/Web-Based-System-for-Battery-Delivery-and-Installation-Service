<?php
// Panggil config
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check login dan admin
if(!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak! Sila login sebagai admin';
    redirect('login.php');
}

// Sambung database
$conn = connectDB();

// Dapatkan statistik
$total_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'customer'")->fetch_assoc()['total'];
$total_bookings = $conn->query("SELECT COUNT(*) as total FROM bookings")->fetch_assoc()['total'];
$total_pending = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'pending'")->fetch_assoc()['total'];
$total_confirmed = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'confirmed'")->fetch_assoc()['total'];
$total_completed = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'completed'")->fetch_assoc()['total'];
$total_cancelled = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'cancelled'")->fetch_assoc()['total'];
$total_batteries = $conn->query("SELECT COUNT(*) as total FROM batteries")->fetch_assoc()['total'];

// Kira peratusan untuk progress bar
$pending_percent = $total_bookings > 0 ? round(($total_pending / $total_bookings) * 100) : 0;
$confirmed_percent = $total_bookings > 0 ? round(($total_confirmed / $total_bookings) * 100) : 0;
$completed_percent = $total_bookings > 0 ? round(($total_completed / $total_bookings) * 100) : 0;
$cancelled_percent = $total_bookings > 0 ? round(($total_cancelled / $total_bookings) * 100) : 0;

// Dapatkan pendapatan bulan ini
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
$revenue = $conn->query("SELECT SUM(total_amount) as total FROM bookings WHERE booking_status = 'completed' AND created_at BETWEEN '$month_start' AND '$month_end'")->fetch_assoc()['total'];
$revenue = $revenue ?: 0;

// Dapatkan tempahan terkini (5 rekod)
$recent_bookings = $conn->query("
    SELECT b.*, 
           u.full_name, 
           bat.brand, bat.model,
           loc.area, loc.state
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN batteries bat ON b.battery_id = bat.battery_id
    JOIN locations loc ON b.location_id = loc.location_id
    ORDER BY b.created_at DESC
    LIMIT 5
");

// Dapatkan stok rendah (kurang dari 5 unit)
$low_stock = $conn->query("
    SELECT * FROM batteries 
    WHERE stock < 5 
    ORDER BY stock ASC 
    LIMIT 4
");

$conn->close();

// Function untuk badge status
function getStatusBadge($status) {
    switch($status) {
        case 'pending':
            return '<span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs">Menunggu</span>';
        case 'confirmed':
            return '<span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Disahkan</span>';
        case 'completed':
            return '<span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs">Selesai</span>';
        case 'cancelled':
            return '<span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs">Batal</span>';
        default:
            return '<span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs">' . $status . '</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Ayiep Battery</title>
    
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
                <a href="dashboard.php" class="flex items-center px-6 py-3 bg-[#1C3B5F] border-l-4 border-[#FFB347]">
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
                <h1 class="text-xl font-bold text-[#0B1E33]">Dashboard</h1>
                <div class="flex items-center gap-3">
                    <span class="text-gray-600"><?php echo $_SESSION['user_name']; ?></span>
                    <div class="w-10 h-10 bg-[#FFB347] rounded-full flex items-center justify-center text-[#0B1E33] font-bold">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Card 1: Jumlah Users -->
                    <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm">Jumlah Users</p>
                                <h3 class="text-3xl font-bold text-[#0B1E33]"><?php echo number_format($total_users); ?></h3>
                                <p class="text-xs text-green-600 mt-2">Customer</p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card 2: Jumlah Tempahan -->
                    <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm">Jumlah Tempahan</p>
                                <h3 class="text-3xl font-bold text-[#0B1E33]"><?php echo number_format($total_bookings); ?></h3>
                                <p class="text-xs text-green-600 mt-2">Keseluruhan</p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center text-green-600">
                                <i class="fas fa-calendar-check text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card 3: Tempahan Menunggu -->
                    <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm">Tempahan Menunggu</p>
                                <h3 class="text-3xl font-bold text-yellow-600"><?php echo number_format($total_pending); ?></h3>
                                <p class="text-xs text-red-600 mt-2">Perlu tindakan segera</p>
                            </div>
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center text-yellow-600">
                                <i class="fas fa-clock text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card 4: Jumlah Bateri -->
                    <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-gray-500 text-sm">Jumlah Bateri</p>
                                <h3 class="text-3xl font-bold text-[#0B1E33]"><?php echo number_format($total_batteries); ?></h3>
                                <p class="text-xs text-orange-600 mt-2">Dalam katalog</p>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center text-purple-600">
                                <i class="fas fa-battery-full text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Bookings & Chart -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Recent Bookings Table -->
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-lg font-bold text-[#0B1E33]">Tempahan Terkini</h2>
                            <a href="manage_bookings.php" class="text-sm text-[#FFB347] hover:underline">Lihat Semua</a>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b text-left text-sm text-gray-500">
                                        <th class="pb-3">No. Booking</th>
                                        <th class="pb-3">Customer</th>
                                        <th class="pb-3">Bateri</th>
                                        <th class="pb-3">Tarikh</th>
                                        <th class="pb-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($recent_bookings->num_rows > 0): ?>
                                        <?php while($booking = $recent_bookings->fetch_assoc()): ?>
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="py-3"><?php echo $booking['booking_no']; ?></td>
                                            <td class="py-3"><?php echo $booking['full_name']; ?></td>
                                            <td class="py-3"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></td>
                                            <td class="py-3"><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></td>
                                            <td class="py-3"><?php echo getStatusBadge($booking['booking_status']); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-gray-500">Tiada tempahan</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Ringkasan Tempahan -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Ringkasan Tempahan</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Menunggu</span>
                                    <span class="font-semibold"><?php echo $total_pending; ?></span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-yellow-500 h-2 rounded-full" style="width: <?php echo $pending_percent; ?>%"></div>
                                </div>
                            </div>
                            
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Disahkan</span>
                                    <span class="font-semibold"><?php echo $total_confirmed; ?></span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-500 h-2 rounded-full" style="width: <?php echo $confirmed_percent; ?>%"></div>
                                </div>
                            </div>
                            
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Selesai</span>
                                    <span class="font-semibold"><?php echo $total_completed; ?></span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-500 h-2 rounded-full" style="width: <?php echo $completed_percent; ?>%"></div>
                                </div>
                            </div>
                            
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span>Batal</span>
                                    <span class="font-semibold"><?php echo $total_cancelled; ?></span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-red-500 h-2 rounded-full" style="width: <?php echo $cancelled_percent; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-6 pt-4 border-t">
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-600">Jumlah Keseluruhan:</span>
                                <span class="font-bold text-[#0B1E33]"><?php echo $total_bookings; ?> tempahan</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Pendapatan Bulan Ini:</span>
                                <span class="font-bold text-[#FFB347]">RM <?php echo number_format($revenue, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Stok Rendah Alert -->
                <?php if($low_stock->num_rows > 0): ?>
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Stok Bateri Hampir Habis</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php while($battery = $low_stock->fetch_assoc()): ?>
                        <div class="border <?php echo $battery['stock'] < 3 ? 'border-red-200 bg-red-50' : 'border-orange-200 bg-orange-50'; ?> rounded-lg p-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold"><?php echo $battery['brand'] . ' ' . $battery['model']; ?></h3>
                                    <p class="text-sm text-gray-600">Stok: <span class="<?php echo $battery['stock'] < 3 ? 'text-red-600' : 'text-orange-600'; ?> font-bold"><?php echo $battery['stock']; ?> unit</span></p>
                                </div>
                                <span class="<?php echo $battery['stock'] < 3 ? 'text-red-600' : 'text-orange-600'; ?>"><i class="fas fa-exclamation-triangle"></i></span>
                            </div>
                            <a href="manage_batteries.php?edit=<?php echo $battery['battery_id']; ?>" class="mt-3 text-sm text-[#FFB347] hover:underline block">Tambah Stok →</a>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Quick Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="manage_batteries.php?action=add" class="bg-gradient-to-r from-[#0B1E33] to-[#1C3B5F] text-white rounded-xl p-4 hover:shadow-lg transition flex items-center justify-between">
                        <div>
                            <i class="fas fa-plus-circle text-2xl mb-2"></i>
                            <h3 class="font-semibold">Tambah Bateri Baru</h3>
                            <p class="text-sm text-gray-300">Tambah produk ke katalog</p>
                        </div>
                        <i class="fas fa-arrow-right text-xl"></i>
                    </a>
                    
                    <a href="manage_bookings.php?status=pending" class="bg-gradient-to-r from-[#FFB347] to-[#FFA726] text-[#0B1E33] rounded-xl p-4 hover:shadow-lg transition flex items-center justify-between">
                        <div>
                            <i class="fas fa-clock text-2xl mb-2"></i>
                            <h3 class="font-semibold">Urus Tempahan</h3>
                            <p class="text-sm text-gray-700"><?php echo $total_pending; ?> tempahan menunggu</p>
                        </div>
                        <i class="fas fa-arrow-right text-xl"></i>
                    </a>
                    
                    <a href="reports.php" class="bg-gradient-to-r from-gray-700 to-gray-800 text-white rounded-xl p-4 hover:shadow-lg transition flex items-center justify-between">
                        <div>
                            <i class="fas fa-chart-line text-2xl mb-2"></i>
                            <h3 class="font-semibold">Lihat Laporan</h3>
                            <p class="text-sm text-gray-300">Analisis bulanan</p>
                        </div>
                        <i class="fas fa-arrow-right text-xl"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
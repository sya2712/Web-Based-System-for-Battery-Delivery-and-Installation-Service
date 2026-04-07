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

// ============================================
// FILTER TARIKH
// ============================================
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // 1 haribulan bulan ni
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d'); // hari ni

// ============================================
// STATS RINGKASAN
// ============================================
$stats = [];

// Jumlah tempahan dalam tempoh
$sql = "SELECT COUNT(*) as total FROM bookings WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$stats['total_bookings'] = $conn->query($sql)->fetch_assoc()['total'];

// Jumlah pendapatan (completed je)
$sql = "SELECT SUM(total_amount) as total FROM bookings WHERE booking_status = 'completed' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$stats['total_revenue'] = $conn->query($sql)->fetch_assoc()['total'] ?: 0;

// Tempahan selesai
$sql = "SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'completed' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$stats['completed'] = $conn->query($sql)->fetch_assoc()['total'];

// Tempahan dibatalkan
$sql = "SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'cancelled' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$stats['cancelled'] = $conn->query($sql)->fetch_assoc()['total'];

// ============================================
// DATA UNTUK GRAF TEMPAHAN HARIAN
// ============================================
$chart_labels = [];
$chart_data = [];

// Dapatkan 7 hari terakhir dalam tempoh
$date_range = new DatePeriod(
    new DateTime($start_date),
    new DateInterval('P1D'),
    (new DateTime($end_date))->modify('+1 day')
);

foreach ($date_range as $date) {
    $date_str = $date->format('Y-m-d');
    $display_date = $date->format('d M');
    
    $sql = "SELECT COUNT(*) as total FROM bookings WHERE DATE(created_at) = '$date_str'";
    $count = $conn->query($sql)->fetch_assoc()['total'];
    
    $chart_labels[] = $display_date;
    $chart_data[] = $count;
}

// ============================================
// DATA STATUS UNTUK PIE CHART
// ============================================
$sql = "SELECT 
            SUM(CASE WHEN booking_status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
            SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
        FROM bookings 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
$status = $conn->query($sql)->fetch_assoc();

// ============================================
// TOP 5 BATERI PALING LARIS
// ============================================
$top_batteries = $conn->query("
    SELECT 
        b.battery_id,
        b.brand,
        b.model,
        b.price,
        COUNT(*) as total_sold,
        SUM(b.price) as total_revenue
    FROM bookings bk
    JOIN batteries b ON bk.battery_id = b.battery_id
    WHERE bk.booking_status = 'completed'
    AND DATE(bk.created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY b.battery_id
    ORDER BY total_sold DESC
    LIMIT 5
");

// ============================================
// TOP 5 CUSTOMER AKTIF
// ============================================
$top_customers = $conn->query("
    SELECT 
        u.user_id,
        u.full_name,
        u.email,
        COUNT(*) as total_bookings,
        SUM(bk.total_amount) as total_spent
    FROM bookings bk
    JOIN users u ON bk.user_id = u.user_id
    WHERE bk.booking_status = 'completed'
    AND DATE(bk.created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY u.user_id
    ORDER BY total_bookings DESC
    LIMIT 5
");

// ============================================
// TEMPAHAN MENGIKUT LOKASI
// ============================================
$location_stats = $conn->query("
    SELECT 
        loc.area,
        loc.state,
        COUNT(*) as total
    FROM bookings bk
    JOIN locations loc ON bk.location_id = loc.location_id
    WHERE DATE(bk.created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY loc.location_id
    ORDER BY total DESC
");

// Cari maksimum untuk progress bar
$max_location = 0;
$locations_data = [];
while($loc = $location_stats->fetch_assoc()) {
    $locations_data[] = $loc;
    if($loc['total'] > $max_location) $max_location = $loc['total'];
}

// ============================================
// RINGKASAN BULANAN (6 bulan lepas)
// ============================================
$monthly_summary = $conn->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        DATE_FORMAT(created_at, '%M %Y') as month_name,
        COUNT(*) as total_bookings,
        SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN booking_status = 'completed' THEN total_amount ELSE 0 END) as revenue
    FROM bookings
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Ayiep Battery</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
                <a href="manage_users.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-users w-6"></i>
                    <span>Urus Users</span>
                </a>
                <a href="reports.php" class="flex items-center px-6 py-3 bg-[#1C3B5F] border-l-4 border-[#FFB347]">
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
                <h1 class="text-xl font-bold text-[#0B1E33]">Laporan & Analisis</h1>
                <div class="flex items-center gap-3">
                    <span class="text-gray-600"><?php echo $_SESSION['user_name']; ?></span>
                    <div class="w-10 h-10 bg-[#FFB347] rounded-full flex items-center justify-center text-[#0B1E33] font-bold">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-6">
                
                <!-- Filter Tarikh -->
                <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="block text-gray-700 text-sm mb-1">Dari Tarikh</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm mb-1">Hingga Tarikh</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                                <i class="fas fa-filter mr-2"></i>Filter
                            </button>
                            <button type="button" onclick="window.print()" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                <i class="fas fa-print mr-2"></i>Cetak
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Stats Cards Ringkasan -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <p class="text-gray-500 text-sm mb-1">Jumlah Tempahan</p>
                        <h3 class="text-3xl font-bold text-[#0B1E33]"><?php echo $stats['total_bookings']; ?></h3>
                        <p class="text-sm text-gray-500 mt-2">Dalam tempoh dipilih</p>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <p class="text-gray-500 text-sm mb-1">Jumlah Pendapatan</p>
                        <h3 class="text-3xl font-bold text-[#FFB347]">RM <?php echo number_format($stats['total_revenue'], 2); ?></h3>
                        <p class="text-sm text-gray-500 mt-2">Daripada tempahan selesai</p>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <p class="text-gray-500 text-sm mb-1">Tempahan Selesai</p>
                        <h3 class="text-3xl font-bold text-green-600"><?php echo $stats['completed']; ?></h3>
                        <p class="text-sm text-gray-500 mt-2">
                            <?php 
                            $success_rate = $stats['total_bookings'] > 0 ? round(($stats['completed'] / $stats['total_bookings']) * 100, 1) : 0;
                            echo $success_rate . '% kadar kejayaan';
                            ?>
                        </p>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <p class="text-gray-500 text-sm mb-1">Tempahan Dibatalkan</p>
                        <h3 class="text-3xl font-bold text-red-600"><?php echo $stats['cancelled']; ?></h3>
                        <p class="text-sm text-gray-500 mt-2">
                            <?php 
                            $cancel_rate = $stats['total_bookings'] > 0 ? round(($stats['cancelled'] / $stats['total_bookings']) * 100, 1) : 0;
                            echo $cancel_rate . '% kadar batal';
                            ?>
                        </p>
                    </div>
                </div>
                
                <!-- Graf dan Chart -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Graf Tempahan Harian -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Tempahan Harian</h2>
                        <div style="height: 300px;">
                            <canvas id="bookingsChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Pie Chart Status -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Status Tempahan</h2>
                        <div style="height: 300px;">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Top Bateri & Top Customer -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Top 5 Bateri Paling Laris -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Top 5 Bateri Paling Laris</h2>
                        <div class="space-y-4">
                            <?php 
                            $rank = 1;
                            while($battery = $top_batteries->fetch_assoc()): 
                            ?>
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold mr-3"><?php echo $rank++; ?></div>
                                <div class="flex-1">
                                    <p class="font-semibold"><?php echo $battery['brand'] . ' ' . $battery['model']; ?></p>
                                    <p class="text-sm text-gray-500"><?php echo $battery['total_sold']; ?> unit terjual</p>
                                </div>
                                <span class="font-bold text-[#FFB347]">RM <?php echo number_format($battery['total_revenue'], 2); ?></span>
                            </div>
                            <?php endwhile; ?>
                            
                            <?php if($rank == 1): ?>
                                <p class="text-center text-gray-500 py-4">Tiada data untuk tempoh ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Top 5 Customer Aktif -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Top 5 Customer Aktif</h2>
                        <div class="space-y-4">
                            <?php 
                            $rank = 1;
                            while($customer = $top_customers->fetch_assoc()): 
                            ?>
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold mr-3"><?php echo $rank++; ?></div>
                                <div class="flex-1">
                                    <p class="font-semibold"><?php echo $customer['full_name']; ?></p>
                                    <p class="text-sm text-gray-500"><?php echo $customer['total_bookings']; ?> tempahan</p>
                                </div>
                                <span class="font-bold">RM <?php echo number_format($customer['total_spent'], 2); ?></span>
                            </div>
                            <?php endwhile; ?>
                            
                            <?php if($rank == 1): ?>
                                <p class="text-center text-gray-500 py-4">Tiada data untuk tempoh ini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Statistik Lokasi -->
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Tempahan Mengikut Lokasi</h2>
                    <div class="space-y-4">
                        <?php foreach($locations_data as $loc): 
                            $percentage = $max_location > 0 ? round(($loc['total'] / $max_location) * 100) : 0;
                        ?>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span><?php echo $loc['area']; ?>, <?php echo $loc['state']; ?></span>
                                <span class="font-semibold"><?php echo $loc['total']; ?> tempahan</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-[#FFB347] h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($locations_data)): ?>
                            <p class="text-center text-gray-500 py-4">Tiada data tempahan untuk tempoh ini</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Ringkasan Bulanan -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-[#0B1E33] mb-4">Ringkasan 6 Bulan Terakhir</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-3">Bulan</th>
                                    <th class="text-left py-3">Tempahan</th>
                                    <th class="text-left py-3">Selesai</th>
                                    <th class="text-left py-3">Batal</th>
                                    <th class="text-left py-3">Pendapatan</th>
                                    <th class="text-left py-3">% Kejayaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($month = $monthly_summary->fetch_assoc()): 
                                    $success_rate = $month['total_bookings'] > 0 ? round(($month['completed'] / $month['total_bookings']) * 100, 1) : 0;
                                ?>
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-3"><?php echo $month['month_name']; ?></td>
                                    <td class="py-3"><?php echo $month['total_bookings']; ?></td>
                                    <td class="py-3 text-green-600"><?php echo $month['completed']; ?></td>
                                    <td class="py-3 text-red-600"><?php echo $month['cancelled']; ?></td>
                                    <td class="py-3 font-bold text-[#FFB347]">RM <?php echo number_format($month['revenue'], 2); ?></td>
                                    <td class="py-3"><?php echo $success_rate; ?>%</td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
    
    <!-- Chart.js Scripts -->
    <script>
        // Bar Chart - Tempahan Harian
        const ctx1 = document.getElementById('bookingsChart').getContext('2d');
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Jumlah Tempahan',
                    data: <?php echo json_encode($chart_data); ?>,
                    backgroundColor: '#FFB347',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
        
        // Pie Chart - Status Tempahan
        const ctx2 = document.getElementById('statusChart').getContext('2d');
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: [
                    'Menunggu (<?php echo $status['pending']; ?>)', 
                    'Disahkan (<?php echo $status['confirmed']; ?>)', 
                    'Selesai (<?php echo $status['completed']; ?>)', 
                    'Batal (<?php echo $status['cancelled']; ?>)'
                ],
                datasets: [{
                    data: [
                        <?php echo $status['pending']; ?>, 
                        <?php echo $status['confirmed']; ?>, 
                        <?php echo $status['completed']; ?>, 
                        <?php echo $status['cancelled']; ?>
                    ],
                    backgroundColor: ['#F59E0B', '#10B981', '#3B82F6', '#EF4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>

</body>
</html>
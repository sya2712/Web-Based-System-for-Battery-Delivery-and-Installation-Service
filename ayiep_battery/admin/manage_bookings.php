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


// UPDATE STATUS BOOKING
if(isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];
    
    // Dapatkan maklumat booking untuk notification
    $booking_info = $conn->query("SELECT * FROM bookings WHERE booking_id = $booking_id")->fetch_assoc();
    
    // Update status
    $update = $conn->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ?");
    $update->bind_param("si", $new_status, $booking_id);
    
    if($update->execute()) {
        // Buat notification untuk customer
        $notif_msg = "Tempahan #" . $booking_info['booking_no'] . " telah " . $new_status;
        createNotification($booking_info['user_id'], $booking_id, $notif_msg);
        
        $_SESSION['success'] = "Status tempahan berjaya dikemaskini";
    } else {
        $_SESSION['error'] = "Gagal update status";
    }
    $update->close();
    redirect('manage_bookings.php');  // FIXED
}

// DELETE BOOKING

if(isset($_GET['delete'])) {
    $booking_id = $_GET['delete'];
    
    // Check dulu sebelum delete
    $check = $conn->query("SELECT * FROM bookings WHERE booking_id = $booking_id");
    if($check->num_rows > 0) {
        $delete = $conn->prepare("DELETE FROM bookings WHERE booking_id = ?");
        $delete->bind_param("i", $booking_id);
        
        if($delete->execute()) {
            $_SESSION['success'] = "Tempahan berjaya dipadam";
        } else {
            $_SESSION['error'] = "Gagal padam tempahan";
        }
        $delete->close();
    }
    redirect('manage_bookings.php');  // FIXED
}

// PAGINATION & FILTER
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter status
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build WHERE clause
$where = "WHERE 1=1";
if($status_filter != 'all') {
    $where .= " AND b.booking_status = '$status_filter'";
}
if(!empty($search)) {
    $where .= " AND (b.booking_no LIKE '%$search%' OR u.full_name LIKE '%$search%' OR u.email LIKE '%$search%')";
}

// Dapatkan jumlah rekod
$total_result = $conn->query("
    SELECT COUNT(*) as total 
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    $where
");
$total_row = $total_result->fetch_assoc();
$total_bookings = $total_row['total'];
$total_pages = ceil($total_bookings / $limit);

// Dapatkan data booking
$sql = "
    SELECT b.*, 
           u.full_name, u.email, u.phone,
           bat.brand, bat.model, bat.size,
           loc.area, loc.state
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN batteries bat ON b.battery_id = bat.battery_id
    JOIN locations loc ON b.location_id = loc.location_id
    $where
    ORDER BY b.created_at DESC
    LIMIT $offset, $limit
";

$bookings = $conn->query($sql);

// Dapatkan count untuk setiap status
$count_all = $conn->query("SELECT COUNT(*) as total FROM bookings")->fetch_assoc()['total'];
$count_pending = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'pending'")->fetch_assoc()['total'];
$count_confirmed = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'confirmed'")->fetch_assoc()['total'];
$count_completed = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'completed'")->fetch_assoc()['total'];
$count_cancelled = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE booking_status = 'cancelled'")->fetch_assoc()['total'];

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
    <title>Urus Tempahan - Ayiep Battery</title>
    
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
                <a href="manage_bookings.php" class="flex items-center px-6 py-3 bg-[#1C3B5F] border-l-4 border-[#FFB347]">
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
                <h1 class="text-xl font-bold text-[#0B1E33]">Urus Tempahan</h1>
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
                
                <!-- Filter Tabs -->
                <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                    <div class="flex flex-wrap gap-2">
                        <a href="?status=all" class="px-4 py-2 <?php echo $status_filter == 'all' ? 'bg-[#0B1E33] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> rounded-lg transition">
                            Semua (<?php echo $count_all; ?>)
                        </a>
                        <a href="?status=pending" class="px-4 py-2 <?php echo $status_filter == 'pending' ? 'bg-yellow-500 text-white' : 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200'; ?> rounded-lg transition">
                            Menunggu (<?php echo $count_pending; ?>)
                        </a>
                        <a href="?status=confirmed" class="px-4 py-2 <?php echo $status_filter == 'confirmed' ? 'bg-green-500 text-white' : 'bg-green-100 text-green-800 hover:bg-green-200'; ?> rounded-lg transition">
                            Disahkan (<?php echo $count_confirmed; ?>)
                        </a>
                        <a href="?status=completed" class="px-4 py-2 <?php echo $status_filter == 'completed' ? 'bg-blue-500 text-white' : 'bg-blue-100 text-blue-800 hover:bg-blue-200'; ?> rounded-lg transition">
                            Selesai (<?php echo $count_completed; ?>)
                        </a>
                        <a href="?status=cancelled" class="px-4 py-2 <?php echo $status_filter == 'cancelled' ? 'bg-red-500 text-white' : 'bg-red-100 text-red-800 hover:bg-red-200'; ?> rounded-lg transition">
                            Batal (<?php echo $count_cancelled; ?>)
                        </a>
                    </div>
                </div>
                
                <!-- Search & Filter -->
                <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4">
                        <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                        <div class="flex-1 min-w-[200px]">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari no. booking atau nama customer..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                        </div>
                        <div>
                            <button type="submit" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                                <i class="fas fa-search mr-2"></i>Cari
                            </button>
                        </div>
                        <?php if(!empty($search)): ?>
                        <div>
                            <a href="?status=<?php echo $status_filter; ?>" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                <i class="fas fa-times mr-2"></i>Reset
                            </a>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
                
                <!-- Bookings Table -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Booking</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bateri</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarikh/Masa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                
                                <?php if($bookings->num_rows > 0): ?>
                                    <?php while($booking = $bookings->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4">
                                            <span class="font-medium"><?php echo $booking['booking_no']; ?></span>
                                            <br>
                                            <span class="text-xs text-gray-500"><?php echo date('d/m/Y H:i', strtotime($booking['created_at'])); ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="font-medium"><?php echo $booking['full_name']; ?></span>
                                            <br>
                                            <span class="text-xs text-gray-500"><?php echo $booking['email']; ?></span>
                                            <br>
                                            <span class="text-xs text-gray-500"><?php echo $booking['phone']; ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="font-medium"><?php echo $booking['brand']; ?> <?php echo $booking['model']; ?></span>
                                            <br>
                                            <span class="text-xs text-gray-500">Size: <?php echo $booking['size']; ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span><?php echo $booking['area']; ?></span>
                                            <br>
                                            <span class="text-xs text-gray-500"><?php echo $booking['state']; ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></span>
                                            <br>
                                            <span class="text-xs text-gray-500"><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="font-bold text-[#FFB347]">RM<?php echo number_format($booking['total_amount'], 2); ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php echo getStatusBadge($booking['booking_status']); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <button onclick="openUpdateModal('<?php echo $booking['booking_no']; ?>', <?php echo $booking['booking_id']; ?>, '<?php echo $booking['booking_status']; ?>')" class="text-blue-600 hover:text-blue-800 mr-2" title="Update Status">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?php echo $booking['booking_id']; ?>" onclick="return confirm('Anda pasti nak padam tempahan <?php echo $booking['booking_no']; ?>?')" class="text-red-600 hover:text-red-800 mr-2" title="Padam">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <a href="view-booking.php?id=<?php echo $booking['booking_id']; ?>" class="text-gray-600 hover:text-gray-800" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    
                                <?php else: ?>
                                    <!-- TIADA TEMPAHAN -->
                                    <tr>
                                        <td colspan="8" class="px-6 py-16 text-center">
                                            <div class="flex flex-col items-center">
                                                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                                    <i class="fas fa-calendar-times text-4xl text-gray-400"></i>
                                                </div>
                                                <h3 class="text-lg font-semibold text-gray-700 mb-2">Tiada Rekod Tempahan</h3>
                                                <p class="text-gray-500 mb-4">Belum ada tempahan dalam sistem.</p>
                                                <a href="dashboard.php" class="px-6 py-2 bg-[#FFB347] text-[#0B1E33] rounded-lg font-semibold hover:bg-[#FFA726] transition">
                                                    <i class="fas fa-arrow-left mr-2"></i>Kembali ke Dashboard
                                                </a>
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
                            Showing <span class="font-medium"><?php echo $offset + 1; ?></span> to <span class="font-medium"><?php echo min($offset + $limit, $total_bookings); ?></span> of <span class="font-medium"><?php echo $total_bookings; ?></span> results
                        </div>
                        <div class="flex gap-2">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Previous</a>
                            <?php else: ?>
                                <button class="px-3 py-1 border border-gray-300 rounded-lg opacity-50 cursor-not-allowed" disabled>Previous</button>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if($i == $page): ?>
                                    <span class="px-3 py-1 bg-[#0B1E33] text-white rounded-lg"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $total_pages): ?>
                                <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Next</a>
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
    
    <!-- Modal Update Status -->
    <div id="updateModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold text-[#0B1E33] mb-4">Update Status Tempahan</h3>
            <p id="modalBookingNo" class="text-gray-600 mb-4"></p>
            
            <form method="POST" action="manage_bookings.php">  <!-- FIXED -->
                <input type="hidden" name="booking_id" id="modalBookingId">
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Status Baru</label>
                    <select name="status" id="modalStatus" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FFB347]">
                        <option value="pending">Menunggu</option>
                        <option value="confirmed">Disahkan</option>
                        <option value="completed">Selesai</option>
                        <option value="cancelled">Batal</option>
                    </select>
                </div>
                
                <div class="flex gap-3">
                    <button type="submit" name="update_status" class="flex-1 bg-[#0B1E33] text-white py-2 rounded-lg hover:bg-[#1C3B5F] transition">Update</button>
                    <button type="button" onclick="closeModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50 transition">Batal</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal Update
        function openUpdateModal(bookingNo, bookingId, currentStatus) {
            document.getElementById('updateModal').classList.remove('hidden');
            document.getElementById('updateModal').classList.add('flex');
            document.getElementById('modalBookingNo').innerHTML = 'Booking: <span class="font-semibold">' + bookingNo + '</span>';
            document.getElementById('modalBookingId').value = bookingId;
            document.getElementById('modalStatus').value = currentStatus;
        }
        
        function closeModal() {
            document.getElementById('updateModal').classList.add('hidden');
            document.getElementById('updateModal').classList.remove('flex');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var updateModal = document.getElementById('updateModal');
            if (event.target == updateModal) {
                closeModal();
            }
        }
    </script>

</body>
</html>
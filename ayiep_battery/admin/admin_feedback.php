<?php

// Panggil config dan functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in and is admin
if(!isLoggedIn()) {
    $_SESSION['error'] = 'Sila login terlebih dahulu';
    redirect('login.php');
}

if(!isAdmin()) {
    $_SESSION['error'] = 'Akses ditolak. Halaman ini hanya untuk admin.';
    redirect('index.php');
}

// Connect to database
$conn = connectDB();

// Handle delete feedback
if(isset($_POST['delete_feedback'])) {
    $feedback_id = intval($_POST['feedback_id']);
    
    $delete_stmt = $conn->prepare("DELETE FROM feedback WHERE feedback_id = ?");
    $delete_stmt->bind_param("i", $feedback_id);
    
    if($delete_stmt->execute()) {
        $_SESSION['success'] = 'Feedback berjaya dipadamkan';
    } else {
        $_SESSION['error'] = 'Gagal memadam feedback';
    }
    $delete_stmt->close();
    header('Location: admin_feedback.php');
    exit;
}

// Handle update rating/comment
if(isset($_POST['update_feedback'])) {
    $feedback_id = intval($_POST['feedback_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    
    if($rating >= 1 && $rating <= 5 && !empty($comment)) {
        $update_stmt = $conn->prepare("UPDATE feedback SET rating = ?, comment = ? WHERE feedback_id = ?");
        $update_stmt->bind_param("isi", $rating, $comment, $feedback_id);
        
        if($update_stmt->execute()) {
            $_SESSION['success'] = 'Feedback berjaya dikemaskini';
        } else {
            $_SESSION['error'] = 'Gagal mengemaskini feedback';
        }
        $update_stmt->close();
    } else {
        $_SESSION['error'] = 'Rating mesti antara 1-5 dan komen tidak boleh kosong';
    }
    header('Location: admin_feedback.php');
    exit;
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$rating_filter = isset($_GET['rating']) ? intval($_GET['rating']) : 0;
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Build query
$query = "
    SELECT f.*, u.full_name, u.email, u.phone, b.booking_no, b.booking_date
    FROM feedback f
    JOIN users u ON f.user_id = u.user_id
    LEFT JOIN bookings b ON f.booking_id = b.booking_id
    WHERE 1=1
";

$params = [];
$types = "";

if(!empty($search)) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR f.comment LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if($rating_filter > 0) {
    $query .= " AND f.rating = ?";
    $params[] = $rating_filter;
    $types .= "i";
}

if(!empty($date_filter)) {
    $query .= " AND DATE(f.created_at) = ?";
    $params[] = $date_filter;
    $types .= "s";
}

$query .= " ORDER BY f.created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);
if(!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$feedbacks = $stmt->get_result();

// Get statistics
$stats_query = $conn->query("
    SELECT 
        COUNT(*) as total,
        AVG(rating) as avg_rating,
        MIN(rating) as min_rating,
        MAX(rating) as max_rating,
        SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
        SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
        SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
        SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
        SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
    FROM feedback
");
$stats = $stats_query->fetch_assoc();

$conn->close();

// Function to get rating stars HTML
function getRatingStars($rating) {
    $stars = '';
    for($i = 1; $i <= 5; $i++) {
        if($i <= $rating) {
            $stars .= '<i class="fas fa-star text-yellow-400"></i>';
        } else {
            $stars .= '<i class="far fa-star text-gray-300"></i>';
        }
    }
    return $stars;
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Feedback | Ayiep Battery</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Chart.js for charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar-active {
            background-color: #FFB347;
            color: #0B1E33;
        }
        .transition-smooth {
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Display Messages -->
    <?php if(isset($_SESSION['success'])): ?>
        <div class="fixed top-4 right-4 z-50 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg">
            <i class="fas fa-check-circle mr-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="fixed top-4 right-4 z-50 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-[#0B1E33] text-white flex flex-col">
            <div class="p-6 border-b border-gray-700">
                <h2 class="text-2xl font-bold">Ayiep<span class="text-[#FFB347]">Battery</span></h2>
                <p class="text-sm text-gray-400 mt-1">Admin Panel</p>
            </div>
            
            <nav class="flex-1 py-6">
                <a href="admin_dashboard.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-chart-line w-6"></i>
                    <span>Dashboard</span>
                </a>
                <a href="admin_bookings.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-calendar-alt w-6"></i>
                    <span>Tempahan</span>
                </a>
                <a href="admin_batteries.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-battery-full w-6"></i>
                    <span>Bateri</span>
                </a>
                <a href="admin_feedback.php" class="flex items-center px-6 py-3 sidebar-active">
                    <i class="fas fa-star w-6"></i>
                    <span>Feedback</span>
                </a>
                <a href="admin_users.php" class="flex items-center px-6 py-3 hover:bg-[#1C3B5F] transition">
                    <i class="fas fa-users w-6"></i>
                    <span>Pengguna</span>
                </a>
            </nav>
            
            <div class="p-6 border-t border-gray-700">
                <a href="logout.php" class="flex items-center text-gray-400 hover:text-white transition">
                    <i class="fas fa-sign-out-alt w-6"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Header -->
            <div class="bg-white shadow-sm px-8 py-6">
                <h1 class="text-3xl font-bold text-[#0B1E33]">Manage Feedback</h1>
                <p class="text-gray-600 mt-1">Urus dan pantau semua feedback pelanggan</p>
            </div>
            
            <div class="p-8">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total Feedback</p>
                                <p class="text-3xl font-bold text-[#0B1E33]"><?php echo $stats['total'] ?? 0; ?></p>
                            </div>
                            <i class="fas fa-comments text-4xl text-[#FFB347] opacity-50"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Average Rating</p>
                                <p class="text-3xl font-bold text-[#0B1E33]"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?></p>
                            </div>
                            <i class="fas fa-star text-4xl text-[#FFB347] opacity-50"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">5 Star</p>
                                <p class="text-3xl font-bold text-green-600"><?php echo $stats['five_star'] ?? 0; ?></p>
                            </div>
                            <i class="fas fa-star text-4xl text-green-500 opacity-50"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">4 Star</p>
                                <p class="text-3xl font-bold text-blue-600"><?php echo $stats['four_star'] ?? 0; ?></p>
                            </div>
                            <i class="fas fa-star text-4xl text-blue-500 opacity-50"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Low Rating (1-2)</p>
                                <p class="text-3xl font-bold text-red-600"><?php echo ($stats['one_star'] ?? 0) + ($stats['two_star'] ?? 0); ?></p>
                            </div>
                            <i class="fas fa-exclamation-triangle text-4xl text-red-500 opacity-50"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Rating Distribution Chart -->
                <div class="bg-white rounded-xl shadow-md p-6 mb-8">
                    <h2 class="text-xl font-bold text-[#0B1E33] mb-4">Rating Distribution</h2>
                    <canvas id="ratingChart" height="100"></canvas>
                </div>
                
                <!-- Filter and Search -->
                <div class="bg-white rounded-xl shadow-md p-6 mb-8">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Cari nama, email atau komen..." 
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-[#FFB347]">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Rating</label>
                            <select name="rating" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-[#FFB347]">
                                <option value="0">Semua Rating</option>
                                <option value="5" <?php echo $rating_filter == 5 ? 'selected' : ''; ?>>5 Bintang</option>
                                <option value="4" <?php echo $rating_filter == 4 ? 'selected' : ''; ?>>4 Bintang</option>
                                <option value="3" <?php echo $rating_filter == 3 ? 'selected' : ''; ?>>3 Bintang</option>
                                <option value="2" <?php echo $rating_filter == 2 ? 'selected' : ''; ?>>2 Bintang</option>
                                <option value="1" <?php echo $rating_filter == 1 ? 'selected' : ''; ?>>1 Bintang</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Tarikh</label>
                            <input type="date" name="date" value="<?php echo $date_filter; ?>" 
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-[#FFB347]">
                        </div>
                        
                        <div class="flex items-end gap-2">
                            <button type="submit" class="bg-[#FFB347] text-[#0B1E33] px-6 py-2 rounded-lg font-semibold hover:bg-[#FFA726] transition">
                                <i class="fas fa-search mr-2"></i> Cari
                            </button>
                            <a href="admin_feedback.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg font-semibold hover:bg-gray-600 transition">
                                <i class="fas fa-redo mr-2"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Feedback List -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-[#0B1E33] text-white">
                                <tr>
                                    <th class="px-6 py-4 text-left">ID</th>
                                    <th class="px-6 py-4 text-left">Pelanggan</th>
                                    <th class="px-6 py-4 text-left">Booking</th>
                                    <th class="px-6 py-4 text-left">Rating</th>
                                    <th class="px-6 py-4 text-left">Komen</th>
                                    <th class="px-6 py-4 text-left">Tarikh</th>
                                    <th class="px-6 py-4 text-center">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if($feedbacks && $feedbacks->num_rows > 0): ?>
                                    <?php while($feedback = $feedbacks->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 font-mono text-sm">#<?php echo $feedback['feedback_id']; ?></td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold"><?php echo htmlspecialchars($feedback['full_name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($feedback['email']); ?></div>
                                            <?php if($feedback['phone']): ?>
                                                <div class="text-sm text-gray-500"><?php echo $feedback['phone']; ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if($feedback['booking_no']): ?>
                                                <div class="font-mono text-sm"><?php echo $feedback['booking_no']; ?></div>
                                                <div class="text-xs text-gray-500"><?php echo date('d/m/Y', strtotime($feedback['booking_date'])); ?></div>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-sm">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex gap-1">
                                                <?php echo getRatingStars($feedback['rating']); ?>
                                            </div>
                                            <span class="text-sm font-semibold mt-1 block"><?php echo $feedback['rating']; ?>/5</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="max-w-xs">
                                                <p class="text-gray-700 line-clamp-2"><?php echo htmlspecialchars($feedback['comment']); ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm"><?php echo date('d/m/Y', strtotime($feedback['created_at'])); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo date('h:i A', strtotime($feedback['created_at'])); ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="flex gap-2 justify-center">
                                                <button onclick="openEditModal(<?php echo $feedback['feedback_id']; ?>, <?php echo $feedback['rating']; ?>, '<?php echo addslashes($feedback['comment']); ?>')" 
                                                        class="bg-blue-500 text-white px-3 py-1 rounded-lg hover:bg-blue-600 transition text-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <button onclick="confirmDelete(<?php echo $feedback['feedback_id']; ?>)" 
                                                        class="bg-red-500 text-white px-3 py-1 rounded-lg hover:bg-red-600 transition text-sm">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-comment-slash text-4xl mb-2"></i>
                                            <p>Tiada feedback ditemui</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-8 max-w-lg w-full mx-4">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-[#0B1E33]">Edit Feedback</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="feedback_id" id="edit_feedback_id">
                <input type="hidden" name="update_feedback" value="1">
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Rating</label>
                    <select name="rating" id="edit_rating" class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-[#FFB347]" required>
                        <option value="5">5 Bintang - Sangat Puas</option>
                        <option value="4">4 Bintang - Puas</option>
                        <option value="3">3 Bintang - Sederhana</option>
                        <option value="2">2 Bintang - Kurang Puas</option>
                        <option value="1">1 Bintang - Tidak Puas</option>
                    </select>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Komen</label>
                    <textarea name="comment" id="edit_comment" rows="4" class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:border-[#FFB347]" required></textarea>
                </div>
                
                <button type="submit" class="w-full bg-[#FFB347] text-[#0B1E33] py-3 rounded-lg font-semibold hover:bg-[#FFA726] transition">
                    <i class="fas fa-save mr-2"></i> Kemaskini
                </button>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Form -->
    <form id="deleteForm" method="POST" action="" style="display: none;">
        <input type="hidden" name="feedback_id" id="delete_feedback_id">
        <input type="hidden" name="delete_feedback" value="1">
    </form>
    
    <script>
        // Rating Chart
        const ctx = document.getElementById('ratingChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['1 Star', '2 Star', '3 Star', '4 Star', '5 Star'],
                datasets: [{
                    label: 'Number of Reviews',
                    data: [
                        <?php echo $stats['one_star'] ?? 0; ?>,
                        <?php echo $stats['two_star'] ?? 0; ?>,
                        <?php echo $stats['three_star'] ?? 0; ?>,
                        <?php echo $stats['four_star'] ?? 0; ?>,
                        <?php echo $stats['five_star'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#EF4444',
                        '#F59E0B',
                        '#FBBF24',
                        '#3B82F6',
                        '#10B981'
                    ],
                    borderWidth: 0,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        function openEditModal(id, rating, comment) {
            document.getElementById('edit_feedback_id').value = id;
            document.getElementById('edit_rating').value = rating;
            document.getElementById('edit_comment').value = comment;
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
        
        function confirmDelete(id) {
            if(confirm('Adakah anda pasti mahu memadam feedback ini? Tindakan ini tidak boleh dibatalkan.')) {
                document.getElementById('delete_feedback_id').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            let modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
        
        // Handle ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
</body>
</html>
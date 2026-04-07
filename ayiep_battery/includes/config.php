<?php
// Mulakan session untuk login
session_start();
// SETTING DATABASE 
define('DB_HOST', 'localhost');     // Host database
define('DB_USER', 'root');          // Username XAMPP
define('DB_PASS', '');              // Password XAMPP (kosong)
define('DB_NAME', 'ayiep_battery'); // Nama database 

// FUNCTION SAMBUNG DATABASE
function connectDB() {
    // Cuba sambung ke database
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check kalau connection error
    if ($conn->connect_error) {
        die("Sambungan database gagal: " . $conn->connect_error);
    }
    
    // Set charset ke UTF8 supaya boleh simpan bahasa melayu
    $conn->set_charset("utf8");
    
    return $conn;
}

// FUNCTION CHECK LOGIN
function isLoggedIn() {
    // Return true kalau user_id wujud dalam session
    return isset($_SESSION['user_id']);
}

// FUNCTION CHECK ADMIN
function isAdmin() {
    // Return true kalau user_type adalah 'admin'
    return (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin');
}

// FUNCTION REDIRECT (pergi ke page lain)
function redirect($url) {
    header("Location: $url");
    exit(); // Hentikan script
}

// FUNCTION GENERATE NOMBOR BOOKING
function generateBookingNo() {
    // Format: AYIEP + Tarikh (Ymd) + 4 digit random
    // Contoh: AYIEP202603181234
    return 'AYIEP' . date('Ymd') . rand(1000, 9999);
}

// FUNCTION DAPATKAN MAKLUMAT USER
function getUserById($user_id) {
    $conn = connectDB();
    
    // Query guna prepared statement (elak SQL injection)
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Ambil data
    $user = $result->fetch_assoc();
    
    // Tutup connection
    $stmt->close();
    $conn->close();
    
    return $user;
}

// FUNCTION DAPATKAN MAKLUMAT BATERI
function getBatteryById($battery_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT * FROM batteries WHERE battery_id = ?");
    $stmt->bind_param("i", $battery_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $battery = $result->fetch_assoc();
    
    $stmt->close();
    $conn->close();
    
    return $battery;
}

// FUNCTION DAPATKAN SEMUA LOKASI (KL & SELANGOR)
function getAllLocations() {
    $conn = connectDB();
    
    // Ambil semua location yang active, susun ikut state
    $result = $conn->query("SELECT * FROM locations WHERE is_active = 1 ORDER BY state, area");
    
    $locations = [];
    while($row = $result->fetch_assoc()) {
        $locations[] = $row;
    }
    
    $conn->close();
    
    return $locations;
}

// FUNCTION DAPATKAN SEMUA BATERI
function getAllBatteries() {
    $conn = connectDB();
    
    // Ambil semua bateri, susun ikut brand
    $result = $conn->query("SELECT * FROM batteries ORDER BY brand, price");
    
    $batteries = [];
    while($row = $result->fetch_assoc()) {
        $batteries[] = $row;
    }
    
    $conn->close();
    
    return $batteries;
}

// FUNCTION SIMPAN NOTIFICATION DALAM DATABASE
function createNotification($user_id, $booking_id, $message) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, booking_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $booking_id, $message);
    
    if ($stmt->execute()) {
        $notif_id = $stmt->insert_id;
    } else {
        $notif_id = false;
    }
    
    $stmt->close();
    $conn->close();
    
    return $notif_id;
}
?>
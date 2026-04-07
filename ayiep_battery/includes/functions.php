<?php
// Panggil config dulu
require_once 'config.php';
// FUNCTION UNTUK HASH PASSWORD
function hashPassword($password) {
    // Guna password_hash() yang selamat
    return password_hash($password, PASSWORD_DEFAULT);
}

// FUNCTION UNTUK VERIFY PASSWORD
function verifyPassword($password, $hash) {
    // Bandingkan password dengan hash
    return password_verify($password, $hash);
}

// FUNCTION UNTUK REGISTER USER BARU
function registerUser($full_name, $email, $password, $phone, $address) {
    $conn = connectDB();
    
    // Check email dah ada ke belum
    $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $check->close();
        $conn->close();
        return ['success' => false, 'message' => 'Email sudah didaftarkan!'];
    }
    $check->close();
    
    // Hash password
    $hashed_password = hashPassword($password);
    
    // Insert user baru
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, address, user_type) VALUES (?, ?, ?, ?, ?, 'customer')");
    $stmt->bind_param("sssss", $full_name, $email, $hashed_password, $phone, $address);
    
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $stmt->close();
        $conn->close();
        return ['success' => true, 'user_id' => $user_id];
    } else {
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'Register gagal: ' . $conn->error];
    }
}

// FUNCTION UNTUK LOGIN USER
function loginUser($email, $password) {
    $conn = connectDB();
    
    // Cari user dalam database
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Verify password
        // Verify password - allow plain text sementara
         if (verifyPassword($password, $row['password']) || $password == $row['password']) {
            $stmt->close();
            $conn->close();
            return ['success' => true, 'user' => $row];
        } else {
            $stmt->close();
            $conn->close();
            return ['success' => false, 'message' => 'Password salah!'];
        }
    } else {
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'Email tidak dijumpai!'];
    }
}

// FUNCTION UNTUK BUAT BOOKING BARU
function createBooking($user_id, $battery_id, $location_id, $booking_date, $booking_time, $vehicle_model, $vehicle_plate, $notes) {
    $conn = connectDB();
    
    // Dapatkan harga bateri
    $battery = getBatteryById($battery_id);
    if (!$battery) {
        return ['success' => false, 'message' => 'Bateri tidak dijumpai!'];
    }
    
    // Dapatkan service fee lokasi
    $location = getLocationById($location_id);
    if (!$location) {
        return ['success' => false, 'message' => 'Lokasi tidak dijumpai!'];
    }
    
    // Kira total amount
    $total_amount = $battery['price'] + $location['service_fee'];
    
    // Generate nombor booking
    $booking_no = generateBookingNo();
    
    // Insert booking
    $stmt = $conn->prepare("INSERT INTO bookings (booking_no, user_id, battery_id, location_id, booking_date, booking_time, vehicle_model, vehicle_plate, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siiissssds", $booking_no, $user_id, $battery_id, $location_id, $booking_date, $booking_time, $vehicle_model, $vehicle_plate, $total_amount, $notes);
    
    if ($stmt->execute()) {
        $booking_id = $stmt->insert_id;
        $stmt->close();
        
        // Kurangkan stock bateri
        $update = $conn->prepare("UPDATE batteries SET stock = stock - 1 WHERE battery_id = ?");
        $update->bind_param("i", $battery_id);
        $update->execute();
        $update->close();
        
        // Buat notification untuk customer
        $notif_message = "Tempahan anda #$booking_no telah diterima. Sila tunggu pengesahan.";
        createNotification($user_id, $booking_id, $notif_message);
        
        // Buat notification untuk admin
        $admin_notif = "Tempahan baru #$booking_no dari " . $_SESSION['user_name'];
        
        // Cari semua admin
        $admins = $conn->query("SELECT user_id FROM users WHERE user_type = 'admin'");
        while($admin = $admins->fetch_assoc()) {
            createNotification($admin['user_id'], $booking_id, $admin_notif);
        }
        
        $conn->close();
        return ['success' => true, 'booking_id' => $booking_id, 'booking_no' => $booking_no];
        
    } else {
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'Booking gagal: ' . $conn->error];
    }
}

// FUNCTION DAPATKAN MAKLUMAT LOKASI
function getLocationById($location_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("SELECT * FROM locations WHERE location_id = ?");
    $stmt->bind_param("i", $location_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $location = $result->fetch_assoc();
    
    $stmt->close();
    $conn->close();
    
    return $location;
}

// FUNCTION DAPATKAN BOOKING USER
function getUserBookings($user_id) {
    $conn = connectDB();
    
    $stmt = $conn->prepare("
        SELECT b.*, bat.brand, bat.model, bat.size, loc.area, loc.state 
        FROM bookings b
        JOIN batteries bat ON b.battery_id = bat.battery_id
        JOIN locations loc ON b.location_id = loc.location_id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $bookings = [];
    while($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $bookings;
}
?>
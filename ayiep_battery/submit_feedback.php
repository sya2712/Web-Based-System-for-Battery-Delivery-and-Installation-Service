<?php
// ============================================
// SUBMIT FEEDBACK - AYIEP BATTERY
// ============================================

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check user login
if(!isLoggedIn()) {
    $_SESSION['error'] = "Sila login terlebih dahulu untuk memberi feedback";
    header('Location: login.php');
    exit;
}

// Get user data
$user_id = $_SESSION['user_id'];

// Get form data
$booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

// Validate
if($booking_id <= 0) {
    $_SESSION['error'] = "Sila pilih tempahan untuk diberi feedback";
    header('Location: index.php#reviews');
    exit;
}

if($rating < 1 || $rating > 5) {
    $_SESSION['error'] = "Sila pilih rating (1-5 bintang)";
    header('Location: index.php#reviews');
    exit;
}

if(empty($comment)) {
    $_SESSION['error'] = "Sila masukkan komen anda";
    header('Location: index.php#reviews');
    exit;
}

// Connect to database
$conn = connectDB();

// Check if booking belongs to user and is completed
$check_query = $conn->prepare("
    SELECT booking_id, booking_status FROM bookings 
    WHERE booking_id = ? AND user_id = ?
");
$check_query->bind_param("ii", $booking_id, $user_id);
$check_query->execute();
$result = $check_query->get_result();

if($result->num_rows == 0) {
    $_SESSION['error'] = "Tempahan tidak ditemui";
    header('Location: index.php#reviews');
    exit;
}

$booking = $result->fetch_assoc();
if($booking['booking_status'] != 'completed') {
    $_SESSION['error'] = "Hanya tempahan yang telah siap (completed) boleh diberi feedback";
    header('Location: index.php#reviews');
    exit;
}

// Check if feedback already exists for this booking
$check_feedback = $conn->prepare("
    SELECT feedback_id FROM feedback WHERE booking_id = ?
");
$check_feedback->bind_param("i", $booking_id);
$check_feedback->execute();
$feedback_result = $check_feedback->get_result();

if($feedback_result->num_rows > 0) {
    $_SESSION['error'] = "Anda sudah memberi feedback untuk tempahan ini";
    header('Location: index.php#reviews');
    exit;
}

// Insert feedback
$stmt = $conn->prepare("INSERT INTO feedback (user_id, booking_id, rating, comment) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $user_id, $booking_id, $rating, $comment);

if($stmt->execute()) {
    $_SESSION['success'] = "Terima kasih! Feedback anda telah dihantar.";
} else {
    $_SESSION['error'] = "Maaf, ada masalah teknikal. Sila cuba lagi.";
}

// Close connections
$stmt->close();
$check_query->close();
$check_feedback->close();
$conn->close();

// Redirect back to homepage reviews section
header('Location: index.php#reviews');
exit;
?>
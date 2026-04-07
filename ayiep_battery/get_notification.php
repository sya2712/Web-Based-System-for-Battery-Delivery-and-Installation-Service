<?php
session_start();
include 'db_connect.php';

// Pastikan user login - guna session yang korang dah ada
$user_id = $_SESSION['user_id']; // atau apa nama session korang

$sql = "SELECT id, message, created_at 
        FROM notifications 
        WHERE user_id = '$user_id' AND is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 5";

$result = mysqli_query($conn, $sql);

$notifications = [];
while($row = mysqli_fetch_assoc($result)) {
    $notifications[] = $row;
}

echo json_encode($notifications);
?>
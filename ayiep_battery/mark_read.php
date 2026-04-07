<?php
session_start();
include 'db_connect.php';

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error']);
    exit;
}

$notif_id = isset($_POST['notif_id']) ? $_POST['notif_id'] : 0;

if($notif_id > 0) {
    $user_id = $_SESSION['user_id'];
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = '$notif_id' AND user_id = '$user_id'";
    mysqli_query($conn, $sql);
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error']);
}
?>
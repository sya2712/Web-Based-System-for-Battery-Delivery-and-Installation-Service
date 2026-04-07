<?php
// Panggil config
require_once '../includes/config.php';

// Buang semua session
session_destroy();

// Pergi balik ke admin login page
redirect('login.php');
?>
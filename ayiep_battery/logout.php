<?php
// Panggil config
require_once 'includes/config.php';

// Buang semua session
session_destroy();

// Pergi balik ke login page
redirect('login.php');
?>
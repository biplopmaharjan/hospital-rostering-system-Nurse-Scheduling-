<?php
// Redirect to appropriate page if logged in, otherwise to login
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'admin') {
        redirect('admin/dashboard.php');
    } elseif ($role === 'nurse') {
        redirect('nurse/home.php');
    } else {
        redirect('home.php');
    }
} else {
    redirect('login.php');
}
?>

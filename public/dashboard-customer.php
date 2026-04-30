<?php
session_start();


if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'customer') {
    header('Location: customer-home.php');
    exit();
}

header('Location: login.php');
exit();
?>
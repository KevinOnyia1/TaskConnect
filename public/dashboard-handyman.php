<?php
session_start();


if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'handyman') {
    header('Location: handyman-home.php');
    exit();
}

header('Location: login.php');
exit();
?>
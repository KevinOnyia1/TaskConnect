<?php
session_start();

/*
|--------------------------------------------------------------------------
| Root Entry Point
| This file lives OUTSIDE /public
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['user_id'])) {

    if ($_SESSION['user_type'] === 'customer') {
        header('Location: public/customer/home.php');
        exit();
    }

    if ($_SESSION['user_type'] === 'handyman') {
        header('Location: public/handyman/home.php');
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| Default: Send guests to landing page
|--------------------------------------------------------------------------
*/
header('Location: public/landing.php');
exit();

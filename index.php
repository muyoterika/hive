<?php
session_start();

if (isset($_SESSION['user_id'])) {
    if ((int) ($_SESSION['user_code'] ?? 0) === 3) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: hives_hub.php');
    }
    exit();
}

header('Location: login.php');
exit();

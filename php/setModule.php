<?php
session_start();

if(!isset($_SESSION['userID'])){
    echo '<script type="text/javascript">';
    echo 'window.location.href = "login.html";</script>';
} else {
    //$_SESSION['module'] = isset($_POST['module']) ? $_POST['module'] : '';
    //echo 'window.location.href = "../index.php";</script>';
    require_once __DIR__ . '/permissions.php';
    $requested = isset($_GET['module']) ? $_GET['module'] : '';
    if ($requested !== '' && !can('module.' . $requested)) {
        echo '<script type="text/javascript">';
        echo 'window.location.href = "../home.php";</script>';
        exit;
    }
    $_SESSION['module'] = $requested;
    echo '<script type="text/javascript">';
    echo 'window.location.href = "../index.php";</script>';
}
?>
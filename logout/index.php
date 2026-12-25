<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    if(isset($_SESSION["user_id"])) {
        session_unset();
        session_destroy();
        header('Location: ../');
        $conn->close();
        exit();
    } else {
        header('Location: ../');
        $conn->close();
        exit();
    }
?>
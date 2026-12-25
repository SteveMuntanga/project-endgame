<?php
    if (file_exists('../../assets/php_includes/config.php') && file_exists('../../assets/php_includes/admin_module.php')) {
        require_once '../../assets/php_includes/config.php';
        require_once '../../assets/php_includes/admin_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(!isset($_SESSION["user_id"])) {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }

    if(!isset($_SESSION["admin_id"])) {
        header('Location: ../login/');
        $conn->close();
        exit();
    }

    if($user_role !== "Admin") {
        header('Location: ../');
        $conn->close();
        exit();
    }

    if(isset($_GET["user"])) {
        $profile_id = $_GET["user"];
        if(containsOnlyNumbers($profile_id) == FALSE) {
            header('Location: ../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../');
        $conn->close();
        exit();
    }

    $sql = "SELECT profile_id FROM users WHERE profile_id = ? AND listing_eligible = ?";
    $stmt = $conn->prepare($sql);
    $listing_eligible = TRUE;
    $stmt->bind_param("ii", $profile_id, $listing_eligible);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        try {
            $conn->begin_transaction();
            $sql = "UPDATE users SET listing_eligible = ? WHERE profile_id = ?";
            $stmt = $conn->prepare($sql);
            $listing_eligible = FALSE;
            $stmt->bind_param("ii", $listing_eligible, $profile_id);
            $stmt->execute();
            $stmt->close();
            $conn->commit();
            header('Location: ../');
            $conn->close();
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            error_log($e->getMessage());
            header('Location: ../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../');
        $conn->close();
        exit();
    }
?>
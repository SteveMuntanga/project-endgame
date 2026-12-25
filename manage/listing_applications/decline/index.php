<?php
    if (file_exists('../../../assets/php_includes/config.php') && file_exists('../../../assets/php_includes/admin_module.php')) {
        require_once '../../../assets/php_includes/config.php';
        require_once '../../../assets/php_includes/admin_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(!isset($_SESSION["user_id"])) {
        header('Location: ../../../login/');
        $conn->close();
        exit();
    }

    if(!isset($_SESSION["admin_id"])) {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }

    if($user_role !== "Admin") {
        header('Location: ../../');
        $conn->close();
        exit();
    }

    if(isset($_GET["id"])) {
        $listing_application_id = $_GET["id"];
        if(containsOnlyNumbers($listing_application_id) == FALSE) {
            header('Location: ../../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../../');
        $conn->close();
        exit();
    }
    $sql = "SELECT user_id FROM listing_applications WHERE id = ? AND declined = ?";
    $stmt = $conn->prepare($sql);
    $listing_eligible = TRUE;
    $application_declined = FALSE;
    $stmt->bind_param("ii", $listing_application_id, $application_declined);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_id = $row["user_id"];
        try {
            $conn->begin_transaction();
            $sql = "UPDATE listing_applications SET declined = ? WHERE user_id = ? AND id = ?";
            $stmt = $conn->prepare($sql);
            $application_declined = !$application_declined;
            $stmt->bind_param("iii", $application_declined, $user_id, $listing_application_id);
            $stmt->execute();
            $conn->commit();
            $stmt->close();
            header('Location: ../');
            $conn->close();
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            error_log($e->getMessage());
            header('Location: ../../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../../');
        $conn->close();
        exit();
    }
?>
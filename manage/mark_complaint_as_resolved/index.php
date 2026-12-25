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
        header('Location: ../../login/');
        $conn->close();
        exit();
    }

    if(isset($_GET["id"])) {
        $complaint_id = $_GET["id"];
        if(containsOnlyNumbers($complaint_id)) {
            try {
                $conn->begin_transaction();
                $sql = "DELETE FROM complaints WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $complaint_id);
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
    } else {
        header('Location: ../');
        $conn->close();
        exit();
    }
?>
<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in) {
        if(isset($_GET["item"])) {
            $listing_id = $_GET["item"];
            if(containsOnlyLettersAndNumbers($listing_id)) {
                $sql = "SELECT id FROM listings WHERE listing_id = ? AND seller_id <> ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $listing_id, $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $sql = "SELECT id FROM cart_items WHERE listing_id = ? AND user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $listing_id, $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        try {
                            $conn->begin_transaction();
                            $sql = "DELETE FROM cart_items WHERE user_id = ? AND listing_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("is", $user_id, $listing_id);
                            $stmt->execute();
                            $conn->commit();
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
                        header('Location: ../');
                        $conn->close();
                        exit();
                    }
                } else {
                    header('Location: ../../');
                    $conn->close();
                    exit();
                } 
            } else {
                header('Location: ../../');
                $conn->close();
                exit();
            }
        } else {
            header('Location: ../../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }
?>
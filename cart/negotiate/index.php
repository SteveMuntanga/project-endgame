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
                $sql = "SELECT id, price, min_price FROM listings WHERE listing_id = ? AND seller_id <> ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $listing_id, $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $price = (int) $row['price'];
                    $min_price = (int) $row['min_price'];
                    if($price > $min_price) {
                        $sql = "SELECT price AS cart_price FROM cart_items WHERE listing_id = ? AND user_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("si", $listing_id, $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            $cart_price = (int) $row['cart_price'];
                            if($cart_price === $price) {
                                $price = random_int($min_price, $price);
                                try {
                                    $conn->begin_transaction();
                                    $sql = "UPDATE cart_items SET price = ? WHERE listing_id = ? AND user_id = ?";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("isi", $price, $listing_id, $user_id);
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
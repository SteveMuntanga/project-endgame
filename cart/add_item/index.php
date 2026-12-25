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
                $sql = "SELECT l.id, l.price FROM listings l 
                JOIN users u ON l.seller_id = u.user_id
                WHERE l.listing_id = ? AND l.seller_id <> ? AND u.town_id <> ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sii", $listing_id, $user_id, $my_town_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $price = $row['price'];
                    $sql = "SELECT id FROM cart_items WHERE listing_id = ? AND user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $listing_id, $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();

                    if($result->num_rows > 0) {
                        header('Location: ../');
                        $conn->close();
                        exit();
                    }

                    $sql = "SELECT COUNT(id) AS cart_items FROM cart_items WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $cart_items = (int) $row["cart_items"];
                        if($cart_items > 7) {
                            header('Location: ../');
                            $conn->close();
                            exit();
                        }
                    }

                    try {
                        $conn->begin_transaction();
                        $sql = "INSERT INTO cart_items (user_id, price, listing_id) VALUES (?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("iis", $user_id, $price, $listing_id);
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
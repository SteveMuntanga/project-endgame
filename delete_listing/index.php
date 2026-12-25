<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in) {
        if(isset($_GET["item"])) {
            $listing_id = $_GET["item"];
            if(containsOnlyLettersAndNumbers($listing_id)) {
                try {
                    $datetime_1day_ago = date("Y-m-d H:i:s", strtotime("-1 day", strtotime($datetimenow)));

                    // start the transaction FIRST so the FOR UPDATE locks are held
                    $conn->begin_transaction();

                    // check existence and ownership (locks the listing row)
                    $sql = "SELECT u.profile_id FROM users u JOIN listings l ON u.user_id = l.seller_id WHERE l.listing_id = ? AND l.seller_id = ? FOR UPDATE";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $listing_id, $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];

                        // lock ALL orders on this listing, then check them in PHP
                        $sql = "SELECT order_status, last_updated FROM orders WHERE listing_id = ? FOR UPDATE";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $listing_id);
                        $stmt->execute();
                        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        $stmt->close();

                        $blocked = FALSE;
                        foreach ($orders as $order) {
                            $status = $order["order_status"];
                            // active order (anything other than awaiting payment / fulfilled)
                            if($status !== $order_awaiting_payment && $status !== $order_fulfilled) {
                                $blocked = TRUE;
                                break;
                            }
                            // order fulfilled less than 24 hours ago
                            if($status === $order_fulfilled && $order["last_updated"] > $datetime_1day_ago) {
                                $blocked = TRUE;
                                break;
                            }
                        }

                        if($blocked) {
                            $conn->rollback();
                            header('Location: ../profile/');
                            $conn->close();
                            exit();
                        } else {
                            // get receipt file names BEFORE the rows are deleted
                            // (awaiting payment orders, and fulfilled orders 24 hours old or older)
                            $sql = "SELECT dr.image_name FROM delivery_receipts dr
                            JOIN orders o ON dr.order_id = o.order_id
                            WHERE o.listing_id = ? AND (o.order_status = ? OR (o.order_status = ? AND o.last_updated <= ?))";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("ssss", $listing_id, $order_awaiting_payment, $order_fulfilled, $datetime_1day_ago);
                            $stmt->execute();
                            $receipt_images = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), "image_name");
                            $stmt->close();

                            // delete from likes
                            $sql = "DELETE FROM likes WHERE listing_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("s", $listing_id);
                            $stmt->execute();
                            $stmt->close();
                            // delete from sponsored
                            $sql = "DELETE FROM sponsored WHERE listing_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("s", $listing_id);
                            $stmt->execute();
                            $stmt->close();
                            // delete from cart_items
                            $sql = "DELETE FROM cart_items WHERE listing_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("s", $listing_id);
                            $stmt->execute();
                            $stmt->close();
                            // delete from listing_pics
                            $sql = "DELETE FROM listing_pics WHERE listing_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("s", $listing_id);
                            $stmt->execute();
                            $stmt->close();
                            // delete from receipts
                            $sql = "DELETE FROM delivery_receipts WHERE order_id IN (
                                SELECT order_id FROM orders
                                WHERE listing_id = ? AND (order_status = ? OR (order_status = ? AND last_updated <= ?))
                            )";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("ssss", $listing_id, $order_awaiting_payment, $order_fulfilled, $datetime_1day_ago);
                            $stmt->execute();
                            $stmt->close();
                            // delete listing orders
                            $sql = "DELETE FROM orders WHERE listing_id = ? AND (order_status = ? OR (order_status = ? AND last_updated <= ?))";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("ssss", $listing_id, $order_awaiting_payment, $order_fulfilled, $datetime_1day_ago);
                            $stmt->execute();
                            $stmt->close();
                            // finally delete from listings
                            $sql = "DELETE FROM listings WHERE listing_id = ? AND seller_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("si", $listing_id, $user_id);
                            $stmt->execute();
                            $stmt->close();

                            $conn->commit();

                            // only AFTER the commit succeeded, delete the files
                            $listing_folder = "../assets/images/marketplace/{$profile_id}/{$listing_id}";
                            rm_dir($listing_folder);

                            // remove receipt files
                            foreach ($receipt_images as $receipt_image) {
                                $receipt_path = "../assets/images/delivery_receipts/{$profile_id}/{$receipt_image}";
                                if(is_file($receipt_path) && !unlink($receipt_path)) {
                                    error_log("Failed to remove receipt: " . $receipt_path);
                                }
                            }

                            header('Location: ../profile/');
                            $conn->close();
                            exit();
                        }
                    } else {
                        // listing not found or not owned by this user
                        $conn->rollback();
                        header('Location: ../');
                        $conn->close();
                        exit();
                    }
                } catch (Throwable $e) {
                    $conn->rollback();
                    error_log($e->getMessage());
                    header('Location: ../profile/');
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
        header('Location: ../login/');
        $conn->close();
        exit();
    }
?>
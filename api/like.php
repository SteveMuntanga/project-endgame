<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
        if($logged_in) {
            if($_SERVER['REQUEST_METHOD'] == 'POST') {
                $listing_id = $_POST['listing_id'];
                if(containsOnlyLettersAndNumbers($listing_id)) {
                    // Check whether the listing exists and lock it during the transaction
                    $sql = "SELECT listing_id FROM listings WHERE listing_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $listing_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows === 1) {
                        try {
                            $conn->begin_transaction();
                            // Check whether the user has already liked this listing
                            $stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND listing_id = ?");
                            $stmt->bind_param("is", $user_id, $listing_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $stmt->close();
                            if($result->num_rows === 1) {
                                // Unlike
                                $stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND listing_id = ?");
                                $stmt->bind_param("is", $user_id, $listing_id);
                                $stmt->execute();
                                $stmt->close();
                                $liked = false;

                            } else {
                                // Like
                                $stmt = $conn->prepare("INSERT INTO likes (user_id, listing_id) VALUES (?, ?)");
                                $stmt->bind_param("is", $user_id, $listing_id);
                                $stmt->execute();
                                $stmt->close();
                                $liked = true;
                            }
                            // Get updated total likes
                            $sql = "SELECT COUNT(id) AS total_likes FROM likes WHERE listing_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("s", $listing_id);
                            $stmt->execute();
                            $likes_result = $stmt->get_result();
                            $stmt->close();
                            if($likes_result->num_rows > 0) {
                                $likes_row = $likes_result->fetch_assoc();
                                $total_likes = $likes_row["total_likes"];
                            }
                            $conn->commit();
                            // Send response
                            echo json_encode([
                                "success" => true,
                                "liked" => $liked,
                                "total_likes" => $total_likes
                            ]);
                        } catch(Exception $e) {
                            $conn->rollback();
                            error_log($e->getMessage());
                            http_response_code(500);
                            echo json_encode([
                                "success" => false
                            ]);
                        }
                    }
                }
            }
        }
    }
?>
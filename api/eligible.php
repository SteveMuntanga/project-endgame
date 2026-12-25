<?php
    if (file_exists('../assets/php_includes/config.php') && file_exists('../assets/php_includes/admin_module.php')) {
        require_once '../assets/php_includes/config.php';
        require_once '../assets/php_includes/admin_module.php';
        if(isset($_SESSION["user_id"])) {
            if(isset($_SESSION["admin_id"])) {
                if($user_role === "Admin") {
                    if($_SERVER['REQUEST_METHOD'] == 'POST') {
                        $profile_id = $_POST['user'];
                        if(containsOnlyNumbers($profile_id)) {
                            $sql = "SELECT profile_picture, username, town_name
                            FROM users JOIN towns ON users.town_id = towns.id
                            WHERE profile_id = ? AND listing_eligible = ?";
                            $stmt = $conn->prepare($sql);
                            $listing_eligible = TRUE;
                            $stmt->bind_param("ii", $profile_id, $listing_eligible);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $stmt->close();
                            if($result->num_rows > 0) {
                                $row = $result->fetch_assoc();
                                $user_username = $row["username"];
                                $profile_picture = $row["profile_picture"];
                                $town_name = $row["town_name"];

                                $sql = "SELECT COUNT(*) AS total_listings from listings
                                JOIN users ON listings.seller_id = users.user_id
                                WHERE users.profile_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $profile_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $stmt->close();
                                if($result->num_rows > 0) {
                                    $row = $result->fetch_assoc();
                                    $total_listings = $row["total_listings"];

                                    $sql = "SELECT COUNT(*) AS total_orders from listings
                                    JOIN users ON listings.seller_id = users.user_id
                                    JOIN orders ON listings.listing_id = orders.listing_id
                                    WHERE users.profile_id = ? AND orders.order_status = ?";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("is", $profile_id, $order_fulfilled);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $stmt->close();
                                    if($result->num_rows > 0) {
                                        $row = $result->fetch_assoc();
                                        $total_orders = $row["total_orders"];
                                        // Send response
                                        echo json_encode([
                                            "success" => true,
                                            "user_username" => htmlspecialchars($user_username),
                                            "profile_picture" => $profile_picture,
                                            "town_name" => htmlspecialchars($town_name),
                                            "total_listings" => $total_listings,
                                            "total_orders" => $total_orders
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
?>
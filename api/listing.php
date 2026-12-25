<?php
    if (file_exists('../assets/php_includes/config.php') && file_exists('../assets/php_includes/admin_module.php')) {
        require_once '../assets/php_includes/config.php';
        require_once '../assets/php_includes/admin_module.php';
        if(isset($_SESSION["user_id"]) && isset($_SESSION["admin_id"])) {
            if($_SERVER['REQUEST_METHOD'] == 'POST') {
                $listing_id = $_POST['listing_id'];
                if(containsOnlyLettersAndNumbers($listing_id)) {
                    $sql = "SELECT u.profile_id, u.username, l.product_name, l.price, l.delivery_fee, l.date_created, lp.image_name
                    FROM users u
                    JOIN listings l ON l.seller_id = u.user_id
                    JOIN listing_pics lp ON lp.listing_id = l.listing_id
                    WHERE l.listing_id = ? AND lp.image_order = 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $listing_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                        $seller_username = $row["username"];
                        $delivery_fee = $row["delivery_fee"];
                        $price = $row["price"];
                        $image_name = $row["image_name"];
                        $product_name = $row["product_name"];
                        $date_created = $row["date_created"];
                        $amount = calculate_total($price, $delivery_fee, $percentage_commision);
                        $time_ago = time_ago($date_created, $datetimenow);
                        // Send response
                        echo json_encode([
                            "success" => true,
                            "profile_id" => $profile_id,
                            "product_name" => htmlspecialchars($product_name),
                            "image_name" => $image_name,
                            "seller_username" => htmlspecialchars($seller_username),
                            "amount" => $amount,
                            "time_ago" => $time_ago
                        ]);
                    }
                }
            }
        }
    }
?>
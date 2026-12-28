<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(!isset($_SESSION["user_id"])) {
        header('Location: ../');
        $conn->close();
        exit();
    } else {
        $email = $password = FALSE;
        $datetime_1day_ago = date("Y-m-d H:i:s", strtotime("-1 day", strtotime($datetimenow)));
        if(!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        if(isset($_POST["submit"])) {
            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                if(isset($_POST["email"]) && isset($_POST["password"])) {
                    $email = $_POST["email"];
                    $password = $_POST["password"];
                    $email = trim($email);
                    $email = strtolower($email);
                    if(empty($email) || empty($password)) {
                        $message = "Please fill in all fields";
                    } else {
                        if (filter_var($email, FILTER_VALIDATE_EMAIL) == FALSE) {
                            $message = "Please enter valid email";
                        } else {
                            $stmt = $conn->prepare("SELECT profile_id, profile_picture, cover_photo, pwd FROM users WHERE email = ? AND user_id = ?");
                            $stmt->bind_param("si", $email, $user_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $stmt->close();
                            if($result->num_rows === 1) {
                                $row = $result->fetch_assoc();
                                $profile_id = $row["profile_id"];
                                $profile_picture = $row["profile_picture"];
                                $cover_photo = $row["cover_photo"];
                                $pwd = $row["pwd"];
                                if(password_verify($password, $pwd) == FALSE) {
                                    session_unset();
                                    session_destroy();
                                    header('Location: ../');
                                    $conn->close();
                                    exit();
                                } else {
                                    try {
                                        $conn->begin_transaction();
                                        // check if any of your listings is awaiting delivery
                                        $sql = "SELECT o.order_status FROM orders o
                                        JOIN listings l ON o.listing_id = l.listing_id
                                        WHERE l.seller_id = ? AND o.order_status = ? FOR UPDATE";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("is", $user_id, $order_awaiting_seller);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        $stmt->close();
                                        if($result->num_rows > 0) {
                                            $message = "There's an item someone paid for that you need to ship. Check orders.";
                                        } else {
                                            // check if any of your listings is in transit
                                            $sql = "SELECT o.order_status FROM orders o
                                            JOIN listings l ON o.listing_id = l.listing_id
                                            WHERE l.seller_id = ? AND o.order_status = ? FOR UPDATE";
                                            $stmt = $conn->prepare($sql);
                                            $stmt->bind_param("is", $user_id, $order_in_transit);
                                            $stmt->execute();
                                            $result = $stmt->get_result();
                                            $stmt->close();
                                            if($result->num_rows > 0) {
                                                $message = "An item ordered from you is in transit. Please wait until it's delivered and we pay you";
                                            } else {
                                                // check there's any item we need to pay you for
                                                $sql = "SELECT o.order_status FROM orders o
                                                JOIN listings l ON o.listing_id = l.listing_id
                                                WHERE l.seller_id = ? AND o.order_status = ? FOR UPDATE";
                                                $stmt = $conn->prepare($sql);
                                                $stmt->bind_param("is", $user_id, $order_awaiting_settlement);
                                                $stmt->execute();
                                                $result = $stmt->get_result();
                                                $stmt->close();
                                                if($result->num_rows > 0) {
                                                    $message = "There's an item you delivered that we haven't paid you for. Please wait until we settle you.";
                                                } else {
                                                    // check if there is any order that was completed less than 24 hours
                                                    $sql = "SELECT o.order_status FROM orders o
                                                    JOIN listings l ON o.listing_id = l.listing_id
                                                    WHERE l.seller_id = ? AND o.order_status = ? AND o.last_updated > ? FOR UPDATE";
                                                    $stmt = $conn->prepare($sql);
                                                    $stmt->bind_param("iss", $user_id, $order_awaiting_seller, $datetime_1day_ago);
                                                    $stmt->execute();
                                                    $result = $stmt->get_result();
                                                    $stmt->close();
                                                    if($result->num_rows > 0) {
                                                        $message = "Wait until a day passes after fulfilling last order";
                                                    } else {
                                                        // check if any of your orders is awaiting delivery
                                                        $sql = "SELECT o.order_status FROM orders o
                                                        JOIN listings l ON o.listing_id = l.listing_id
                                                        WHERE o.user_id = ? AND o.order_status = ? FOR UPDATE";
                                                        $stmt = $conn->prepare($sql);
                                                        $stmt->bind_param("is", $user_id, $order_awaiting_seller);
                                                        $stmt->execute();
                                                        $result = $stmt->get_result();
                                                        $stmt->close();
                                                        if($result->num_rows > 0) {
                                                            $message = "There's an item you paid for. Please wait for seller to send the item.";
                                                        } else {
                                                            // check if any of your orders is in transit
                                                            $sql = "SELECT o.order_status FROM orders o
                                                            JOIN listings l ON o.listing_id = l.listing_id
                                                            WHERE o.user_id = ? AND o.order_status = ? FOR UPDATE";
                                                            $stmt = $conn->prepare($sql);
                                                            $stmt->bind_param("is", $user_id, $order_in_transit);
                                                            $stmt->execute();
                                                            $result = $stmt->get_result();
                                                            $stmt->close();
                                                            if($result->num_rows > 0) {
                                                                $message = "An item you orderes is in transit. Please wait until it's delivered.";
                                                            } else {
                                                                // check there's any item we need to pay seller
                                                                $sql = "SELECT o.order_status FROM orders o
                                                                JOIN listings l ON o.listing_id = l.listing_id
                                                                WHERE o.user_id = ? AND o.order_status = ? FOR UPDATE";
                                                                $stmt = $conn->prepare($sql);
                                                                $stmt->bind_param("is", $user_id, $order_awaiting_settlement);
                                                                $stmt->execute();
                                                                $result = $stmt->get_result();
                                                                $stmt->close();
                                                                if($result->num_rows > 0) {
                                                                    $message = "There's an order yet to be completed. Please try again later";
                                                                } else {
                                                                    // check if there is any order that was completed less than 24 hours
                                                                    $sql = "SELECT o.order_status FROM orders o
                                                                    JOIN listings l ON o.listing_id = l.listing_id
                                                                    WHERE o.user_id = ? AND o.order_status = ? AND o.last_updated > ? FOR UPDATE";
                                                                    $stmt = $conn->prepare($sql);
                                                                    $stmt->bind_param("iss", $user_id, $order_awaiting_seller, $datetime_1day_ago);
                                                                    $stmt->execute();
                                                                    $result = $stmt->get_result();
                                                                    $stmt->close();
                                                                    if($result->num_rows > 0) {
                                                                        $message = "Wait until a day passes after fulfilling last order";
                                                                    } else {
                                                                        // delete listings
                                                                        $sql = "SELECT listing_id FROM listings WHERE seller_id = ? FOR UPDATE";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $result = $stmt->get_result();
                                                                        $stmt->close();
                                                                        if($result->num_rows > 0) {
                                                                            while ($row = $result->fetch_assoc()) {
                                                                                $listing_id = $row["listing_id"];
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
                                                                                $sql = "DELETE FROM delivery_receipts WHERE order_id IN (SELECT order_id FROM orders WHERE listing_id = ?)";
                                                                                $stmt = $conn->prepare($sql);
                                                                                $stmt->bind_param("s", $listing_id);
                                                                                $stmt->execute();
                                                                                $stmt->close();
                                                                                // delete listing orders
                                                                                $sql = "DELETE FROM orders WHERE listing_id = ? AND (order_status = ? OR order_status = ?)";
                                                                                $stmt = $conn->prepare($sql);
                                                                                $stmt->bind_param("sss", $listing_id, $order_awaiting_seller, $order_fulfilled);
                                                                                $stmt->execute();
                                                                                $stmt->close();
                                                                                // finally delete from listings
                                                                                $sql = "DELETE FROM listings WHERE listing_id = ?";
                                                                                $stmt = $conn->prepare($sql);
                                                                                $stmt->bind_param("s", $listing_id);
                                                                                $stmt->execute();
                                                                                $stmt->close();
                                                                            }
                                                                        }
                                                                        // empty cart
                                                                        $sql = "DELETE FROM cart_items WHERE user_id = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $stmt->close();
                                                                        // delete from likes
                                                                        $sql = "DELETE FROM likes WHERE user_id = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $stmt->close();
                                                                        // delete if listing application exists
                                                                        $sql = "DELETE FROM listing_applications WHERE user_id = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $stmt->close();
                                                                        // delete orders
                                                                        $sql = "DELETE FROM orders WHERE user_id = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $stmt->close();
                                                                        // delete from pending users, just in case
                                                                        $sql = "DELETE FROM pending_users WHERE email = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("s", $email);
                                                                        $stmt->execute();
                                                                        $stmt->close();

                                                                        // fdelete from resets
                                                                        $sql = "DELETE FROM resets WHERE user_id = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $stmt->close();

                                                                        // finally, delete user
                                                                        $sql = "DELETE FROM users WHERE user_id = ?";
                                                                        $stmt = $conn->prepare($sql);
                                                                        $stmt->bind_param("i", $user_id);
                                                                        $stmt->execute();
                                                                        $stmt->close();

                                                                        $conn->commit();
                                                                        
                                                                        // delete listing images folder for user
                                                                        // delete profile picture
                                                                        if($profile_picture !== "default_profile_picture.jpg") {
                                                                            if(file_exists('../../assets/images/profile_pictures/' . $profile_picture)) {
                                                                                unlink('../../assets/images/profile_pictures/' .  $profile_picture);
                                                                            }
                                                                        }
                                                                        // delete cover photo
                                                                        if($cover_photo !== "default_cover_photo.jpg") {
                                                                            if(file_exists('../../assets/images/cover_photos/' . $cover_photo)) {
                                                                                unlink('../../assets/images/cover_photos/' . $cover_photo);
                                                                            }
                                                                        }

                                                                        // remove listing pics
                                                                        $listings_folder = "../../assets/images/marketplace/{$profile_id}";
                                                                        rm_dir($listings_folder);

                                                                        // remove receipts
                                                                        $receipts_folder = "../../assets/images/delivery_receipts/{$profile_id}";
                                                                        rm_dir($receipts_folder);

                                                                        // And logout
                                                                        session_unset();
                                                                        session_destroy();
                                                                        header('Location: ../../');
                                                                        $conn->close();
                                                                        exit();
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    } catch (Exception $e) {
                                        $conn->rollback();
                                        error_log($e->getMessage());
                                        $message = "Sorry, something went wrong. Please try again";
                                    }
                                }
                            } else {
                                $message = "Incorrect email address";
                            }
                        }
                    }
                } else {
                    header('Location: ../');
                    $conn->close();
                    exit();
                }
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="Keywords" content="">
    <meta name="Description" content="Delete Account">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="../../assets/css/login.css">
    <link rel="stylesheet" href="../../assets/css/delete_account.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <script src="../../assets/javascript/sidebar.js"></script>
    <title><?php echo $brand_name; ?> | Delete Account</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Delete Account</div>
                
                <form method="post" autocomplete="off" id="form">
                    <p>Deleting your account will permanently delete your personal information and all your listings.</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="product_name">Email:</label>
                            <input type="email" maxlength="100" id="email" value="<?php echo htmlspecialchars($email); ?>" name="email" placeholder="Your email address" required>
                        </div>
                    </div>
                    <label>Password:</label>
                    <div class="password">
                        <input type="password" minlength="8" value="" required name="password" placeholder="Your password" id="password_1" class="password">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" id="submit-button" class="submit-button" name="submit">Delete Permanently</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
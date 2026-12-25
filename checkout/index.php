<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"])) {
        if(!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        $sql = "SELECT u.first_name, u.last_name, u.phone, u.email, u.town_id, t.town_name FROM users u JOIN towns t ON u.town_id = t.id WHERE u.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $first_name = $row["first_name"];
            $last_name = $row["last_name"];
            $phone = $row["phone"];
            $email = $row["email"];
            $town_id = (int) $row["town_id"];
            $town_name = $row["town_name"];

            $sql = "SELECT id FROM addresses WHERE town_id = ? ORDER BY address_name ASC LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $town_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $address =  (int) $row["id"];
            } else {
                header('Location: ../');
                $conn->close();
                exit();
            }

            $email_explode = explode("@", $email);
            $stars = '';
            $stars_length = strlen($email_explode[0]) - 1;
            for ($i=0; $i <$stars_length ; $i++) { 
                $stars = $stars . "*";
            }
            $email = $email_explode[0][0] . $stars . '@' . $email_explode[1];
        }
        $sql = "SELECT id FROM cart_items WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows == 0) {
            header('Location: ../');
            $conn->close();
            exit();
        }
        if(isset($_POST["submit"])) {
            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                if(isset($_POST["address"])) {
                    $address = trim($_POST["address"]);
                    if(containsOnlyNumbers($address)) {
                        $sql = "SELECT id from addresses WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $address);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) {
                            if($_ENV["PAYMENTS_ENABLED"] === "OFF") {
                                $message = "Payment system is currently disabled. Please try again later";
                            } else {
                                // generate order id and set order status
                                $address = (int) $address;
                                $time = time();
                                $order_status = "Awaiting Payment";
                                $order_total = $withdrawal_charge = 0;
                                $order_ids = [];

                                $sql = "SELECT l.listing_id, l.seller_id, c.price, l.min_price, l.delivery_fee,
                                            COALESCE((
                                                SELECT charge
                                                FROM mtn_momo_withdrawal_fees
                                                WHERE (c.price + l.delivery_fee) BETWEEN min_amount AND max_amount
                                                LIMIT 1
                                            ), 0) AS withdrawal_charge
                                        FROM listings l
                                        JOIN cart_items c ON c.listing_id = l.listing_id
                                        WHERE c.user_id = ?";

                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $user_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $stmt->close();
                                while($row = $result->fetch_assoc()) {
                                    $listing_id = $row['listing_id'];
                                    $seller_id = $row["seller_id"];
                                    $price = (int) $row['price'];
                                    $delivery_fee = (int) $row['delivery_fee'];
                                    $withdrawal_charge = (float) $row['withdrawal_charge'];

                                    $item_total = (int) ceil($price + ($price * ($percentage_commision / 100)) + $delivery_fee);
                                    $order_total = $order_total + $item_total + $withdrawal_charge;
                                    $time++;
                                    $order_id = $user_id + random_int(10000, 99999) . $time;
                                    try {
                                        $conn->begin_transaction();
                                        $sql = "INSERT INTO orders (order_id, listing_id, price, user_id, address_id) VALUES (?, ?, ?, ?, ?)";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("isiii", $order_id, $listing_id, $price, $user_id, $address);
                                        $stmt->execute();
                                        $stmt->close();
                                        $sql = "DELETE FROM cart_items WHERE listing_id = ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("s", $listing_id);
                                        $stmt->execute();
                                        $conn->commit();
                                        $stmt->close();
                                        $order_ids[] = $order_id;
                                    } catch (Exception $e) {
                                        $conn->rollback();
                                        error_log($e->getMessage());
                                        $message = "Something went wrong. Please try again";
                                    }
                                }
                                
                                // check transaction, if successful, request payment
                                $sql = "SELECT id FROM cart_items WHERE user_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $user_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $stmt->close();
                                // redirect if there's an item
                                if($result->num_rows > 0) {
                                    header('Location: ../cart/');
                                    $conn->close();
                                    exit();
                                }

                                // make payment
                                $total_orders = count($order_ids);
                                if ($total_orders > 0) {
                                    try {
                                        $conn->begin_transaction();
                                        $placeholders = implode(',', array_fill(0, $total_orders, '?'));
                                        $sql = "UPDATE orders SET order_status = ? WHERE order_id IN ($placeholders)";
                                        $order_awaiting_seller = "Awaiting Seller";
                                        $types = 's' . str_repeat('i', $total_orders);
                                        $params = array_merge([$order_awaiting_seller], $order_ids);
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param($types, ...$params);
                                        $stmt->execute();
                                        $stmt->close();
                                        $conn->commit();
                                    } catch (Exception $e) {
                                        $conn->rollback();
                                        error_log($e->getMessage());
                                        $message = "Something went wrong. Please try again";
                                    }
                                    // 
                                    header('Location: ../orders/');
                                    $conn->close();
                                    exit();
                                }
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
    <meta name="Description" content="">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/signup.css">
    <link rel="stylesheet" href="../assets/css/checkout.css">
    <script src="../assets/javascript/page_loader.js"></script>
    <script src="../assets/javascript/sidebar.js"></script>
    <title><?php echo $brand_name; ?> | Checkout</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Checkout Information</div>
                <form method="post" autocomplete="off">
                    <div class="user-details">
                        <p><b>Name</b>: <?php echo htmlspecialchars($first_name); ?> <?php echo htmlspecialchars($last_name); ?></p>
                        <p><b>Phone</b>: 0<?php echo htmlspecialchars($phone); ?> (Contact & Mobile Money)</p>
                        <p><b>Email</b>: <?php echo htmlspecialchars($email); ?></p>
                        <p><b>City</b>: <?php echo htmlspecialchars($town_name); ?></p>
                    </div>
                    <p class="information">Choose pickup address in <?php echo htmlspecialchars($town_name); ?>. <a href="../profile/edit/">change phone/city</a></p>
                    <?php
                    $sql = "SELECT id, address_name FROM addresses WHERE town_id = ? ORDER BY address_name ASC";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $town_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $address_id = (int) $row["id"];
                            $address_name = $row["address_name"];
                            $checked = ($address_id === $address) ? ' checked' : '';

                            echo '<div class="address-option">';
                            echo '<input type="radio" id="address-' . $address_id . '" name="address" value="' . $address_id . '"' . $checked . ' required>';
                            echo '<label for="address-' . $address_id . '">' . nl2br(htmlspecialchars($address_name)) . '</label>';
                            echo '</div>';
                        }
                    }
                    ?>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <div class="submit">
                        <button type="submit" class="submit-button" name="submit">Make Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
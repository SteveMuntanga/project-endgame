<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"])) {
        if(isset($_GET["order"])) {
            $order_id = $_GET["order"];
            if(containsOnlyNumbers($order_id)) {
                $sql = "SELECT o.order_id, o.order_status, o.date_created, l.seller_id, o.user_id, l.listing_id, l.product_name, a.address_name, t.town_name
                FROM orders o
                JOIN listings l ON o.listing_id = l.listing_id
                JOIN addresses a ON o.address_id = a.id
                JOIN towns t on a.town_id = t.id
                WHERE (
                    l.seller_id = ?
                    OR
                    o.user_id = ?
                )
                AND o.order_status <> ?
                AND o.order_status <> ?
                AND o.order_status <> ?
                AND o.order_id = ?";
                $stmt = $conn->prepare($sql);

                if(!isset($_SESSION["csrf_token"])) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }

                $stmt->bind_param("iissss", $user_id, $user_id, $order_awaiting_payment, $order_automatically_cancelled, $order_fulfilled, $order_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    $order_status = $row['order_status'];
                    $seller_id = $row['seller_id'];
                    $buyer_id = $row['user_id'];
                    $town_name = $row["town_name"];
                    $address_name = $row["address_name"];
                    $product_name = $row["product_name"];
                    $date = $row["date_created"];

                    if($seller_id !== $user_id && $order_status === $order_awaiting_settlement) {
                        header('Location: ../../');
                        $conn->close();
                        exit();
                    }

                    $sql = "SELECT username, first_name, last_name FROM users WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $seller_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows === 1) {
                        $row = $result->fetch_assoc();
                        $seller_username = $row["username"];
                        if($seller_id === $user_id) {
                            $seller_username = $seller_username . ' (' . $row["first_name"] . ' ' . $row["last_name"] . ')';
                        }
                        $sql = "SELECT first_name, last_name, phone FROM users WHERE user_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $seller_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows === 1) {
                            $row = $result->fetch_assoc();
                            $first_name = $row["first_name"];
                            $last_name = $row["last_name"];
                            $phone = $row["phone"];
                            if(isset($_POST["submit"])) {
                                if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                                    if($order_status === $order_awaiting_seller) {
                                        try {
                                            $conn->begin_transaction();
                                            $sql = "UPDATE orders SET order_status = ? WHERE order_id = ?";
                                            $stmt = $conn->prepare($sql);
                                            $stmt->bind_param("si", $order_in_transit, $order_id);
                                            $stmt->execute();
                                            $conn->commit();
                                            $stmt->close();
                                            header('Location: ../');
                                            $conn->close();
                                            exit();
                                        } catch (Exception $e) {
                                            $conn->rollback();
                                            error_log($e->getMessage());
                                            $message = "Something went wrong. Please try again";
                                        }
                                    } elseif($order_status === $order_in_transit) {
                                        header('Location: ../request_settlement?order=' . $order_id);
                                        $conn->close();
                                        exit();
                                    } else {
                                        header('Location: ../../');
                                        $conn->close();
                                        exit();
                                    }
                                }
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
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="../../assets/css/signup.css">
    <link rel="stylesheet" href="../../assets/css/checkout.css">
    <script src="../../assets/javascript/sidebar.js"></script>
    <script src="../../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Order Information</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Order Information</div>
                <form method="post" autocomplete="off" action="?order=<?php echo $order_id; ?>">
                    <div class="order-details">
                        <p><b>Supplier</b>: <?php echo htmlspecialchars($seller_username); ?></p>
                        <p><b>Customer</b>: <?php echo htmlspecialchars($first_name); ?> <?php echo htmlspecialchars($last_name); ?></p>
                        <p><b>Customer Phone</b>: 0<?php echo htmlspecialchars($phone); ?></p>
                        <p class="view-product-name"><b>Item</b>: <?php echo htmlspecialchars($product_name); ?></p>
                        <p><b>Order ID</b>: <?php echo $order_id; ?></p>
                        <p><b>Order Status</b>:
                        
                        <?php 
                        if($seller_id === $user_id) {
                            if($order_status === $order_awaiting_seller) {
                                echo '<span class="order-status awaiting-seller"><i class="ri-alert-line"></i> Ship this item to adress below</span>';
                            } elseif($order_status === $order_in_transit) {
                                echo '<span class="order-status in-transit"><i class="ri-truck-line"></i> In Transit...</span>';
                            } elseif($order_status === $order_awaiting_settlement) {
                                echo '<span class="order-status in-transit"><i class="ri-wallet-3-line"></i> Working on Settling You...</span>';
                            }
                        } else {
                            if($order_status === $order_awaiting_seller) {
                                echo '<span class="order-status awaiting-seller"><i class="ri-time-line"></i> Waiting for Seller Action...</span>';
                            } elseif($order_status === $order_in_transit) {
                                echo '<span class="order-status in-transit"><i class="ri-truck-line"></i> In Transit...</span>';
                            } elseif($order_status === $order_awaiting_settlement) {
                                echo '<span class="order-status in-transit"><i class="ri-emotion-happy-line"></i> Finishing up... Thanks!</span>';
                            }
                        }
                        ?>
                        </p>
                        <p><b>Order Date</b>: <?php echo date("d M Y H:i", strtotime($date)); ?>hrs</p>
                        <p><b>Delivery Address</b>:</p>
                        <p class="delivery-address">
                            <?php echo nl2br(htmlspecialchars($address_name)); ?>,<br>
                            <?php echo htmlspecialchars($town_name); ?>
                        </p>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <?php
                    if($seller_id === $user_id) {
                        if($order_status === $order_awaiting_seller) {
                            echo '<div class="submit"><button type="submit" class="submit-button" name="submit">Mark as \'In Transit\'</button></div>';
                        } elseif($order_status === $order_in_transit) {
                            echo '<div class="submit"><button type="submit" class="submit-button" name="submit">Claim Payment (If Item Delivered & Collected)</button></div>';
                        }
                    }
                    ?>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
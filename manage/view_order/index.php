<?php
    if (file_exists('../../assets/php_includes/config.php') && file_exists('../../assets/php_includes/admin_module.php')) {
        require_once '../../assets/php_includes/config.php';
        require_once '../../assets/php_includes/admin_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(!isset($_SESSION["user_id"])) {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }

    if(!isset($_SESSION["admin_id"])) {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"])) {
        if(isset($_GET["order"])) {
            $order_id = $_GET["order"];
            if(containsOnlyNumbers($order_id)) {
                $sql = "SELECT u.profile_id, u.phone, u.first_name, u.last_name, u.username, o.order_status, o.date_created, l.seller_id, o.user_id, o.price, l.delivery_fee, l.product_name, a.address_name, t.town_name,
                COALESCE((
                    SELECT charge
                    FROM mtn_momo_withdrawal_fees
                    WHERE (o.price + l.delivery_fee) BETWEEN min_amount AND max_amount
                    LIMIT 1
                ), 0) AS withdrawal_charge
                FROM orders o 
                JOIN listings l ON o.listing_id = l.listing_id
                JOIN addresses a ON o.address_id = a.id
                JOIN towns t on a.town_id = t.id
                JOIN users u ON u.user_id = l.seller_id
                WHERE o.order_id = ?";
                $stmt = $conn->prepare($sql);
                $image_name = FALSE;

                if(!isset($_SESSION["csrf_token"])) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }

                $stmt->bind_param("i", $order_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    $order_status = $row['order_status'];
                    $price = (int) $row["price"];
                    $buyer_id = (int) $row['user_id'];
                    $town_name = $row["town_name"];
                    $delivery_fee = (int) $row["delivery_fee"];
                    $withdrawal_charge = (int) $row["withdrawal_charge"];
                    $address_name = $row["address_name"];
                    $product_name = $row["product_name"];
                    $date = $row["date_created"];
                    $seller_profile_id = $row["profile_id"];
                    $seller_phone = $row["phone"];
                    $seller_first_name = $row["first_name"];
                    $seller_last_name = $row["last_name"];
                    $seller_username = $row["username"];

                    if ($order_status === $order_awaiting_settlement || $order_status === $order_fulfilled) {
                        $sql = "SELECT image_name, date_created FROM delivery_receipts WHERE order_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $order_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows === 1) {
                            $row = $result->fetch_assoc();
                            $image_name = $row["image_name"];
                            $receipt_upload_date = $row["date_created"];
                        }
                    }

                    $sql = "SELECT first_name, last_name, phone FROM users WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $buyer_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows === 1) {
                        $row = $result->fetch_assoc();
                        $customer_first_name = $row["first_name"];
                        $customer_last_name = $row["last_name"];
                        $customer_phone = $row["phone"];
                        if(isset($_POST["submit"])) {
                            if($order_status === $order_awaiting_settlement) {
                                try {
                                    $conn->begin_transaction();
                                    $sql = "UPDATE orders SET order_status = ? WHERE order_id = ? AND order_status = ?";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("sis", $order_fulfilled, $order_id, $order_awaiting_settlement);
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
                            } elseif($order_status === $order_automatically_cancelled) {
                                try {
                                    $conn->begin_transaction();
                                    $sql = "DELETE FROM orders WHERE order_id = ? AND order_status = ?";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("is", $order_id, $order_automatically_cancelled);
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
                            } else {
                                $message = "Sorry, something went wrong";
                            }
                        }
                    } else {
                        header('Location: ../../');
                        $conn->close();
                        exit();
                    }
                } else {
                    eader('Location: ../../');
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
    <link rel="stylesheet" href="../../assets/css/checkout.css">
    <link rel="stylesheet" href="../../assets/css/admin_dashboard.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <title></title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">View Order</div>
                <form method="post" autocomplete="off" action="?order=<?php echo $order_id; ?>" enctype="multipart/form-data">
                    <div class="order-details">
                        <?php
                        if($order_status === $order_awaiting_settlement) {
                            echo '<p><b>Supplier</b>: ' . htmlspecialchars($seller_username) . '</p>';
                            echo '<p><b>Seller Name</b>: ' . htmlspecialchars($seller_first_name) . ' ' . htmlspecialchars($seller_last_name) . '</p>';
                            echo '<p><b>Seller Phone</b>: 0' . $seller_phone . '</p>';
                            echo '<p><b>Settlement Amount</b>: ZMW' . number_format($price + $delivery_fee + $withdrawal_charge) . '</p>';
                            echo '<br>';
                            echo '<p><b>Customer Name</b>: ' . htmlspecialchars($customer_first_name) . ' ' . htmlspecialchars($customer_last_name) . '</p>';
                        } elseif ($order_status === $order_automatically_cancelled) {
                            echo '<p><b>Supplier</b>: ' . htmlspecialchars($seller_username) . '</p>';
                            echo '<br>';
                            echo '<p><b>Customer Name</b>: ' . htmlspecialchars($customer_first_name) . ' ' . htmlspecialchars($customer_last_name) . '</p>';
                            echo '<p><b>Customer Phone</b>: 0' . $seller_phone . '</p>';
                            echo '<p><b>Refund Amount</b>: ZMW' . calculate_total($price, $delivery_fee, $percentage_commision) . '</p>';
                        } elseif($order_status === $order_awaiting_seller) {
                            echo '<p><b>Supplier</b>: ' . htmlspecialchars($seller_username) . '</p>';
                            echo '<p><b>Seller Phone</b>: 0' . $seller_phone . '</p>';
                            echo '<br>';
                            echo '<p><b>Customer</b>: ' . htmlspecialchars($customer_first_name) . ' ' . htmlspecialchars($customer_last_name) . ' - 0' . $customer_phone . '</p>';
                            echo '<p><b>Order Amount</b>: ZMW' . calculate_total($price, $delivery_fee, $percentage_commision) . '</p>';
                        } elseif($order_status === $order_fulfilled) {
                            echo '<p><b>Supplier</b>: ' . htmlspecialchars($seller_username) . '</p>';
                            echo '<p><b>Customer</b>: ' . htmlspecialchars($customer_first_name) . ' ' . htmlspecialchars($customer_last_name) . '</p>';
                            echo '<p><b>Your Amount</b>: ZMW' . number_format(($price + $delivery_fee) * ($percentage_commision / 100) - $withdrawal_charge) . '</p>';
                        } else {
                            echo '<p><b>Supplier</b>: ' . htmlspecialchars($seller_username) . '</p>';
                            echo '<p><b>Customer</b>: ' . htmlspecialchars($customer_first_name) . ' ' . htmlspecialchars($customer_last_name) . '</p>';
                            echo '<p><b>Customer Phone</b>: 0' . $seller_phone . '</p>';
                            echo '<p><b>Order Amount</b>: ZMW' . calculate_total($price, $delivery_fee, $percentage_commision) . '</p>';
                        }
                        ?>
                        <br>
                        <p class="view-product-name"><b>Item</b>: <?php echo htmlspecialchars($product_name); ?></p>
                        <p><b>Order Status</b>: 
                            <?php if ($order_status === $order_awaiting_seller) { ?>
                            <span class="order-status awaiting-seller"><i class="ri-time-line"></i> Waiting for Seller Action...</span>
                            <?php } elseif($order_status === $order_in_transit) { ?>
                            <span class="order-status in-transit"><i class="ri-truck-line"></i> In Transit...</span>
                            <?php } elseif($order_status === $order_awaiting_settlement) { ?>
                            <span class="order-status awaiting-settlement"><i class="ri-alert-line"></i></i> Pay Seller</span>
                            <?php } elseif($order_status === $order_automatically_cancelled) { ?>
                            <span class="order-status automatically-cancelled"><i class="ri-alert-line"></i> Refund Customer</span>
                            <?php } else { ?>
                            <span class="order-status order-fulfilled"><i class="ri-emotion-happy-line"></i> Order Fulfilled</span>
                            <?php } ?>
                        </p>
                        <p><b>Order ID</b>: <?php echo $order_id; ?></p>
                        <p><b>Order Date</b>: <?php echo date("d M Y H:i", strtotime($date)); ?></p>
                        <?php if($order_status === $order_awaiting_settlement || $order_status === $order_fulfilled) { ?>
                        <p><b>SMS Screenshot Upload</b>: <?php echo date("d M Y H:i", strtotime($receipt_upload_date)); ?></p>
                        <?php } ?>
                        <p><b>Delivery Address</b>:</p>
                        <p class="delivery-address">
                            <?php echo nl2br(htmlspecialchars($address_name)); ?>,<br>
                            <?php echo htmlspecialchars($town_name); ?>
                        </p>
                    </div>
                    <?php
                    if ($order_status === $order_awaiting_settlement || $order_status === $order_fulfilled) { ?>
                    <div class="form-group">
                        <label>Screenshot of SMS from Zampost:</label>
                        <img src="../../assets/images/delivery_receipts/<?php echo $seller_profile_id; ?>/<?php echo $image_name; ?>">
                    </div>
                    <?php } ?>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <?php
                    if($order_status === $order_awaiting_settlement || $order_status === $order_automatically_cancelled) { ?>
                    <div class="submit">
                        <button type="submit" class="submit-button" name="submit">
                            <?php
                            if($order_status === $order_awaiting_settlement) {
                                echo 'Mark As Settled';
                            } else {
                                echo 'Mark As Refunded';
                            }
                            ?>
                        </button>
                    </div>
                    <?php } ?>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
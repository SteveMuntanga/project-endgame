<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    if(isset($_SESSION["user_id"])) {
        $sql = "SELECT o.id FROM orders o
        JOIN listings l ON o.listing_id = l.listing_id
        WHERE (l.seller_id = ? OR o.user_id = ?) AND o.order_status <> ? AND o.order_status <> ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $order_awaiting_payment = "Awaiting Payment";
        $order_fulfilled = "Order Fulfilled";
        $stmt->bind_param("iiss", $user_id, $user_id, $order_awaiting_payment, $order_fulfilled);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows == 0) {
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
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="Keywords" content="">
    <meta name="Description" content="Manage orders">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/orders.css">
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title>Orders</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="orders-container">

                <div class="orders-layout">
                    <div class="order-items">
                        <?php
                        $total_customer_orders = 0;
                        $sql = "SELECT o.order_id, o.order_status, u.profile_id, o.listing_id, lp.image_name, l.product_name
                        FROM orders o
                        JOIN listings l ON l.listing_id = o.listing_id
                        JOIN users u ON l.seller_id = u.user_id
                        JOIN listing_pics lp ON o.listing_id = lp.listing_id
                        WHERE l.seller_id = ?
                        AND o.order_status <> ?
                        AND o.order_status <> ?
                        AND lp.image_order = 1
                        ORDER BY o.date_created DESC";

                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("iss", $user_id, $order_fulfilled, $order_awaiting_payment);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) {
                            echo '<h2 class="customer-orders-headline">Items Customers Ordered from You</h2>';
                            while($row = $result->fetch_assoc()) {
                                $order_id = $row["order_id"];
                                $product_name = $row['product_name'];
                                $listing_id = $row['listing_id'];
                                $profile_id = $row["profile_id"];
                                $image_name = $row['image_name'];
                                $order_status = $row["order_status"];
                                $total_customer_orders++;
                            ?>
                            <div class="order-item item-from-me">
                                <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="<?php echo htmlspecialchars($product_name); ?>" class="item-image">
                                <div class="item-details">
                                    <span class="item-name"><?php echo htmlspecialchars($product_name); ?></span>
                                    <?php
                                    if($order_status === $order_awaiting_seller) {
                                        echo '<span class="order-status awaiting-seller"><i class="ri-alert-line"></i> Ship this item using Zampost</span>';
                                    } elseif($order_status === $order_in_transit) {
                                        echo '<span class="order-status in-transit"><i class="ri-truck-line"></i> In Transit...</span>';
                                    } elseif($order_status === $order_automatically_cancelled) {
                                        echo '<span class="order-status automatically-cancelled"><i class="ri-time-line"></i> Order Timeout. Cancelled.</span>';
                                    } elseif($order_status === $order_awaiting_settlement) {
                                        echo '<span class="order-status in-transit"><i class="ri-wallet-3-line"></i> Working on Settling You...</span>';
                                    }
                                    ?>
                                    <div class="item-actions">
                                        <a href="../view?item=<?php echo $listing_id; ?>" class="view-item-link">
                                            View item
                                        </a>
                                        <?php
                                        if($order_status !== $order_automatically_cancelled) { ?>
                                        <a href="view?order=<?php echo $order_id; ?>" class="view-order-link">
                                            View order
                                        </a>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                            <?php
                            }
                        }
                        ?>
                        <?php
                        $total_ordered_by_me = 0;
                        $sql = "SELECT o.order_id, o.order_status, u.profile_id, o.listing_id, lp.image_name, l.product_name
                        FROM orders o
                        JOIN listings l ON l.listing_id = o.listing_id
                        JOIN users u ON l.seller_id = u.user_id
                        JOIN listing_pics lp ON o.listing_id = lp.listing_id
                        WHERE o.user_id = ?
                        AND o.order_status <> ?
                        AND o.order_status <> ?
                        AND lp.image_order = 1
                        ORDER BY o.date_created DESC";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("iss", $user_id, $order_fulfilled, $order_awaiting_payment);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) {
                            echo '<h2 class="my-orders-headline">Items Ordered by You</h2>';
                            while($row = $result->fetch_assoc()) {
                                $order_id = $row["order_id"];
                                $product_name = $row['product_name'];
                                $listing_id = $row['listing_id'];
                                $profile_id = $row["profile_id"];
                                $image_name = $row['image_name'];
                                $order_status = $row["order_status"];
                                $total_ordered_by_me++;
                            ?>
                            <div class="order-item item-to-me">
                                <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="<?php echo htmlspecialchars($product_name); ?>" class="item-image">
                                <div class="item-details">
                                    <span class="item-name"><?php echo htmlspecialchars($product_name); ?></span>
                                    <?php
                                    if($order_status === $order_awaiting_seller) {
                                        echo '<span class="order-status awaiting-seller"><i class="ri-time-line"></i> Waiting for Seller Action...</span>';
                                    } elseif($order_status === $order_in_transit) {
                                        echo '<span class="order-status in-transit"><i class="ri-truck-line"></i> In Transit...</span>';
                                    } elseif($order_status === $order_automatically_cancelled) {
                                        echo '<span class="order-status automatically-cancelled"><i class="ri-time-line"></i> Timeout. We\'ll Refund You.</span>';
                                    } elseif($order_status === $order_awaiting_settlement) {
                                        echo '<span class="order-status in-transit"><i class="ri-emotion-happy-line"></i> Finishing up... Thanks!</span>';
                                    }
                                    ?>
                                    <div class="item-actions">
                                        <a href="../view?item=<?php echo $listing_id; ?>" class="view-item-link">
                                            View item
                                        </a>
                                        <?php
                                        if($order_status !== $order_automatically_cancelled) { ?>
                                        <a href="view?order=<?php echo $order_id; ?>" class="view-order-link">
                                            View order
                                        </a>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                            <?php
                            }
                        }
                        ?>
                    </div>

                    <div class="orders-summary">
                        <h2 class="summary-title">Orders Summary</h2>

                        <div class="summary-row customer-orders">
                            <span><i class="ri-square-fill"></i> Customer Orders</span>
                            <span><?php echo $total_customer_orders; ?></span>
                        </div>

                        <div class="summary-row ordered-by-you">
                            <span><i class="ri-square-fill"></i> Ordered by You</span>
                            <span><?php echo $total_ordered_by_me; ?></span>
                        </div>

                        <div class="summary-row total">
                            <span>Total Orders</span>
                            <span><?php echo $total_customer_orders + $total_ordered_by_me; ?></span>
                        </div>

                        <a href="../" class="checkout-button">
                            Continue Shopping <i class="ri-arrow-right-line"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
<body>
</html>
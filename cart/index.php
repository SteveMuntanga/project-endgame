<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($_SESSION["user_id"]) {
        $sql = "SELECT id FROM cart_items WHERE user_id = ? LIMIT 1";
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
    <meta name="Description" content="View items in your cart">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/cart.css">
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title>Cart</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="cart-container">

                <div class="cart-layout">
                    <div class="cart-items">
                        <?php
                        $subtotal = 0;
                        $sql = "SELECT u.profile_id, l.id, l.seller_id, l.listing_id, l.product_name, l.price, l.min_price, l.delivery_fee, c.price AS cart_price, p.image_name
                                FROM listings l
                                JOIN users u ON u.user_id = l.seller_id
                                JOIN cart_items c ON c.listing_id = l.listing_id
                                LEFT JOIN listing_pics p ON p.listing_id = l.listing_id AND p.image_order = 1
                                WHERE c.user_id = ?
                                ORDER BY c.date_created DESC";

                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        while($row = $result->fetch_assoc()) {
                            $product_name = $row['product_name'];
                            $listing_id = $row['listing_id'];
                            $seller_id = $row["seller_id"];
                            $profile_id = $row["profile_id"];
                            $price = (int) $row['price'];
                            $min_price = (int) $row["min_price"];
                            $cart_price = (int) $row["cart_price"];
                            $delivery_fee = (int) $row['delivery_fee'];
                            $image_name = $row['image_name'];

                            $item_total = (int) ceil((($cart_price + $delivery_fee) * ($percentage_commision / 100)) + $cart_price + $delivery_fee);
                            $subtotal += $item_total;
                            $total = number_format($item_total);
                        ?>
                            <div class="cart-item">
                                <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="<?php echo htmlspecialchars($product_name); ?>" class="item-image">

                                <div class="item-details">
                                    <span class="item-name"><?php echo htmlspecialchars($product_name); ?></span>

                                    <span class="item-price">ZMW <?php echo $total; ?></span>

                                    <div class="item-actions">
                                        <a href="../view?item=<?php echo $listing_id; ?>" class="view-item-link">
                                            View item
                                        </a>
                                        <?php
                                        if($price === $cart_price && $price > $min_price) {
                                        ?>
                                        <a href="negotiate?item=<?php echo $listing_id; ?>" class="negotiate-item-link">
                                            Negotiate
                                        </a>
                                        <?php } ?>
                                        <a href="remove_item?item=<?php echo $listing_id; ?>" class="remove-item-link">
                                            <i class="ri-close-fill"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php
                        }
                        ?>
                    </div>

                    <div class="cart-summary">
                        <h2 class="summary-title">Order Summary</h2>

                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>ZMW <?php echo number_format($subtotal); ?></span>
                        </div>

                        <div class="summary-row">
                            <span>Withdrawal Fees</span>
                            <span>0</span>
                        </div>

                        <div class="summary-row">
                            <span>Shipping Fee</span>
                            <span>0</span>
                        </div>

                        <div class="summary-row total">
                            <span>Total</span>
                            <span>ZMW <?php echo number_format($subtotal); ?>.00</span>
                        </div>

                        <a href="../checkout/" class="checkout-button">
                            Proceed to Checkout <i class="ri-arrow-right-line"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
<body>
</html>
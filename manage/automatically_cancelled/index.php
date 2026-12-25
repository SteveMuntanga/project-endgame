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
        header('Location: ../login/');
        $conn->close();
        exit();
    }

    $has_order = FALSE;
    $sql = "SELECT id FROM orders WHERE order_status = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $order_automatically_cancelled);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows == 0) {
        header('Location: ../');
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
    <link rel="stylesheet" href="../../assets/css/admin_dashboard.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <title></title>
</head>

<body>
    <div class="page-loader" id="page-loader"></div>
    <!-- Main Content -->
    <main class="main-content">
        <header class="top-bar">
            <a href="../"><h1>Admin<span>Panel</span></h1></a>
            <span class="last-login">Last login: <?php echo $last_login; ?></span>
        </header>
        <div class="sections-stack">
            <section id="pending-orders-section" class="card">
                <div class="card-header">
                    <h2><span class="order-status automatically-cancelled"><i class="ri-alert-line"></i> Refund These Customers</span></h2>
                </div>
                <div class="item-list">
                    <?php
                    $sql = "SELECT u.profile_id, l.listing_id, o.order_id, lp.image_name, l.product_name, o.date_created
                            FROM orders o
                            JOIN listings l ON o.listing_id = l.listing_id
                            JOIN users u ON l.seller_id = u.user_id
                            JOIN listing_pics lp ON l.listing_id = lp.listing_id
                            WHERE o.order_status = ? AND lp.image_order = 1 ORDER BY o.date_created";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $order_automatically_cancelled);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $profile_id = $row["profile_id"];
                            $listing_id = $row["listing_id"];
                            $order_id = $row["order_id"];
                            $image_name = $row["image_name"];
                            $product_name = $row["product_name"];
                            $date_created = $row["date_created"]; ?>
                    <div class="list-row">
                        <img src="../../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta"><?php echo $order_id; ?> • <?php echo time_ago($date_created, $datetimenow); ?> • <span class="order-status automatically-cancelled"><i class="ri-alert-line"></i> Refund Customer</span></span>
                        </div>
                        <a href="../view_order?order=<?php echo $order_id; ?>" class="btn btn-primary">View Order</a>
                    </div>
                    <?php } } ?>
                </div>
            </section>
        </div>
    </main>

</body>
</html>
<?php
    if (file_exists('../assets/php_includes/config.php') && file_exists('../assets/php_includes/admin_module.php')) {
        require_once '../assets/php_includes/config.php';
        require_once '../assets/php_includes/admin_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(!isset($_SESSION["user_id"])) {
        header('Location: ../login/');
        $conn->close();
        exit();
    }

    if(!isset($_SESSION["admin_id"])) {
        header('Location: login/');
        $conn->close();
        exit();
    }

    $today_datetime = date("Y-m-d") . " 00:00:00";
    $yesterday_datetime = date("Y-m-d H:i:s", strtotime($today_datetime . " -1 day"));

    $sql = "SELECT
                (SELECT COUNT(*) FROM users) AS total_users,
                COUNT(CASE WHEN order_status = ? THEN 1 END) AS total_orders,
                COUNT(CASE WHEN order_status NOT IN (?, ?) AND date_created >= ? THEN 1 END) AS today_orders,
                COUNT(CASE WHEN order_status NOT IN (?, ?) AND date_created >= ? AND date_created < ? THEN 1 END) AS yesterday_orders,
                COUNT(CASE WHEN order_status NOT IN (?, ?, ?) THEN 1 END) AS pending_orders
            FROM orders";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssssssssss", 
        $order_fulfilled, 
        $order_awaiting_payment, $order_automatically_cancelled, $today_datetime, 
        $order_awaiting_payment, $order_automatically_cancelled, $yesterday_datetime, $today_datetime,
        $order_awaiting_payment, $order_automatically_cancelled, $order_fulfilled
    );
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    $row = $result->fetch_assoc();
    $total_users = $row["total_users"];
    $total_orders = $row["total_orders"];
    $yesterday_orders = $row["yesterday_orders"];
    $today_orders = $row["today_orders"];
    $pending_orders = $row["pending_orders"];

    if ($yesterday_orders == 0) {
        if ($today_orders > 0) {
            $percentage_growth = 100;
        } else {
            $percentage_growth = 0;
        }
    } else {
        $percentage_growth = ceil((($today_orders - $yesterday_orders) / $yesterday_orders) * 100);
    }

    $has_order = FALSE;
    $sql = "SELECT id FROM orders WHERE order_status <> ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $order_awaiting_payment);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        $has_order = TRUE;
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
    <link rel="stylesheet" href="../assets/css/admin_dashboard.css">
    <script src="../assets/javascript/page_loader.js"></script>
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

        <!-- 1. Orders [total orders] [today orders] -->
        <section id="orders-section" class="stats-grid">
            <div class="stat-card">
                <span class="stat-label"><i class="ri-team-fill"></i> Total Users</span>
                <span class="stat-value"><?php echo number_format($total_users); ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label"><i class="ri-bill-line"></i> Total Fulfilled Orders</span>
                <span class="stat-value"><?php echo number_format($total_orders); ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Today's Orders</span>
                <?php
                if($percentage_growth > 0) { ?>
                <span class="stat-value order-status in-transit"><?php echo number_format($today_orders); ?> <sup><i class="ri-arrow-up-s-fill"></i><?php echo $percentage_growth; ?>%</sup></span>
                <?php } else { ?>
                <span class="stat-value order-status awaiting-seller"><?php echo number_format($today_orders); ?> <sup><i class="ri-arrow-down-s-fill"></i><?php echo abs($percentage_growth); ?>%</sup></span>
                <?php } ?>
            </div>
            <div class="stat-card">
                <span class="stat-label"><i class="ri-time-line"></i> Pending Orders</span>
                <span class="stat-value"><?php echo number_format($pending_orders); ?></span>
            </div>
        </section>

        <div class="sections-stack">
            <?php if($has_order) { ?>
            <section id="pending-orders-section" class="card">
                <div class="card-header">
                    <h2>Orders</h2>
                </div>
                <div class="item-list">
                    <?php
                    $sql = "SELECT u.profile_id, COUNT(*) OVER() AS total_orders, l.listing_id, o.order_id, lp.image_name, l.product_name, o.date_created
                            FROM orders o
                            JOIN listings l ON o.listing_id = l.listing_id
                            JOIN users u ON l.seller_id = u.user_id
                            JOIN listing_pics lp ON l.listing_id = lp.listing_id
                            WHERE o.order_status = ? AND lp.image_order = 1 ORDER BY o.date_created DESC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $order_awaiting_settlement);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                        $listing_id = $row["listing_id"];
                        $order_id = $row["order_id"];
                        $image_name = $row["image_name"];
                        $product_name = $row["product_name"];
                        $date_created = $row["date_created"];
                        $total_orders = (int) $row["total_orders"];?>
                    <div class="list-row">
                        <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta"><?php echo $order_id; ?> • <?php echo time_ago($date_created, $datetimenow); ?> • <span class="order-status awaiting-settlement"><i class="ri-alert-line"></i> Pay Seller</span></span>
                        </div>
                        <a href="awaiting_settlement/" class="btn btn-primary">View All (<?php echo number_format($total_orders); ?>)</a>
                    </div>
                    <?php } 
                    $sql = "SELECT u.profile_id, COUNT(*) OVER() AS total_orders, l.listing_id, o.order_id, lp.image_name, l.product_name, o.date_created
                            FROM orders o
                            JOIN listings l ON o.listing_id = l.listing_id
                            JOIN users u ON l.seller_id = u.user_id
                            JOIN listing_pics lp ON l.listing_id = lp.listing_id
                            WHERE o.order_status = ? AND lp.image_order = 1 ORDER BY o.date_created DESC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $order_automatically_cancelled);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                        $listing_id = $row["listing_id"];
                        $order_id = $row["order_id"];
                        $image_name = $row["image_name"];
                        $product_name = $row["product_name"];
                        $date_created = $row["date_created"];
                        $total_orders = (int) $row["total_orders"];?>
                    <div class="list-row">
                        <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta"><?php echo $order_id; ?> • <?php echo time_ago($date_created, $datetimenow); ?> • <span class="order-status automatically-cancelled"><i class="ri-alert-line"></i> Refund Customer</span></span>
                        </div>
                        <a href="automatically_cancelled/" class="btn btn-primary">View All (<?php echo number_format($total_orders); ?>)</a>
                    </div>
                    <?php } 
                    $sql = "SELECT u.profile_id, COUNT(*) OVER() AS total_orders, l.listing_id, o.order_id, lp.image_name, l.product_name, o.date_created
                            FROM orders o
                            JOIN listings l ON o.listing_id = l.listing_id
                            JOIN users u ON l.seller_id = u.user_id
                            JOIN listing_pics lp ON l.listing_id = lp.listing_id
                            WHERE o.order_status = ? AND lp.image_order = 1 ORDER BY o.date_created DESC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $order_awaiting_seller);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                        $listing_id = $row["listing_id"];
                        $order_id = $row["order_id"];
                        $image_name = $row["image_name"];
                        $product_name = $row["product_name"];
                        $date_created = $row["date_created"];
                        $total_orders = (int) $row["total_orders"];?>
                    <div class="list-row">
                        <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta"><?php echo $order_id; ?> • <?php echo time_ago($date_created, $datetimenow); ?> • <span class="order-status awaiting-seller"><i class="ri-time-line"></i> Awaiting Seller Action...</span></span>
                        </div>
                        <a href="awaiting_seller/" class="btn btn-primary">View All (<?php echo number_format($total_orders); ?>)</a>
                    </div>
                    <?php } 
                    $sql = "SELECT u.profile_id, COUNT(*) OVER() AS total_orders, l.listing_id, o.order_id, lp.image_name, l.product_name, o.date_created
                            FROM orders o
                            JOIN listings l ON o.listing_id = l.listing_id
                            JOIN users u ON l.seller_id = u.user_id
                            JOIN listing_pics lp ON l.listing_id = lp.listing_id
                            WHERE o.order_status = ? AND lp.image_order = 1 ORDER BY o.date_created DESC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $order_in_transit);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                        $listing_id = $row["listing_id"];
                        $order_id = $row["order_id"];
                        $image_name = $row["image_name"];
                        $product_name = $row["product_name"];
                        $date_created = $row["date_created"];
                        $total_orders = (int) $row["total_orders"];?>
                    <div class="list-row">
                        <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta"><?php echo $order_id; ?> • <?php echo time_ago($date_created, $datetimenow); ?> • <span class="order-status in-transit"><i class="ri-truck-line"></i> Item In Transit...</span></span>
                        </div>
                        <a href="in_transit/" class="btn btn-primary">View All (<?php echo number_format($total_orders); ?>)</a>
                    </div>
                    <?php } 
                    $sql = "SELECT u.profile_id, COUNT(*) OVER() AS total_orders, l.listing_id, o.order_id, lp.image_name, l.product_name, o.date_created
                            FROM orders o
                            JOIN listings l ON o.listing_id = l.listing_id
                            JOIN users u ON l.seller_id = u.user_id
                            JOIN listing_pics lp ON l.listing_id = lp.listing_id
                            WHERE o.order_status = ? AND lp.image_order = 1 ORDER BY o.date_created DESC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $order_fulfilled);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                        $listing_id = $row["listing_id"];
                        $order_id = $row["order_id"];
                        $image_name = $row["image_name"];
                        $product_name = $row["product_name"];
                        $date_created = $row["date_created"];
                        $total_orders = (int) $row["total_orders"];?>
                    <div class="list-row">
                        <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta"><?php echo $order_id; ?> • <?php echo time_ago($date_created, $datetimenow); ?> • <span class="order-status order-fulfilled"><i class="ri-emotion-happy-line"></i> Order Fulfilled</span></span>
                        </div>
                        <a href="order_fulfilled/" class="btn btn-primary">View All (<?php echo number_format($total_orders); ?>)</a>
                    </div>
                    <?php } ?>
                </div>
            </section>
            <?php } 
            if($user_role === "Admin") {
                $listing_eligible = $application_declined = FALSE;
                $sql = "SELECT COUNT(*) AS total_applications FROM listing_applications WHERE declined = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $application_declined);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                $row = $result->fetch_assoc();
                $total_applications = $row["total_applications"];
                if($total_applications > 0) { ?>
            <section id="verify-users-section" class="card">
                <div class="card-header">
                    <h2>Listing Permission</h2>
                    <div class="header-controls">
                    </div>
                </div>
                <div class="item-list">
                    <?php
                    $sql = "SELECT profile_picture, username, town_name, listing_applications.date_created
                    FROM listing_applications
                    JOIN users ON users.user_id = listing_applications.user_id
                    JOIN towns ON users.town_id = towns.id
                    WHERE listing_eligible = ? AND declined = ? ORDER BY listing_applications.date_created ASC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ii", $listing_eligible, $application_declined);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $profile_picture = $row["profile_picture"];
                        $user_username = $row["username"];
                        $town_name = $row["town_name"];
                        $date_created = $row["date_created"];
                        ?>
                    <div class="list-row">
                        <img src="../assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="Kasawa Technologies">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($user_username); ?></span>
                            <span class="item-meta"><?php echo htmlspecialchars($town_name); ?> • <?php echo time_ago($date_created, $datetimenow); ?></span>
                        </div>
                        <a href="listing_applications/" class="btn btn-primary">View All (<?php echo $total_applications; ?>)</a>
                    </div>
                </div>
            </section>
            <?php } } ?>
            <?php
                $sql = "SELECT u.profile_id, u.profile_picture, u.username, t.town_name
                FROM users u
                JOIN towns t ON u.town_id = t.id
                WHERE u.listing_eligible = ? ORDER BY u.date_created DESC LIMIT 1";
                $stmt = $conn->prepare($sql);
                $listing_eligible = TRUE;
                $stmt->bind_param("i", $listing_eligible);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $profile_id = $row["profile_id"];
                    $profile_picture = $row["profile_picture"];
                    $user_username = $row["username"];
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
                    }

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
                    }?>
            <section class="card danger">
                <div class="card-header">
                    <h2>Revoke Listing Privilege</h2>
                </div>

                <form class="action-form">
                    <input type="url" name="url" id="fetch-user-input" class="input-field" placeholder="Enter link to profile..." required>
                </form>

                <div class="item-list">
                    <div class="list-row">
                        <img id="revoke-listing-privilege-img" src="../assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title" id="revoke-listing-privilege-username"><?php echo htmlspecialchars($user_username); ?></span>
                            <span class="item-meta" id="revoke-listing-privilege-extra"><?php echo htmlspecialchars($town_name); ?> • <?php echo $total_listings; ?> Listings • <?php echo $total_orders; ?> Orders</span>
                        </div>
                        <a href="../profile?user=<?php echo $profile_id; ?>" id="revoke-listing-privilege-view-profile-link" target="_blank" class="btn btn-primary">View Profile</a>
                        <a id="revoke-listing-privilege-revoke-link" href="revoke_listing_privilege?user=<?php echo $profile_id; ?>" class="btn btn-danger">Revoke</a>
                    </div>
            <?php } } ?>
                </div>
            </section>
            <?php
                $sql = "SELECT u.profile_id, u.username, l.listing_id, l.product_name, l.price, l.delivery_fee, l.date_created, lp.image_name
                FROM users u
                JOIN listings l ON l.seller_id = u.user_id
                JOIN listing_pics lp ON lp.listing_id = l.listing_id
                WHERE lp.image_order = 1
                ORDER BY l.date_created DESC LIMIT 1";

                $stmt = $conn->prepare($sql);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $profile_id = $row["profile_id"];
                    $listing_id = $row["listing_id"];
                    $seller_username = $row["username"];
                    $delivery_fee = $row["delivery_fee"];
                    $price = $row["price"];
                    $image_name = $row["image_name"];
                    $product_name = $row["product_name"];
                    $date_created = $row["date_created"]; ?>
            <section class="card danger">
                <div class="card-header">
                    <h2>Delete Listing</h2>
                </div>

                <form class="action-form">
                    <input type="url" name="url" id="delete-listing-input" class="input-field" placeholder="Enter link to listing...">
                </form>

                <div class="item-list">
                    <div class="list-row">
                        <img id="delete-listing-img" src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                        <div class="item-info">
                            <span class="item-title" id="delete-listing-product-name"><?php echo htmlspecialchars($product_name); ?></span>
                            <span class="item-meta" id="delete-listing-extra"><?php echo htmlspecialchars($seller_username); ?> • K<?php echo calculate_total($price, $delivery_fee, $percentage_commision); ?> • <?php echo time_ago($date_created, $datetimenow); ?></span>
                        </div>
                        <a href="../view/?item=<?php echo $listing_id; ?>" id="delete-listing-view-product-link" target="_blank" class="btn btn-primary">View Product</a>
                        <a id="delete-listing-delete-link" href="delete_listing?item=<?php echo $listing_id; ?>" class="btn btn-danger">Delete Listing</a>
                    </div> <?php } ?>
                </div>
            </section>

            <?php
            $sql = "SELECT c.id, u.first_name, u.last_name, u.phone, c.complaint
            FROM users u
            JOIN complaints c ON u.user_id = c.user_id
            ORDER BY c.date_created DESC LIMIT 20";
            $stmt = $conn->prepare($sql);
            $complaint_resolved = FALSE;
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                ?>
            <section id="complaints-section" class="card">
                <div class="card-header">
                    <h2>Customer Complaints</h2>
                    <span class="item-meta">Support Queue</span>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="ri-phone-fill"></i> Phone</th>
                                <th><i class="ri-id-card-fill"></i> Name</th>
                                <th><i class="ri-chat-2-fill"></i> Complaint</th>
                                <th><i class="ri-drag-drop-fill"></i> Action</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php
                while ($row = $result->fetch_assoc()) {
                    $complaint_id = $row["id"];
                    $first_name = $row["first_name"];
                    $last_name = $row["last_name"];
                    $phone = $row["phone"];
                    $complaint = $row["complaint"]; ?>
                            <tr>
                                <td>0<?php echo $phone; ?></td>
                                <td><?php echo htmlspecialchars($first_name); ?> <?php echo htmlspecialchars($last_name); ?></td>
                                <td class="complaint-text"><?php echo htmlspecialchars($complaint); ?></td>
                                <td><a href="mark_complaint_as_resolved?id=<?php echo $complaint_id; ?>" class="btn btn-primary">Mark As Resolved</a></td>
                            </tr>
                <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section><?php } ?>
        </div>
    </main>
    <script nonce="<?php echo $nonce; ?>">
        document.addEventListener("DOMContentLoaded", () => {
            const listingInput = document.getElementById("delete-listing-input");
            const listingImg = document.getElementById("delete-listing-img");
            const listingName = document.getElementById("delete-listing-product-name");
            const listingExtra = document.getElementById("delete-listing-extra");
            const listingViewLink = document.getElementById("delete-listing-view-product-link");
            const listingDeleteLink = document.getElementById("delete-listing-delete-link");

            const userInput = document.getElementById("fetch-user-input");
            const userImg = document.getElementById("revoke-listing-privilege-img");
            const userName = document.getElementById("revoke-listing-privilege-username");
            const userExtra = document.getElementById("revoke-listing-privilege-extra");
            const userViewLink = document.getElementById("revoke-listing-privilege-view-profile-link");
            const userRevokeLink = document.getElementById("revoke-listing-privilege-revoke-link");

            // queryParam: name in the pasted link (?item=...)
            // bodyParam: name the API expects in the POST body
            async function fetchData(input, endpoint, queryParam, bodyParam, callback) {
                let id;

                try {
                    id = new URL(input.value.trim()).searchParams.get(queryParam);
                } catch {
                    return;
                }

                if (!id) return;

                try {
                    const response = await fetch(endpoint, {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: new URLSearchParams({ [bodyParam]: id })
                    });

                    if (!response.ok) return;

                    const data = await response.json();
                    if (data.success) callback(data, id);
                } catch {
                    // Network or JSON error
                }
            }

            if (listingInput && listingImg && listingName && listingExtra && listingViewLink && listingDeleteLink) {
                let listingTimer;

                listingInput.addEventListener("input", () => {
                    clearTimeout(listingTimer);
                    listingTimer = setTimeout(() => {
                        fetchData(listingInput, "../api/listing.php", "item", "listing_id", (data, listingId) => {
                            const { image_name, product_name, profile_id, seller_username, amount, time_ago } = data;

                            listingImg.src = `../assets/images/marketplace/${profile_id}/${listingId}/${image_name}`;
                            listingName.textContent = product_name;
                            listingExtra.textContent = `${seller_username} • K${amount} • ${time_ago}`;
                            listingViewLink.href = `../view/?item=${listingId}`;
                            listingDeleteLink.href = `delete_listing?item=${listingId}`;
                        });
                    }, 400);
                });
            }

            if (userInput && userImg && userName && userExtra && userViewLink && userRevokeLink) {
                let userTimer;

                userInput.addEventListener("input", () => {
                    clearTimeout(userTimer);
                    userTimer = setTimeout(() => {
                        fetchData(userInput, "../api/eligible.php", "user", "user", (data, profileId) => {
                            const { user_username, profile_picture, town_name, total_listings, total_orders } = data;

                            userImg.src = `../assets/images/profile_pictures/${profile_picture}`;
                            userName.textContent = user_username;
                            userExtra.textContent = `${town_name} • ${total_listings} Listings • ${total_orders} Orders`;
                            userViewLink.href = `../profile?user=${profileId}`;
                            userRevokeLink.href = `revoke_listing_privilege?user=${profileId}`;
                        });
                    }, 400);
                });
            }
        });
    </script>
</body>
</html>
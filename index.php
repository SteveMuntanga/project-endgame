<?php
    if(file_exists('assets/php_includes/config.php')) {
        require_once 'assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    $page_number = 1;
    if(isset($_GET["page"]) && containsOnlyNumbers($_GET["page"]) && (int) $_GET["page"] > 0) {
        $page_number = (int) $_GET["page"];
    }

    $category_filter = 0;
    $category_filter_name = '';
    if(isset($_GET["category"]) && is_string($_GET["category"]) && $_GET["category"] !== '') {
        $sql = "SELECT id, category_name FROM categories WHERE category_name = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $_GET["category"]);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $category_filter = (int) $row["id"];
            $category_filter_name = $row["category_name"];
        }
    }
    $regular_offset = $sponsored_offset = 0;
    if($page_number > 1) {
        // reject absurd page numbers before doing any maths with them
        $max_page_number = 10000;
        $page_is_valid = $page_number <= $max_page_number;

        if($page_is_valid) {
            $regular_offset = $regular_before_sponsored * ($page_number - 1);
            $sponsored_offset = $sponsored_per_page * ($page_number - 1);

            // is there at least one regular listing on this page?
            $sql = "SELECT 1
                    FROM users u
                    JOIN listings l ON l.seller_id = u.user_id
                    WHERE NOT EXISTS (
                        SELECT 1 FROM sponsored s
                        WHERE s.listing_id = l.listing_id
                        AND s.end_date > ?
                    ) AND (? = 0 OR l.category_id = ?)
                    LIMIT 1 OFFSET ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("siii", $datetimenow, $category_filter, $category_filter, $regular_offset);
            $stmt->execute();
            $page_is_valid = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            // no regular listing, so check for a sponsored one
            if(!$page_is_valid) {
                $sql = "SELECT 1
                        FROM users u
                        JOIN listings l ON l.seller_id = u.user_id
                        JOIN sponsored s ON s.listing_id = l.listing_id
                        WHERE s.end_date > ? AND (? = 0 OR l.category_id = ?)
                        LIMIT 1 OFFSET ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("siii", $datetimenow, $category_filter, $category_filter, $sponsored_offset);
                $stmt->execute();
                $page_is_valid = $stmt->get_result()->num_rows > 0;
                $stmt->close();
            }
        }

        // nothing on this page, go back to the first page (keeping the category)
        if(!$page_is_valid) {
            $redirect_url = './';
            if($category_filter > 0) {
                $redirect_url .= '?category=' . urlencode($category_filter_name);
            }
            $conn->close();
            header("Location: " . $redirect_url);
            exit();
        }
    }
    $page_number = $page_number + 1;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="Keywords" content="List,Marketplace,Safe,Zambia">
    <meta name="Description" content="Buy and Sell electronic products on the safest and most trusted platform in Zambia">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="assets/images/favicon.png">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/marketplace.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <script src="assets/javascript/marketplace.js"></script>
    <script src="assets/javascript/page_loader.js"></script>
    <script src="assets/javascript/sidebar.js"></script>
    <title><?php echo $brand_name; ?><?php if ($category_filter) echo ' | ' . htmlspecialchars($category_filter_name); ?></title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once 'assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="marketplace-top-menu">
            <?php
            if($category_filter > 0) {
                echo '<div class="category active"><a href="?category=' . urlencode($category_filter_name) . '">' . htmlspecialchars($category_filter_name) . '</a></div>';
            }
            if($category_filter == 0) { ?>
                <div class="category active"><a href="./">All Categories</a></div>
            <?php } else { ?>
                <div class="category"><a href="./">All Categories</a></div>
            <?php }
            $sql = "SELECT id, category_name FROM categories ORDER BY id ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $category_id = (int) $row["id"];
                    $category_name = $row["category_name"];
                    if($category_id === $category_filter) {
                        continue;
                    }
                    echo '<div class="category"><a href="?category=' . urlencode($category_name) . '">' . htmlspecialchars($category_name) . '</a></div>';
                }
            }
            ?>
            </div>
            <div class="listings">
<?php
    for($a = 0; $a < $sponsored_per_page; $a++) {
            // get seller info and listing info
            $sql = "SELECT u.user_id, u.profile_id, u.profile_picture, u.username, u.verified_badge, u.town_id AS seller_town_id, l.listing_id, l.seller_id, l.date_created, l.product_name, l.specs, c.condition_name, l.price, l.min_price, l.delivery_fee,
                        (SELECT lp.image_name FROM listing_pics lp WHERE lp.listing_id = l.listing_id ORDER BY lp.image_order ASC LIMIT 1) AS image_name,
                        (SELECT COUNT(lk.id) FROM likes lk WHERE lk.listing_id = l.listing_id) AS likes,
                        EXISTS(SELECT 1 FROM likes lk2 WHERE lk2.listing_id = l.listing_id AND lk2.user_id = ?) AS liked
                    FROM users u
                    JOIN listings l ON l.seller_id = u.user_id
                    JOIN product_conditions c ON l.condition_id = c.id
                    WHERE NOT EXISTS (
                        SELECT 1 FROM sponsored s
                        WHERE s.listing_id = l.listing_id
                        AND s.end_date > ?
                    ) AND (? = 0 OR l.category_id = ?) ORDER BY l.date_created DESC LIMIT ? OFFSET ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isiiii", $user_id, $datetimenow, $category_filter, $category_filter, $regular_before_sponsored, $regular_offset);
            $stmt->execute();
            $listings_result = $stmt->get_result();
            $stmt->close();
            if($listings_result->num_rows > 0) {
                while ($listings_row = $listings_result->fetch_assoc()) {
                    $listing_id = $listings_row["listing_id"];
                    $seller_id = $listings_row["seller_id"];
                    $product_name = $listings_row["product_name"];
                    $delivery_fee = $listings_row["delivery_fee"];
                    $price = $listings_row["price"];
                    $min_price = $listings_row["min_price"];
                    $specs = $listings_row["specs"];
                    $date_created = $listings_row["date_created"];
                    $profile_id = $listings_row["profile_id"];
                    $profile_picture = $listings_row["profile_picture"];
                    $username = $listings_row["username"];
                    $verified_badge = $listings_row["verified_badge"];
                    $seller_town_id = $listings_row["seller_town_id"];
                    $condition_name = $listings_row["condition_name"];
                    $image_name = $listings_row["image_name"];
                    $total_likes = (int) $listings_row["likes"];
                    $liked = (bool) $listings_row["liked"];
                    $regular_offset++;

                    $can_deliver = ((int) $my_town_id !== (int) $seller_town_id) && ((int) $seller_id !== (int) $user_id);
                    ?>

                <div class="listing">
                    <div class="seller-info">
                        <div class="profile-picture">
                            <a href="profile?user=<?php echo $profile_id; ?>">
                                <img src="assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="profile picture">
                            </a>
                        </div>
                        <div class="username-and-time-posted">
                            <div class="username"><a href="profile?user=<?php echo $profile_id; ?>"><?php echo htmlspecialchars($username); if($verified_badge) echo ' <i class="ri-verified-badge-fill"></i>'?></a></div>
                            <div class="time-posted"><?php echo time_ago($date_created, $datetimenow); ?></div>
                        </div>
                    </div>
                    <div class="listing-info truncated" id="ls-<?php echo $listing_id; ?>" data-toggle-text="ls-<?php echo $listing_id; ?>">
                        <p class="product-name"><?php echo htmlspecialchars($product_name); ?></p>
                        <p class="specs"><?php echo nl2br(htmlspecialchars($specs)); ?></p>
                        <p class="">Condition: <?php echo htmlspecialchars($condition_name); ?></p>
                        <p class="price">Price: K
                            <?php 
                            if($can_deliver) {
                                echo calculate_total($price, $delivery_fee, $percentage_commision);
                            } else {
                                echo number_format($price);
                            }
                            echo $price > $min_price ? ' <span class="negotiable">(Negotiable)</span>' : '';
                            ?>
                        </p>
                    </div>
                    <a href="view?item=<?php echo $listing_id; ?>" class="link-to-product">
                        <img src="assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                    </a>
                    <div class="listing-bottom-actions">
                        <div class="like" data-listing-id="<?php echo $listing_id; ?>">
                            <?php echo $liked ? '<i class="ri-heart-3-fill"></i>' : '<i class="ri-heart-3-line"></i>'; ?>
                            <span id="count-<?php echo $listing_id; ?>" data-count="<?php echo $total_likes; ?>">
                                <?php echo reformat($total_likes); ?>
                            </span>
                        </div>
                        <?php if($can_deliver) { ?>
                        <a href="cart/add_item?item=<?php echo $listing_id; ?>" class="add-to-cart-button">
                            <i class="ri-shopping-cart-2-line"></i> Add to Cart
                        </a>
                        <?php } ?>
                    </div>

                </div>
                <?php
                }
            }
        // list one sponsored ad

        // get seller info and listing info
        $sql = "SELECT u.user_id, u.profile_id, u.profile_picture, u.username, u.verified_badge, u.town_id AS seller_town_id, l.listing_id, l.seller_id, l.date_created, l.product_name, l.specs, c.condition_name, l.price, l.min_price, l.delivery_fee,
                    (SELECT lp.image_name FROM listing_pics lp WHERE lp.listing_id = l.listing_id ORDER BY lp.image_order ASC LIMIT 1) AS image_name,
                    (SELECT COUNT(lk.id) FROM likes lk WHERE lk.listing_id = l.listing_id) AS likes,
                    EXISTS(SELECT 1 FROM likes lk2 WHERE lk2.listing_id = l.listing_id AND lk2.user_id = ?) AS liked
                FROM users u
                JOIN listings l ON l.seller_id = u.user_id
                JOIN product_conditions c ON l.condition_id = c.id
                JOIN sponsored s ON s.listing_id = l.listing_id
                WHERE s.end_date > ? AND (? = 0 OR l.category_id = ?)
                ORDER BY s.date_created DESC LIMIT 1 OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isiii", $user_id, $datetimenow, $category_filter, $category_filter, $sponsored_offset);
        $stmt->execute();
        $listings_result = $stmt->get_result();
        $stmt->close();
        if($listings_result->num_rows > 0) {
            while ($listings_row = $listings_result->fetch_assoc()) {
                $listing_id = $listings_row["listing_id"];
                $seller_id = $listings_row["seller_id"];
                $product_name = $listings_row["product_name"];
                $delivery_fee = $listings_row["delivery_fee"];
                $price = $listings_row["price"];
                $min_price = $listings_row["min_price"];
                $specs = $listings_row["specs"];
                $date_created = $listings_row["date_created"];
                $profile_id = $listings_row["profile_id"];
                $profile_picture = $listings_row["profile_picture"];
                $username = $listings_row["username"];
                $verified_badge = $listings_row["verified_badge"];
                $seller_town_id = $listings_row["seller_town_id"];
                $condition_name = $listings_row["condition_name"];
                $image_name = $listings_row["image_name"];
                $total_likes = (int) $listings_row["likes"];
                $liked = (bool) $listings_row["liked"];
                $sponsored_offset++;

                $can_deliver = ((int) $my_town_id !== (int) $seller_town_id) && ((int) $seller_id !== (int) $user_id);
                ?>
            <div class="listing">
                <div class="seller-info">
                    <div class="profile-picture">
                        <a href="profile?user=<?php echo $profile_id; ?>">
                            <img src="assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="profile picture">
                        </a>
                    </div>
                    <div class="username-and-time-posted">
                        <div class="username"><a href="profile?user=<?php echo $profile_id; ?>"><?php echo htmlspecialchars($username); if($verified_badge) echo ' <i class="ri-verified-badge-fill"></i>'?></a></div>
                        <div class="time-posted">Sponsored</div>
                    </div>
                </div>
                <div class="listing-info truncated" id="ls-<?php echo $listing_id; ?>" data-toggle-text="ls-<?php echo $listing_id; ?>">
                    <p class="product-name"><?php echo htmlspecialchars($product_name); ?></p>
                    <p class="specs"><?php echo nl2br(htmlspecialchars($specs)); ?></p>
                    <p class="">Condition: <?php echo htmlspecialchars($condition_name); ?></p>
                    <p class="price">Price: K
                        <?php 
                        if($can_deliver) {
                            echo calculate_total($price, $delivery_fee, $percentage_commision);
                        } else {
                            echo number_format($price);
                        }
                        echo $price > $min_price ? ' <span class="negotiable">(Negotiable)</span>' : '';
                        ?>
                    </p>
                </div>
                <a href="view?item=<?php echo $listing_id; ?>" class="link-to-product">
                    <img src="assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                </a>
                <div class="listing-bottom-actions">
                    <div class="like" data-listing-id="<?php echo $listing_id; ?>">
                        <?php echo $liked ? '<i class="ri-heart-3-fill"></i>' : '<i class="ri-heart-3-line"></i>'; ?>
                        <span id="count-<?php echo $listing_id; ?>" data-count="<?php echo $total_likes; ?>">
                            <?php echo reformat($total_likes); ?>
                        </span>
                    </div>
                    <?php if($can_deliver) { ?>
                    <a href="cart/add_item?item=<?php echo $listing_id; ?>" class="add-to-cart-button">
                        <i class="ri-shopping-cart-2-line"></i> Add to Cart
                    </a>
                    <?php } ?>
                </div>

            </div>
            <?php
            }
        }
    }
?>
            </div>
        </div>
        <?php
        $has_next = FALSE;

        // regular listings
        $sql = "SELECT 1
                FROM users u
                JOIN listings l ON l.seller_id = u.user_id
                WHERE NOT EXISTS (
                    SELECT 1 FROM sponsored s
                    WHERE s.listing_id = l.listing_id
                    AND s.end_date > ?
                ) AND (? = 0 OR l.category_id = ?)
                LIMIT 1 OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siii", $datetimenow, $category_filter, $category_filter, $regular_offset);
        $stmt->execute();
        $has_next = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        // sponsored listings (only if no regular listing is left)
        if(!$has_next) {
            $sql = "SELECT 1
                    FROM users u
                    JOIN listings l ON l.seller_id = u.user_id
                    JOIN sponsored s ON s.listing_id = l.listing_id
                    WHERE s.end_date > ? AND (? = 0 OR l.category_id = ?)
                    LIMIT 1 OFFSET ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("siii", $datetimenow, $category_filter, $category_filter, $sponsored_offset);
            $stmt->execute();
            $has_next = $stmt->get_result()->num_rows > 0;
            $stmt->close();
        }

        if($has_next) { ?>
        <div class="marketplace-next-button-container">
            <a href="?page=<?php echo $page_number; if($category_filter) echo '&category=' . urlencode($category_filter_name); ?>" class="next-button">Next Page</a>
        </div> <?php } ?>
    </main>
    <?php include_once 'assets/php_includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
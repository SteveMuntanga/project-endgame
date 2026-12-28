<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in) {
        $viewer_id = $user_id;
        if(isset($_GET["user"])) {
            $profile_id = $_GET["user"];
            if(containsOnlyNumbers($profile_id)) {
                $sql = "SELECT user_id FROM users WHERE profile_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $profile_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $user_id = $row["user_id"];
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
    } else {
        header('Location: ../login/');
        $conn->close();
        exit();
    }

    $self_profile = ($viewer_id === $user_id);

    $viewer_town_id = 0;
    $sql = "SELECT town_id FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $viewer_id);
    $stmt->execute();
    $viewer_result = $stmt->get_result();
    $stmt->close();
    if($viewer_result->num_rows > 0) {
        $viewer_row = $viewer_result->fetch_assoc();
        $viewer_town_id = $viewer_row["town_id"];
    }
    
    $sql = "SELECT u.user_id, u.profile_id, u.profile_picture, u.bio, u.cover_photo, u.username, u.verified_badge, u.town_id, t.town_name, (SELECT COUNT(*) FROM listings l WHERE l.seller_id = u.user_id) AS listings, (SELECT COUNT(*) AS completed_orders FROM orders o JOIN listings l ON o.listing_id = l.listing_id JOIN users u ON l.seller_id = u.user_id WHERE l.seller_id = u.user_id AND o.order_status = ?) AS completed_orders FROM users u LEFT JOIN towns t ON t.id = u.town_id WHERE u.user_id = ?";
    $stmt = $conn->prepare($sql);
    $order_fulfilled = "Order Fulfilled";
    $stmt->bind_param("si", $order_fulfilled, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    $same_town = false;
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_id = $row["user_id"];
        $profile_id = $row["profile_id"];
        $profile_picture = $row["profile_picture"];
        $bio = $row["bio"];
        $cover_photo = $row["cover_photo"];
        $username = $row["username"];
        $town_name = $row["town_name"];
        $town_id = $row["town_id"];
        $verified_badge = $row["verified_badge"];
        $listings = $row["listings"];
        $completed_orders = $row["completed_orders"];

        $same_town = ((int) $viewer_town_id === (int) $town_id);
    }

    $can_deliver = (!$self_profile && !$same_town);
    $order_direction = $self_profile ? 'ASC' : 'DESC';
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
        <link rel="icon" href="../assets/images/profile_pictures/<?php echo $profile_picture; ?>">
        <link rel="stylesheet" href="../assets/css/main.css">
        <link rel="stylesheet" href="../assets/css/marketplace.css">
        <link rel="stylesheet" href="../assets/css/profile.css">
        <link rel="stylesheet" href="../assets/css/footer.css">
        <script src="../assets/javascript/marketplace.js"></script>
        <script src="../assets/javascript/page_loader.js"></script>
        <title><?php echo htmlspecialchars($username); ?></title>
    </head>
    <body>
        <div class="page-loader" id="page-loader"></div>
        <div class="profile-top">
            <a href="../"><div class="link-to-shop"><i class="ri-arrow-left-long-line"></i> Return to marketplace</div></a>
            <img src="../assets/images/cover_photos/<?php echo $cover_photo; ?>" class="cover-photo" alt="cover photo">
            <img src="../assets/images/profile_pictures/<?php echo $profile_picture; ?>" class="main-profile-picture" alt="main profile picture">
            <div class="profile-details">
                <h2 class="username"><?php echo htmlspecialchars($username); if($verified_badge) { echo '<i class="ri-verified-badge-fill"></i>'; } ?></h2>
                <div class="shorts">
                    <span><i class="ri-store-2-fill"></i><?php echo reformat($listings); ?> Listings</span>
                    <span class="deals"><i class="ri-shake-hands-fill"></i><?php echo reformat($completed_orders); ?> Deals</span>
                    <span><i class="ri-map-pin-fill"></i><?php echo htmlspecialchars($town_name); ?></span>
                </div>
                <p class="bio"><?php echo nl2br(htmlspecialchars($bio)); ?></p>
                <br>
            </div>
        </div>
        <div class="listings">
            <?php
            $sql = "SELECT l.listing_id, l.category_id, l.condition_id, l.product_name, l.delivery_fee, l.price, l.min_price, l.specs, EXISTS(SELECT 1 FROM sponsored s WHERE s.listing_id = l.listing_id AND s.end_date > ?) AS sponsored, l.date_created, pc.condition_name, (SELECT lp.image_name FROM listing_pics lp WHERE lp.listing_id = l.listing_id ORDER BY lp.image_order ASC LIMIT 1) AS image_name, EXISTS(SELECT 1 FROM likes lk WHERE lk.user_id = ? AND lk.listing_id = l.listing_id) AS liked, (SELECT COUNT(*) FROM likes lc WHERE lc.listing_id = l.listing_id) AS total_likes FROM listings l LEFT JOIN product_conditions pc ON pc.id = l.condition_id WHERE l.seller_id = ? ORDER BY l.date_created  " . $order_direction;
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sii", $datetimenow, $viewer_id, $user_id);
            $stmt->execute();
            $listings_result = $stmt->get_result();
            $stmt->close();
            if($listings_result->num_rows > 0) {
                while($listings_row = $listings_result->fetch_assoc()) {
                    $listing_id = $listings_row["listing_id"];
                    $liked = (bool) $listings_row["liked"];
                    $total_likes = $listings_row["total_likes"];
                    $condition_name = $listings_row["condition_name"];
                    $image_name = $listings_row["image_name"];
                    $date_created = $listings_row["date_created"];
                    $product_name = $listings_row["product_name"];
                    $specs = $listings_row["specs"];
                    $price = $listings_row["price"];
                    $min_price = $listings_row["min_price"];
                    $delivery_fee = $listings_row["delivery_fee"];
                    $sponsored = (bool) $listings_row["sponsored"];
            ?>
            <div class="listing">
                <div class="seller-info">
                    <div class="profile-picture">
                        <a>
                            <img src="../assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="profile picture">
                        </a>
                    </div>
                    <div class="username-and-time-posted">
                        <div class="username"><a><?php echo htmlspecialchars($username); if($verified_badge) echo ' <i class="ri-verified-badge-fill"></i>'?></a></div>
                        <div class="time-posted"><?php echo $sponsored ? 'Sponsored' : time_ago($date_created, $datetimenow); ?></div>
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
                <a href="../view?item=<?php echo $listing_id; ?>" class="link-to-product">
                    <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                </a>
                <div class="listing-bottom-actions">
                    <div class="like" data-listing-id="<?php echo $listing_id; ?>">
                        <?php echo $liked ? '<i class="ri-heart-3-fill"></i>' : '<i class="ri-heart-3-line"></i>'; ?>
                        <span id="count-<?php echo $listing_id; ?>" data-count="<?php echo $total_likes; ?>">
                            <?php echo reformat($total_likes); ?>
                        </span>
                    </div>
                    <?php
                    if($self_profile) { ?>
                    <a class="delete" href="../delete_listing?item=<?php echo $listing_id; ?>">
                        <i class="ri-delete-bin-5-line"></i>
                    </a>
                    <?php } elseif($can_deliver) { ?>
                    <a href="../cart/add_item?item=<?php echo $listing_id; ?>" class="add-to-cart-button">
                        <i class="ri-shopping-cart-2-line"></i> Add to Cart
                    </a>
                    <?php } ?>
                </div>

            </div>
                    <?php
                }
            }
            ?>
        </div>
    <?php include_once '../assets/php_includes/footer.php'; ?>
    </body>
</html>
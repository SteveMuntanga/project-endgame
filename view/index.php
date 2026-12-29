<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in) {
        if(isset($_GET["item"])) {
            $listing_id = $_GET["item"];
            if(containsOnlyLettersAndNumbers($listing_id)) {
                $sql = "SELECT l.product_name, l.delivery_fee, l.price, l.min_price, l.specs, EXISTS(SELECT 1 FROM sponsored s WHERE s.listing_id = l.listing_id AND s.end_date > ?) AS sponsored, l.date_created, pc.condition_name, u.user_id AS seller_id, u.profile_id, u.town_id, u.profile_picture, u.username, u.verified_badge, EXISTS(SELECT 1 FROM likes lk WHERE lk.user_id = ? AND lk.listing_id = l.listing_id) AS liked, (SELECT COUNT(*) FROM likes lc WHERE lc.listing_id = l.listing_id) AS total_likes FROM listings l LEFT JOIN product_conditions pc ON pc.id = l.condition_id LEFT JOIN users u ON u.user_id = l.seller_id WHERE l.listing_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sis", $datetimenow, $user_id, $listing_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();

                    // Listing information
                    $condition_name = $row["condition_name"];
                    $product_name = $row["product_name"];
                    $delivery_fee = $row["delivery_fee"];
                    $price = $row["price"];
                    $min_price = $row["min_price"];
                    $specs = $row["specs"];
                    $sponsored = (bool) $row["sponsored"];
                    $date_created = $row["date_created"];

                    // Seller information
                    $seller_id = $row["seller_id"];
                    $profile_id = $row["profile_id"];
                    $seller_town_id = $row["town_id"];
                    $profile_picture = $row["profile_picture"];
                    $username = $row["username"];
                    $verified_badge = $row["verified_badge"];

                    // Listing engagement
                    $liked = (bool) $row["liked"];
                    $total_likes = $row["total_likes"];

                    $my_listing = ((int) $seller_id !== (int) $user_id);
                    $can_deliver = (!$my_listing && (int) $my_town_id !== (int) $seller_town_id);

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
        <link rel="stylesheet" href="../assets/css/marketplace.css">
        <link rel="stylesheet" href="../assets/css/preview.css">
        <link rel="stylesheet" href="../assets/css/footer.css">
        <script src="../assets/javascript/marketplace.js"></script>
        <script src="../assets/javascript/page_loader.js"></script>
        <title><?php echo htmlspecialchars($product_name); ?></title>
    </head>
    <body>
        <div class="page-loader" id="page-loader"></div>
        <br class="desktop-only">
        <div class="listings">
            <div class="listing">
                <div class="seller-info">
                    <div class="profile-picture">
                        <a href="../profile?user=<?php echo $profile_id; ?>">
                            <img src="../assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="profile picture">
                        </a>
                    </div>
                    <div class="username-and-time-posted">
                            <div class="username"><a href="../profile?user=<?php echo $profile_id; ?>"><?php echo htmlspecialchars($username); if($verified_badge) echo ' <i class="ri-checkbox-circle-fill"></i>'?></a></div>
                        <div class="time-posted"><?php echo $sponsored ? 'Sponsored' : time_ago($date_created, $datetimenow); ?></div>
                    </div>
                </div>
                <div class="listing-info" id="ls-<?php echo $listing_id; ?>">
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
                <div class="listing-bottom-actions">
                    <div class="like" data-listing-id="<?php echo $listing_id; ?>">
                        <?php echo $liked ? '<i class="ri-heart-3-fill"></i>' : '<i class="ri-heart-3-line"></i>'; ?>
                        <span id="count-<?php echo $listing_id; ?>" data-count="<?php echo $total_likes; ?>">
                            <?php echo reformat($total_likes); ?>
                        </span>
                    </div>
                    <?php
                    if($my_listing) { 
                        if($sponsored === FALSE) { ?>
                    <a href="../promote/?item=<?php echo $listing_id; ?>" class="add-to-cart-button">
                        <i class="ri-megaphone-line"></i> Promote
                    </a>
                    <?php }} elseif($can_deliver) { ?>
                    <a href="../cart/add_item?item=<?php echo $listing_id; ?>" class="add-to-cart-button">
                        <i class="ri-shopping-cart-2-line"></i> Add to Cart
                    </a>
                    <?php } ?>
                </div>
                <?php
                // Fetch all listing images
                $sql = "SELECT image_name FROM listing_pics WHERE listing_id = ? ORDER BY image_order ASC";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $listing_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                while($row = $result->fetch_assoc()) {
                    $image_name = $row["image_name"]; ?>
                <a href="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>"class="link-to-product" target="_blank">
                    <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="image">
                </a>
                <?php } ?>
            </div>
        </div>
        <div class="desktop-only">
            <?php include_once '../assets/php_includes/footer.php'; ?>
        </div>
    </body>
</html>

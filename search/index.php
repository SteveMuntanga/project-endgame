<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in == FALSE) {
        header('Location: ../login/');
        $conn->close();
        exit();
    }

    $search_limit = 50;

    // read and clean the search term
    $q = '';
    if(isset($_GET["q"]) && is_string($_GET["q"])) {
        $q = trim(mb_substr($_GET["q"], 0, 100));
    }

    // split into words (max 5), every word must match product name, specs or seller username
    $words = [];
    if($q !== '') {
        $words = array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 5);
    }
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/marketplace.css">
    <script src="../assets/javascript/marketplace.js"></script>
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Search</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <h2 class="search-page-heading">Showing Search Results</h2>
            <div class="listings">
            <?php
            $result_count = 0;

            if(count($words) > 0) {
                // one condition group per word
                $word_condition = "(l.product_name LIKE ? OR l.specs LIKE ? OR u.username LIKE ?)";
                $search_sql = implode(" AND ", array_fill(0, count($words), $word_condition));

                $types = "is";
                $params = [$user_id, $datetimenow];
                foreach($words as $word) {
                    // escape LIKE wildcards so a typed % or _ is treated as plain text
                    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
                    $pattern = '%' . $escaped . '%';
                    $types .= "sss";
                    array_push($params, $pattern, $pattern, $pattern);
                }

                $sql = "SELECT u.user_id, u.profile_id, u.profile_picture, u.username, u.verified_badge, u.town_id AS seller_town_id, l.listing_id, l.seller_id, l.date_created, l.product_name, l.specs, c.condition_name, l.price, l.min_price, l.delivery_fee,
                            (SELECT lp.image_name FROM listing_pics lp WHERE lp.listing_id = l.listing_id ORDER BY lp.image_order ASC LIMIT 1) AS image_name,
                            (SELECT COUNT(lk.id) FROM likes lk WHERE lk.listing_id = l.listing_id) AS likes,
                            EXISTS(SELECT 1 FROM likes lk2 WHERE lk2.listing_id = l.listing_id AND lk2.user_id = ?) AS liked,
                            EXISTS(SELECT 1 FROM sponsored s WHERE s.listing_id = l.listing_id AND s.end_date > ?) AS sponsored
                        FROM users u
                        JOIN listings l ON l.seller_id = u.user_id
                        JOIN product_conditions c ON l.condition_id = c.id
                        WHERE " . $search_sql . "
                        ORDER BY sponsored DESC, l.date_created DESC, l.listing_id DESC LIMIT " . (int) $search_limit;
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $listings_result = $stmt->get_result();
                $stmt->close();

                while($listings_row = $listings_result->fetch_assoc()) {
                    $result_count++;
                    $listing_id = $listings_row["listing_id"];
                    $seller_id = $listings_row["seller_id"];
                    $product_name = $listings_row["product_name"];
                    $delivery_fee = $listings_row["delivery_fee"];
                    $price = $listings_row["price"];
                    $min_price = $listings_row["min_price"];
                    $specs = $listings_row["specs"];
                    $sponsored = (bool) $listings_row["sponsored"];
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

                    $can_deliver = ((int) $my_town_id !== (int) $seller_town_id) && ((int) $seller_id !== (int) $user_id);
                    ?>
                <div class="listing">
                    <div class="seller-info">
                        <div class="profile-picture">
                            <a href="../profile?user=<?php echo $profile_id; ?>">
                                <img src="../assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="profile picture">
                            </a>
                        </div>
                        <div class="username-and-time-posted">
                            <div class="username"><a href="../profile?user=<?php echo $profile_id; ?>"><?php echo htmlspecialchars($username); if($verified_badge) echo ' <i class="ri-verified-badge-fill"></i>'?></a></div>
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
                        <?php if($can_deliver) { ?>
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
            <?php if($q === '') { ?>
                <p class="search-message"><i class="ri-error-warning-line"></i> Type something to search products or sellers.</p>
            <?php } else if($result_count === 0) { ?>
                <p class="search-message"><i class="ri-emotion-sad-line"></i> Sorry no results for "<?php echo htmlspecialchars($q); ?>" found.</p>
            <?php } ?>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
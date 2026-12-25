<?php
if($logged_in) {
    $sql = "SELECT profile_picture, username, verified_badge FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $my_picture = $row["profile_picture"];
        $my_username = $row["username"];
        $verified = $row["verified_badge"];
        $sql = "SELECT COUNT(id) AS cart_items FROM cart_items WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $cart_items = (int) $row["cart_items"];
        }
        $sql = "SELECT COUNT(o.id) AS orders
        FROM orders o
        JOIN listings l ON o.listing_id = l.listing_id
        WHERE (l.seller_id = ? OR o.user_id = ?) AND order_status <> ? AND order_status <> ?";
        $stmt = $conn->prepare($sql);
        $order_awaiting_payment = "Awaiting Payment";
        $order_fulfilled = "Order Fulfilled";
        $stmt->bind_param("iiss", $user_id, $user_id, $order_awaiting_payment, $order_fulfilled);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $orders = $row["orders"];
        }
    }
}
?>
        <div class="sidebar mobile-only" id="sidebar">
            <div class="image-container">
                <a href="<?php echo $homepage; ?>profile"><img src="<?php echo $homepage; ?>assets/images/square_logo.png" alt="image"></a>
            </div>
            <ul>
                <li>
                <?php
                if($logged_in) { ?>
                    <a href="<?php echo $homepage; ?>profile/">
                        <img src="<?php echo $homepage; ?>assets/images/profile_pictures/<?php echo $my_picture; ?>" class="sidebar-profile-pic" alt="Profile">
                        <span><?php echo htmlspecialchars($my_username); ?></span>
                    </a>
                <?php } else { ?>
                    <a href="<?php echo $homepage; ?>login/">
                        <i class="ri-user-line"></i>
                        <span>Login</span>
                    </a>
                </li>
                <?php } ?>
                <li>
                    <a href="<?php if($logged_in) { echo $homepage . 'new_listing/'; } else { echo $homepage . 'login/'; } ?>">
                        <i class="ri-add-circle-line"></i>
                        <span>New Listing</span>
                    </a>
                </li>
                <li>
                    <a href="<?php if($logged_in) { echo $homepage . 'orders/'; } else { echo $homepage . 'login/'; } ?>">
                        <i class="ri-bill-line"></i>
                        <span>
                        <?php if ($logged_in && $orders > 0) { ?>
                            <b>Orders (<?php echo $orders > 9 ? '9+' : $orders; ?>)</b>
                        <?php } else { ?>
                            Orders (0)
                        <?php } ?>
                    </span>
                    </a>
                </li>
                <li>
                    <a href="<?php if($logged_in) { echo $homepage . 'cart/'; } else { echo $homepage . 'login/'; } ?>">
                        <i class="ri-shopping-cart-2-line"></i>
                        <span>Cart (<?php echo !$logged_in ? '0' : ($cart_items > 9 ? '9+' : $cart_items); ?>)</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo $homepage; ?>complaint">
                        <i class="ri-flag-line"></i>
                        <span>Complaint</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo $homepage; ?>about">
                        <i class="ri-information-line"></i>
                        <span>About Us</span>
                    </a>
                </li>
                <?php if($logged_in) { ?>
                <li>
                    <a href="<?php echo $homepage; ?>logout">
                        <i class="ri-logout-box-r-line"></i>
                        <span>Logout</span>
                    </a>
                </li>
                <?php } ?>
            </ul>
        </div>
        <div class="mask" id="mask"></div>
        <nav>
            <div class="nav-left">
                <span class="hamburger mobile-only" id="hamburger"><i class="ri-menu-line"></i></span>
                <span class="logo">
                    <a href="<?php echo $homepage; ?>">
                        <img src="<?php echo $homepage; ?>assets/images/logo.png">
                        <?php /*echo $brand_name;*/ ?>
                    </a>
                </span>
            </div>

            <div class="nav-search-box">
                <form action="<?php echo $homepage; ?>search/" method="GET" name="">
                    <input type="search" name="q" placeholder="Search..." aria-label="Search" required value="<?php echo htmlspecialchars($q); ?>"/>
                    <button type="submit" aria-label="Search">
                        <i class="ri-search-line"></i>
                    </button>
                </form>
            </div>

            <div class="nav-right">
                <div>
                    <a href="<?php if($logged_in) { echo $homepage . 'new_listing/'; } else { echo $homepage . 'login/'; } ?>" class="nav-item">
                        <i class="ri-add-circle-line"></i>
                        <span>New Listing</span>
                    </a>
                    <a href="<?php echo $logged_in ? $homepage . 'orders/' : $homepage . 'login/'; ?>" class="nav-item">
                        <i class="ri-bill-line"></i>
                        <span>
                            <?php if ($logged_in && $orders > 0) { ?>
                                <b>Orders (<?php echo $orders > 9 ? '9+' : $orders; ?>)</b>
                            <?php } else { ?>
                                Orders (0)
                            <?php } ?>
                        </span>
                    </a>
                    <a href="<?php echo $logged_in ? $homepage . 'cart/' : $homepage . 'login/'; ?>" class="nav-item">
                        <i class="ri-shopping-cart-line"></i>
                        <span>Cart (<?php echo !$logged_in ? '0' : ($cart_items > 9 ? '9+' : $cart_items); ?>)</span>
                    </a>
                <?php
                if($logged_in) {
                    $display_username = explode(' ', trim($my_username))[0];
                ?>
                    <a href="<?php echo $homepage; ?>profile/" class="nav-item">
                        <img src="<?php echo $homepage; ?>assets/images/profile_pictures/<?php echo $my_picture; ?>" class="nav-profile-pic" alt="Profile">
                        <span><?php echo htmlspecialchars($display_username); ?></span>
                    </a>
                <?php } else { ?>
                    <a href="<?php echo $homepage; ?>login/" class="nav-item">
                        <i class="ri-user-line"></i>
                        <span>Login</span>
                    </a>
                <?php } ?>
                </div>
            </div>
        </nav>
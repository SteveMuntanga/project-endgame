<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="Keywords" content="about,info,us">
    <meta name="Description" content="About our services">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/terms.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | About Us</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="mask" id="mask"></div>
        <div class="page-content">
            <div class="collection blog">
                <h2>ABOUT US</h2><p>
                    A better way to buy and sell, built around trust, accountability, and convenience.
                </p>

                <h4>Who We Are</h4>
                <p>
                    <?php echo $brand_name; ?> is an online marketplace created to make buying and selling easier, safer, and more convenient.
                </p>
                <p>
                    We understand the challenges people face when buying and selling through informal online marketplaces. Fake product images, dishonest sellers, misleading prices, unavailable products, and sellers who disappear after receiving payments have made online transactions unnecessarily difficult.
                </p>
                <p>
                    We believe buying something online shouldn't require endless conversations, unnecessary risks, or chasing sellers who have already received your money.
                </p>
                <p>
                    That's why we are building a marketplace where trust and accountability are part of how things work, not just promises.
                </p>

                <h4>What We Do</h4>
                <p>
                    We connect buyers with eligible sellers who can list products, specify their prices and delivery fees, and make their products available to customers.
                </p>
                <p>
                    Unlike informal marketplaces where anyone can advertise products without verification, we require users to apply for selling privileges. Applications are reviewed before sellers are allowed to publish listings.
                </p>
                <p>
                    We have also structured the buying process to eliminate some of the common frustrations associated with online shopping:
                </p>
                <ul>
                    <li>
                        <strong>Actual product images:</strong> Sellers must upload genuine images of the products they are offering. AI-generated and misleading product images are not permitted.
                    </li>
                    <li>
                        <strong>Upfront pricing:</strong> Sellers must indicate their product prices and delivery fees directly on their listings. Buyers shouldn't have to inbox someone just to find out how much an item costs.
                    </li>
                    <li>
                        <strong>Serious enquiries:</strong> Sellers are only notified when a buyer has successfully paid for an item. No unnecessary notifications from people simply asking whether a product is still available.
                    </li>
                    <li>
                        <strong>Clear delivery arrangements:</strong> Buyers indicate their preferred delivery or collection address, which is communicated to the seller when an order is placed.
                    </li>
                    <li>
                        <strong>Order accountability:</strong> Sellers are required to act on paid orders within three days. Orders that receive no action within this period are automatically cancelled.
                    </li>
                    <li>
                        <strong>Buyer refunds:</strong> Buyers are refunded when sellers fail to fulfil their orders, in accordance with our refund procedures.
                    </li>
                </ul>

                <h4>Why Choose Us</h4>
                <p>
                    We are not interested in simply giving people another place to post products. We want to make the entire buying and selling experience better.
                </p>
                <ul>
                    <li>
                        <strong>Eligible Sellers Only</strong><br>
                        Selling privileges are granted only to applicants who meet our requirements. We review applications and may decline those with suspicious or inconsistent information.
                    </li>
                    <li>
                        <strong>No Misleading Product Images</strong><br>
                        We do not allow AI-generated or fabricated images to represent products. Buyers should see genuine images of what they are purchasing.
                    </li>
                    <li>
                        <strong>No Hidden Prices</strong><br>
                        Product prices and delivery fees must be displayed upfront. Buyers can make informed decisions without having to contact sellers for basic pricing information.
                    </li>
                    <li>
                        <strong>No Unnecessary Enquiries</strong><br>
                        Sellers receive order notifications when customers have paid, rather than being flooded with messages from people who have no intention of purchasing.
                    </li>
                    <li>
                        <strong>Protection Against Non-Delivery</strong><br>
                        Sellers are expected to fulfil paid orders. Where a seller fails to deliver, the buyer is refunded in accordance with our refund procedures.
                    </li>
                    <li>
                        <strong>Accountability</strong><br>
                        Sellers who misrepresent products, fail to fulfil orders, or violate marketplace rules risk losing their selling privileges. Accounts that violate our rules may also be suspended.
                    </li>
                </ul>

                <h4>Why We Are Different</h4>
                <p>
                    Traditional online marketplaces often leave buyers and sellers to figure everything out themselves. Buyers are expected to determine whether a seller is genuine, negotiate prices privately, and hope that purchased products eventually arrive.
                </p>
                <p>
                    We are taking a different approach. By reviewing sellers before allowing them to list products, requiring transparent product information, and notifying sellers only after successful payment, we aim to remove unnecessary hurdles from online transactions.
                </p>
                <p>
                    We know that no marketplace can eliminate every risk. However, we believe that better processes, clear rules, and consistent enforcement can make a meaningful difference.
                </p>

                <h4>Our Commitment</h4>
                <p>
                    Our commitment is to build a marketplace where buyers can shop with greater confidence and sellers can focus on serving genuine customers.
                </p>
                <p>
                    We will continue improving our platform, strengthening our marketplace standards, and taking action against users who undermine the trust we are working to build.
                </p>
                <p>
                    We believe buying and selling can be better, and that's exactly what we're working towards.
                </p>

                <h4>Get in Touch</h4>
                <p>
                    Have questions, suggestions, or need assistance? We'd love to hear from you. Get in touch with us through our available contact channels.
                </p>
                <p>
                    Thank you for being part of <?php echo $brand_name; ?>.
                </p>
            </div>
        </div>
    </main>
    <?php include_once '../assets/php_includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
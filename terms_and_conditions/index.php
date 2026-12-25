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
    <meta name="Keywords" content="terms,conditions">
    <meta name="Description" content="Terms and conditions of service">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/terms.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <script src="../assets/javascript/page_loader.js"></script>
    <script src="../assets/javascript/sidebar.js"></script>
    <title><?php echo $brand_name; ?> | Terms & Conditions</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="mask" id="mask"></div>
        <div class="page-content">
            <div class="collection blog">
                <h2>TERMS AND CONDITIONS</h2>
                <p>Last Updated: 7<sup>th</sup> Dec 2026</p>

                <p>
                    Welcome to <?php echo $brand_name; ?>. These Terms and Conditions govern your access to and use of the <?php echo $brand_name; ?> website, application, and related services. By accessing the platform, creating an account, purchasing products, submitting a seller application, or listing products, you agree to be bound by these Terms. If you do not agree with any part of these Terms, you must not use the platform.
                </p>

                <h4>1. Definitions</h4>
                <ul>
                    <li>"Website" or "App" refers to <?php echo $brand_name; ?> and all related pages, applications, services, and features.</li>
                    <li>"Platform" refers to the <?php echo $brand_name; ?> website and application collectively.</li>
                    <li>"User" refers to any visitor, registered member, buyer, or seller on the platform.</li>
                    <li>"Buyer" refers to a user who purchases or intends to purchase a listed product.</li>
                    <li>"Seller" refers to a user who has been approved to list products for sale.</li>
                    <li>"Listing" refers to a product advertisement published on the platform by a seller.</li>
                    <li>"Content" refers to images, descriptions, specifications, profile information, and other material submitted to the platform.</li>
                    <li>"Order" refers to a purchase request submitted by a buyer through the platform.</li>
                    <li>"Address" refers to a designated delivery or collection location selected by a buyer for receiving an order.</li>
                    <li>"Sponsored Listing" refers to a listing that has been paid for to receive additional visibility on the platform.</li>
                    <li>"Promote" refers to paying for additional visibility for a listing.</li>
                </ul>

                <h4>2. User Eligibility</h4>
                <ul>
                    <li>You must be at least thirteen years old to use this platform.</li>
                    <li>If you are under eighteen, you confirm that you have obtained permission from a parent or legal guardian where required.</li>
                    <li>By using the platform, you confirm that you are legally capable of entering into these Terms, either independently or with the required consent.</li>
                    <li>You must not use the platform for any unlawful activity.</li>
                </ul>

                <h4>3. Account Registration</h4>
                <ul>
                    <li>You must create an account to purchase, list, or promote products.</li>
                    <li>You agree to provide accurate and complete information during registration and keep your account information up to date.</li>
                    <li>You are responsible for maintaining the confidentiality of your account credentials and all activities carried out through your account.</li>
                    <li>You must not create accounts using false identities or impersonate another person or business.</li>
                    <li><?php echo $brand_name; ?> reserves the right to restrict, suspend, or terminate accounts that provide false information or violate these Terms.</li>
                </ul>

                <h4>4. Seller Applications and Approval</h4>
                <ul>
                    <li>Users must submit a seller application and receive approval before listing products for sale.</li>
                    <li>Seller applications may require links to your Instagram profile and at least one Facebook post showing a product you intend to sell.</li>
                    <li>By submitting these links, you grant <?php echo $brand_name; ?> permission to access and review the submitted profiles and posts for the purpose of assessing your application, verifying the authenticity of your business activities, and determining your eligibility to sell on the platform.</li>
                    <li>You confirm that the submitted links belong to you or are profiles and posts you are authorised to share for this purpose.</li>
                    <li>Submitting an application does not guarantee approval. <?php echo $brand_name; ?> reserves the right to approve or decline applications at its discretion, including where information provided is incomplete, inconsistent, misleading, or suspicious.</li>
                    <li>Approval to sell does not guarantee that every listing you submit will be accepted.</li>
                    <li><?php echo $brand_name; ?> reserves the right to review seller activity and revoke selling privileges where a seller violates these Terms, provides misleading information, fails to fulfil orders, misrepresents products, or engages in suspicious or dishonest conduct.</li>
                    <li>Revocation of selling privileges may include removal of existing listings and restriction from publishing new listings.</li>
                </ul>

                <h4>5. Listings, Product Information and Images</h4>
                <ul>
                    <li>Sellers are responsible for ensuring that all information provided in their listings is accurate, complete, and not misleading.</li>
                    <li>Product descriptions, specifications, images, and stated conditions must accurately represent the actual product being offered for sale.</li>
                    <li>Images must show the actual product being sold. AI-generated images, digitally fabricated product images, and images that falsely represent a product are not permitted.</li>
                    <li>Sellers must not misrepresent the condition of a product. Defects, damage, missing components, and other relevant limitations must be disclosed accurately.</li>
                    <li>Sellers must not advertise products they do not possess or are not authorised to sell.</li>
                    <li>Listings must not contain false claims, misleading specifications, or information intended to deceive buyers.</li>
                    <li><?php echo $brand_name; ?> reserves the right to reject, remove, or request changes to any listing that does not meet its requirements.</li>
                    <li>Users retain ownership of the Content they upload.</li>
                    <li>By uploading Content, you grant <?php echo $brand_name; ?> a non-exclusive, worldwide, royalty-free licence to host, store, display, and promote that Content in connection with operating and marketing the platform for as long as it remains available on the platform.</li>
                    <li>You confirm that you own the Content or have obtained all necessary permissions to use and share it.</li>
                </ul>

                <h4>6. Product Pricing and Commission</h4>
                <ul>
                    <li>Sellers are responsible for specifying the actual selling price of their products and any applicable delivery fee.</li>
                    <li>Products must be priced reasonably in relation to their actual condition, market value, and other relevant factors.</li>
                    <li>Artificially inflated or unreasonably low prices intended to mislead buyers, manipulate the marketplace, or facilitate dishonest transactions are not permitted.</li>
                    <li><?php echo $brand_name; ?> reserves the right to reject, remove, or request adjustments to listings with prices considered unreasonable or misleading.</li>
                    <li>The price displayed to buyers includes a platform commission calculated as a percentage of the combined product price and delivery fee, added to the original product price.</li>
                    <li>Sellers must not attempt to evade platform commission by encouraging buyers to complete transactions outside the platform or by misrepresenting delivery arrangements.</li>
                    <li>Sellers must not include additional prices or charges in product specifications or descriptions that contradict the displayed listing price.</li>
                </ul>

                <h4>7. Product Authenticity and Seller Conduct</h4>
                <ul>
                    <li>Sellers must deal honestly with buyers and provide products that match their listings.</li>
                    <li>Misrepresenting product condition, authenticity, functionality, specifications, availability, or any other material detail is prohibited.</li>
                    <li>Sellers must not use misleading images, descriptions, or claims to attract buyers.</li>
                    <li>Sellers must not list counterfeit, stolen, prohibited, or unlawfully obtained products.</li>
                    <li>Sellers must not manipulate prices, create misleading listings, or engage in any activity intended to deceive buyers or undermine trust in the marketplace.</li>
                    <li><?php echo $brand_name; ?> may request additional information or evidence from sellers where the authenticity or accuracy of a listing is in question.</li>
                    <li><?php echo $brand_name; ?> reserves the right to remove listings, restrict accounts, or revoke selling privileges where dishonest or suspicious activity is identified.</li>
                </ul>

                <h4>8. Orders and Delivery</h4>
                <ul>
                    <li>By accepting an order, a seller agrees to fulfil the order in accordance with the product details and delivery information provided by the buyer.</li>
                    <li>Sellers are notified when an order is placed and are expected to take the necessary action within three days of receiving the notification.</li>
                    <li>Orders that receive no action from the seller within three days of notification may be automatically cancelled by the platform.</li>
                    <li>Repeated failure to act on orders or fulfil delivery obligations may result in the removal of listings or revocation of selling privileges.</li>
                    <li>Buyers are responsible for selecting accurate delivery or collection addresses when placing orders.</li>
                    <li><?php echo $brand_name; ?> facilitates delivery arrangements by making the buyer's selected address available to the seller.</li>
                    <li>Sellers are responsible for ensuring that ordered products are delivered to the address indicated by the buyer and for providing accurate delivery information where required.</li>
                    <li>Sellers must not deliberately ignore orders, provide false delivery information, or mark orders as fulfilled when delivery has not taken place.</li>
                    <li>Buyers must provide accurate contact and delivery information and cooperate where reasonably necessary to receive their orders.</li>
                    <li><?php echo $brand_name; ?> reserves the right to investigate reported delivery failures and take appropriate action against sellers who fail to fulfil their obligations.</li>
                </ul>

                <h4>9. Promotions and Paid Services</h4>
                <ul>
                    <li>Sellers may purchase promotional services to increase the visibility of their listings.</li>
                    <li>Payment for promotions or other paid services is non-refundable unless required by law or expressly stated otherwise by <?php echo $brand_name; ?>.</li>
                    <li>Purchasing a promotion does not guarantee sales, buyer interest, or any particular commercial result.</li>
                    <li><?php echo $brand_name; ?> reserves the right to remove a promoted listing if it violates these Terms. Removal due to a violation does not automatically entitle the seller to a refund.</li>
                </ul>

                <h4>10. Prohibited Conduct</h4>
                <p>Users must NOT:</p>
                <ul>
                    <li>Upload AI-generated, fabricated, or misleading product images.</li>
                    <li>Provide false or misleading product descriptions, specifications, prices, or condition details.</li>
                    <li>List products with deliberately inflated or unreasonably low prices intended to mislead buyers.</li>
                    <li>Advertise counterfeit, stolen, prohibited, or unlawfully obtained products.</li>
                    <li>Attempt to evade platform commission or move transactions outside the platform to avoid applicable charges.</li>
                    <li>Ignore orders or fail to take the required action within the stipulated three-day period.</li>
                    <li>Mark orders as delivered or fulfilled when they have not been delivered.</li>
                    <li>Impersonate another person, business, or seller.</li>
                    <li>Harass, defraud, threaten, or otherwise deceive other users.</li>
                    <li>Attempt to hack, scrape, disrupt, or interfere with the platform or its infrastructure.</li>
                    <li>Upload illegal, infringing, defamatory, or otherwise unlawful Content.</li>
                    <li>Use the platform for any activity that violates applicable laws or these Terms.</li>
                </ul>
                <p>
                    Violations may result in listing removal, order cancellation, restriction of account features, suspension, termination, or revocation of selling privileges.
                </p>

                <h4>11. Payments and Refund Policy</h4>
                <ul>
                    <li>Payments made through the platform are subject to the applicable payment and transaction procedures.</li>
                    <li>Buyers are responsible for ensuring that payment details and transaction information are accurate before completing a payment.</li>
                    <li>Refunds may be issued in cases of verified billing errors, eligible cancelled orders, failed transactions, or other circumstances determined by <?php echo $brand_name; ?> or required by law.</li>
                    <li>Where an order is automatically cancelled because a seller fails to take action within the stipulated three days, the applicable refund process will be followed.</li>
                    <li>Refund eligibility and processing may depend on the payment method and the circumstances surrounding the transaction.</li>
                    <li>Fraudulent payment activity, chargebacks, or abuse of the payment system may result in account restrictions or suspension.</li>
                </ul>

                <h4>12. Privacy and Data Protection</h4>
                <ul>
                    <li>User information is collected and processed in accordance with our <a href="../privacy_policy/" class="active">Privacy Policy</a>.</li>
                    <li><?php echo $brand_name; ?> does not sell personal data to third parties.</li>
                    <li>Information provided during seller applications, including submitted social media links, may be reviewed for seller verification and approval purposes.</li>
                    <li>Buyer delivery information may be shared with the relevant seller to facilitate fulfilment of an order.</li>
                    <li>Users may request account deletion, subject to pending orders, outstanding obligations, and applicable legal or operational requirements.</li>
                </ul>

                <h4>13. Platform Responsibilities</h4>
                <ul>
                    <li><?php echo $brand_name; ?> provides a platform through which users can advertise, discover, and purchase products.</li>
                    <li><?php echo $brand_name; ?> facilitates communication of order and delivery information between buyers and sellers.</li>
                    <li><?php echo $brand_name; ?> may review listings, seller applications, and reported transactions to enforce these Terms and maintain marketplace integrity.</li>
                    <li>Although we take steps to discourage misleading listings and dishonest conduct, we cannot guarantee that every seller, buyer, product, or listing is genuine or that every transaction will be completed without issues.</li>
                    <li>Users are expected to provide accurate information and exercise reasonable care when buying or selling through the platform.</li>
                </ul>

                <h4>14. Limitation of Liability</h4>
                <ul>
                    <li><?php echo $brand_name; ?> provides the platform on an as-is and as-available basis.</li>
                    <li>We do not guarantee uninterrupted access, error-free operation, or complete security of the platform.</li>
                    <li><?php echo $brand_name; ?> is not responsible for false information provided by users, product defects not disclosed by sellers, or disputes arising from misrepresented products.</li>
                    <li><?php echo $brand_name; ?> is not liable for losses arising from user misconduct, third-party actions, unauthorised account access, or circumstances beyond our reasonable control, subject to applicable law.</li>
                    <li>Nothing in these Terms excludes or limits liability that cannot legally be excluded or limited.</li>
                </ul>

                <h4>15. Indemnification</h4>
                <ul>
                    <li>You agree to indemnify and hold harmless <?php echo $brand_name; ?>, its owners, operators, and affiliates against claims, losses, damages, and reasonable legal expenses arising from your violation of these Terms, unlawful activities, misleading listings, or misuse of the platform, to the extent permitted by applicable law.</li>
                </ul>

                <h4>16. Suspension and Termination</h4>
                <ul>
                    <li><?php echo $brand_name; ?> reserves the right to remove listings, restrict account features, suspend accounts, or terminate access where users violate these Terms or applicable laws.</li>
                    <li>Seller approval may be revoked where a seller repeatedly fails to fulfil orders, misrepresents products, provides misleading information, or engages in suspicious or dishonest conduct.</li>
                    <li><?php echo $brand_name; ?> may take action without prior notice where necessary to protect users, prevent fraud, or maintain the integrity of the marketplace.</li>
                    <li>Users may request account termination provided there are no pending orders, payments, or other outstanding obligations.</li>
                    <li>Account termination does not remove any outstanding obligations arising before termination.</li>
                </ul>

                <h4>17. Changes to These Terms</h4>
                <p>
                    <?php echo $brand_name; ?> reserves the right to update these Terms and Conditions from time to time. Changes take effect when published on the platform. Continued use of the platform after changes take effect constitutes acceptance of the updated Terms.
                </p>

                <h4>18. Contact Us</h4>
                <p>
                    If you have questions, concerns, or complaints regarding these Terms or the use of our platform, you may contact us through the contact channels provided on <?php echo $brand_name; ?>.
                </p>
            </div>
        </div>
    </main>
    <?php include_once '../assets/php_includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
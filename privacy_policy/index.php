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
    <meta name="Keywords" content="privacy,policy">
    <meta name="Description" content="Privacy policy">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/terms.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Privacy Policy</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="mask" id="mask"></div>
        <div class="page-content">
            <div class="collection">
                <h2>PRIVACY POLICY</h2>

                <p>Last Updated: 8th December 2026</p>

                <p>
                    Your privacy is important to us. This Privacy Policy explains what information we collect, why we collect it, how we use it, and how you can manage or request the deletion of your information.
                    By accessing <?php echo $brand_name; ?>, you agree to the practices described in this Privacy Policy.
                </p>

                <h4>1. Information We Collect</h4>
                <p>We collect the following information when you create an account or use our platform:</p>

                <ul>
                    <li><strong>First and Last Name:</strong> Used for order processing, delivery arrangements, customer support, KYC-related checks where applicable, and resolving disputes. Your name may be shared with the seller when you place an order.</li>
                    <li><strong>Username or Business Name:</strong> Publicly displayed on your profile and listings. It also helps distinguish sellers and reduce impersonation.</li>
                    <li><strong>Phone Number:</strong> Used for account communication, order coordination, delivery arrangements, customer support, security, and dispute resolution. It may be shared with the other party when necessary to fulfil an order.</li>
                    <li><strong>Email Address:</strong> Used for signing in, account-related communication, security notifications, and important platform updates.</li>
                    <li><strong>Town:</strong> Used to determine the available collection or delivery addresses during checkout and to establish whether an order can be fulfilled between different towns or requires an alternative arrangement with the seller.</li>
                    <li><strong>Password:</strong> Used to authenticate your account and protect access. Passwords are securely hashed before being stored and are not stored in plain text.</li>
                    <li><strong>Listings and Product Information:</strong> Information, descriptions, specifications, prices, delivery fees, and photographs you submit when listing products.</li>
                    <li><strong>Order and Transaction Information:</strong> Details of purchases, sales, payment confirmations, order status, delivery arrangements, and related records. This information helps us process orders, resolve disputes, and maintain transaction records.</li>
                    <li><strong>Seller Application Information:</strong> Information and social media links submitted when applying for permission to sell on the platform. These may be reviewed to assess eligibility and help prevent fraudulent activity.</li>
                    <li><strong>Communications and Complaints:</strong> Information you provide when contacting support, reporting a user, submitting a complaint, or disputing an order.</li>
                </ul>

                <h4>2. How We Use Your Information</h4>
                <p>We use collected information for the following purposes:</p>
                <ul>
                    <li>Account creation, authentication, and management.</li>
                    <li>Displaying public usernames, business names, profiles, and product listings.</li>
                    <li>Processing orders and coordinating communication between buyers and sellers.</li>
                    <li>Arranging delivery or collection using the address selected by the buyer.</li>
                    <li>Processing payments, confirming transactions, and handling refunds where applicable.</li>
                    <li>Reviewing seller applications and assessing eligibility to sell on the platform.</li>
                    <li>Investigating complaints, resolving disputes, and addressing reports of suspicious activity.</li>
                    <li>Preventing fraud, impersonation, abuse, and violations of our Terms and Conditions.</li>
                    <li>Sending important account, order, security, and service-related notifications.</li>
                    <li>Improving the functionality, reliability, and security of our platform.</li>
                </ul>

                <h4>3. How We Share Your Information</h4>
                <p>We do not sell your personal information to advertisers or other parties. However, certain information must be shared to provide our services:</p>
                <ul>
                    <li><strong>Buyers and Sellers:</strong> Relevant contact and order information may be shared between the parties involved in a transaction to facilitate communication, delivery, collection, and dispute resolution.</li>
                    <li><strong>Payment Providers:</strong> Relevant transaction information may be shared with payment service providers to process payments, verify transactions, and handle refunds.</li>
                    <li><strong>Service Providers:</strong> Information may be processed by third-party providers that help us operate, maintain, secure, or support the platform.</li>
                    <li><strong>Legal and Regulatory Requirements:</strong> We may disclose information where required by applicable law or where necessary to protect our users, platform, or legal rights.</li>
                </ul>

                <h4>4. Cookies and Tracking Technologies</h4>
                <p>We may use cookies and similar technologies for the following purposes:</p>
                <ul>
                    <li>Maintaining login sessions and keeping accounts authenticated.</li>
                    <li>Remembering preferences and supporting website functionality.</li>
                    <li>Maintaining security and preventing unauthorized access or misuse.</li>
                </ul>
                <p>Disabling cookies may affect your ability to use certain features of the platform.</p>

                <h4>5. Data Protection and Security</h4>
                <p>We take reasonable measures to protect personal information against unauthorized access, alteration, disclosure, loss, or misuse. These measures include secure password hashing and appropriate safeguards for account and transaction information.</p>
                <p>However, no method of electronic storage or transmission is completely secure. We cannot guarantee absolute security, and users should keep their account credentials confidential.</p>

                <h4>6. Data Retention and Deletion</h4>
                <p>We retain information for as long as reasonably necessary to provide our services, maintain accounts, fulfil transactions, resolve disputes, prevent fraud, and meet applicable legal or regulatory obligations.</p>
                <ul>
                    <li>You may request the deletion of your account and personal information, subject to applicable legal obligations and legitimate reasons for retaining certain records.</li>
                    <li>Some order, payment, and dispute records may need to be retained even after account deletion.</li>
                    <li>Information associated with ongoing transactions, complaints, or investigations may be retained until the matter is resolved.</li>
                </ul>

                <h4>7. Your Privacy Rights</h4>
                <p>Subject to applicable law, you may request access to your personal information, ask us to correct inaccurate information, or request its deletion where retention is no longer necessary or legally required.</p>

                <h4>8. Third-Party Services and External Links</h4>
                <p>Our platform may use third-party services, including payment providers, or contain links to external websites. These services operate under their own privacy policies and practices. We are not responsible for the privacy practices of external websites or services.</p>

                <h4>9. Policy Updates</h4>
                <p>We may update this Privacy Policy from time to time to reflect changes in our services, data practices, or legal requirements. Updated versions will be published on this page, and significant changes may be communicated through the website or other appropriate channels.</p>

                <h4>10. Contact Us</h4>
                <p>
                    If you have questions, concerns, or complaints regarding this Privacy Policy, you may contact us through the contact channels provided on <?php echo $brand_name; ?>.
                </p>
            </div>
        </div>
    </main>
    <?php include_once '../assets/php_includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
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

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta http-equiv="cache-control" content="no-cache">
        <meta name="Keywords" content="delete,account,change,security,password,restore">
        <meta name="Description" content="Manage account in security center">
        <meta name="theme-color" content="#050505">
        <link rel="icon" href="../assets/images/favicon.png">
        <link rel="stylesheet" href="../assets/css/main.css">
        <link rel="stylesheet" href="../assets/css/security.css">
        <script src="../assets/javascript/page_loader.js"></script>
        <script src="../assets/javascript/sidebar.js"></script>
        <title>Account Security</title>
    </head>
    <body>
        <div class="page-loader" id="page-loader"></div>
        <main>
            <?php include_once '../assets/php_includes/nav.php'; ?>
            <div class="page-content">
                <div class="security-container">
                    <div class="security-nav">
                        <?php
                        $sql = "SELECT id FROM management WHERE user_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) { ?>
                        <a href="../manage/" class="security-nav-item">
                            <div class="item-content">
                                <div class="item-icon">
                                    <i class="ri-shield-keyhole-fill"></i>
                                </div>
                                <div class="item-text">
                                    <h2>Manage System</h2>
                                    <p>Go to administrative dashboard</p>
                                </div>
                            </div>
                            <i class="ri-arrow-right-s-line item-arrow"></i>
                        </a>
                        <?php } ?>
                        <a href="../profile/edit/" class="security-nav-item">
                            <div class="item-content">
                                <div class="item-icon">
                                    <i class="ri-pencil-line"></i>
                                </div>
                                <div class="item-text">
                                    <h2>Edit Profile</h2>
                                    <p>Update your personal information and profile picture</p>
                                </div>
                            </div>
                            <i class="ri-arrow-right-s-line item-arrow"></i>
                        </a>
                        <a href="reset/" class="security-nav-item">
                            <div class="item-content">
                                <div class="item-icon">
                                    <i class="ri-lock-password-line"></i>
                                </div>
                                <div class="item-text">
                                    <h2>Change Password</h2>
                                    <p>Update your password to keep your account secure</p>
                                </div>
                            </div>
                            <i class="ri-arrow-right-s-line item-arrow"></i>
                        </a>
                        <?php
                        $sql = "SELECT u.verified_badge FROM users u JOIN listing_applications l ON u.user_id = l.user_id WHERE u.user_id = ? AND u.listing_eligible = ?";
                        $stmt = $conn->prepare($sql);
                        $listing_eligible = FALSE;
                        $stmt->bind_param("ii", $user_id, $listing_eligible);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        if($result->num_rows === 0) { ?>
                        <a href="listing_application/" class="security-nav-item">
                            <div class="item-content">
                                <div class="item-icon">
                                    <i class="ri-store-2-line"></i>
                                </div>
                                <div class="item-text">
                                    <h2>Marketplace Listing Application</h2>
                                    <p>Apply for seller verification to list items on the marketplace</p>
                                </div>
                            </div>
                            <i class="ri-arrow-right-s-line item-arrow"></i>
                        </a>
                        <?php } ?>

                        <a href="delete_account/" class="security-nav-item danger-item">
                            <div class="item-content">
                                <div class="item-icon">
                                    <i class="ri-user-unfollow-line"></i>
                                </div>
                                <div class="item-text">
                                    <h2>Delete Account</h2>
                                    <p>Permanently remove your account and all associated data</p>
                                </div>
                            </div>
                            <i class="ri-arrow-right-s-line item-arrow"></i>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </body>
</html>
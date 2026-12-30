
<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    $fb_listing_link_raw = $ig_link_raw = $fb_listing_link = $ig_link = FALSE;

    if($logged_in) {
        $sql = "SELECT id FROM listing_applications WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            header('Location: ../../');
            $conn->close();
            exit();
        }

        $sql = "SELECT phone, verified_badge FROM users WHERE user_id = ? AND listing_eligible = ?";
        $stmt = $conn->prepare($sql);
        $listing_eligible = FALSE;
        $stmt->bind_param("ii", $user_id, $listing_eligible);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $phone = $row['phone'];

            // set csrf token if not
            if(!isset($_SESSION["csrf_token"])) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            }

            if(isset($_POST["submit"])) {
                if(isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    if(isset($_POST["ig_link"]) && isset($_POST["fb_listing_link"])) {
                        $ig_link_raw = trim($_POST["ig_link"]);
                        $fb_listing_link_raw = trim($_POST["fb_listing_link"]);

                        $ig_hosts = ['instagram.com', 'www.instagram.com'];
                        $fb_hosts = ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'mbasic.facebook.com'];

                        if(empty($ig_link_raw) || empty($fb_listing_link_raw)) {
                            $message = "Please enter all links";
                        } else {
                            $url = $ig_link_raw;

                            if(!preg_match('#^https?://#i', $url)) {
                                $url = 'https://' . $url;
                            }

                            $parts = parse_url($url);

                            if($parts === FALSE || !isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                                $message = "Invalid Instagram profile link. Please check the link and try again";
                            } elseif(!in_array(strtolower($parts['host']), $ig_hosts, TRUE)) {
                                $message = "Invalid Instagram profile link. Please check the link and try again";
                            } else {
                                $path = strtolower(rtrim($parts['path'] ?? '', '/'));
                                $path = preg_replace('#^/@#', '/', $path);

                                if($path === '') {
                                    $message = "Instagram profile link is broken. Open your Instagram profile and copy the link again";
                                } elseif(preg_match('#^/[a-z0-9._]{1,30}$#', $path)) {
                                    if(in_array($path, ['/explore', '/reels', '/accounts', '/direct', '/stories'], TRUE)) {
                                        $message = "Please enter a link to your Instagram profile, not another Instagram page";
                                    } else {
                                        $ig_link = 'https://www.instagram.com' . $path;

                                        $sql = "SELECT id FROM listing_applications WHERE ig_link = ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("s", $ig_link);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        $stmt->close();

                                        if($result->num_rows > 0) {
                                            $message = "There's already an application with this Instagram profile link. Please enter your own Instagram account link";
                                        } else {
                                            $url = $fb_listing_link_raw;

                                            if(!preg_match('#^https?://#i', $url)) {
                                                $url = 'https://' . $url;
                                            }

                                            $parts = parse_url($url);

                                            if($parts === FALSE || !isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                                                $message = "Invalid Facebook post link. Please check the link and try again";
                                            } elseif(!in_array(strtolower($parts['host']), $fb_hosts, TRUE)) {
                                                $message = "Invalid Facebook post link. Please check the link and try again";
                                            } else {
                                                $path = rtrim($parts['path'] ?? '', '/');
                                                parse_str($parts['query'] ?? '', $params);

                                                if($path === '') {
                                                    $message = "Please enter a link to a Facebook post or video";
                                                } elseif(!preg_match('#^/[A-Za-z0-9/_.%-]+$#', $path)) {
                                                    $message = "Facebook post link is broken. Open your Facebook post and copy the link again";
                                                } else {
                                                    $keep = [];

                                                    foreach(['id', 'story_fbid', 'fbid', 'v'] as $key) {
                                                        if(isset($params[$key]) && is_string($params[$key]) && ctype_digit($params[$key])) {
                                                            $keep[$key] = $params[$key];
                                                        }
                                                    }

                                                    if(($path === '/profile.php' && !isset($keep['id'])) || ($path === '/watch' && !isset($keep['v']))) {
                                                        $message = "Facebook post link is broken. Open your Facebook post and copy the link again";
                                                    } else {
                                                        $fb_listing_link = 'https://www.facebook.com' . $path . ($keep ? '?' . http_build_query($keep) : '');

                                                        $sql = "SELECT id FROM listing_applications WHERE fb_listing_link = ?";
                                                        $stmt = $conn->prepare($sql);
                                                        $stmt->bind_param("s", $fb_listing_link);
                                                        $stmt->execute();
                                                        $result = $stmt->get_result();
                                                        $stmt->close();

                                                        if($result->num_rows > 0) {
                                                            $message = "Someone has already submitted an application with this Facebook post";
                                                        } else {
                                                            try {
                                                                $conn->begin_transaction();

                                                                $sql = "INSERT INTO listing_applications (user_id, ig_link, fb_listing_link) VALUES (?, ?, ?)";
                                                                $stmt = $conn->prepare($sql);
                                                                $stmt->bind_param("iss", $user_id, $ig_link, $fb_listing_link);
                                                                $stmt->execute();
                                                                $conn->commit();
                                                                $stmt->close();

                                                                $_SESSION["csrf_token"] = NULL;

                                                                $page_message = "
                                                                    <p>
                                                                        Thank you for applying for listing permission, it really helps us to grow.
                                                                        Your application has been received and will be reviewed by our team.
                                                                        Keep checking your mail, we will send you an email regarding eligibility.
                                                                        <a href=\"../../profile/edit/\">Update profile picture</a>
                                                                    </p>
                                                                ";

                                                                require_once '../../assets/php_includes/info_page.php';
                                                                $conn->close();
                                                                exit();
                                                            } catch(Exception $e) {
                                                                $conn->rollback();
                                                                error_log($e->getMessage());
                                                                $message = "Something went wrong. Please try again";
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                } elseif(strpos(substr($path, 1), '/') !== FALSE) {
                                    $message = "Please enter a link to your Instagram profile, not another Instagram page";
                                } else {
                                    $message = "Instagram profile link is broken. Open your Instagram profile and copy the link again";
                                }
                            }
                        }
                    } else {
                        header('Location: ../../');
                        $conn->close();
                        exit();
                    }
                }
            }
        } else {
            header('Location: ../../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../../login/');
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
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="../../assets/css/listing_application.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <script src="../../assets/javascript/sidebar.js"></script>
    <title><?php echo $brand_name; ?> | Seller Registration</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../../assets/php_includes/nav.php'; ?>
        <div class="page-content">

        <div class="form-container">
            <div class="form-title">Seller Registration</div>
            <div class="info-notice">
                <p>
                    To keep our marketplace safe and build customer trust, we ask sellers to share a link to a previous 
                    Facebook listing and their Instagram account. We review Facebook listings for 
                    suspicious pricing (abnormally low or excessively high), asking buyers to inbox for prices 
                    instead of displaying them, locked profiles, and AI-generated or downloaded images. 
                    Instagram is simply used to help verify account ownership.
                </p>
                <p>
                    Your mobile number will be used for communication, payments when you buy, and receiving funds when you sell.
                </p>
                <p>
                    Finally, after submitting this form, if you haven't, please add a profile picture of your choice 
                    (yourself, logo, shop, device, etc.). 
                    Blank profiles may reduce customer confidence. 
                    You can update your number and profile picture via <strong>Home &gt; Footer &gt; Settings &gt; Edit Profile</strong>.
                </p>
                <p>
                    The application will be reviewed within 24 hours and a decision will be made.
                </p>
            </div>
            <form id="listing_form" method="POST">
                <div class="form-group">
                    <label for="fb-listing-link">Link to any listing you posted on Facebook:</label>
                    <div class="input-icon-wrapper">
                        <i class="ri-link"></i>
                        <input type="url" id="fb-listing-link" name="fb_listing_link" value="<?php echo htmlspecialchars($fb_listing_link_raw); ?>" placeholder="https://facebook.com/share/p/..." required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="ig-link">Link to Instagram Profile:</label>
                    <div class="input-icon-wrapper">
                        <i class="ri-instagram-line"></i>
                        <input type="url" id="ig-link" name="ig_link" value="<?php echo htmlspecialchars($ig_link_raw); ?>" placeholder="https://instagram.com/username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="airtel-money">Communication & Mobile Money Transactions:</label>
                    <div class="input-icon-wrapper">
                        <i class="ri-wallet-3-line"></i>
                        <input type="number" id="airtel-money" value="0<?php echo htmlspecialchars($phone); ?>" disabled>
                    </div>
                </div>
                <p class="error" id="error"><?php echo htmlspecialchars($message); ?></p>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                <button type="submit" class="submit-button" name="submit">Submit</button>
            </form>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
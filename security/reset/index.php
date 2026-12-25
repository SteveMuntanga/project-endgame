<?php
    if(file_exists('../../assets/php_includes/config.php') && file_exists('../../assets/php_includes/mailer_module.php')) {
        require_once '../../assets/php_includes/config.php';
        require_once '../../assets/php_includes/mailer_module.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    $email = FALSE;
    if(!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    if(isset($_POST["submit"])) {
        if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            if(isset($_POST["email"])) {
                $email = trim($_POST["email"]);
                $email = strtolower($email);
                if(empty($email)) {
                    $message = "Please enter your email";
                } else {
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) == FALSE) {
                        $message = "Please enter valid email";
                    } else {
                        $sql = "SELECT user_id, username FROM users WHERE email = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            $user_id = $row["user_id"];
                            $username = $row["username"];

                            $sql = "SELECT id FROM resets WHERE user_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("i", $user_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $stmt->close();
                            if($result->num_rows > 0) {
                                $message = "There was a recent attempt to reset or change password, kindly check your email or tey again later";
                            } else {
                                $token = time() . $user_id . bin2hex(random_bytes(32));
                                $token = hash("sha256", $token);
                                try {
                                    $conn->begin_transaction();
                                    $sql = "INSERT INTO resets (user_id, token) VALUES (?, ?)";
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param("is", $user_id, $token);
                                    $stmt->execute();
                                    $conn->commit();
                                    $stmt->close();

                                    $_SESSION["csrf_token"] = NULL;
                                    $email_subject = "Password Change or Reset";

                                    $html_body = "
                                        Hi <strong>" . htmlspecialchars($username) . "</strong>,<br>
                                        <p>
                                            We received a request to change/reset your password for your account. Use the link below to change 
                                            or reset your password:
                                        </p>
                                        <p>
                                            <a href=\"" . $homepage . "security/new_password?token=" . $token . "\">Create new password</a>
                                        </p>
                                        <p></p>
                                        <p>This link will expire in 8 minutes. If you didn't request for this, you can simply ignore this email.</p>
                                        <strong>" . $brand_name . " Team</strong>
                                    ";

                                    email_sent($email, $username, $email_subject, $html_body, $brand_name);
                                    $page_message = "
                                            <p>
                                                We've just sent a password reset link to your email. Please open it and open the link inside to proceed.
                                            </p>
                                            <p>
                                                <i>
                                                    (If you don't see it in your inbox shortly, be sure to check your spam or promotions folder)
                                                </i>
                                            </p>
                                        ";
                                        require_once '../../assets/php_includes/info_page.php';
                                        $conn->close();
                                        exit();
                                } catch (Exception $e) {
                                    $conn->rollback();
                                    error_log($e->getMessage());
                                    $message = "Sorry, something went wrong. Please try again";
                                }
                            }
                        } else {
                            $message = "Sorry there's no account found with the email you entered";
                        }
                    }
                }
            } else {
                header('Location: ../');
                $conn->close();
                exit();
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width,maximum-scale=1.0,initial-scale=1.0,minimum-scale=0.9,user-scalable=no" name="viewport">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="Keywords" content="forgot,forgotten,password,restore,reset,change,security">
    <meta name="Description" content="Reset or restore forgetten password">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <title><?php echo $brand_name; ?> | Password Update</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <div class="page-content">
            <br>
            <div class="form-container">
                <div class="form-title">Password Update</div>
                <form method="post" autocomplete="off">
                    <p>Enter your email to update your password. An email with further instructions will be sent to you.</p>
                    <div class="form-group long-field">
                        <label for="product_name">Email:</label>
                        <input type="email" maxlength="100" id="email" value="<?php echo htmlspecialchars($email); ?>" name="email" placeholder="Your email address" required>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" class="submit-button" name="submit">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script src="../../assets/javascript/page_loader.js"></script>
</body>
</html>
<?php $conn->close(); ?>
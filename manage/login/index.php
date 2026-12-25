<?php
    if (file_exists('../../assets/php_includes/config.php') && file_exists('../../assets/php_includes/admin_module.php') && file_exists('../../assets/php_includes/mailer_module.php')) {
        require_once '../../assets/php_includes/config.php';
        require_once '../../assets/php_includes/admin_module.php';
        require_once '../../assets/php_includes/mailer_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(isset($_SESSION["admin_id"]) && $management_in) {
        header('Location: ../');
        $conn->close();
        exit();
    }
    
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    $can_login = TRUE;
    // all datetimes we gonna use
    $datetime_5mins_ago = date("Y-m-d H:i:s", strtotime("-5 minutes", strtotime($datetimenow)));
    $datetime_10mins_ago = date("Y-m-d H:i:s", strtotime("-10 minutes", strtotime($datetimenow)));
    $datetime_2days_ago = date("Y-m-d H:i:s", strtotime("-2 days", strtotime($datetimenow)));

    // select user email
    $sql = "SELECT email FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_email = $row["email"];
        $username = $user_role;

        // one query gets everything we need for both page load and form submit
        $sql = "SELECT id, system_password, system_otp, otp_last_sent, password_last_generated, last_failed FROM management WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $admin_id = $row["id"];
            $system_password = $row["system_password"];
            $system_otp = $row["system_otp"];
            $otp_last_sent = $row["otp_last_sent"];
            $password_last_generated = $row["password_last_generated"];
            $last_failed = $row["last_failed"];

            // turn dates into timestamps (NULL becomes 0 so strtotime never gets NULL)
            $otp_last_sent_time = strtotime($otp_last_sent);
            $password_last_generated_time = strtotime($password_last_generated);
            $last_failed_time = strtotime($last_failed);

            // OTP is valid if it was sent less than 5 minutes ago and hasn't been used yet (used OTPs are set to NULL)
            $otp_is_valid = $system_otp !== NULL && $otp_last_sent_time > strtotime($datetime_5mins_ago);

            // a new OTP can only be sent if the last one was sent at least 5 minutes ago
            $can_send_otp = $otp_last_sent_time <= strtotime($datetime_5mins_ago);

            // password is valid for 2 days, then it must be regenerated
            $password_is_valid = $password_last_generated_time > strtotime($datetime_2days_ago);

            if($last_failed_time > strtotime($datetime_10mins_ago)) {
                // locked out after a failed attempt
                $message = "Try logging in later";
                $can_login = FALSE;
            } else {
                if(!isset($_POST["login"])) {
                    // PAGE LOAD: send a new OTP and/or password only if the current ones are not valid

                    if(!$otp_is_valid) {
                        if($can_send_otp) {
                            $sent_otp = random_int(100000, 99999999);
                            $hashed_otp = password_hash($sent_otp, PASSWORD_DEFAULT);
                            $system_email = $_ENV["ADMIN_OTP_RECEIVER_EMAIL"];
                            $email_subject = "OTP";
                            $html_body = "
                                Dear <strong>$username</strong>,<br>
                                <p>
                                    Use this OTP for login:
                                </p>
                                <h2>{$sent_otp}</h2>
                                <p><small>This code will expire in 5 minutes.</small></p>
                                <strong>" . $brand_name . " Team</strong>
                            ";
                            try {
                                $conn->begin_transaction();
                                // save first, so the code we email always exists in the database
                                $sql = "UPDATE management SET system_otp = ?, otp_last_sent = ? WHERE user_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("ssi", $hashed_otp, $datetimenow, $user_id);
                                $stmt->execute();
                                $stmt->close();
                                // send second: if it fails, throw so the catch below rolls the save back
                                if(email_sent($system_email, $username, $email_subject, $html_body, $brand_name) == FALSE) {
                                    throw new Exception("Error sending OTP email"); // mail function already logs details
                                }
                                $conn->commit();
                            } catch (Exception $e) {
                                $conn->rollback();
                                error_log($e->getMessage());
                                $can_login = FALSE;
                                $message = "Error sending OTP. Please try again";
                            }
                        } else {
                            // the last OTP was already used less than 5 minutes ago
                            $can_login = FALSE;
                            $message = "An OTP was sent recently. Please wait a few minutes then reload this page";
                        }
                    }

                    // only bother with the password if the OTP part went fine
                    if($can_login && !$password_is_valid) {
                        $sets = [
                            'abcdefghijklmnopqrstuvwxyz',
                            'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                            '0123456789',
                            '!@#$%^&*()-_=+[]{};:,.?'
                        ];

                        $all = implode('', $sets);
                        $generated_password = [];
                        $length = random_int(15, 20);

                        foreach($sets as $set) {
                            $generated_password[] = $set[random_int(0, strlen($set) - 1)];
                        }

                        while(count($generated_password) < $length) {
                            $generated_password[] = $all[random_int(0, strlen($all) - 1)];
                        }

                        for($i = count($generated_password) - 1; $i > 0; $i--) {
                            $j = random_int(0, $i);
                            [$generated_password[$i], $generated_password[$j]] = [$generated_password[$j], $generated_password[$i]];
                        }

                        $generated_password = implode('', $generated_password);

                        $hashed_password = password_hash($generated_password, PASSWORD_DEFAULT);
                        $email_subject = "New Password";
                        $html_body = "
                            Dear <strong>$username</strong>,<br>
                            <p>
                                Use this password for login:
                            </p>
                            <h2>{$generated_password}</h2>
                            <p><small>This password will expire after 2 days.</small></p>
                            <strong>" . $brand_name . " Team</strong>
                        ";
                        try {
                            $conn->begin_transaction();
                            // save first, so the password we email always exists in the database
                            $sql = "UPDATE management SET system_password = ?, password_last_generated = ? WHERE user_id = ?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("ssi", $hashed_password, $datetimenow, $user_id);
                            $stmt->execute();
                            $stmt->close();
                            // send second: if it fails, throw so the catch below rolls the save back
                            if(email_sent($user_email, $username, $email_subject, $html_body, $brand_name) == FALSE) {
                                throw new Exception("Error sending generated password email"); // mail function already logs details
                            }
                            $conn->commit();
                        } catch (Exception $e) {
                            $conn->rollback();
                            error_log($e->getMessage());
                            $can_login = FALSE;
                            $message = "Error sending generated password. Please try again";
                        }
                    }
                } else {
                    // FORM SUBMIT: verify what the user typed, never send anything here

                    if(isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                        if(!$otp_is_valid || !$password_is_valid) {
                            // OTP or password expired (or OTP already used): don't verify, don't count a failure
                            $can_login = FALSE;
                            $message = "OTP or password expired. Reload this page to get a new one";
                        } else if(!isset($_POST["password"]) || !isset($_POST["otp"]) || !is_string($_POST["password"]) || !is_string($_POST["otp"])) {
                            $message = "Please fill in all fields";
                        } else {
                            $password = $_POST["password"];
                            $otp = $_POST["otp"];
                            if(empty($password) || empty($otp)) {
                                $message = "Please fill in all fields";
                            } else {
                                if(password_verify($password, $system_password) == FALSE || password_verify($otp, $system_otp) == FALSE) {
                                    try {
                                        $conn->begin_transaction();
                                        $sql = "UPDATE management SET last_failed = ? WHERE user_id = ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("si", $datetimenow, $user_id);
                                        $stmt->execute();
                                        $conn->commit();
                                        $stmt->close();
                                    } catch (Exception $e) {
                                        $conn->rollback();
                                        error_log($e->getMessage());
                                    }
                                    session_unset();
                                    session_destroy();
                                    header('Location: ../../');
                                    $conn->close();
                                    exit();
                                } else {
                                    try {
                                        $conn->begin_transaction();
                                        $sql = "UPDATE management SET system_otp = ?, last_login = ? WHERE user_id = ?";
                                        $stmt = $conn->prepare($sql);
                                        $system_otp = NULL;
                                        $stmt->bind_param("ssi", $system_otp, $datetimenow, $user_id);
                                        $stmt->execute();
                                        $conn->commit();
                                        $stmt->close();
                                        $_SESSION["admin_id"] = $admin_id;
                                        $_SESSION["csrf_token"] = NULL;
                                        header('Location: ../');
                                        $conn->close();
                                        exit();
                                    } catch (Exception $e) {
                                        $conn->rollback();
                                        error_log($e->getMessage());
                                        $message = "Sorry, something went wrong. Please try again";
                                    }
                                    error_log("Incorrect OTP/password from user with id $user_id @$datetimenow");
                                }
                            }
                        }
                    } else {
                        $message = "Invalid request. Reload this page and try again";
                    }
                }
            }

        } else {
            header('Location: ../../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../../');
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
    <link rel="stylesheet" href="../../assets/css/login.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <title></title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Login</div>
                <form method="post" autocomplete="off" id="form">
                    <label>Password:</label>
                    <div class="password">
                        <input type="password" minlength="8" value="" required name="password" placeholder="Password..." id="password_1" class="password">
                    </div>
                    <label>OTP:</label>
                    <div class="password">
                        <input type="password" minlength="6" maxlength="8" value="" required name="otp" placeholder="OTP" id="password_1" class="password">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" id="submit-button" class="submit-button" name="login">Login</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
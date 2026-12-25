<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"])) {
        header('Location: ../');
        $conn->close();
        exit();
    } else {
        $email = $password = $can_login = FALSE;
        $remaining_seconds = 0;
        if(!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        if(isset($_POST["login"])) {
            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                if(isset($_POST["email"]) && isset($_POST["password"])) {
                    $email = $_POST["email"];
                    $password = $_POST["password"];
                    $email = trim($email);
                    $email = strtolower($email);
                    if(empty($email) || empty($password)) {
                        $message = "Please fill in all fields";
                    } else {
                        if (filter_var($email, FILTER_VALIDATE_EMAIL) == FALSE) {
                            $message = "Please enter valid email";
                        } else {
                            $stmt = $conn->prepare("SELECT user_id, failed_attempts, last_failed, pwd FROM users WHERE email = ?");
                            $stmt->bind_param("s", $email);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $stmt->close();
                            if($result->num_rows > 0) {
                                $row = $result->fetch_assoc();
                                $user_id = $row["user_id"];
                                $failed_attempts = $row["failed_attempts"];
                                $last_failed = $row["last_failed"];
                                $pwd = $row["pwd"];

                                if($failed_attempts > 2) {
                                    $prev_date = DateTime::CreateFromFormat('Y-m-d H:i:s', $last_failed);
                                    $date_now = DateTime::CreateFromFormat('Y-m-d H:i:s', $datetimenow);
                                    $remaining_seconds = 900 - (int) ($date_now->getTimestamp() - $prev_date->getTimestamp());
                                    if($remaining_seconds <= 0) {
                                        $failed_attempts = 0;
                                        try {
                                            $conn->begin_transaction();
                                            $sql = "UPDATE users SET failed_attempts = ? WHERE user_id = ?";
                                            $stmt = $conn->prepare($sql);
                                            $stmt->bind_param("ii", $failed_attempts, $user_id);
                                            $stmt->execute();
                                            $conn->commit();
                                            $stmt->close();
                                            $can_login = TRUE;
                                        } catch (Exception $e) {
                                            $conn->rollback();
                                            error_log($e->getMessage());
                                            $message = "Sorry, something went wrong. Please try again";
                                        }
                                    } else {
                                        $message = "Too many failed attempts. Try again later";
                                    }
                                } else {
                                    $can_login = TRUE;
                                }
                                if($can_login) {
                                    if(password_verify($password, $pwd) == FALSE) {
                                        try {
                                            $conn->begin_transaction();
                                            $sql = "UPDATE users SET failed_attempts = failed_attempts + 1, last_failed = ? WHERE user_id = ?";
                                            $stmt = $conn->prepare($sql);
                                            $stmt->bind_param("si", $datetimenow, $user_id);
                                            $stmt->execute();
                                            $conn->commit();
                                            $stmt->close();
                                            $message = "Wrong password";
                                        } catch (Exception $e) {
                                            $conn->rollback();
                                            error_log($e->getMessage());
                                            $message = "Sorry, something went wrong. Please try again";
                                        }
                                    } else {
                                        $failed_attempts = 0;
                                        try {
                                            $conn->begin_transaction();
                                            $sql = "UPDATE users SET failed_attempts = ?, last_failed = ? WHERE user_id = ?";
                                            $stmt = $conn->prepare($sql);
                                            $stmt->bind_param("isi", $failed_attempts, $datetimenow, $user_id);
                                            $stmt->execute();
                                            $conn->commit();
                                            $stmt->close();
                                            $_SESSION["user_id"] = $user_id;
                                            $_SESSION["csrf_token"] = NULL;
                                            header('Location: ../');
                                            $conn->close();
                                            exit();
                                        } catch (Exception $e) {
                                            $conn->rollback();
                                            error_log($e->getMessage());
                                            $message = "Sorry, something went wrong. Please try again";
                                        }
                                    }
                                }
                            } else {
                                $message = "No account found with the email address you entered";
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
    <meta name="Description" content="Login to your account">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/login.css">
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Login</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Login</div>
                
                <form method="post" autocomplete="off" id="form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="product_name">Email:</label>
                            <input type="email" maxlength="100" id="email" value="<?php echo htmlspecialchars($email); ?>" name="email" placeholder="Your email address" required>
                        </div>
                    </div>
                    <label for="password_1">Password:</label>
                    <div class="password">
                        <input type="password" minlength="8" value="" required name="password" placeholder="Your password" id="password_1" class="password">
                        <i class="ri-eye-line" id="hide_1"></i>
                        <i class="ri-eye-off-line" id="show_1"></i>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="forgot-password"><a class="active" href="../security/reset/">Forgot password?</a></p>
                    <p class="signup">Don't have an account? <a class="active" href="../signup/">Signup</a></p>
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" id="submit-button" class="submit-button" name="login">Login</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script src="../assets/javascript/single_password.js"></script>
    <?php if($remaining_seconds > 0) { ?>
    <script nonce="<?php echo $nonce; ?>">
        window.addEventListener("load", () => {

            let form = document.getElementById("form");
            let password = document.getElementById("password_1");
            let message = document.getElementById("error");
            let button = document.getElementById("submit-button");

            seconds = <?php echo $remaining_seconds; ?>;

            function format_time(seconds) {

                let minutes = Math.floor(seconds / 60);
                let remaining_seconds = Math.round(seconds % 60);

                if(remaining_seconds < 10) {
                    remaining_seconds = "0" + remaining_seconds;
                }

                if(minutes < 10) {
                    minutes= "0" + minutes;
                } 
                return minutes + ":" + remaining_seconds;
            }
            const interval_timer = setInterval(() => {
                seconds--;
                if(seconds > 0) {
                    formated_time = format_time(seconds);
                    button.style.display = "none";
                    password.value = "";
                    message.innerText = "Too many failed attempts. Try again in " + formated_time;
                } else {
                    button.style.display = "block";
                    message.innerText = "";
                    clearInterval(interval_timer);
                }
            }, 1000);
            form.addEventListener("submit", function(e) {
                if(seconds > 0) {
                    e.preventDefault();
                }
            });
        });
    </script>
    <?php } ?>
</body>
</html>
<?php $conn->close(); ?>
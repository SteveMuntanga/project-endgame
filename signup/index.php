<?php
    if(file_exists('../assets/php_includes/config.php') && file_exists('../assets/php_includes/mailer_module.php')) {
        require_once '../assets/php_includes/config.php';
        require_once '../assets/php_includes/mailer_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    function is_zambian_ip() {

        $ipinfo_token = $_ENV["IPINFO_TOKEN"];

        $ip = filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        if (!$ip) {
            return false;
        }

        $url = "https://api.ipinfo.io/lite/$ip?token=" . urlencode($ipinfo_token);

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 4,
        ]);
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($response === false || $status !== 200) {
            error_log("IPinfo lookup failed with status $status");
            return false;
        }

        $data = json_decode($response, true);
        $country_code = $data['country_code'] ?? null;

        return $country_code === 'ZM';
    }

    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"])) {
        header('Location: ../');
        $conn->close();
        exit();
    } else {
        $first_name = $last_name = $username = $town_id = $email = $password = FALSE;
        $phone = "97";
        $remaining_seconds = 0;
        if(!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        if(isset($_POST["signup"])) {
            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                if(isset($_POST["first_name"]) && isset($_POST["last_name"]) && isset($_POST["username"]) && isset($_POST["phone"]) && isset($_POST["town"]) && isset($_POST["email"]) && isset($_POST["password"])) {
                    $first_name = trim($_POST["first_name"]);
                    $last_name = trim($_POST["last_name"]);
                    $username = trim($_POST["username"]);
                    $phone = trim($_POST["phone"]);
                    $town_id = $_POST["town"];
                    $email = trim($_POST["email"]);
                    $password = $_POST["password"];
                    $email = strtolower($email);
                    if(empty($first_name) || empty($last_name) || empty($username) || empty($phone) || empty($town_id) || empty($email) || empty($password)) {
                        $message = "Please fill in all fields";
                    } else {
                        if(containsOnlyLetters($first_name) === FALSE) {
                            $message = "First name can only contain letters";
                        } else {
                            if(containsOnlyLetters($last_name) === FALSE) {
                                $message = "Last name can only contain letters";
                            } else {
                                if(containsOnlyLettersNumbersAndSpaces($username) === FALSE) {
                                    $message = "Username can only contain letters, numbers and spaces";
                                } else {
                                    if(containsOnlyNumbers($phone) === FALSE) {
                                        $message = "Phone number can only contain numbers";
                                    } else {
                                        $phone = (int) $phone;
                                        if(containsOnlyNumbers($town_id)) {
                                            $sql = "SELECT id, town_name FROM towns WHERE id = ?";
                                            $stmt = $conn->prepare($sql);
                                            $stmt->bind_param("i", $town_id);
                                            $stmt->execute();
                                            $result = $stmt->get_result();
                                            if($result->num_rows > 0) {
                                                if (filter_var($email, FILTER_VALIDATE_EMAIL) == FALSE) {
                                                    $message = "Please enter valid email";
                                                } else {
                                                    $sql = "SELECT user_id FROM users WHERE email = ?";
                                                    $stmt = $conn->prepare($sql);
                                                    $stmt->bind_param("s", $email);
                                                    $stmt->execute();
                                                    $result = $stmt->get_result();
                                                    $stmt->close();
                                                    if($result->num_rows > 0) {
                                                       $message = "There's an account already using this email address";
                                                    } else {
                                                        $sql = "SELECT user_id FROM users WHERE phone = ?";
                                                        $stmt = $conn->prepare($sql);
                                                        $stmt->bind_param("i", $phone);
                                                        $stmt->execute();
                                                        $result = $stmt->get_result();
                                                        $stmt->close();
                                                        if($result->num_rows > 0) {
                                                            $message = "There's an account already using this phone number";
                                                        } else {
                                                            $sql = "SELECT user_id FROM users WHERE username = ? AND verified_badge = ?";
                                                            $stmt = $conn->prepare($sql);
                                                            $verified_badge = TRUE;
                                                            $stmt->bind_param("si", $username, $verified_badge);
                                                            $stmt->execute();
                                                            $result = $stmt->get_result();
                                                            $stmt->close();
                                                            if($result->num_rows > 0) {
                                                                $message = "Sorry, you can't use this business name as it is already registered";
                                                            } else {
                                                                if(strlen($password) < 8 || containsOnlyLetters($password) || containsOnlyNumbers($password) || containsSameCharacter($password)) {
                                                                    $message = "Please enter a strong password";
                                                                } else {
                                                                    if(is_zambian_ip()) {
                                                                        $password = password_hash($password, PASSWORD_DEFAULT);
                                                                        $token = time() . bin2hex(random_bytes(32));
                                                                        $token = hash("sha256", $token);
                                                                        try {
                                                                            $conn->begin_transaction();
                                                                            $sql = "INSERT INTO pending_users (token, first_name, last_name, username, phone, email, town_id, pwd) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                                                                            $stmt = $conn->prepare($sql);
                                                                            $stmt->bind_param("ssssssis", $token, $first_name, $last_name, $username, $phone, $email, $town_id, $password);
                                                                            $stmt->execute();
                                                                            $conn->commit();
                                                                            $stmt->close();

                                                                            $_SESSION["csrf_token"] = NULL;
                                                                            $email_subject = "Welcome to " . htmlspecialchars($brand_name);

                                                                            $html_body = "
                                                                                Hi <strong>" . htmlspecialchars($username) . "</strong>,<br>
                                                                                <p>
                                                                                    Thank you for signing up on " . $brand_name . " 
                                                                                    — we're grateful to have you on board.
                                                                                </p>
                                                                                <p>
                                                                                    Use this link to verify your email address:
                                                                                </p>
                                                                                <p>
                                                                                    <a href=\"" . $homepage . "signup/verify?token=" . $token . "\" target=\"_blank\">Verify Email Address</a>
                                                                                </p>
                                                                                <p><small>This link will expire in 8 minutes.</small></p>
                                                                                <strong>" . $brand_name . " Team</strong>
                                                                            ";

                                                                            email_sent($email, $username, $email_subject, $html_body, $brand_name);
                                                                            $page_message = "
                                                                                    <p>
                                                                                        We've just sent a confirmation email. Please open it and open the link inside to complete the registration.
                                                                                    </p>
                                                                                    <p>
                                                                                        <i>
                                                                                            (If you don't see it in your inbox shortly, be sure to check your spam or promotions folder)
                                                                                        </i>
                                                                                    </p>
                                                                                ";
                                                                            require_once '../assets/php_includes/info_page.php';
                                                                            $conn->close();
                                                                            exit();
                                                                        } catch (Exception $e) {
                                                                            $conn->rollback();
                                                                            error_log($e->getMessage());
                                                                            $message = "Sorry, something went wrong. Please try again";
                                                                        }
                                                                    } else {
                                                                        $message = "Account registration is currently restricted to users connecting from Zambia without a VPN.";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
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
    <meta name="Keywords" content="List,Marketplace,Safe,Zambia">
    <meta name="Description" content="Buy and Sell electronic products on Zambia's no. 1 trading platform">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/signup.css">
    <script src="../assets/javascript/single_password.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Signup</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Signup</div>
                
                <form method="post" autocomplete="off">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First name</label>
                            <input type="text" maxlength="50" id="first_name" value="<?php echo htmlspecialchars($first_name); ?>" name="first_name" placeholder="E.g John" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last name</label>
                            <input type="text" maxlength="50" id="last_name" value="<?php echo htmlspecialchars($last_name); ?>" name="last_name" placeholder="E.g Phiri" required>
                        </div>
                    </div>
                    <div class="form-group long-field">
                        <label for="username">Username or Business name:</label>
                        <input type="text" maxlength="150" id="username" value="<?php echo htmlspecialchars($username); ?>" name="username" placeholder="Name to display on your listings" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="number" id="phone" value="0<?php echo htmlspecialchars($phone); ?>" name="phone" placeholder="097 / 077 / 057" required>
                        </div>
                        <div class="form-group">
                            <label for="town">Town</label>
                            <select id="town" name="town" required>
                                <?php
                                $sql = "SELECT id, town_name FROM towns ORDER BY town_name ASC";
                                $stmt = $conn->prepare($sql);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                if($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $town = (int) $row["id"];
                                        $town_name = $row["town_name"];
                                        if($town === $town_id) {
                                            echo '<option value="' . $town . '" selected>' . htmlspecialchars($town_name) . '</option>';
                                            continue;
                                        }
                                        echo '<option value="' . $town . '">' . htmlspecialchars($town_name) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                            
                        </div>
                    </div>
                    <div class="form-group long-field">
                        <label for="product_name">Email:</label>
                        <input type="email" maxlength="100" id="email" value="<?php echo htmlspecialchars($email); ?>" name="email" placeholder="Your email address" required>
                    </div>
                    <label>Password:</label>
                    <div class="password">
                        <input type="password" minlength="8" value="" required name="password" placeholder="Your password" id="password_1" class="password">
                        <i class="ri-eye-line" id="hide_1"></i>
                        <i class="ri-eye-off-line" id="show_1"></i>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="login">Already have an account? <a class="active" href="../login/">Login</a></p>
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" class="submit-button btn-danger" name="signup">Create Account</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
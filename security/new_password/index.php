<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    if(isset($_GET["token"]) === FALSE) {
        header('Location: ../../');
        $conn->close();
        exit();
    } else {
        $token = $_GET["token"];
            if(containsOnlyLettersAndNumbers($token) === FALSE) {
            header('Location: ../../');
            $conn->close();
            exit();
        } else {
            $sql = "SELECT user_id FROM resets WHERE token = ? AND date_created >= NOW() - INTERVAL 8 MINUTE";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $user_id = $row["user_id"];

                if(!isset($_SESSION["csrf_token"])) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }

                if(isset($_POST["new_password"])) {
                    if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                        if(isset($_POST["password"])) {
                            $password = $_POST["password"];
                            if(empty($password)) {
                                $message = "Please type new password";
                            } else {
                                if(strlen($password) < 8 || containsOnlyLetters($password) || containsOnlyNumbers($password) || containsSameCharacter($password)) {
                                    $message = "Please enter a strong password";
                                } else {
                                    $password = password_hash($password, PASSWORD_DEFAULT);
                                    try {
                                        $conn->begin_transaction();
                                        $sql = "UPDATE users SET pwd = ? WHERE user_id = ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("si", $password, $user_id);
                                        $stmt->execute();
                                        $stmt->close();
                                        $sql = "DELETE FROM resets WHERE token = ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("s", $token);
                                        $stmt->execute();
                                        $stmt->close();
                                        $conn->commit();
                                        if($logged_in) {
                                            session_unset();
                                            session_destroy();
                                        }
                                        header('Location: ../../login/');
                                        $conn->close();
                                        exit();
                                    } catch (Exception $e) {
                                        $conn->rollback();
                                        error_log($e->getMessage());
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
                    }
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
    <meta name="Description" content="Change Password">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="../../assets/css/login.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <script src="../../assets/javascript/single_password.js"></script>
    <title><?php echo $brand_name; ?> | Create new Password</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Create new Password</div>
                
                <form method="post" autocomplete="off" id="form" action="?token=<?php echo $token; ?>">
                    <p>Type a new strong password for your account.</p>
                    <label>New password:</label>
                    <div class="password">
                        <input type="password" minlength="8" value="" required name="password" placeholder="Your password" id="password_1" class="password">
                        <i class="ri-eye-off-line" id="hide_1"></i>
                        <i class="ri-eye-line" id="show_1"></i>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" id="new_password" class="new_password" name="new_password">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in) {
        $complaint = FALSE;
        // set csrf token if not
        if(!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        
        if(isset($_POST["submit_complaint"])) {
            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                if(isset($_POST["complaint"])) {
                    $complaint = trim($_POST["complaint"]);
                    if (empty($complaint)) {
                        $message = "Please enter your complaint";
                    } else {
                        if((!hasLetter($complaint) && !hasNumber($complaint)) || containsSameCharacter($complaint) || strlen($complaint) < 3) {
                            $message = "Please enter a valid complaint";
                        } else {
                            try {
                                $conn->begin_transaction();
                                $sql = "DELETE FROM complaints WHERE user_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $user_id);
                                $stmt->execute();
                                $stmt->close();
                                $sql = "INSERT INTO complaints (user_id, complaint) VALUES (?, ?)";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("is", $user_id, $complaint);
                                $stmt->execute();
                                $stmt->close();
                                $conn->commit();
                                $_SESSION["csrf_token"] = NULL;
                                $page_message = "
                                    <p>
                                        Thank you for for submitting your complaint. It helps us improve customer service.
                                        The complaint has been received and will be resolved by our team.
                                        <a href=\"../\">Go back home</a>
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
                        }
                    }
                } else {
                    header('Location: ../');
                    $conn->close();
                    exit();
                }
            }
        }
    } else {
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
    <meta name="Keywords" content="file, report, complaint, customer, service">
    <meta name="Description" content="Report complaint; orders, techinal...">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/complaint.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | File Complaint</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">

        <div class="form-container">
            <div class="form-title">File Complaint</div>
            
            <form id="listing_form" method="POST">
                <div class="form-group">
                    <label for="complaint">Complaint:</label>
                    <textarea id="complaint" maxlength="3000" name="complaint" placeholder="Your complaint..." required><?php echo htmlspecialchars($complaint); ?></textarea>
                </div>
                <p class="error" id="error"><?php echo $message; ?></p>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                <button type="submit" class="submit-button" name="submit_complaint">Submit Complaint</button>
            </form>
        </div>
    </main>
    <?php include_once '../assets/php_includes/footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
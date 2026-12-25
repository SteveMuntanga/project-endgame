<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"])) {
        if(isset($_GET["order"])) {
            $order_id = $_GET["order"];
            if(containsOnlyNumbers($order_id)) {
                $sql = "SELECT o.order_status, o.date_created, l.seller_id, o.user_id, o.price, l.delivery_fee, l.product_name, a.address_name, t.town_name,
                COALESCE((
                    SELECT charge
                    FROM mtn_momo_withdrawal_fees
                    WHERE (o.price + l.delivery_fee) BETWEEN min_amount AND max_amount
                    LIMIT 1
                ), 0) AS withdrawal_charge
                FROM orders o 
                JOIN listings l ON o.listing_id = l.listing_id
                JOIN addresses a ON o.address_id = a.id
                JOIN towns t on a.town_id = t.id
                WHERE l.seller_id = ?
                AND o.order_id = ?
                AND o.order_status <> ?
                AND o.order_status <> ?
                AND o.order_status <> ?";
                $stmt = $conn->prepare($sql);

                if(!isset($_SESSION["csrf_token"])) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }

                $stmt->bind_param("iisss", $user_id, $order_id, $order_awaiting_payment, $order_fulfilled, $order_awaiting_settlement);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    $order_status = $row['order_status'];
                    $price = (int) $row["price"];
                    $seller_id = (int) $row['seller_id'];
                    $buyer_id = (int) $row['user_id'];
                    $town_name = $row["town_name"];
                    $delivery_fee = (int) $row["delivery_fee"];
                    $withdrawal_charge = (int) $row["withdrawal_charge"];
                    $address_name = $row["address_name"];
                    $product_name = $row["product_name"];
                    $date = $row["date_created"];

                    $sql = "SELECT profile_id FROM users WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();

                    if($result->num_rows === 1) {
                        $row = $result->fetch_assoc();
                        $profile_id = $row["profile_id"];
                    }

                    $sql = "SELECT first_name, last_name, phone FROM users WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $buyer_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows === 1) {
                        $row = $result->fetch_assoc();
                        $first_name = $row["first_name"];
                        $last_name = $row["last_name"];
                        $phone = $row["phone"];
                        if(isset($_POST["submit"])) {
                            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                                if($order_status === $order_in_transit) {
                                    if(isset($_FILES["delivery_receipt"]) && !empty($_FILES["delivery_receipt"]["name"])) {
                                        $target_dir = "../../assets/images/delivery_receipts/{$profile_id}/";
                                        $img_size = $_FILES["delivery_receipt"]["size"];
                                        $tmp_name = $_FILES["delivery_receipt"]["tmp_name"];
                                        $file_info = new finfo(FILEINFO_MIME_TYPE);
                                        $mime_type = $file_info->file($tmp_name);
                                        if($mime_type == 'image/jpeg' || $mime_type == 'image/jpg' || $mime_type == 'image/png') {
                                            if($mime_type == 'image/jpeg') {
                                                $imageFileType = 'jpeg';
                                            } elseif ($mime_type == 'image/jpg') {
                                                $imageFileType = 'jpg';
                                            } else {
                                                $imageFileType = 'png';
                                            }
                                            if($img_size <= (5 * 1024 * 1024)) {
                                                $delivery_receipt = $order_id . "." . $imageFileType;
                                                if(is_dir($target_dir) || mkdir($target_dir, 0750, true)) {
                                                    if(move_uploaded_file($tmp_name, $target_dir . $delivery_receipt)) {
                                                        $file_name = $target_dir . $delivery_receipt;
                                                        $compress_file = $order_id + 1 . "." . $imageFileType;
                                                        $compressed_img = $target_dir . $compress_file;
                                                        $compress_image = compress_image($file_name, $compressed_img, $img_size, $imageFileType);
                                                        if($compress_image) {
                                                            $compress_image = $compress_file;
                                                            unlink($file_name);
                                                            $delivery_receipt = $compress_file;
                                                        }
                                                        $delivery_receipt_path = $target_dir . $delivery_receipt;
                                                        try {
                                                            $conn->begin_transaction();
                                                            $sql = "INSERT INTO delivery_receipts (order_id, image_name) VALUES (?, ?)";
                                                            $stmt = $conn->prepare($sql);
                                                            $stmt->bind_param("is", $order_id, $delivery_receipt);
                                                            $stmt->execute();
                                                            $conn->commit();
                                                            $stmt->close();
                                                            $sql = "UPDATE orders SET order_status = ? WHERE order_id = ?";
                                                            $stmt = $conn->prepare($sql);
                                                            $stmt->bind_param("si", $order_awaiting_settlement, $order_id);
                                                            $stmt->execute();
                                                            $conn->commit();
                                                            $stmt->close();
                                                            header('Location: ../');
                                                            $conn->close();
                                                            exit();
                                                        } catch (Exception $e) {
                                                            $conn->rollback();
                                                            error_log($e->getMessage());
                                                            if($delivery_receipt_path) {
                                                                unlink($delivery_receipt_path);
                                                            }
                                                            $message = "Something went wrong. Please try again";
                                                        }
                                                    } else {
                                                        $message = "Screenshot failed to upload. Please try again.";
                                                    }
                                                } else {
                                                    error_log("Failed to create receipt folder");
                                                    $message = "Sorry, something went wrong. Please try again";
                                                }
                                            } else {
                                                $message = "Screenshot image size too large!";
                                            }
                                        } else {
                                            $message = "Screenshot should be JPG, JPEG or PNG";
                                        }
                                    } else {
                                        $message = "Please select screenshot";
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
                    header('Location: ../../');
                    $conn->close();
                    exit();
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
    <meta name="Description" content="Request settlement for delivered item">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <link rel="stylesheet" href="../../assets/css/checkout.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <script src="../../assets/javascript/sidebar.js"></script>
    <script src="../../assets/javascript/edit_profile.js"></script>
    <title><?php echo $brand_name; ?> | Request Settlement</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Request Settlement</div>
                
                <form method="post" autocomplete="off" action="?order=<?php echo $order_id; ?>" enctype="multipart/form-data">
                    <div class="order-details">
                        <p><b>Customer</b>: <?php echo htmlspecialchars($first_name); ?> <?php echo htmlspecialchars($last_name); ?></p>
                        <p><b>Customer Phone</b>: 0<?php echo htmlspecialchars($phone); ?></p>
                        <p class="view-product-name"><b>Item</b>: <?php echo htmlspecialchars($product_name); ?></p>
                        <p><b>Order ID</b>: <?php echo $order_id; ?></p>
                        <p><b>Amount</b>: ZMW <?php echo number_format($price + $delivery_fee + $withdrawal_charge); ?>.00<br>(K<?php echo number_format($price); ?> Item price + <?php echo number_format($delivery_fee); ?> Delivery Fee + K<?php echo number_format($withdrawal_charge); ?> Withdraw fee)</p>
                        </p>
                        <p><b>Order Date</b>: <?php echo date("d M Y H:i", strtotime($date)); ?>hrs</p>
                        <p><b>Delivery Address</b>:</p>
                        <p class="delivery-address">
                            <?php echo nl2br(htmlspecialchars($address_name)); ?>,<br>
                            <?php echo htmlspecialchars($town_name); ?>
                        </p>
                    </div>
                    <div class="form-group">
                        <label>Screenshot of SMS from Zampost:</label>
                        <div class="image-upload-section">
                            <div class="preview-grid" id="profile_preview_grid"></div>
                            <label for="profile_image_upload" class="upload-dropzone" id="profile_dropzone">
                                <i class="ri-image-add-line"></i>
                                <span>Upload Screenshot</span>
                            </label>
                            <input type="file" id="profile_image_upload" name="delivery_receipt" accept="image/*">
                        </div>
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
</body>
</html>
<?php $conn->close(); ?>
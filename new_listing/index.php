<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if($logged_in) {
        $product_name = $delivery_fee = $category_id = $condition_id = $price = $min_price = $specs = FALSE;
        $delivery_fee = 100;
        $sql = "SELECT profile_id FROM users WHERE user_id = ? AND listing_eligible = ?";
        $stmt = $conn->prepare($sql);
        $listing_eligible = TRUE;
        $stmt->bind_param("ii", $user_id, $listing_eligible);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $profile_id = $row["profile_id"];

            // set csrf token if not
            if(!isset($_SESSION["csrf_token"])) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            }
            
            if(isset($_POST["add_listing"])) {
                if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    if(isset($_POST["product_name"]) && isset($_POST["delivery_fee"]) && isset($_POST["category"]) && isset($_POST["condition"]) && isset($_POST["price"]) && isset($_POST["min_price"]) && isset($_POST["specs"])) {
                        $product_name = trim($_POST["product_name"]);
                        $delivery_fee = trim($_POST["delivery_fee"]);
                        $category_id = trim($_POST["category"]);
                        $condition_id = trim($_POST["condition"]);
                        $price = trim($_POST["price"]);
                        $min_price = trim($_POST["min_price"]);
                        $specs = ($_POST["specs"]);

                        if (empty($product_name) || empty($delivery_fee) || empty($category_id) || empty($condition_id) || empty($price) || empty($min_price) || empty($specs)) {
                            $message = "Please fill in all fields";
                        } else {
                            if(!hasLetter($product_name)) {
                                $message = "Invalid product name";
                            } else {
                                if(containsOnlyNumbers($delivery_fee)) {
                                    $delivery_fee = (int) $delivery_fee;
                                    if(containsOnlyNumbers($category_id)) {
                                        $sql = "SELECT category_name FROM categories WHERE id = ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("i", $category_id);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        $stmt->close();
                                        if($result->num_rows > 0) {
                                            $category_id = (int) $category_id;
                                            if(containsOnlyNumbers($condition_id)) {
                                                $sql = "SELECT condition_name FROM product_conditions WHERE id = ?";
                                                $stmt = $conn->prepare($sql);
                                                $stmt->bind_param("i", $condition_id);
                                                $stmt->execute();
                                                $result = $stmt->get_result();
                                                $stmt->close();
                                                if($result->num_rows > 0) {
                                                    $condition_id = (int) $condition_id;
                                                    if(containsOnlyNumbers($price)) {
                                                        $price = (int) $price;
                                                        if(containsOnlyNumbers($min_price)) {
                                                            $min_price = (int) $min_price;
                                                            if($min_price > $price) {
                                                                $message = "Minimum price should not be greater than actual price";
                                                            } else {
                                                                if((!hasLetter($specs) && !hasNumber($specs)) || containsSameCharacter($specs) || strlen($specs) < 3) {
                                                                    $message = "Please enter valid specs";
                                                                } else {
                                                                    define("MAX_LISTINGS_PER_USER", (int) $_ENV["MAX_LISTINGS_PER_USER"]);

                                                                    $sql = "SELECT COUNT(*) AS total_listings FROM listings WHERE seller_id = ?";
                                                                    $stmt = $conn->prepare($sql);
                                                                    $stmt->bind_param("i", $user_id);
                                                                    $stmt->execute();
                                                                    $result = $stmt->get_result();
                                                                    $stmt->close();
                                                                    if($result->num_rows > 0) {
                                                                        $row = $result->fetch_assoc();
                                                                        $total_listings = $row["total_listings"];
                                                                        if($total_listings >= MAX_LISTINGS_PER_USER) {
                                                                            $message = "You have reached the maximum number of " . MAX_LISTINGS_PER_USER . " listings allowed. Go to your profile and delete some old listings to proceed";
                                                                        } else {
                                                                            class UserFacingException extends Exception {}

                                                                            $listing_id = hash("sha256", $profile_id . time());
                                                                            $target_dir = "../assets/images/marketplace/{$profile_id}/{$listing_id}/";
                                                                            $saved_images = [];
                                                                            $stmt = null;

                                                                            try {
                                                                                $allowed_types = [
                                                                                    "image/jpeg" => "jpg",
                                                                                    "image/png"  => "png"
                                                                                ];

                                                                                if (!isset($_FILES["images"])) {
                                                                                    throw new Exception("Image upload data is missing.");
                                                                                }

                                                                                $image_count = count(array_filter(
                                                                                    $_FILES["images"]["name"],
                                                                                    fn($name) => $name !== ""
                                                                                ));

                                                                                if ($image_count > 12) {
                                                                                    error_log("Attempt to upload more than 12 pics by user {$user_id}");
                                                                                    throw new UserFacingException("You can only upload up to 12 pics.");
                                                                                }

                                                                                $conn->begin_transaction();

                                                                                // Insert the listing first so listing_pics can reference it
                                                                                $sql = "INSERT INTO listings (listing_id, seller_id, category_id, condition_id, product_name, delivery_fee, price, min_price, specs, date_created) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                                                                                $stmt = $conn->prepare($sql);
                                                                                $stmt->bind_param("siiisdddss", $listing_id, $user_id, $category_id, $condition_id, $product_name, $delivery_fee, $price, $min_price, $specs, $datetimenow);
                                                                                $stmt->execute();
                                                                                $stmt->close();
                                                                                $stmt = null;

                                                                                if (!is_dir($target_dir) && !mkdir($target_dir, 0750, true)) {
                                                                                    throw new Exception("Could not create image directory.");
                                                                                }

                                                                                $file_info = new finfo(FILEINFO_MIME_TYPE);

                                                                                $sql = "INSERT INTO listing_pics (listing_id, image_name, image_order) VALUES (?, ?, ?)";
                                                                                $stmt = $conn->prepare($sql);

                                                                                $image_order = 0;

                                                                                foreach ($_FILES["images"]["tmp_name"] as $index => $tmp_name) {
                                                                                    $upload_error = $_FILES["images"]["error"][$index];

                                                                                    if ($upload_error === UPLOAD_ERR_NO_FILE) {
                                                                                        continue;
                                                                                    }

                                                                                    if ($upload_error !== UPLOAD_ERR_OK) {
                                                                                        throw new UserFacingException("An image could not be uploaded.");
                                                                                    }

                                                                                    $img_size = $_FILES["images"]["size"][$index];

                                                                                    if ($img_size > (10 * 1024 * 1024)) {
                                                                                        throw new UserFacingException("Each image must be 10MB or smaller.");
                                                                                    }

                                                                                    $mime_type = $file_info->file($tmp_name);

                                                                                    if (!isset($allowed_types[$mime_type])) {
                                                                                        throw new UserFacingException("Images must be JPG, JPEG or PNG.");
                                                                                    }

                                                                                    if (getimagesize($tmp_name) === false) {
                                                                                        throw new UserFacingException("One of the files is not a valid image.");
                                                                                    }

                                                                                    $image_extension = $allowed_types[$mime_type];
                                                                                    $image_name = bin2hex(random_bytes(16)) . "." . $image_extension;
                                                                                    $image_path = $target_dir . $image_name;

                                                                                    $compressed = compress_image($tmp_name, $image_path, $img_size, $image_extension);

                                                                                    if (!$compressed && !move_uploaded_file($tmp_name, $image_path)) {
                                                                                        throw new Exception("Could not save uploaded image.");
                                                                                    }

                                                                                    if (!is_file($image_path)) {
                                                                                        throw new Exception("Image processing did not produce an output file.");
                                                                                    }

                                                                                    $saved_images[] = $image_path;
                                                                                    $image_order++;

                                                                                    $stmt->bind_param("ssi", $listing_id, $image_name, $image_order);
                                                                                    $stmt->execute();
                                                                                }
                                                                                $stmt->close();
                                                                                $stmt = null;

                                                                                if ($image_order === 0) {
                                                                                    throw new UserFacingException("Please upload at least one image.");
                                                                                }

                                                                                $conn->commit();

                                                                                header('Location: ../view?item=' . $listing_id);
                                                                                $conn->close();
                                                                                exit();

                                                                            } catch (Throwable $e) {

                                                                                if ($e instanceof UserFacingException) {
                                                                                    $message = $e->getMessage();
                                                                                } elseif ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
                                                                                    // Duplicate listing_id: same user submitted twice within the same second
                                                                                    $message = "Your listing is already being submitted.";
                                                                                } else {
                                                                                    error_log($e->getMessage());
                                                                                    $message = "Sorry, something went wrong. Please try again.";
                                                                                }

                                                                                if ($stmt !== null) {
                                                                                    $stmt->close();
                                                                                }

                                                                                $conn->rollback();

                                                                                foreach ($saved_images as $image_path) {
                                                                                    $removed = false;

                                                                                    for ($attempt = 1; $attempt <= 3; $attempt++) {
                                                                                        if (!is_file($image_path) || @unlink($image_path)) {
                                                                                            $removed = true;
                                                                                            break;
                                                                                        }
                                                                                        usleep(100000);
                                                                                    }

                                                                                    if (!$removed) {
                                                                                        error_log("Failed to remove uploaded image after 3 attempts: " . $image_path);
                                                                                    }
                                                                                }

                                                                                if (is_dir($target_dir)) {
                                                                                    $directory_contents = scandir($target_dir);

                                                                                    if ($directory_contents !== false && count($directory_contents) === 2) {
                                                                                        if (!@rmdir($target_dir)) {
                                                                                            error_log("Could not remove empty image directory: " . $target_dir);
                                                                                        }
                                                                                    }
                                                                                }
                                                                            }
                                                                        }
                                                                    } else {
                                                                        $message = "Sorry, something went wrong. Please try again";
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
                        $message = "Please fill in all fields";
                    }
                }
            }
        } else {
            header('Location: ../security/listing_application/');
            $conn->close();
            exit();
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
    <meta name="Keywords" content="List,Marketplace,Safe,Zambia">
    <meta name="Description" content="Buy and Sell electronic products on Zambia's no. 1 trading platform">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/add_listing.css">
    <script src="../assets/javascript/add_listing.js"></script>
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Add Listing</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">

        <div class="form-container">
            <div class="form-title">Add Listing</div>
            
            <form id="listing_form" method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="product_name">Product name</label>
                        <input type="text" id="product_name" value="<?php echo htmlspecialchars($product_name); ?>" name="product_name" placeholder="Wireless Headphones..." required>
                    </div>
                    <div class="form-group">
                        <label for="delivery_fee">Delivery fee (ZMW)</label>
                        <input type="number" id="delivery_fee" value="<?php echo $delivery_fee; ?>" name="delivery_fee" placeholder="highest fee to any town" min="1" step="1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            <?php
                            $sql = "SELECT id, category_name FROM categories ORDER BY id ASC";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            if($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $category = (int) $row["id"];
                                    $category_name = $row["category_name"];
                                    if($category === $category_id) {
                                        echo '<option value="' . $category . '" selected>' . htmlspecialchars($category_name) . '</option>';
                                        continue;
                                    }
                                    echo '<option value="' . $category . '">' . htmlspecialchars($category_name) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="condition">Condition</label>
                        <select id="condition" name="condition" required>
                            <?php
                            $sql = "SELECT id, condition_name FROM product_conditions ORDER BY id ASC";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            if($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $condition = (int) $row["id"];
                                    $condition_name = $row["condition_name"];
                                    if($condition === $condition_id) {
                                        echo '<option value="' . $condition . '" selected>' . htmlspecialchars($condition_name) . '</option>';
                                        continue;
                                    }
                                    echo '<option value="' . $condition . '">' . htmlspecialchars($condition_name) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price (ZMW)</label>
                        <input type="number" value="<?php echo $price; ?>" id="price" name="price" placeholder="100" min="1" step="1" required>
                    </div>
                    <div class="form-group">
                        <label for="min_price">Minimum price (ZMW)</label>
                        <input type="number" value="<?php echo $min_price; ?>" id="min_price" name="min_price" placeholder="Lowest acceptable offer" min="1" step="1">
                    </div>
                </div>
                <div class="form-group">
                    <label for="specs">Specs:</label>
                    <textarea id="specs" maxlength="3000" name="specs" placeholder="Enter product features, dimensions, model details..."><?php echo htmlspecialchars($specs); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Pics (Up to 12):</label>
                    <div class="image-upload-section">
                    <div class="preview-grid" id="preview_grid"></div>
                        <label for="image_upload" class="upload-dropzone" id="upload_dropzone">
                            <i class="ri-image-add-line"></i>
                            <span>Select Pics (Up to 12)</span>
                        </label>
                        <input type="file" id="image_upload" name="images[]" accept="image/*" multiple>
                    </div>
                </div>
                <p class="error" id="error"><?php echo $message; ?></p>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                <button type="submit" class="submit-button" name="add_listing">Publish Listing</button>

            </form>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    header("Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate");
    if(isset($_SESSION["user_id"]) == FALSE) {
        header('Location: ../');
        $conn->close();
        exit();
    } else {
        $profile_picture_path = $cover_photo_path = FALSE;
        $sql = "SELECT username, profile_picture, cover_photo, phone, bio, town_id, username_changed FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $old_username = $form_username = $row["username"];
            $old_profile_picture = $profile_picture = $row["profile_picture"];
            $old_cover_photo = $cover_photo = $row["cover_photo"];
            $bio = $row["bio"];
            $phone = $row["phone"];
            $town_id = (int) $row["town_id"];
            $username_changed = $row["username_changed"];
        }
        $remaining_seconds = 0;
        if(!isset($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        if(isset($_POST["update"])) {
            if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                if(isset($_POST["username"]) && isset($_POST["phone"]) && isset($_POST["town"])) {
                    $form_username = trim($_POST["username"]);
                    $bio = trim($_POST["bio"]);
                    $phone = trim($_POST["phone"]);
                    $town_id = $_POST["town"];
                    if(empty($form_username) || empty($phone) || empty($town_id)) {
                        $message = "Please fill in all required fields";
                    } else {
                        if(containsOnlyLettersNumbersAndSpaces($form_username) === FALSE) {
                            $message = "Username can only contain letters, numbers and spaces";
                        } else {
                            $form_username = clearExtraSpaces($form_username);
                            $today = new DateTime($datetimenow);
                            $date_changed = new DateTime($username_changed);
                            if(($today->diff($date_changed)->days < 60) && ($form_username !== $old_username)) {
                                $message = "You can only change your username after 60 days from the time the account was created or the name was last changed";
                            } else {
                                if($form_username !== $old_username) {
                                    $username_changed = $datetimenow;
                                }
                                if(!empty($bio) && !hasNumber($bio) && !hasLetter($bio)) {
                                    $message = "Please enter valid bio";
                                } else {
                                    if(containsOnlyNumbers($phone) === FALSE) {
                                        $message = "Phone number can only contain number";
                                    } else {
                                        $sql = "SELECT user_id FROM users WHERE phone = ? AND user_id <> ?";
                                        $stmt = $conn->prepare($sql);
                                        $stmt->bind_param("ii", $phone, $user_id);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        $stmt->close();
                                        if($result->num_rows > 0) {
                                            $message = "There's another account aready using this number";
                                        } else {
                                            if(containsOnlyNumbers($town_id)) {
                                                $sql = "SELECT id, town_name FROM towns WHERE id = ?";
                                                $stmt = $conn->prepare($sql);
                                                $stmt->bind_param("i", $town_id);
                                                $stmt->execute();
                                                $result = $stmt->get_result();
                                                $stmt->close();
                                                if($result->num_rows > 0) {
                                                    if(isset($_FILES["profile_picture"]) && !empty($_FILES["profile_picture"]["name"])) {
                                                        $target_dir = '../../assets/images/profile_pictures/';
                                                        $img_size = $_FILES["profile_picture"]["size"];
                                                        $tmp_name = $_FILES["profile_picture"]["tmp_name"];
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
                                                                $profile_picture = $user_id . time() + 1 . "." . $imageFileType;
                                                                if(move_uploaded_file($tmp_name, $target_dir . $profile_picture)) {
                                                                    $file_name = $target_dir . $profile_picture;
                                                                    $compress_file = $user_id . time() + 2 . "." . $imageFileType;
                                                                    $compressed_img = $target_dir . $compress_file;
                                                                    $compress_image = compress_image($file_name, $compressed_img, $img_size, $imageFileType);
                                                                    if($compress_image) {
                                                                        $compress_image = $compress_file;
                                                                        unlink($file_name);
                                                                        $profile_picture = $compress_file;
                                                                    }
                                                                    $profile_picture_path = $target_dir . $profile_picture;
                                                                } else {
                                                                    $message = "Profile picture could not be uploaded";
                                                                }
                                                            } else {
                                                                $message = "Profile picture image size too large!";
                                                            }
                                                        } else {
                                                            $message = "Profile picture should be JPG, JPEG or PNG";
                                                        }
                                                    }
                                                    if($message === FALSE) {
                                                        if(isset($_FILES["cover_photo"]) && !empty($_FILES["cover_photo"]["name"])) {
                                                            $target_dir = '../../assets/images/cover_photos/';
                                                            $img_size = $_FILES["cover_photo"]["size"];
                                                            $tmp_name = $_FILES["cover_photo"]["tmp_name"];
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
                                                                    $cover_photo = $user_id . time() + 1 . "." . $imageFileType;
                                                                    if(move_uploaded_file($tmp_name, $target_dir . $cover_photo)) {
                                                                        $file_name = $target_dir . $cover_photo;
                                                                        $compress_file = $user_id . time() + 2 . "." . $imageFileType;
                                                                        $compressed_img = $target_dir . $compress_file;
                                                                        $compress_image = compress_image($file_name, $compressed_img, $img_size, $imageFileType);
                                                                        if($compress_image) {
                                                                            $compress_image = $compress_file;
                                                                            unlink($file_name);
                                                                            $cover_photo = $compress_file;
                                                                        }
                                                                        $cover_photo_path = $target_dir . $cover_photo;
                                                                    } else {
                                                                        if($profile_picture_path) {
                                                                            if(file_exists($profile_picture_path)) {
                                                                                unlink($profile_picture_path);
                                                                            }
                                                                        }
                                                                        $message = "Cover photo could not be uploaded";
                                                                    }
                                                                } else {
                                                                    if($profile_picture_path) {
                                                                        if(file_exists($profile_picture_path)) {
                                                                            unlink($profile_picture_path);
                                                                        }
                                                                    }
                                                                    $message = "Cover photo image size too large!";
                                                                }
                                                            } else {
                                                                if($profile_picture_path) {
                                                                    if(file_exists($profile_picture_path)) {
                                                                        unlink($profile_picture_path);
                                                                    }
                                                                }
                                                                $message = "Cover photo should be JPG, JPEG or PNG";
                                                            }
                                                        }
                                                    }
                                                    if($message == FALSE) {
                                                        try {
                                                            $conn->begin_transaction();
                                                            $sql = "UPDATE users SET phone = ?, bio = ?, town_id = ?, profile_picture = ?, cover_photo = ?, username = ?, username_changed = ? WHERE user_id = ?";
                                                            $stmt = $conn->prepare($sql);
                                                            $stmt->bind_param("isissssi", $phone, $bio, $town_id, $profile_picture, $cover_photo, $form_username, $username_changed, $user_id);
                                                            $stmt->execute();
                                                            $stmt->close();
                                                            // Delete cart items if seller and buyer in same town
                                                            $sql = "SELECT ci.id AS item_id FROM cart_items ci
                                                            JOIN listings l ON ci.listing_id = l.listing_id
                                                            JOIN users u ON l.seller_id = u.user_id WHERE ci.user_id = ? AND u.town_id = ?";
                                                            $stmt = $conn->prepare($sql);
                                                            $stmt->bind_param("ii", $user_id, $my_town_id);
                                                            $stmt->execute();
                                                            $result = $stmt->get_result();
                                                            $stmt->close();
                                                            if($result->num_rows > 0) {
                                                                while ($row = $result->fetch_assoc()) {
                                                                    $item_id = $row["item_id"];
                                                                    $sql = "DELETE FROM cart_items WHERE id = ?";
                                                                    $stmt = $conn->prepare($sql);
                                                                    $stmt->bind_param("i", $item_id);
                                                                    $stmt->execute();
                                                                    $stmt->close();
                                                                }
                                                            }
                                                            $conn->commit();
                                                            $conn->close();
                                                            $_SESSION["csrf_token"] = NULL;
                                                            session_regenerate_id(true);
                                                            header('Location: ../');
                                                            if($cover_photo_path) {
                                                                if($old_cover_photo !== "default_cover_photo.jpg") {
                                                                    if(file_exists('../../assets/images/cover_photos/' . $old_cover_photo)) {
                                                                        unlink('../../assets/images/cover_photos/' . $old_cover_photo);
                                                                    }
                                                                }
                                                            }
                                                            if($profile_picture_path) {
                                                                if($old_profile_picture !== "default_profile_picture.jpg") {
                                                                    if(file_exists('../../assets/images/profile_pictures/' . $old_profile_picture)) {
                                                                        unlink('../../assets/images/profile_pictures/' .  $old_profile_picture);
                                                                    }
                                                                }
                                                            }
                                                            exit();
                                                        } catch (Exception $e) {
                                                            $conn->rollback();
                                                            error_log($e->getMessage());
                                                            if($profile_picture_path) {
                                                                if(file_exists($profile_picture_path)) {
                                                                    unlink($profile_picture_path);
                                                                }
                                                            }
                                                            if($cover_photo_path) {
                                                                if(file_exists($cover_photo_path)) {
                                                                    unlink($cover_photo_path);
                                                                }
                                                            }
                                                            $message = "Sorry something went wrong. Please try again";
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
    <meta name="Description" content="Edit or update account information">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/main.css">
    <script src="../../assets/javascript/sidebar.js"></script>
    <script src="../../assets/javascript/page_loader.js"></script>
    <script src="../../assets/javascript/edit_profile.js"></script>
    <title><?php echo $brand_name; ?> | Edit Personnal Information</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="form-container">
                <div class="form-title">Edit Profile</div>
                
                <form method="post" autocomplete="off" enctype="multipart/form-data">
                    <div class="form-group long-field">
                        <label for="username">Username or Business name:</label>
                        <input type="text" maxlength="150" id="username" value="<?php echo htmlspecialchars($form_username); ?>" name="username" placeholder="Name to display your on listings" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="number" id="phone" value="0<?php echo htmlspecialchars($phone); ?>" name="phone" placeholder="260 / 07XX" required>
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
                    <div class="form-group">
                        <label for="bio">Bio:</label>
                        <textarea id="bio" maxlength="300" name="bio" placeholder="About your business..."><?php echo htmlspecialchars($bio); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Profile picture (optional):</label>
                        <div class="image-upload-section">
                            <div class="preview-grid" id="profile_preview_grid"></div>
                            <label for="profile_image_upload" class="upload-dropzone" id="profile_dropzone">
                                <i class="ri-image-add-line"></i>
                                <span>Select Profile Picture</span>
                            </label>
                            <input type="file" id="profile_image_upload" name="profile_picture" accept="image/*">
                        </div>
                        <br>
                        <label>Cover photo (optional):</label>
                        <div class="image-upload-section">
                            <div class="preview-grid" id="cover_preview_grid"></div>
                            <label for="cover_image_upload" class="upload-dropzone" id="cover_dropzone">
                                <i class="ri-image-add-line"></i>
                                <span>Select Cover Photo</span>
                            </label>
                            <input type="file" id="cover_image_upload" name="cover_photo" accept="image/*">
                        </div>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <p class="error" id="error"><?php echo $message; ?></p>
                    <br>
                    <div class="submit">
                        <button type="submit" class="submit-button" name="update">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>
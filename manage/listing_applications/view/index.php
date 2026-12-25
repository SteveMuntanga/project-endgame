<?php
    if (file_exists('../../../assets/php_includes/config.php') && file_exists('../../../assets/php_includes/admin_module.php')) {
        require_once '../../../assets/php_includes/config.php';
        require_once '../../../assets/php_includes/admin_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(!isset($_SESSION["user_id"])) {
        header('Location: ../../../login/');
        $conn->close();
        exit();
    }

    if(!isset($_SESSION["admin_id"])) {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }

    if($user_role !== "Admin") {
        header('Location: ../../');
        $conn->close();
        exit();
    }

    if(isset($_GET["id"])) {
        $listing_application_id = $_GET["id"];
        if(containsOnlyNumbers($listing_application_id) == FALSE) {
            header('Location: ../../');
            $conn->close();
            exit();
        }
    } else {
        header('Location: ../../');
        $conn->close();
        exit();
    }
    $sql = "SELECT u.profile_picture, u.cover_photo, u.first_name, u.last_name, u.username, u.phone, u.email, t.town_name, l.date_created, l.fb_listing_link, l.ig_link
    FROM listing_applications l
    JOIN users u ON u.user_id = l.user_id
    JOIN towns t ON u.town_id = t.id
    WHERE l.id = ? AND l.declined = ? AND u.listing_eligible = ?";
    $stmt = $conn->prepare($sql);
    $listing_eligible = $application_declined = FALSE;
    $stmt->bind_param("iii", $listing_application_id, $application_declined, $listing_eligible);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $profile_picture = $row["profile_picture"];
            $cover_photo = $row["cover_photo"];
            $first_name = $row["first_name"];
            $last_name = $row["last_name"];
            $user_username = $row["username"];
            $phone = $row["phone"];
            $email = $row["email"];
            $town_name = $row["town_name"];
            $date_created = $row["date_created"];
            $fb_listing_link = $row["fb_listing_link"];
            $ig_link = $row["ig_link"];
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
    <link rel="icon" href="../../../assets/images/favicon.png">
    <link rel="stylesheet" href="../../../assets/css/main.css">
    <link rel="stylesheet" href="../../../assets/css/admin_dashboard.css">
    <link rel="stylesheet" href="../../../assets/css/view_listing_application.css">
    <script src="../../../assets/javascript/page_loader.js"></script>
    <title></title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <!-- Main Content -->
    <main class="main-content">
        <div class="sections-stack">
            <section class="card">
                <img src="../../../assets/images/cover_photos/<?php echo htmlspecialchars($cover_photo); ?>" class="cover-photo">
                <img src="../../../assets/images/profile_pictures/<?php echo htmlspecialchars($profile_picture); ?>" class="profile-picture">
                <div class="card-content">
                    <h2><?php echo htmlspecialchars($user_username); ?></h2>
                    <div class="real-names">(<?php echo htmlspecialchars($first_name); ?> <?php echo htmlspecialchars($last_name); ?>)</div>
                    <div class="town-name"><i class="ri-map-pin-2-fill"></i> <?php echo htmlspecialchars($town_name); ?></div>
                    <div class="phone">0<?php echo htmlspecialchars($phone); ?></div>
                    <div class="email"><?php echo htmlspecialchars($email); ?></div>
                    <div class="links">
                        <a href="<?php echo htmlspecialchars($fb_listing_link); ?>" target="_blank" rel="noopener noreferrer" title="Facebook Marketplace listing"><i class="ri-facebook-circle-fill"></i></a>
                        <a href="<?php echo htmlspecialchars($ig_link); ?>" target="_blank" rel="noopener noreferrer" title="Instagram profile"><i class="ri-instagram-line"></i></a>
                    </div>
                    <br>
                    <a href="../approve/?id=<?php echo $listing_application_id; ?>" class="btn btn-primary">Approve</a>
                    <a href="../approve_and_verify/?id=<?php echo $listing_application_id; ?>" class="btn btn-primary">Approve & Verify</a>
                    <a href="../decline/?id=<?php echo $listing_application_id; ?>" class="btn btn-danger">Decline</a>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
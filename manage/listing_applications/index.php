<?php
    if (file_exists('../../assets/php_includes/config.php') && file_exists('../../assets/php_includes/admin_module.php')) {
        require_once '../../assets/php_includes/config.php';
        require_once '../../assets/php_includes/admin_module.php';
    } else {
        exit('Sorry, something went wrong');
    }

    if(!isset($_SESSION["user_id"])) {
        header('Location: ../../login/');
        $conn->close();
        exit();
    }

    if(!isset($_SESSION["admin_id"])) {
        header('Location: ../login/');
        $conn->close();
        exit();
    }

    if($user_role !== "Admin") {
        header('Location: ../');
        $conn->close();
        exit();
    }

    $listing_eligible = $application_declined = FALSE;
    $sql = "SELECT id FROM listing_applications l JOIN users u ON l.user_id = u.user_id 
    WHERE u.listing_eligible = ? AND l.declined = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $listing_eligible, $application_declined);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows == 0) {
        header('Location: ../');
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
    <link rel="stylesheet" href="../../assets/css/admin_dashboard.css">
    <script src="../../assets/javascript/page_loader.js"></script>
    <title></title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <!-- Main Content -->
    <main class="main-content">
        <header class="top-bar">
            <a href="../"><h1>Admin<span>Panel</span></h1></a>
            <span class="last-login">Last login: <?php echo $last_login; ?></span>
        </header>
        <div class="sections-stack">
            <?php
            $sql = "SELECT listing_applications.id, profile_picture, username, town_name, listing_applications.date_created
            FROM listing_applications
            JOIN users ON users.user_id = listing_applications.user_id
            JOIN towns ON users.town_id = towns.id
            WHERE listing_eligible = ? AND declined = ? ORDER BY users.date_created DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $listing_eligible, $application_declined);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                ?>
            <section id="verify-users-section" class="card">
                <div class="card-header">
                    <h2>Listing Permission</h2>
                    <div class="header-controls">
                    </div>
                </div>
                <div class="item-list">
                <?php
                while ($row = $result->fetch_assoc()) {
                    $application_id = $row["id"];
                    $profile_picture = $row["profile_picture"];
                    $user_username = $row["username"];
                    $town_name = $row["town_name"];
                    $date_created = $row["date_created"];
                    ?>
                    <div class="list-row">
                        <img src="../../assets/images/profile_pictures/<?php echo $profile_picture; ?>" alt="Kasawa Technologies">
                        <div class="item-info">
                            <span class="item-title"><?php echo htmlspecialchars($user_username); ?></span>
                            <span class="item-meta"><?php echo htmlspecialchars($town_name); ?> • <?php echo time_ago($date_created, $datetimenow); ?></span>
                        </div>
                        <a href="view/?id=<?php echo $application_id; ?>" class="btn btn-primary">View</a>
                    </div>
            <?php } } ?>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
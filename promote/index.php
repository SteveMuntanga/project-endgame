<?php
    if(file_exists('../assets/php_includes/config.php')) {
        require_once '../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    if($logged_in) {
        if(isset($_GET["item"])) {
            $listing_id = $_GET["item"];
            if(containsOnlyLettersAndNumbers($listing_id)) {
                $sql = "SELECT profile_id, product_name, delivery_fee, price FROM listings JOIN users ON listings.seller_id = users.user_id WHERE listing_id = ? AND seller_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $listing_id, $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    if(!isset($_SESSION["csrf_token"])) {
                        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    }
                    $row = $result->fetch_assoc();
                    $profile_id = $row["profile_id"];
                    $product_name = $row["product_name"];
                    $delivery_fee = $row["delivery_fee"];
                    $price = $row["price"];

                    $sql = "SELECT image_name FROM listing_pics WHERE listing_id = ? ORDER BY image_order ASC LIMIT 1";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $listing_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                        $image_name = $row["image_name"];
                    }

                    $sql = "SELECT id FROM sponsored WHERE listing_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $listing_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    if($result->num_rows > 0) {
                        header('Location: ../');
                        $conn->close();
                        exit();
                    }

                    define("DAILY_PROMOTION_FEE", (int) $_ENV['DAILY_PROMOTION_FEE']);
                    $number_of_days = 14;

                    if(isset($_POST["promote"])) {
                        if (isset($_POST["csrf_token"]) && $_POST["csrf_token"] === $_SESSION["csrf_token"]) {
                            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                            $date = $_POST["end_date"];
                            $listing = $_POST["listing_id"];
                            if($listing !== $listing_id) {
                                header('Location: ../');
                                $conn->close();
                                exit();
                            }
                            if(empty($date)) {
                                $message = "Please select date when the campaign should end";
                            } else { 
                                $datefied = explode("-", $date);
                                if(count($datefied) !== 3) {
                                    $message = "Sorry something went wrong";
                                } else {
                                    $day = $datefied[2];
                                    $month = $datefied[1];
                                    $year = $datefied[0];
                                    if(checkdate($month, $day, $year) == FALSE) {
                                        $message = "Please select a valid date when the campaign should end";
                                    } else {
                                        $end_datetime = $year . "-" . $month . "-" . $day . " " . date("H:i:s");
                                        $date_end = DateTime::CreateFromFormat('Y-m-d H:i:s', $end_datetime);
                                        $date_now = DateTime::CreateFromFormat('Y-m-d H:i:s', $datetimenow);
                                        if ($date_now->getTimestamp() > $date_end->getTimestamp()) {
                                            $message = "The date you selected as the end date is in the past. Please enter valid end date";
                                        } else {
                                            $end_date = "{$year}-{$month}-{$day}";
                                            $number_of_days = $date_now->diff($date_end)->days;
                                            if($_ENV["PAYMENTS_ENABLED"] === "OFF") {
                                                $message = "Payment system is currently disabled. Please try again later";
                                            } else {
                                                // payment system here
                                                try {
                                                    $conn->begin_transaction();
                                                    $sql = "INSERT INTO sponsored (listing_id, end_date) VALUES (?, ?)";
                                                    $stmt = $conn->prepare($sql);
                                                    $stmt->bind_param("ss", $listing_id, $end_datetime);
                                                    $stmt->execute();
                                                    $conn->commit();
                                                    $stmt->close();
                                                    $_SESSION["csrf_token"] = NULL;
                                                    header('Location: ../view?item=' . $listing_id);
                                                    $conn->close();
                                                    exit();
                                                } catch (Exception $e) {
                                                    $conn->close();
                                                    error_log($e->getMessage());
                                                    $message = "Sorry, something went wrong. Please try again";
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    $end_date = (new DateTime($datetimenow))->modify("+{$number_of_days} days")->format('Y-m-d');
                    $promotion_cost = $number_of_days * DAILY_PROMOTION_FEE;
                } else {
                    header('Location: ../');
                    $conn->close();
                    exit();
                } 
            } else {
                header('Location: ../');
                $conn->close();
                exit();
            }
        } else {
            header('Location: ../');
            $conn->close();
            exit();
        }
    } else {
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
    <meta name="Description" content="Promote listing at affordable prices">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="../assets/images/favicon.png">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/promote.css">
    <link rel="stylesheet" href="../assets/css/checkout.css">
    <script src="../assets/javascript/sidebar.js"></script>
    <script src="../assets/javascript/page_loader.js"></script>
    <title><?php echo $brand_name; ?> | Promote Listing</title>
</head>
<body>
    <div class="page-loader" id="page-loader"></div>
    <main>
        <?php include_once '../assets/php_includes/nav.php'; ?>
        <div class="page-content">
            <div class="form-container">
                <div class="form-wrapper">
                    <div class="form-title">Promote Listing</div>
                    <div class="product-card">
                        <div class="listing-image-container">
                            <img src="../assets/images/marketplace/<?php echo $profile_id; ?>/<?php echo $listing_id; ?>/<?php echo $image_name; ?>" alt="Product Preview" class="product-thumb">
                        </div>
                        <div class="product-info">
                            <span>Selected:</span>
                            <h3><?php echo htmlspecialchars($product_name); ?></h3>
                            <div>K <?php echo calculate_total($price, $delivery_fee, $percentage_commision); ?></div>
                        </div>
                    </div>

                    <form id="promote-form" method="POST" action="?item=<?php echo $listing_id; ?>">
                        <input type="hidden" name="listing_id" value="<?php echo $listing_id; ?>">
                        <div class="form-group">
                            <label for="end-date">Promotion end date (Min. 3 days):</label>
                            <input type="date" id="end-date" value="<?php echo htmlspecialchars($end_date); ?>" name="end_date" required>
                            <p>Promotion runs from today until selected date.</p>
                        </div>
                        <div class="calculations">
                            <p class="cost-calculation"><span id="number-of-days"><?php echo $number_of_days; ?></span>days x K<?php echo DAILY_PROMOTION_FEE; ?>/day =</p>
                            <h2>ZMW <span id="final-cost"><?php echo number_format($promotion_cost); ?></span>.00</h2>
                        </div>
                        <p class="error" id="error"><?php echo $message; ?></p>
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"] ?>">
                        <button type="submit" class="submit-button" name="promote">Make Payment</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
    <script nonce="<?php echo $nonce; ?>">
        document.addEventListener('DOMContentLoaded', function() {
            const costPerDay = <?php echo DAILY_PROMOTION_FEE; ?>;
            const minDuration = 3;

            const endDateInput = document.getElementById('end-date');
            const durationDaysSpan = document.getElementById('number-of-days');
            const totalCostSpan = document.getElementById('final-cost');
            const promotionForm = document.getElementById('promote-form');
            const errorBox = document.getElementById('error');

            // Get today's date in local time
            function getLocalDate(date) {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');

                return `${year}-${month}-${day}`;
            }

            // Set minimum promotion duration
            const minDate = new Date();
            minDate.setHours(0, 0, 0, 0);
            minDate.setDate(minDate.getDate() + minDuration);

            endDateInput.min = getLocalDate(minDate);

            // Calculate campaign cost
            function calculateCampaignCost() {
                if (!endDateInput.value) {
                    durationDaysSpan.textContent = '0';
                    totalCostSpan.textContent = '0';
                    return 0;
                }

                const today = new Date();
                today.setHours(0, 0, 0, 0);

                const selectedDate = new Date(endDateInput.value + 'T00:00:00');

                const diffTime = selectedDate - today;
                const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24));

                durationDaysSpan.textContent = diffDays;

                if (diffDays < minDuration) {
                    totalCostSpan.textContent = '0';
                    return diffDays;
                }

                const totalCost = diffDays * costPerDay;

                totalCostSpan.textContent = totalCost;

                return diffDays;
            }

            // Listen for date changes
            endDateInput.addEventListener('change', function() {
                errorBox.textContent = '';
                calculateCampaignCost();
            });

            // Validate before submitting
            promotionForm.addEventListener('submit', function(e) {
                const days = calculateCampaignCost();

                if (days < minDuration) {
                    e.preventDefault();
                    errorBox.textContent = 'Promotion duration must be at least 3 days.';
                    endDateInput.focus();
                } else {
                    errorBox.textContent = '';
                }
            });

            // Initial calculation
            calculateCampaignCost();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
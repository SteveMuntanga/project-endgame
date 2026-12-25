<?php

require __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

// Load .env variables
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Access environment variables
$brand_name = htmlspecialchars($_ENV["APP_NAME"]);
$servername = $_ENV['DB_SERVER'];
$username = $_ENV['DB_USERNAME'];
$password = $_ENV['DB_PASSWORD'];
$database = $_ENV['DB_DATABASE'];
$percentage_commision = (int) $_ENV['PERCENTAGE_COMMISSION'];
$regular_before_sponsored = (int) $_ENV['REGULAR_BEFORE_SPONSORED'];
$sponsored_per_page = (int) $_ENV['SPONSORED_PER_PAGE'];

$homepage = "http://192.168.43.122/projects/project-endgame/";
$listings_per_page = ($regular_before_sponsored * $sponsored_per_page) + $sponsored_per_page;
$my_town_id = 0;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

session_start();

$nonce = base64_encode(random_bytes(16)); // Generates a 16-byte random nonce
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; connect-src 'self'; style-src 'self' 'nonce-$nonce' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'nonce-$nonce'; worker-src 'self' blob:; form-action 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none';");// upgrade-insecure-requests;");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Content-Type: text/html; charset=UTF-8");
//header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
header("Permissions-Policy: microphone=(), camera=()");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Create connection
$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    error_log($conn->connect_error);
    exit("Sorry, we are experiencing technical difficulties. Please try again later.");
}
$logged_in = $message = false;
$datetimenow = date("Y-m-d H:i:s"); //current datetime
$q = "Laptop"; // text to appear in search box

/*  ORDER STATUSES
    - Every item is an order, no bulk orders
*/
$order_awaiting_payment = "Awaiting Payment";   // buyer hasn't paid for the item
$order_awaiting_seller = "Awaiting Seller"; // Buyer paid, waiting for seller to take action
$order_in_transit = "In Transit";   // Item is in transit
$order_awaiting_settlement = "Awaiting Settlement"; // Item delivered, seller needs payment
$order_fulfilled = "Order Fulfilled";   // order completed
$order_automatically_cancelled = "Automatically Cancelled"; // Order has been cancelled by system because seller did nothing about order, buyer needs refund

// Check if session variables are set and valid
if (isset($_SESSION['user_id'])) {
    $user_id = (int) $_SESSION['user_id'];
    if(containsOnlyLettersAndNumbers($user_id) == FALSE) {
        $conn->close();
        error_log("Invalid user id. Session File tempered with, now corrupt. Consider deleting all session files");
        session_destroy();
        exit("Sorry, something went wrong");
    }
    // Check if session is valid
    $sql = "SELECT user_id FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows === 1) {
        $logged_in = true;
        // Get user town_id
        $sql = "SELECT town_id FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $my_town_id = $row["town_id"];
        }
        if (!isset($_SESSION['SESSION_CREATED'])) {
            $_SESSION['SESSION_CREATED'] = time();
        } else {
            // Regenerate session ID every 20 minutes
            if (time() - $_SESSION['SESSION_CREATED'] > 1200) {
                session_regenerate_id(true);
                $_SESSION['SESSION_CREATED'] = time();
            }
        }
    } else {
        // delete session
        session_unset();
        session_destroy();
    }
}

function compress_image(string $source, string $destination, int $img_size, string $ext): bool {
    $max_dim = 1080;
    $max_pixels = 40000000; // ~40MP, guards against memory exhaustion

    // Under 1MB: no compression, just hand back the file as it is
    if ($img_size < 1024 * 1024) {
        return copy($source, $destination);
    }

    $info = getimagesize($source);
    if ($info === false || $info[0] * $info[1] > $max_pixels) {
        return false;
    }

    $is_png = $info[2] === IMAGETYPE_PNG;
    $image = $is_png ? imagecreatefrompng($source) : imagecreatefromjpeg($source);
    if (!$image) {
        return false;
    }

    // Resize only if a dimension is larger than the cap
    $w = imagesx($image);
    $h = imagesy($image);
    if ($w > $max_dim || $h > $max_dim) {
        $new_w = ($w >= $h) ? $max_dim : (int) ceil($w * $max_dim / $h);
        $new_h = ($w >= $h) ? (int) ceil($h * $max_dim / $w) : $max_dim;
        $image = imagescale($image, $new_w, $new_h);
        if (!$image) {
            return false;
        }
    }

    if ($is_png) {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        return imagepng($image, $destination, 7);
    }

    return imagejpeg($image, $destination, 75);
}

function reformat($number) {
    if(containsOnlyNumbers($number)) {
        if($number < 1000) {
            return $number;
        }

        $units = [
            1000 => "K",
            1000000 => "M",
            1000000000 => "B"
        ];

        foreach($units as $value => $unit) {
            if($number < $value * 1000) {
                $formatted = round($number / $value, 1);

                return rtrim(rtrim(number_format($formatted, 1), "0"), ".") . $unit;
            }
        }

        return "999B+";
    }
    return 0;
}

// deletes a folder and everything inside it
function rm_dir($dir) {
    if(!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    foreach($items as $item) {
        if($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if(is_dir($path)) {
            rm_dir($path);
        } else if(!unlink($path)) {
            error_log("Failed to delete file: " . $path);
        }
    }
    if(!rmdir($dir)) {
        error_log("Failed to delete folder: " . $dir);
    }
}

function time_ago($date_created, $datetimenow) {

    $created = strtotime($date_created);
    $now = strtotime($datetimenow);

    $difference = $now - $created;

    if ($difference < 0) {
        $difference = 0;
    }

    if ($difference < 5) {
        return "Just now";
    } elseif ($difference < 60) {
        return $difference . "s";
    } elseif ($difference < 3600) {
        return floor($difference / 60) . "m";
    } elseif ($difference < 86400) {
        return floor($difference / 3600) . "h";
    } elseif ($difference < 604800) {
        return floor($difference / 86400) . "d";
    } elseif ($difference < 2592000) {
        return floor($difference / 604800) . "w";
    } elseif ($difference < 31536000) {
        return floor($difference / 2592000) . "mo";
    } else {
        return floor($difference / 31536000) . "yr";
    }
}

function calculate_total(int $price, int $delivery_fee, int $percentage_commision): string {
    $commission = ($price + $delivery_fee) * ($percentage_commision / 100);
    return number_format(ceil($price + $commission + $delivery_fee));
}

function containsOnlyNumbers($string) {
    if(empty($string)) {
        return false;
    }
    if(preg_match('/^\d+$/', $string)) {
        $string = (int) $string;
        if($string > 0) {
            return true;
        }
    }
    return false;
}
function hasNumber($string) {
    return (bool) preg_match('/\d/', $string);
}
function hasLetter($string) {
    return (bool) preg_match('/[a-zA-Z]/', $string);
}
function containsOnlyLetters($string) {
    return (bool) preg_match('/^[a-zA-Z]*$/', $string);
}
function containsOnlyLettersAndNumbers($string) {
    return (bool) preg_match('/^[a-zA-Z0-9]*$/', $string);
}
function containsOnlyLettersAndSpaces($string) {
    return (bool) preg_match('/^[a-zA-Z\s]+$/', $string);
}
function containsOnlyLettersNumbersAndSpaces($string) {
    return (bool) preg_match('/^[a-zA-Z0-9\s]+$/', $string);
}
function containsOnlyLettersNumbersCommasAndSpaces($string) {
    return (bool) preg_match('/^[a-zA-Z0-9 ,]*$/', $string);
}
function containsOnlyLettersNumbersCommasFullstopsAndSpaces($string) {
    return (bool) preg_match('/^[a-zA-Z0-9 ,.\s]*$/', $string);
}
function containsSameCharacter($string) {
    if(empty(trim($string))) {
        return false;
    }
    $firstChar = $string[0];
    for ($i = 1; $i < strlen($string); $i++) {
        if ($string[$i] != $firstChar) {
            return false;
        }
    }
    return true;
}
function clearExtraSpaces($string) {
    return preg_replace('/\s+/', ' ', $string);
}

// Delete expired promotions and cancel unattended orders
try {
    $conn->begin_transaction();
    $stmt = $conn->prepare("DELETE FROM sponsored WHERE end_date < ?");
    $stmt->bind_param("s", $datetimenow);
    $stmt->execute();
    $stmt->close();
    $conn->commit();
    $order_awaiting_seller = "Awaiting Seller";
    $status_cancelled = "Automatically Cancelled";
    $cutoff_datetime = date("Y-m-d H:i:s", strtotime("-3 days"));
    $sql = "UPDATE orders SET order_status = ? WHERE order_status = ? AND date_created < ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $status_cancelled, $order_awaiting_seller, $cutoff_datetime);
    $stmt->execute();
    $stmt->close();
} catch (Exception $e) {
    $conn->rollback();
    error_log($e->getMessage());
}
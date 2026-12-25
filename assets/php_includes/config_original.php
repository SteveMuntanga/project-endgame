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
$fb_link = $_ENV["FB"];
$wa_link = $_ENV["WA"];
$yt_link = $_ENV["YT"];

$homepage = "https://www." . ini_get("session.cookie_domain") . "/";
$logo_text = $brand_name . " Pro";
$yt_channel = $brand_name . " TV";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

session_start();

$nonce = base64_encode(random_bytes(16)); // Generates a 16-byte random nonce
header("Content-Security-Policy: default-src 'self'; connect-src 'self'; media-src 'self' blob:; style-src 'self' 'nonce-$nonce' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'nonce-$nonce' https://cdn.jsdelivr.net/npm/hls.js@1; worker-src 'self' blob:; form-action 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; upgrade-insecure-requests;");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Content-Type: text/html; charset=UTF-8");
header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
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
// Check if session variables are set and valid
if (isset($_SESSION['user_id'])) {
    $active_user_id = $_SESSION['user_id'];
    if(containsOnlyLettersAndNumbers($active_user_id) == FALSE) {
        $conn->close();
        error_log("Invalid user id. Session File tempered with, now corrupt. Consider deleting all session files");
        session_destroy();
        exit("Sorry, something went wrong");
    }
    if (isset($_SESSION['artist_id'])) {
        $my_username = $_SESSION['username'];
        if((containsOnlyNumbers($_SESSION['artist_id']) == FALSE) || empty($my_username)) {
            $conn->close();
            error_log("Artist id or name. Session File tempered with, now corrupt. Consider deleting all session files");
            exit("Sorry, something went wrong");
        }
        $stmt = $conn->prepare("SELECT id FROM banned WHERE user_id = ?");
        $stmt->bind_param("s", $active_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        if($result->num_rows > 0) {
            unset($_SESSION['artist_id']);
            unset($_SESSION['username']);
        }
        $my_username = htmlspecialchars($my_username);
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
    // Update number of TV viewers when user leaves TV
    if(isset($_SESSION["viewer_id"])) {
        $current_path = htmlentities($_SERVER['PHP_SELF']);
        $viewer_id = $_SESSION["viewer_id"];
        if($current_path !== "/tv/index.php" && $current_path !== "/api/handler332.php" && $current_path !== "/api/handler325.php") {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("DELETE FROM tv_viewers WHERE user_id = ?");
                $stmt->bind_param("s", $active_user_id);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
            } catch (Exception $e) {
                error_log($e->getMessage());
                $conn->rollback();
            }
            unset($_SESSION["music_segment"]);
            unset($_SESSION["music_drive"]);
            unset($_SESSION["music_folder"]);
            unset($_SESSION["segment_number"]);
            unset($_SESSION["drive"]);
            unset($_SESSION["folder"]);
            unset($_SESSION["viewer_id"]);
        }
    }
}

//function to compress image
function compress_image($file_name, $compress_image, $img_size, $imageFileType) {
    if($img_size > 1 * 1024 * 1024) {
        list($width, $height) = getimagesize($file_name);
        if($width > 1080 || $height > 1080) {
            if($width > $height) {
                $newwidth = 1080;
                $newheight = ceil(($height * $newwidth) / $width);
            } else {
                $newheight = 1080;
                $newwidth = ceil(($newheight * $width) / $height);
            }
            if ($imageFileType == 'jpeg' || $imageFileType == 'jpg') {
                $file_name = imagecreatefromjpeg($file_name);
            } else {
                $file_name = imagecreatefrompng($file_name);
            }
            $file_name = imagescale($file_name, $newwidth, $newheight);
            if ($imageFileType == 'jpeg' || $imageFileType == 'jpg') {
                imagejpeg($file_name, $compress_image);
            } else {
                imagejpeg($file_name, $compress_image);
            }
        } else {
            if ($imageFileType == 'jpeg' || $imageFileType == 'jpg') {
                $file_name = imagecreatefromjpeg($file_name);
                imagejpeg($file_name, $compress_image, 50);
            } else {
                $file_name = imagecreatefrompng($file_name);
                imagejpeg($file_name, $compress_image, 7);
            }
        }
        return $compress_image;
    } else {
        return false;
    }
}
function obfuscate_email($email) {
    $chopped_email = explode("@", $email);
    $first_part = $chopped_email[0];
    $last_part = $chopped_email[1];
    $last_part = str_replace(".", "", $last_part);
    $last_part = strrev($last_part);
    $chopped_email = $first_part . $last_part;
    $length = strlen($chopped_email);
    $half_length = floor($length / 2);
    if ($length % 2 !== 0) {
        $half_length++;
    }
    $first_part = substr($chopped_email, 0, $half_length);
    $last_part = substr($chopped_email, $half_length);
    $first_part = strrev($first_part);
    $chopped_email = $first_part . $last_part;
    return hash("sha256", $chopped_email);
}
function reformat($number) {
    if(containsOnlyNumbers($number)) {
        if($number < 1000) {
            return $number;
        }
        if($number < 1000000) {
            if($number % 1000 == 0) {
                $number = ($number / 1000) . "K";
                return $number;
            } else {
                $number =  round(($number / 1000), 1) . "K";
                return $number;
            }
        }
        if($number < 1000000000) {
            if($number % 1000000 == 0) {
                $number = ($number / 1000000) . "M";
                return $number;
            } else {
                $number =  round(($number / 1000000), 1) . "M";
                return $number;
            }
        }
        if($number < 1000000000000) {
            if($number % 1000000000 == 0) {
                $number = ($number / 1000000000) . "B";
                return $number;
            } else {
                $number =  round(($number / 1000000000), 1) . "B";
                return $number;
            }
        }
        return "9,999B+";
    }
    return 0;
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
function valid_genre($conn, $genre_id) {
    if(!containsOnlyNumbers($genre_id)) {
        return false;
    } else {
        try {
            $stmt = $conn->prepare("SELECT name FROM genres WHERE id = ?");
            $stmt->bind_param("i", $genre_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                return true;
            } else {
                return false;
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            return false;
        }
        return false;
    }
}
function cypher(int $number) {

    $cipher_keys = ["v", "r", "d", "o", "x", "n", "s", "m", "u", "h"];

    $cipher_key = $cipher_keys[rand(0, 9)];

    $string = strval($number);

    if($cipher_key === "v") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["S", "b", "y","X","c","j","P","k", "w", "C"], $string);
    }
    if($cipher_key === "r") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["l", "p", "a","g","t","c","z","d", "i", "u"], $string);
    }
    if($cipher_key === "d") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["i", "V", "z","T","S","j","m","x", "e", "B"], $string);
    }
    if($cipher_key === "o") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["b", "j", "g","F","k","q","e","X", "R", "y"], $string);
    }
    if($cipher_key === "x") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["C", "m", "J","L","z","j","G","B", "E", "w"], $string);
    }
    if($cipher_key === "n") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["A", "X", "P","c","j","z","D","w", "T", "b"], $string);
    }
    if($cipher_key === "s") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["w", "g", "c","Y","q","U","K","B", "W", "Q"], $string);
    }
    if($cipher_key === "m") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["G", "J", "Q","S","f","X","z","C", "A", "R"], $string);
    }
    if($cipher_key === "u") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["U", "z", "q","a","X","S","J","E", "k", "B"], $string);
    }
    if($cipher_key === "h") {
        $ciphered = str_replace(["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], ["X", "k", "c","V","P","y","q","b", "j", "L"], $string);
    }
    return $cipher_key . $ciphered;
}
function decipher($string) {

    if(containsOnlyLetters($string) === FALSE) {
        return false;
    }

    if(strlen($string) < 2) {
        return false;
    }

    $decipher_keys = ["v", "r", "d", "o", "x", "n", "s", "m", "u", "h"];
    if(in_array($string[0], $decipher_keys) === FALSE) {
        return false;
    }

    $decipher_key = $string[0];
    $string = str_replace($decipher_key, "", $string);

    if($decipher_key === "v") {
        $deciphered = str_replace(["S", "b", "y","X","c","j","P","k", "w", "C"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "r") {
        $deciphered = str_replace(["l", "p", "a","g","t","c","z","d", "i", "u"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "d") {
        $deciphered = str_replace(["i", "V", "z","T","S","j","m","x", "e", "B"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "o") {
        $deciphered = str_replace(["b", "j", "g","F","k","q","e","X", "R", "y"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "x") {
        $deciphered = str_replace(["C", "m", "J","L","z","j","G","B", "E", "w"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "n") {
        $deciphered = str_replace(["A", "X", "P","c","j","z","D","w", "T", "b"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "s") {
        $deciphered = str_replace(["w", "g", "c","Y","q","U","K","B", "W", "Q"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "m") {
        $deciphered = str_replace(["G", "J", "Q","S","f","X","z","C", "A", "R"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "u") {
        $deciphered = str_replace(["U", "z", "q","a","X","S","J","E", "k", "B"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if($decipher_key === "h") {
        $deciphered = str_replace(["X", "k", "c","V","P","y","q","b", "j", "L"], ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"], $string);
    }
    if(containsOnlyNumbers($deciphered)) {
        return $deciphered;
    } else {
        return false;
    }
}
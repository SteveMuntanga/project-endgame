<?php
// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Include PHPMailer source files
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

// Define the reusable mail function
function email_sent($receiver_email, $receiver_name, $email_subject, $html_body, $brand_name) {
    try {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host       = $_ENV["MAIL_HOST"];
        $mail->SMTPAuth   = true;
        $mail->Username   = $_ENV["MAIL_USERNAME"];
        $mail->Password   = $_ENV["MAIL_PASSWORD"];
        $mail->SMTPSecure = $_ENV["MAIL_ENCRYPTION"];
        $mail->Port       = $_ENV["MAIL_PORT"];

        $mail->setFrom($_ENV["MAIL_USERNAME"], $brand_name);
        $mail->addAddress($receiver_email, $receiver_name);

        $mail->isHTML(true);
        $mail->Subject = $email_subject;
        $mail->Body    = $html_body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($e->getMessage());
    }
    return false;
}
?>
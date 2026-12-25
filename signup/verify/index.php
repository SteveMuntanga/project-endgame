<?php
    if(file_exists('../../assets/php_includes/config.php')) {
        require_once '../../assets/php_includes/config.php';
    } else {
        exit('Sorry, something went wrong');
    }
    if(isset($_GET["token"]) === FALSE) {
        header('Location: ../../');
        $conn->close();
        exit();
    } else {
        $token = $_GET["token"];
            if(containsOnlyLettersAndNumbers($token) === FALSE) {
            header('Location: ../../');
            $conn->close();
            exit();
        } else {
            $sql = "SELECT id, first_name, last_name, username, phone, email, town_id, pwd FROM pending_users WHERE token = ? AND date_created >= NOW() - INTERVAL 8 MINUTE";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $pending_user_id = $row["id"];
                $first_name = $row["first_name"];
                $last_name = $row["last_name"];
                $username = $row["username"];
                $phone = $row["phone"];
                $email = $row["email"];
                $town_id = $row["town_id"];
                $password = $row["pwd"];

                $sql = "SELECT user_id FROM users WHERE email = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $stmt->close();
                if($result->num_rows > 0) {
                    header('Location: ../../');
                    $conn->close();
                    exit();
                } else {
                    $profile_id = random_int(1, 9) . $pending_user_id . random_int(1, 9) . time();
                    try {
                        $conn->begin_transaction();
                        $sql = "INSERT INTO users (profile_id, first_name, last_name, username, phone, email, town_id, pwd) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("isssisis", $profile_id, $first_name, $last_name, $username, $phone, $email, $town_id, $password);
                        $stmt->execute();
                        $stmt->close();
                        $sql = "DELETE FROM pending_users WHERE email = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        $stmt->close();
                        $conn->commit();
                        $sql = "SELECT user_id FROM users WHERE email = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $email);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stmt->close();
                        if($result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            $_SESSION["user_id"] = $row["user_id"];
                        }
                        header('Location: ../../');
                        $conn->close();
                        exit();
                    } catch (Exception $e) {
                        $conn->rollback();
                        error_log($e->getMessage());
                        header('Location: ../../');
                        $conn->close();
                        exit();
                    }
                }
            } else {
                header('Location: ../../');
                $conn->close();
                exit();
            }
        }
    }
?>
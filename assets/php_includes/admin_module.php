<?php
// Set management in to false 
$admin_or_moderator = $management_in = FALSE;
// first you must be logged in as normal user
if(isset($_SESSION["user_id"])) {

    // second, you must be one of admins/moderators
    $sql = "SELECT user_role, last_login FROM management WHERE user_id = ?";
    $datetime_5mins_ago = date("Y-m-d H:i:s", strtotime("-5 minutes", strtotime($datetimenow)));
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_role = $row["user_role"];
        $last_login = $row["last_login"];
        $last_login = date("H:i", strtotime($last_login));
        $admin_or_moderator = TRUE;
        // third, session data must be real
        if(isset($_SESSION["admin_id"])) {
            $admin_id = $_SESSION["admin_id"];
            // fourth, login must have happened not more than 5mins ago
            $sql = "SELECT id FROM management WHERE id = ? AND last_login >= ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $admin_id, $datetime_5mins_ago);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            if($result->num_rows > 0) {
                // set the second varable to true too
                $management_in = TRUE;
            } else {
                // session expired, log user out
                session_unset();
                session_destroy();
                return http_response_code(404);
                header('Location: ' . $homepage . 'login/');
                $conn->close();
                exit();
            }
        }
    } else {
        session_unset();
        session_destroy();
        return http_response_code(404);
        header('Location: ' . $homepage . 'login/');
        $conn->close();
        exit();
    }
} else {
    session_unset();
    session_destroy();
    header('Location: ' . $homepage . 'login/');
    $conn->close();
    exit();
}
/*

INSERT INTO management
(user_id, system_password) VALUES (
9, '$2y$12$0e2vBg7rJZJQgcwxTz6vEeAY1XwjJ1MzFrRRYXYdZFohgdaqMCP1C');
*/
?>
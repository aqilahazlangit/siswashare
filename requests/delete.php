<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_login();

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    $id    = (int)($_POST["id"] ?? 0);
    $user  = $_SESSION["user_id"];
    $admin = is_admin() ? 1 : 0;

    $sql = "DELETE FROM item_requests
            WHERE id = ? AND (user_id = ? OR ? = 1) AND status IN ('pending', 'rejected')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iii", $id, $user, $admin);
    mysqli_stmt_execute($stmt);

    $done = mysqli_stmt_affected_rows($stmt) == 1;
    $_SESSION["message"] = $done ? "Request deleted." : "This request could not be deleted.";
    $_SESSION["message_type"] = $done ? "success" : "danger";
}

header("Location: index.php");
exit;
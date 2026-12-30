<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";

if (empty($_SESSION["user_id"]))
{
    $_SESSION["message"]      = "Please log in as an administrator.";
    $_SESSION["message_type"] = "warning";
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || ($_SESSION["role"] ?? "") !== "admin")
{
    $_SESSION["message"]      = "Access denied.";
    $_SESSION["message_type"] = "danger";
    header("Location: ../items/index.php");
    exit;
}

$item_id = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT);
$status  = $_POST["status"] ?? "";
$allowed = array("available", "rejected", "pending", "reserved", "collected");

if (!$item_id || !in_array($status, $allowed, true))
{
    $_SESSION["message"]      = "Invalid item or status.";
    $_SESSION["message_type"] = "danger";
    header("Location: dashboard.php");
    exit;
}

try
{
    $stmt = mysqli_prepare($conn, "UPDATE items SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $item_id);

    if (mysqli_stmt_execute($stmt))
    {
        $_SESSION["message"]      = "Item status updated to " . ucfirst($status) . ".";
        $_SESSION["message_type"] = "success";
    }
    else
    {
        $_SESSION["message"]      = "Could not update item status.";
        $_SESSION["message_type"] = "danger";
    }
}
catch (Throwable $e)
{
    $_SESSION["message"]      = "Database error while updating item status.";
    $_SESSION["message_type"] = "danger";
}

header("Location: dashboard.php");
exit;
<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";

$redirect_target = (($_POST["redirect"] ?? "") === "dashboard")
    ? "../admin/dashboard.php"
    : "index.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($_SESSION["user_id"]))
{
    $_SESSION["message"]      = "Unauthorized request.";
    $_SESSION["message_type"] = "danger";
    header("Location: " . $redirect_target);
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$is_admin = (($_SESSION["role"] ?? "") === "admin");
$item_id  = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT);

if (!$item_id || $item_id < 1)
{
    $_SESSION["message"]      = "Invalid item ID.";
    $_SESSION["message_type"] = "danger";
    header("Location: " . $redirect_target);
    exit;
}

// Verify item exists and caller owns it (or is admin)
$stmt = mysqli_prepare($conn, "SELECT id, user_id, name FROM items WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $item_id);
mysqli_stmt_execute($stmt);
$item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$item)
{
    $_SESSION["message"]      = "Item not found.";
    $_SESSION["message_type"] = "danger";
    header("Location: " . $redirect_target);
    exit;
}

if (!$is_admin && (int)$item["user_id"] !== $user_id)
{
    $_SESSION["message"]      = "You do not have permission to delete this item.";
    $_SESSION["message_type"] = "danger";
    header("Location: " . $redirect_target);
    exit;
}

// Guard against foreign key constraint from item_requests(item_id)
$chk = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM item_requests WHERE item_id = ?");
mysqli_stmt_bind_param($chk, "i", $item_id);
mysqli_stmt_execute($chk);
$req_count = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))["cnt"] ?? 0);

if ($req_count > 0)
{
    $_SESSION["message"]      = "Cannot delete \"" . $item["name"] . "\" because it has " . $req_count . " student request(s). Set its status to Rejected or Collected instead.";
    $_SESSION["message_type"] = "warning";
    header("Location: " . $redirect_target);
    exit;
}

try
{
    if ($is_admin)
    {
        $del = mysqli_prepare($conn, "DELETE FROM items WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $item_id);
    }
    else
    {
        $del = mysqli_prepare($conn, "DELETE FROM items WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($del, "ii", $item_id, $user_id);
    }
    mysqli_stmt_execute($del);

    if (mysqli_stmt_affected_rows($del) > 0)
    {
        $_SESSION["message"]      = "Item \"" . $item["name"] . "\" deleted.";
        $_SESSION["message_type"] = "success";
    }
    else
    {
        $_SESSION["message"]      = "Item could not be deleted.";
        $_SESSION["message_type"] = "danger";
    }
}
catch (Throwable $e)
{
    $_SESSION["message"]      = "Database error while deleting the item.";
    $_SESSION["message_type"] = "danger";
}

header("Location: " . $redirect_target);
exit;
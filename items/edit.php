<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "validate.php";

if (empty($_SESSION["user_id"]))
{
    $_SESSION["message"]      = "Please log in to edit an item.";
    $_SESSION["message_type"] = "warning";
    header("Location: ../login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$is_admin = (($_SESSION["role"] ?? "") === "admin");
$item_id  = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$item_id || $item_id < 1)
{
    $_SESSION["message"]      = "Invalid item ID.";
    $_SESSION["message_type"] = "danger";
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM items WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $item_id);
mysqli_stmt_execute($stmt);
$item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$item)
{
    $_SESSION["message"]      = "Item not found.";
    $_SESSION["message_type"] = "danger";
    header("Location: index.php");
    exit;
}

if (!$is_admin && (int)$item["user_id"] !== $user_id)
{
    $_SESSION["message"]      = "You do not have permission to edit this item.";
    $_SESSION["message_type"] = "danger";
    header("Location: index.php");
    exit;
}

$categories      = get_categories($conn);
$points          = get_collection_points($conn, (int)$item["collection_point_id"]);
$original_expiry = $item["expiry_date"] ?? "";
$errors          = array();

$data = array(
    "name"                => $item["name"],
    "category_id"         => (string)$item["category_id"],
    "collection_point_id" => (string)$item["collection_point_id"],
    "item_condition"      => $item["item_condition"],
    "description"         => $item["description"] ?? "",
    "expiry_date"         => $original_expiry,
    "status"              => $item["status"],
);

if ($_SERVER["REQUEST_METHOD"] === "POST")
{
    $result = validate_item_input(
        $conn,
        $_POST,
        (int)$item["user_id"],
        $is_admin,
        $item_id,
        $item["status"],
        $original_expiry === "" ? null : $original_expiry
    );
    $data   = $result["data"];
    $errors = $result["errors"];

    if (count($errors) === 0)
    {
        $cat_id   = (int)$data["category_id"];
        $point_id = (int)$data["collection_point_id"];
        $expiry   = ($data["expiry_date"] === "") ? null : $data["expiry_date"];

        try
        {
            if ($is_admin)
            {
                $sql  = "UPDATE items
                         SET category_id = ?, collection_point_id = ?, name = ?, description = ?,
                             item_condition = ?, expiry_date = ?, status = ?
                         WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    "iisssssi",
                    $cat_id,
                    $point_id,
                    $data["name"],
                    $data["description"],
                    $data["item_condition"],
                    $expiry,
                    $data["status"],
                    $item_id
                );
            }
            else
            {
                $sql  = "UPDATE items
                         SET category_id = ?, collection_point_id = ?, name = ?, description = ?,
                             item_condition = ?, expiry_date = ?, status = ?
                         WHERE id = ? AND user_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    "iisssssii",
                    $cat_id,
                    $point_id,
                    $data["name"],
                    $data["description"],
                    $data["item_condition"],
                    $expiry,
                    $data["status"],
                    $item_id,
                    $user_id
                );
            }

            if (mysqli_stmt_execute($stmt))
            {
                $_SESSION["message"]      = "Item updated successfully.";
                $_SESSION["message_type"] = "success";
                header("Location: view.php?id=" . $item_id);
                exit;
            }
            $errors["save"] = "Could not update item. Please try again.";
        }
        catch (Throwable $e)
        {
            $errors["save"] = "Database error while updating the listing.";
        }
    }
}

$is_edit      = true;
$submit_label = "Save Changes";
$cancel_url   = "view.php?id=" . $item_id;

$base       = "../";
$page_title = "Edit Item";
require "../includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h3 mb-3">Edit Item</h1>
                <?php require "form.php"; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../js/item_form.js"></script>

<?php require "../includes/footer.php"; ?>
<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "validate.php";

if (empty($_SESSION["user_id"]))
{
    $_SESSION["message"]      = "Please log in to list an item.";
    $_SESSION["message_type"] = "warning";
    header("Location: ../login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$is_admin = (($_SESSION["role"] ?? "") === "admin");

$categories = get_categories($conn);
$points     = get_collection_points($conn);

$errors = array();
$data   = array(
    "name"                => "",
    "category_id"         => "",
    "collection_point_id" => "",
    "item_condition"      => "",
    "description"         => "",
    "expiry_date"         => "",
    "status"              => $is_admin ? "available" : "pending",
);

if ($_SERVER["REQUEST_METHOD"] === "POST")
{
    $result = validate_item_input($conn, $_POST, $user_id, $is_admin, null, "pending", null);
    $data   = $result["data"];
    $errors = $result["errors"];

    if (count($errors) === 0)
    {
        $cat_id   = (int)$data["category_id"];
        $point_id = (int)$data["collection_point_id"];
        $expiry   = ($data["expiry_date"] === "") ? null : $data["expiry_date"];

        try
        {
            $sql  = "INSERT INTO items
                     (user_id, category_id, collection_point_id, name, description, item_condition, expiry_date, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "iiisssss",
                $user_id,
                $cat_id,
                $point_id,
                $data["name"],
                $data["description"],
                $data["item_condition"],
                $expiry,
                $data["status"]
            );

            if (mysqli_stmt_execute($stmt))
            {
                $_SESSION["message"]      = $is_admin
                    ? "Item listing created successfully."
                    : "Item submitted! It is now pending admin approval.";
                $_SESSION["message_type"] = "success";
                header("Location: index.php");
                exit;
            }
            $errors["save"] = "Could not save item listing. Please try again.";
        }
        catch (Throwable $e)
        {
            $errors["save"] = "Database error while saving the listing.";
        }
    }
}

$is_edit         = false;
$original_expiry = null;
$submit_label    = "Post Item";
$cancel_url      = "index.php";

$base       = "../";
$page_title = "List an Item";
require "../includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h3 mb-3">List a New Item</h1>
                <?php require "form.php"; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../js/item_form.js"></script>

<?php require "../includes/footer.php"; ?>
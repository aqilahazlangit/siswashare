<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_login();

$id = (int)($_GET["id"] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT * FROM item_requests WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$request = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Which statuses can an admin choose next?
$next = array(
    "pending"  => array("approved", "rejected"),
    "approved" => array("collected", "rejected")
);

$allowed = $request && (is_admin()
    ? isset($next[$request["status"]])
    : $request["user_id"] == $_SESSION["user_id"] && $request["status"] == "pending");

if (!$allowed)
{
    http_response_code(403);
    die("You cannot edit this request.");
}

$error = "";
$message = $request["message"] ?? "";

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    if (is_admin())
    {
        $status = $_POST["status"] ?? "";

        // Only one student can have the same item
        $sql = "SELECT id FROM item_requests
                WHERE item_id = ? AND id <> ? AND status IN ('approved', 'collected')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $request["item_id"], $id);
        mysqli_stmt_execute($stmt);
        $taken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;

        if (!in_array($status, $next[$request["status"]]))
        {
            $error = "Choose a status.";
        }
        elseif ($taken && $status != "rejected")
        {
            $error = "This item has already been given to another student.";
        }
        else
        {
            $stmt = mysqli_prepare($conn, "UPDATE item_requests SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $status, $id);
            mysqli_stmt_execute($stmt);

            // Keep the item's status in step with the request
            $item_status = "";
            if ($status == "approved") $item_status = "reserved";
            if ($status == "collected") $item_status = "collected";
            if ($status == "rejected" && $request["status"] == "approved") $item_status = "available";

            if ($item_status != "")
            {
                $stmt = mysqli_prepare($conn, "UPDATE items SET status = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $item_status, $request["item_id"]);
                mysqli_stmt_execute($stmt);
            }
        }
    }
    else
    {
        $message = trim($_POST["message"] ?? "");

        if (strlen($message) < 5 || strlen($message) > 255)
        {
            $error = "Your message must be 5 to 255 characters.";
        }
        else
        {
            $stmt = mysqli_prepare($conn, "UPDATE item_requests SET message = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $message, $id);
            mysqli_stmt_execute($stmt);
        }
    }

    if ($error == "")
    {
        $_SESSION["message"] = "Request updated.";
        $_SESSION["message_type"] = "success";
        header("Location: index.php");
        exit;
    }
}

$base = "../";
$page_title = "Edit request";
require "../includes/header.php";
?>

<h1 class="page-title">Edit request</h1>

<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" class="card card-body" onsubmit="return checkEdit()" novalidate>
    <p id="form-error" class="text-danger small"></p>

    <?php if (is_admin()): ?>
        <label for="status">New status</label>
        <select id="status" name="status" class="form-control mb-3">
            <?php foreach ($next[$request["status"]] as $s): ?>
                <option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <label for="message">Message to the owner</label>
        <textarea id="message" name="message" class="form-control mb-3"
                  maxlength="255"><?php echo e($message); ?></textarea>
    <?php endif; ?>

    <div>
        <button class="btn btn-success">Save</button>
        <a href="index.php" class="btn btn-link">Cancel</a>
    </div>
</form>

<script>
function checkEdit() {
    const box = document.getElementById("message");
    if (!box) return true; // admins only choose a status

    const length = box.value.trim().length;
    const ok = length >= 5 && length <= 255;
    document.getElementById("form-error").textContent =
        ok ? "" : "Your message must be 5 to 255 characters.";
    return ok;
}
</script>

<?php require "../includes/footer.php"; ?>
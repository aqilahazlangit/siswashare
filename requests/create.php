<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_login();

// Admins approve requests, so they cannot make one
if (is_admin())
{
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$item_id = 0;
$message = "";
$error   = "";


/* ---------- Items that can be requested ---------- */

$sql = "SELECT i.id, i.user_id, i.name, i.description, i.item_condition, i.expiry_date,
               cat.name AS category, c.name AS place, c.campus, c.latitude, c.longitude
        FROM items i
        JOIN categories cat ON cat.id = i.category_id
        JOIN collection_points c ON c.id = i.collection_point_id
        WHERE i.status = 'available'
          AND i.user_id <> ?
          AND (i.expiry_date IS NULL OR i.expiry_date >= CURDATE())
        ORDER BY i.name";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$items = array();

while ($row = mysqli_fetch_assoc($result))
{
    $items[$row["id"]] = $row;
}


/* ---------- Open collection points for the map ---------- */

$sql    = "SELECT name, latitude, longitude FROM collection_points WHERE status = 'open'";
$result = mysqli_query($conn, $sql);
$points = mysqli_fetch_all($result, MYSQLI_ASSOC);


/* ---------- Save the request ---------- */

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    $item_id = (int)($_POST["item_id"] ?? 0);
    $message = trim($_POST["message"] ?? "");

    if (!isset($items[$item_id]))
    {
        $error = "Choose an item from the list.";
    }
    elseif (strlen($message) < 5 || strlen($message) > 255)
    {
        $error = "Your message must be 5 to 255 characters.";
    }
    else
    {
        $sql  = "INSERT INTO item_requests (user_id, item_id, message) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iis", $user_id, $item_id, $message);

        if (mysqli_stmt_execute($stmt))
        {
            $_SESSION["message"]      = "Request sent.";
            $_SESSION["message_type"] = "success";

            header("Location: index.php");
            exit;
        }

        // 1062 is the MySQL code for a duplicate record
        $error = mysqli_errno($conn) == 1062
            ? "You have already requested this item."
            : "Sorry, your request could not be saved.";
    }
}


/* ---------- Show the page ---------- */

$icons = array("Electrical" => "⚡", "Books" => "📘", "Room items" => "🧺", "Dry food" => "🥫");

$base       = "../";
$page_title = "Get an item";
require "../includes/header.php";
?>

<h1 class="page-title">Get an item</h1>
<p class="text-muted mb-1">Pick something another student is giving away.</p>
<p class="steps">1. Select item &rarr; 2. Message &rarr; 3. Collect item</p>

<?php if ($error != ""): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="row">

    <!-- Form -->
    <div class="col-lg-5 mb-4">
        <div class="card request-card h-100">
            <form class="card-body" method="post" onsubmit="return checkRequest()" novalidate>

                <h2 class="h5 font-weight-bold">1. Choose item</h2>
                <label for="item_id" class="small text-muted">Item</label>
                <select class="form-control mb-3" id="item_id" name="item_id" onchange="showItem()">
                    <option value="">Choose an item</option>

                    <?php foreach ($items as $item): ?>
                        <option value="<?php echo $item["id"]; ?>"
                                data-name="<?php echo e($item["name"]); ?>"
                                data-icon="<?php echo $icons[$item["category"]] ?? "📦"; ?>"
                                data-description="<?php echo e($item["description"] ?? ""); ?>"
                                data-condition="<?php echo e(ucfirst($item["item_condition"])); ?>"
                                data-expiry="<?php echo e($item["expiry_date"] ?? ""); ?>"
                                data-place="<?php echo e($item["place"]); ?>"
                                data-campus="<?php echo e($item["campus"]); ?>"
                                data-owner="Student #<?php echo $item["user_id"]; ?>"
                                data-lat="<?php echo e($item["latitude"]); ?>"
                                data-lng="<?php echo e($item["longitude"]); ?>"
                                <?php if ($item["id"] == $item_id) echo "selected"; ?>>
                            <?php echo e($item["name"]); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Item preview -->
                <div id="preview" class="preview d-none">
                    <div id="icon" class="preview-icon"></div>
                    <div class="small">
                        <strong id="name"></strong>
                        <div id="description" class="text-muted"></div>
                        <div>Condition: <span id="condition"></span></div>
                        <div id="expiry-row">Expiry date: <span id="expiry"></span></div>
                        <div>Collection point: <span id="place"></span></div>
                        <div>Owner: <span id="owner"></span></div>
                    </div>
                </div>

                <h2 class="h5 font-weight-bold mt-3">2. Message to the owner</h2>
                <label for="message" class="small text-muted">When can you collect it?</label>
                <textarea class="form-control mb-3" id="message" name="message" rows="4" maxlength="255"
                          placeholder="Hi! I can pick this up tomorrow between 2 and 4 pm."><?php echo e($message); ?></textarea>

                <p id="form-error" class="text-danger small"></p>
                <button type="submit" class="btn btn-success btn-block py-2">Send request &#10148;</button>
                <a class="btn btn-link btn-block text-muted" href="index.php">Cancel / Back</a>

            </form>
        </div>
    </div>

    <!-- Map -->
    <div class="col-lg-7 mb-4">
        <div class="map-box">
            <div id="map"></div>

            <input id="search" class="form-control map-search" list="point-list"
                   placeholder="Search collection points..." oninput="searchPoint()">
            <datalist id="point-list">
                <?php foreach ($points as $point): ?>
                    <option value="<?php echo e($point["name"]); ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <button type="button" class="btn btn-light btn-sm map-recenter" onclick="recenter()">
                &#8982; Recenter on UMPSA Pekan
            </button>

            <div class="map-legend">
                <div id="legend-chosen" class="d-none">
                    <span class="dot green"></span>Collect your item here
                </div>
                <div>
                    <span class="dot blue"></span>Other collection points
                </div>
            </div>

            <div id="banner" class="map-banner d-none"></div>
        </div>
    </div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>const points = <?php echo json_encode($points, JSON_HEX_TAG); ?>;</script>
<script src="../js/request.js"></script>

<?php require "../includes/footer.php"; ?>
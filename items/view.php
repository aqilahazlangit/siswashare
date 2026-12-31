<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "validate.php";

$user_id  = (int)($_SESSION["user_id"] ?? 0);
$is_admin = (($_SESSION["role"] ?? "") === "admin");
$item_id  = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$item_id || $item_id < 1)
{
    $_SESSION["message"]      = "Invalid item ID.";
    $_SESSION["message_type"] = "danger";
    header("Location: index.php");
    exit;
}

$sql = "SELECT i.*, c.name AS category_name,
               cp.name AS point_name, cp.campus, cp.address,
               cp.latitude, cp.longitude, cp.status AS point_status,
               u.name AS owner_name
        FROM items i
        JOIN categories c ON i.category_id = c.id
        JOIN collection_points cp ON i.collection_point_id = cp.id
        JOIN users u ON i.user_id = u.id
        WHERE i.id = ?";
$stmt = mysqli_prepare($conn, $sql);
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

$is_owner = ($user_id > 0 && (int)$item["user_id"] === $user_id);
if ($item["status"] !== "available" && !$is_owner && !$is_admin)
{
    $_SESSION["message"]      = "This item is not currently available to view.";
    $_SESSION["message_type"] = "warning";
    header("Location: index.php");
    exit;
}

$can_manage = ($is_admin || $is_owner);

$base       = "../";
$page_title = $item["name"];
require "../includes/header.php";
?>

<a href="index.php" class="btn btn-link pl-0 mb-2">&larr; Back to Item Listings</a>

<div class="row">
    <div class="col-lg-7 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h1 class="h3 mb-0"><?php echo e($item["name"]); ?></h1>
                    <span class="badge <?php echo item_status_badge($item["status"]); ?> p-2">
                        <?php echo e(ucfirst($item["status"])); ?>
                    </span>
                </div>

                <dl class="row small mb-3">
                    <dt class="col-sm-4">Category</dt>
                    <dd class="col-sm-8"><?php echo e($item["category_name"]); ?></dd>

                    <dt class="col-sm-4">Condition</dt>
                    <dd class="col-sm-8"><?php echo e(ucfirst($item["item_condition"])); ?></dd>

                    <dt class="col-sm-4">Listed by</dt>
                    <dd class="col-sm-8"><?php echo e($item["owner_name"]); ?></dd>

                    <?php if (!empty($item["expiry_date"])): ?>
                        <dt class="col-sm-4">Expiry date</dt>
                        <dd class="col-sm-8"><?php echo e($item["expiry_date"]); ?></dd>
                    <?php endif; ?>

                    <dt class="col-sm-4">Posted on</dt>
                    <dd class="col-sm-8"><?php echo e($item["created_at"]); ?></dd>
                </dl>

                <h2 class="h6">Description</h2>
                <p><?php echo nl2br(e($item["description"] ?? "No description provided.")); ?></p>

                <div class="mt-4 d-flex flex-wrap">
                    <?php if ($can_manage): ?>
                        <a href="edit.php?id=<?php echo (int)$item["id"]; ?>" class="btn btn-primary mr-2 mb-2">Edit Item</a>
                        <button type="button" class="btn btn-danger mb-2" data-toggle="modal" data-target="#deleteModal">
                            Delete Item
                        </button>
                    <?php elseif ($user_id > 0 && $item["status"] === "available"): ?>
                        <!-- Check query param name with Qis's requests/create.php -->
                        <a href="../requests/create.php?item_id=<?php echo (int)$item["id"]; ?>" class="btn btn-success mb-2">
                            Request This Item
                        </a>
                    <?php elseif ($user_id === 0): ?>
                        <a href="../login.php" class="btn btn-outline-success mb-2">Log in to Request Item</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5 mb-2">Pick-up / Drop-off Location</h2>
                <p class="small mb-1">
                    <strong><?php echo e($item["point_name"]); ?></strong>
                    (<?php echo e($item["campus"]); ?>)
                    <span class="badge <?php echo $item["point_status"] === "open" ? "badge-success" : "badge-secondary"; ?>">
                        <?php echo e(ucfirst($item["point_status"])); ?>
                    </span>
                </p>
                <p class="small text-muted mb-3"><?php echo e($item["address"]); ?></p>

                <div id="view-map" class="border rounded" style="height: 260px;"
                     data-lat="<?php echo e($item["latitude"]); ?>"
                     data-lng="<?php echo e($item["longitude"]); ?>"
                     data-label="<?php echo e($item["point_name"] . " - " . $item["address"]); ?>"></div>

                <div id="view-map-error" class="alert alert-warning small d-none mt-2 mb-0">
                    Unable to load map tiles right now. Please use the address above to find this collection point.
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($can_manage): ?>
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete <strong><?php echo e($item["name"]); ?></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form method="post" action="delete.php" class="d-inline">
                    <input type="hidden" name="item_id" value="<?php echo (int)$item["id"]; ?>">
                    <input type="hidden" name="redirect" value="items">
                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var mapEl = document.getElementById("view-map");
    var errEl = document.getElementById("view-map-error");
    var lat   = parseFloat(mapEl.dataset.lat);
    var lng   = parseFloat(mapEl.dataset.lng);

    if (typeof L === "undefined" || isNaN(lat) || isNaN(lng)) {
        errEl.classList.remove("d-none");
        return;
    }

    try {
        var map = L.map("view-map").setView([lat, lng], 16);
        var tiles = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            attribution: "&copy; OpenStreetMap contributors"
        });
        tiles.on("tileerror", function () {
            errEl.classList.remove("d-none");
        });
        tiles.addTo(map);

        var popupContent = document.createElement("span");
        popupContent.textContent = mapEl.dataset.label;
        L.marker([lat, lng]).addTo(map).bindPopup(popupContent).openPopup();
    } catch (e) {
        errEl.classList.remove("d-none");
    }
});
</script>

<?php require "../includes/footer.php"; ?>
<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "validate.php";

$user_id  = (int)($_SESSION["user_id"] ?? 0);
$role     = $_SESSION["role"] ?? "";
$is_admin = ($role === "admin");

$search   = trim($_GET["q"] ?? "");
$category = trim($_GET["category"] ?? "");
$campus   = trim($_GET["campus"] ?? "");
$status   = trim($_GET["status"] ?? "");
$sort     = $_GET["sort"] ?? "newest";

$sort_map = array(
    "newest"     => "i.created_at DESC, i.id DESC",
    "oldest"     => "i.created_at ASC, i.id ASC",
    "name_asc"   => "i.name ASC",
    "expiry_asc" => "i.expiry_date IS NULL, i.expiry_date ASC",
);
$order_by = $sort_map[$sort] ?? $sort_map["newest"];

$categories = get_categories($conn);

$where  = array();
$params = array();
$types  = "";

// Role-based visibility
if (!$is_admin)
{
    if ($user_id > 0)
    {
        $where[]  = "(i.status = 'available' OR i.user_id = ?)";
        $params[] = $user_id;
        $types   .= "i";
    }
    else
    {
        $where[] = "i.status = 'available'";
    }
}

if ($search !== "")
{
    $like     = "%" . $search . "%";
    $where[]  = "(i.name LIKE ? OR i.description LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $types   .= "ss";
}

if ($category !== "" && ctype_digit($category))
{
    $where[]  = "i.category_id = ?";
    $params[] = (int)$category;
    $types   .= "i";
}

if (in_array($campus, array("Pekan", "Gambang"), true))
{
    $where[]  = "cp.campus = ?";
    $params[] = $campus;
    $types   .= "s";
}

if (in_array($status, ITEM_STATUSES, true))
{
    $where[]  = "i.status = ?";
    $params[] = $status;
    $types   .= "s";
}

$sql = "SELECT i.*, c.name AS category_name,
               cp.name AS point_name, cp.campus,
               u.name AS owner_name
        FROM items i
        JOIN categories c ON i.category_id = c.id
        JOIN collection_points cp ON i.collection_point_id = cp.id
        JOIN users u ON i.user_id = u.id";

if (count($where) > 0)
{
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY $order_by";

$items    = array();
$db_error = false;

try
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt)
    {
        $db_error = true;
    }
    else
    {
        if ($types !== "")
        {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res))
        {
            $items[] = $row;
        }
    }
}
catch (Throwable $e)
{
    $db_error = true;
}

$base       = "../";
$page_title = "Item Listings";
require "../includes/header.php";
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Item Listings</h1>
        <p class="text-muted small mb-0">
            Give usable student items a second life across UMPSA (SDG 12: Responsible Consumption &amp; Production).
        </p>
    </div>
    <div class="mt-2 mt-md-0">
        <?php if ($is_admin): ?>
            <a href="../admin/dashboard.php" class="btn btn-outline-dark btn-sm mr-2">Admin Dashboard</a>
        <?php endif; ?>
        <?php if ($user_id > 0): ?>
            <a href="create.php" class="btn btn-success">+ List an Item</a>
        <?php else: ?>
            <a href="../login.php" class="btn btn-outline-success">Log in to List an Item</a>
        <?php endif; ?>
    </div>
</div>

<!-- Search, Filter & Sort Form -->
<div class="card shadow-sm mb-4">
    <div class="card-body pb-2">
        <form method="get">
            <div class="form-row">
                <div class="form-group col-md-4 mb-2">
                    <label for="q" class="small mb-1">Search</label>
                    <input type="text" class="form-control form-control-sm" id="q" name="q"
                           value="<?php echo e($search); ?>" placeholder="Item name or keyword">
                </div>

                <div class="form-group col-6 col-md-2 mb-2">
                    <label for="category" class="small mb-1">Category</label>
                    <select class="form-control form-control-sm" id="category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat["id"]; ?>"
                                    <?php if ($category === (string)$cat["id"]) echo "selected"; ?>>
                                <?php echo e($cat["name"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-6 col-md-2 mb-2">
                    <label for="campus" class="small mb-1">Campus</label>
                    <select class="form-control form-control-sm" id="campus" name="campus">
                        <option value="">All campuses</option>
                        <option value="Pekan" <?php if ($campus === "Pekan") echo "selected"; ?>>Pekan</option>
                        <option value="Gambang" <?php if ($campus === "Gambang") echo "selected"; ?>>Gambang</option>
                    </select>
                </div>

                <div class="form-group col-6 col-md-2 mb-2">
                    <label for="status" class="small mb-1">Status</label>
                    <select class="form-control form-control-sm" id="status" name="status">
                        <option value="">All statuses</option>
                        <?php foreach (ITEM_STATUSES as $st): ?>
                            <option value="<?php echo e($st); ?>" <?php if ($status === $st) echo "selected"; ?>>
                                <?php echo e(ucfirst($st)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-6 col-md-2 mb-2">
                    <label for="sort" class="small mb-1">Sort by</label>
                    <select class="form-control form-control-sm" id="sort" name="sort">
                        <option value="newest" <?php if ($sort === "newest") echo "selected"; ?>>Newest first</option>
                        <option value="oldest" <?php if ($sort === "oldest") echo "selected"; ?>>Oldest first</option>
                        <option value="name_asc" <?php if ($sort === "name_asc") echo "selected"; ?>>Name (A–Z)</option>
                        <option value="expiry_asc" <?php if ($sort === "expiry_asc") echo "selected"; ?>>Earliest expiry</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-1">
                <a href="index.php" class="btn btn-outline-secondary btn-sm mr-2">Reset</a>
                <button type="submit" class="btn btn-success btn-sm px-3">Search / Filter</button>
            </div>
        </form>
    </div>
</div>

<?php if ($db_error): ?>
    <div class="alert alert-danger">Could not load item listings right now. Please try again later.</div>
<?php elseif (count($items) === 0): ?>
    <div class="alert alert-info">
        No items matched your search or filter. <a href="index.php" class="alert-link">Clear all filters</a> to view available listings.
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($items as $item): ?>
            <?php $can_manage = ($is_admin || ($user_id > 0 && (int)$item["user_id"] === $user_id)); ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h2 class="h5 card-title mb-0"><?php echo e($item["name"]); ?></h2>
                            <span class="badge <?php echo item_status_badge($item["status"]); ?>">
                                <?php echo e(ucfirst($item["status"])); ?>
                            </span>
                        </div>

                        <p class="small text-muted mb-2">
                            <?php echo e($item["category_name"]); ?> &bull;
                            Condition: <?php echo e(ucfirst($item["item_condition"])); ?>
                        </p>

                        <p class="card-text small flex-grow-1">
                            <?php
                            $desc = $item["description"] ?? "";
                            echo e(strlen($desc) > 90 ? substr($desc, 0, 90) . "..." : $desc);
                            ?>
                        </p>

                        <ul class="list-unstyled small text-muted mb-3">
                            <li><strong>Point:</strong> <?php echo e($item["point_name"] . " (" . $item["campus"] . ")"); ?></li>
                            <li><strong>Listed by:</strong> <?php echo e($item["owner_name"]); ?></li>
                            <?php if (!empty($item["expiry_date"])): ?>
                                <li><strong>Expiry:</strong> <?php echo e($item["expiry_date"]); ?></li>
                            <?php endif; ?>
                        </ul>

                        <div class="d-flex flex-wrap">
                            <a href="view.php?id=<?php echo (int)$item["id"]; ?>" class="btn btn-outline-success btn-sm mr-2 mb-1">View</a>
                            <?php if ($can_manage): ?>
                                <a href="edit.php?id=<?php echo (int)$item["id"]; ?>" class="btn btn-outline-primary btn-sm mr-2 mb-1">Edit</a>
                                <button type="button"
                                        class="btn btn-outline-danger btn-sm mb-1 js-delete-btn"
                                        data-toggle="modal"
                                        data-target="#deleteModal"
                                        data-id="<?php echo (int)$item["id"]; ?>"
                                        data-name="<?php echo e($item["name"]); ?>">
                                    Delete
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Bootstrap 4 Delete Confirmation Modal -->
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
                Are you sure you want to delete <strong id="delete-item-name">this item</strong>?
                This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form method="post" action="delete.php" class="d-inline">
                    <input type="hidden" name="item_id" id="delete-item-id" value="">
                    <input type="hidden" name="redirect" value="items">
                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll(".js-delete-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
        document.getElementById("delete-item-id").value = btn.dataset.id;
        document.getElementById("delete-item-name").textContent = btn.dataset.name;
    });
});
</script>

<?php require "../includes/footer.php"; ?>
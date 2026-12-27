<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_login();

$q      = trim($_GET["q"] ?? "");
$status = $_GET["status"] ?? "";
$like   = "%$q%";
$admin  = is_admin() ? 1 : 0;
$user   = $_SESSION["user_id"];

// Students see their own requests, admins see all of them
$sql = "SELECT r.id, r.message, r.status, r.request_date, i.name AS item,
               u.name AS student, c.name AS place
        FROM item_requests r
        JOIN items i ON i.id = r.item_id
        JOIN users u ON u.id = r.user_id
        JOIN collection_points c ON c.id = i.collection_point_id
        WHERE (r.user_id = ? OR ? = 1)
          AND i.name LIKE ?
          AND (? = '' OR r.status = ?)
        ORDER BY r.request_date DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iisss", $user, $admin, $like, $status, $status);
mysqli_stmt_execute($stmt);
$requests = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$base       = "../";
$page_title = $admin ? "All requests" : "My requests";
require "../includes/header.php";
?>

<h1 class="page-title"><?php echo e($page_title); ?></h1>

<form class="form-inline mb-3">
    <input type="search" name="q" class="form-control mr-2" placeholder="Item name"
           value="<?php echo e($q); ?>">
    <select name="status" class="form-control mr-2">
        <option value="">All statuses</option>
        <?php foreach (array("pending", "approved", "rejected", "collected") as $s): ?>
            <option value="<?php echo $s; ?>" <?php if ($s == $status) echo "selected"; ?>>
                <?php echo ucfirst($s); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-success">Search</button>
</form>

<?php if (!$requests): ?>
    <p>No requests found.</p>
<?php endif; ?>

<?php foreach ($requests as $r): ?>
    <div class="card card-body mb-3">
        <h2 class="h5"><?php echo e($r["item"]); ?></h2>
        <p class="mb-2">
            <?php if ($admin) echo "Student: " . e($r["student"]) . "<br>"; ?>
            Collection point: <?php echo e($r["place"]); ?><br>
            Message: <?php echo e($r["message"] ?? ""); ?><br>
            Status: <?php echo e(ucfirst($r["status"])); ?><br>
            Sent: <?php echo e($r["request_date"]); ?>
        </p>

        <div class="d-flex">
            <?php if ($r["status"] == "pending" || ($admin && $r["status"] == "approved")): ?>
                <a class="btn btn-sm btn-outline-success mr-2" href="edit.php?id=<?php echo $r["id"]; ?>">
                    <?php echo $admin ? "Review" : "Edit"; ?>
                </a>
            <?php endif; ?>

            <?php if ($r["status"] == "pending" || $r["status"] == "rejected"): ?>
                <form method="post" action="delete.php" onsubmit="return confirm('Delete this request?')">
                    <input type="hidden" name="id" value="<?php echo $r["id"]; ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php require "../includes/footer.php"; ?>
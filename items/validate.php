<?php
// Allowed ENUM values from database.sql
const ITEM_CONDITIONS = ["new", "good", "fair"];
const ITEM_STATUSES   = ["pending", "available", "reserved", "collected", "rejected"];

function get_categories($conn)
{
    $rows = array();
    try
    {
        $res = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name ASC");
        if ($res)
        {
            while ($row = mysqli_fetch_assoc($res))
            {
                $rows[] = $row;
            }
        }
    }
    catch (Throwable $e)
    {
        $rows = array();
    }
    return $rows;
}

function get_collection_points($conn, $include_id = null)
{
    $rows = array();
    try
    {
        if ($include_id !== null)
        {
            $sql  = "SELECT id, name, campus, address, latitude, longitude, status
                     FROM collection_points
                     WHERE status = 'open' OR id = ?
                     ORDER BY campus ASC, name ASC";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $include_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
        }
        else
        {
            $sql = "SELECT id, name, campus, address, latitude, longitude, status
                    FROM collection_points
                    WHERE status = 'open'
                    ORDER BY campus ASC, name ASC";
            $res = mysqli_query($conn, $sql);
        }

        if ($res)
        {
            while ($row = mysqli_fetch_assoc($res))
            {
                $rows[] = $row;
            }
        }
    }
    catch (Throwable $e)
    {
        $rows = array();
    }
    return $rows;
}

function validate_item_input($conn, $post, $owner_id, $is_admin, $exclude_id = null, $current_status = "pending", $original_expiry = null)
{
    $errors = array();

    $data = array(
        "name"                => trim($post["name"] ?? ""),
        "category_id"         => trim($post["category_id"] ?? ""),
        "collection_point_id" => trim($post["collection_point_id"] ?? ""),
        "item_condition"      => trim($post["item_condition"] ?? ""),
        "description"         => trim($post["description"] ?? ""),
        "expiry_date"         => trim($post["expiry_date"] ?? ""),
        "status"              => $is_admin ? trim($post["status"] ?? $current_status) : $current_status,
    );

    // 1. Item name (required, 3-100 chars)
    $name_len = strlen($data["name"]);
    if ($name_len < 3 || $name_len > 100)
    {
        $errors["name"] = "Item name must be 3 to 100 characters.";
    }

    // 2. Category (must exist in categories table)
    $category_name = "";
    if (!ctype_digit($data["category_id"]))
    {
        $errors["category_id"] = "Select a valid category.";
    }
    else
    {
        $cat_id = (int)$data["category_id"];
        $stmt   = mysqli_prepare($conn, "SELECT name FROM categories WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $cat_id);
        mysqli_stmt_execute($stmt);
        $cat_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$cat_row)
        {
            $errors["category_id"] = "Selected category does not exist.";
        }
        else
        {
            $category_name = $cat_row["name"];
        }
    }

    // 3. Collection point (must exist; must be 'open' on create)
    if (!ctype_digit($data["collection_point_id"]))
    {
        $errors["collection_point_id"] = "Select a valid collection point.";
    }
    else
    {
        $point_id = (int)$data["collection_point_id"];
        $stmt     = mysqli_prepare($conn, "SELECT id, status FROM collection_points WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $point_id);
        mysqli_stmt_execute($stmt);
        $point_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$point_row)
        {
            $errors["collection_point_id"] = "Selected collection point does not exist.";
        }
        elseif ($exclude_id === null && $point_row["status"] !== "open")
        {
            $errors["collection_point_id"] = "This collection point is currently closed.";
        }
    }

    // 4. Condition ENUM check
    if (!in_array($data["item_condition"], ITEM_CONDITIONS, true))
    {
        $errors["item_condition"] = "Select a valid item condition.";
    }

    // 5. Description (5-1000 chars)
    $desc_len = strlen($data["description"]);
    if ($desc_len < 5 || $desc_len > 1000)
    {
        $errors["description"] = "Description must be 5 to 1000 characters.";
    }

    // 6. Expiry date (required for Dry food; valid Y-m-d; not in the past unless unchanged)
    if ($data["expiry_date"] === "")
    {
        if (strcasecmp($category_name, "Dry food") === 0)
        {
            $errors["expiry_date"] = "Expiry date is required for Dry food items.";
        }
    }
    else
    {
        $dt = DateTimeImmutable::createFromFormat("!Y-m-d", $data["expiry_date"]);
        if (!$dt || $dt->format("Y-m-d") !== $data["expiry_date"])
        {
            $errors["expiry_date"] = "Enter a valid date (YYYY-MM-DD).";
        }
        else
        {
            $today             = new DateTimeImmutable("today");
            $unchanged_on_edit = ($exclude_id !== null && $original_expiry === $data["expiry_date"]);
            if (!$unchanged_on_edit && $dt < $today)
            {
                $errors["expiry_date"] = "Expiry date cannot be in the past.";
            }
        }
    }

    // 7. Status check (students cannot self-approve)
    if ($is_admin)
    {
        if (!in_array($data["status"], ITEM_STATUSES, true))
        {
            $errors["status"] = "Invalid status value.";
        }
    }
    else
    {
        $data["status"] = $exclude_id === null ? "pending" : $current_status;
    }

    // 8. Duplicate active listing check (same owner + same name)
    if (!isset($errors["name"]))
    {
        if ($exclude_id !== null)
        {
            $sql  = "SELECT id FROM items
                     WHERE user_id = ? AND LOWER(TRIM(name)) = LOWER(?)
                       AND status IN ('pending', 'available', 'reserved')
                       AND id != ?
                     LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isi", $owner_id, $data["name"], $exclude_id);
        }
        else
        {
            $sql  = "SELECT id FROM items
                     WHERE user_id = ? AND LOWER(TRIM(name)) = LOWER(?)
                       AND status IN ('pending', 'available', 'reserved')
                     LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "is", $owner_id, $data["name"]);
        }

        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0)
        {
            $errors["name"] = "You already have an active listing with this item name.";
        }
    }

    return array("data" => $data, "errors" => $errors);
}

function item_status_badge($status)
{
    switch ($status)
    {
        case "available": return "badge-success";
        case "pending":   return "badge-warning";
        case "reserved":  return "badge-info";
        case "collected": return "badge-secondary";
        case "rejected":  return "badge-danger";
        default:          return "badge-light";
    }
}
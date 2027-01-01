<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
require_once "validate.php";
require_admin();
//empty values for a new form
$errors = array();
$title = "";
$point = "";
$date = "";
$description = "";
if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    
//copy what the user typed
$title = trim($_POST["title"]);
    
$point = $_POST["collection_point_id"];
    
$date = $_POST["drive_date"];
    
$description = trim($_POST["description"]);
    
$errors = check_drive($title, $point, $date, $description);
    
//save only when there is no error    
if (count($errors) == 0)
    
{
        
$strSQL = "INSERT INTO move_out_drives (created_by, collection_point_id, title, drive_date, description)
                   
VALUES (?, ?, ?, ?, ?)";
        
$stmt = mysqli_prepare($conn, $strSQL);
        
mysqli_stmt_bind_param($stmt, "iisss", $_SESSION["user_id"], $point, $title, $date, $description);
        
if (mysqli_stmt_execute($stmt))
        
{
            
$_SESSION["message"] = "Collection event added.";
            
$_SESSION["message_type"] = "success";
            
header("Location: index.php");
            
exit;
        
}
        
$errors[] = "Sorry, the event could not be saved.";
    
}
}
$points = mysqli_query($conn, "SELECT * FROM collection_points WHERE status = 'open'");
$base = "../";
$page_title = "Add collection event";
require "../includes/header.php";
?>
<h1 class="h3">Add collection event</h1>
<?php
foreach ($errors as $error)
{
    
echo "<div class='alert alert-danger'>" . e($error) . "</div>";
}
?>
<form method="post">
  
<div class="form-group">
    
<label for="title">Title</label>
    
<input type="text" class="form-control" id="title" name="title" value="<?php echo e($title); ?>">
  
</div>
  
<div class="form-group">
    
<label for="collection_point_id">Collection point</label>
    
<select class="form-control" id="collection_point_id" name="collection_point_id">
      
<option value="">Choose a place</option>
      
<?php
      
while ($row = mysqli_fetch_array($points))
      
{
          
$selected = "";
          
if ($row["id"] == $point)
          
{
              
$selected = "selected";
          
}
          
echo "<option value='" . $row["id"] . "' " . $selected . ">" . e($row["name"]) . "</option>";
      
}
      
?>
    
</select>
  
</div>
  
<div class="form-group">
    
<label for="drive_date">Date</label>
    
<input type="date" class="form-control" id="drive_date" name="drive_date" value="<?php echo e($date); ?>">
  
</div>
  
<div class="form-group">
    
<label for="description">Description</label>
    
<textarea class="form-control" id="description" name="description"><?php echo e($description); ?></textarea>
  
</div>
  
<button type="submit" class="btn btn-success">Save</button>
</form>
<?php
require "../includes/footer.php";
mysqli_close($conn);
?>
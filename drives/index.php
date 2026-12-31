<?php
require_once "../includes/db.php";
require_once "../includes/auth.php";
$strSQL = "SELECT * FROM move_out_drives ORDER BY drive_date";
$rs = mysqli_query($conn, $strSQL);
$base = "../";
$page_title = "Move-out drives";
require "../includes/header.php";
?>
<h1 class="h3">Move-out drives</h1>
<?php
if (is_admin())
{
    
echo "<p><a class='btn btn-success' href='create.php'>Add drive</a></p>";
}
while ($row = mysqli_fetch_array($rs))
{
    
echo "<div class='card card-body mb-3'>";
    
echo "<h2 class='h5'>" . e($row["title"]) . "</h2>";
    
echo "<p>Date: " . e($row["drive_date"]) . "</p>";
    
echo "<p>" . e($row["description"]) . "</p>";
    
if (is_admin())
    
{
        
echo "<form method='post' action='delete.php' onsubmit=\"return confirm('Delete this drive?');\">";
        
echo "<a class='btn btn-outline-success btn-sm' href='edit.php?id=" . $row["id"] . "'>Edit</a> ";
        
echo "<input type='hidden' name='id' value='" . $row["id"] . "'>";
        
echo "<button type='submit' class='btn btn-outline-danger btn-sm'>Delete</button>";
        
echo "</form>";
    
}
    
echo "</div>";
}
require "../includes/footer.php";
mysqli_close($conn);
?>
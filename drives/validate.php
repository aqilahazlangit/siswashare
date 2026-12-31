<?php
date_default_timezone_set("Asia/Kuala_Lumpur");
function check_drive($title, $point, $date, $description)
{
    
$errors = array();
    
if (strlen($title) < 3 || strlen($title) > 100)
    
{
        
$errors[] = "Title must be 3 to 100 characters.";
    
}
    
if ($point == "")
    
{
        
$errors[] = "Choose a collection point.";
    
}
    
if ($date == "")
    
{
        
$errors[] = "Choose a date.";
    
}
    
elseif ($date < date("Y-m-d"))
    
{
        
$errors[] = "The date cannot be in the past.";
    
}
    
if (strlen($description) < 5 || strlen($description) > 500)
    
{
        
$errors[] = "Description must be 5 to 500 characters.";
    
}
    
return $errors;
}
<?php
error_reporting(0);
DEFINE ('DBUSER', 'root'); 
DEFINE ('DBPW', ''); 
DEFINE ('DBHOST', 'localhost'); 
DEFINE ('DBNAME', 'mawadi');  
 
$dbc = mysqli_connect(DBHOST,DBUSER,DBPW);
if (!$dbc) {
    die("Database connection failed: " . mysqli_error($dbc));
    exit();
}

$dbs = mysqli_select_db($dbc, DBNAME);
if (!$dbs) {
    die("Database selection failed: " . mysqli_error($dbc));
    exit(); 
}



$DriverId = mysqli_real_escape_string($dbc,$_GET['driverid']);

$values = mysqli_query($dbc, "SELECT *,mawadi_consumer_info.consumer_name as conname FROM `mawadi_transaction` INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id WHERE reader_id='{$DriverId}' && `isdelete` = 'Y'");
if($values == True)
{
   // echo "great";

while ($rowr = mysqli_fetch_array($values)) {
    
  $csv_output .= $rowr['id'].",".$rowr['reader_id'].",".$rowr['prev_reading_date'].",".$rowr['consumer_id'].",".$rowr['prev_reading'].",".$rowr['conname'].","."\n";
 }
}





print $csv_output;
exit;
?>
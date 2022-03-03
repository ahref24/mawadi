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

$result = mysqli_query($dbc, "SHOW COLUMNS FROM mawadi_transaction");
$numberOfRows = mysqli_num_rows($result);
if ($numberOfRows > 0) {

$DriverId = mysqli_real_escape_string($dbc,$_GET['driverid']);

$values = mysqli_query($dbc, "SELECT *,mawadi_consumer_info.consumer_name as conname FROM `mawadi_transaction` INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id WHERE reader_id='{$DriverId}'");
if($values == True)
{
    echo "great";
}
while ($rowr = mysqli_fetch_row($values)) {
 for ($j=0;$j<$numberOfRows;$j++) {
  $csv_output .= $rowr[$j].",".$rowr['conname'].",";
 }
 $csv_output .= "\n";
}


}

print $csv_output;
exit;
?>
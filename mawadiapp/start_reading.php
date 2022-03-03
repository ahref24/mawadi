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

$ConsumerID = mysqli_real_escape_string($dbc,$_GET['conid']);
date_default_timezone_set('Asia/Manila');
$date = date("d-m-Y");
$newReading = mysqli_real_escape_string($dbc,$_GET['newread']);
$readerID = mysqli_real_escape_string($dbc,$_GET['readerid']);
$cinID = mysqli_real_escape_string($dbc,$_GET['consumerid']);
$pbutton = "<input type=submit value=Print>";

$tsql = "UPDATE `mawadi_transaction` SET `new_reading_date`='{$date}', `consumer_new_reading`='{$newReading}', `ar`='Y', `isdelete`= 'N', `print_button`='{$pbutton}' WHERE `id` = '{$ConsumerID}'";

$stmt = $dbc->query($tsql);
if ($stmt === false){
	echo 'Error retriving data!<br/>';
	die( print_r( sqlsrv_errors(), true));
}else{
    $getConsume = "UPDATE `mawadi_transaction` SET consume = consumer_new_reading - prev_reading WHERE `id`='{$ConsumerID}'";
    $qgetConsume = $dbc->query($getConsume);
    
$insertNewPrev = "INSERT INTO `mawadi_transaction` SET `reader_id`='{$readerID}', `consumer_id`='{$cinID}', `prev_reading_date`='{$date}', `prev_reading`='{$newReading}', `isdelete`='Y', `tran_show`='Y'";
$QinsertNewPrev = $dbc->query($insertNewPrev);
    
}

exit;

?>
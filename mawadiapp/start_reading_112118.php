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
$date = date("m-d-Y");
$newReading = mysqli_real_escape_string($dbc,$_GET['newread']);

$tsql = "UPDATE `mawadi_transaction` SET `new_reading_date`='{$date}', `consumer_new_reading`='{$newReading}', `ar`='Y' WHERE `id` = '{$ConsumerID}'";

$stmt = $dbc->query($tsql);
if ($stmt === false){
	echo 'Error retriving data!<br/>';
	die( print_r( sqlsrv_errors(), true));
}else{
    //echo "true";
}

$GetSrNum = "SELECT tran_sr_id, sales_representatives.sr_cp_number as srnum FROM nch_transaction INNER JOIN sales_representatives ON nch_transaction.tran_sr_id = sales_representatives.sr_id WHERE `tran_id` = '{$DRVal}'";
$qGetSrNum = $dbc->query($GetSrNum);
if($qGetSrNum == true){
    //echo "yes";
}
while($rowie = mysqli_fetch_array($qGetSrNum)){
    $csv_output = $rowie['srnum']."\n";
}

print $csv_output;
exit;

?>
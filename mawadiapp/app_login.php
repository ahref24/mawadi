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

$PuserName = mysqli_real_escape_string($dbc,$_GET['duser']);
$PpAssword = mysqli_real_escape_string($dbc,$_GET['dpswrd']);
	
	//$saddpwd = "thisisasecretcodethatnoneyesnoonebutitwasawsomeheehhehe".$PpAssword;
	$spwd = md5($PpAssword);


$tsql = "SELECT * FROM `mobile_account` WHERE `mobile_username`='{$PuserName}' && `mobile_password`='{$PpAssword}'
";

$stmt = $dbc->query($tsql);
if ($stmt === false){
	echo 'Error retriving data!<br/>';
	die( print_r( sqlsrv_errors(), true));
}

/* Retrieve each row as an associative array and display the results.*/  
while( $row = mysqli_fetch_array($stmt))  
{  
      //echo $row['PERSONNELNUMBER'].", ".$row['FIRSTNAME']."\n";  
	  $csv_output = $row['mobile_id']."," .$row['mobile_name']. "," .$row['mobile_username']. "," .$row['isdelete']. ","."\n";
}  




print $csv_output;
exit;

?>
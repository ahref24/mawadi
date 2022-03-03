<?php
ini_set('max_input_vars', 20000);
$host = "localhost";
$user = "root";
$pass = "";
$db	  = "mawadi";

// Create connection
$con = new mysqli($host, $user, $pass, $db);

// Check connection
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
} else{//echo "good";
}
//echo "Connected successfully";

?>
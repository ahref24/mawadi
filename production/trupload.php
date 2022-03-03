<?php
//load the database configuration file
include 'includes/connect.php';

if(isset($_POST['importSubmit'])){
    
    //validate whether uploaded file is a csv file
    $csvMimes = array('text/x-comma-separated-values', 'text/comma-separated-values', 'application/octet-stream', 'application/vnd.ms-excel', 'application/x-csv', 'text/x-csv', 'text/csv', 'application/csv', 'application/excel', 'application/vnd.msexcel', 'text/plain');
    if(!empty($_FILES['file']['name']) && in_array($_FILES['file']['type'],$csvMimes)){
        if(is_uploaded_file($_FILES['file']['tmp_name'])){
            
            //open uploaded csv file with read only mode
            $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
            
            //skip first line
            fgetcsv($csvFile);
            
            //parse data from csv file line by line
            while(($line = fgetcsv($csvFile)) !== FALSE){
                //check whether member already exists in database with same email
                $prevQuery = "SELECT `count` FROM `consume_rate_comercial` WHERE `count` = '".$line[0]."'";
                $prevResult = $con->query($prevQuery);
                if($prevResult->num_rows > 0){
                    //update member data
                    $btnstt = "D";
                    $transtrt = "Y";
                    $con->query("UPDATE `consume_rate_comercial` SET `consume` = '".$line[1]."', `rate` = '".$line[2]."', `rshow` = 'Y' WHERE `count` = '".$line[0]."'");
                }else{
                    //insert member data into database
                    $btnstt = "D";
                    $transtrt = "Y";
                    $con->query("INSERT INTO `consume_rate_comercial` (`count`,`consume`, `rate`, `rshow`) VALUES ('".$line[0]."','".$line[1]."','".$line[2]."','Y')");
                }
            }
            
            //close opened csv file
            fclose($csvFile);

            $qstring = '?status=succ';
        }else{
            $qstring = '?status=err';
        }
    }else{
        $qstring = '?status=invalid_file';
    }
}

//redirect to the listing page
//header("Location: reg.php".$qstring);
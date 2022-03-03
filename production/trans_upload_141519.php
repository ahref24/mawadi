<?php
//load the database configuration file
include 'includes/connect.php';

if(isset($_POST['importSubmit'])){
    $ReadingDate = $_POST['gidate'];    
    $newDate = date("d-m-Y", strtotime($ReadingDate));
    $ReadingDay = substr($newDate,0,2);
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
               $con->query("INSERT INTO `mawadi_transaction` (`consumer_id`,`prev_reading_date`, `prev_reading`, `new_register`, `isdelete`, `tran_show`, `start_day`) VALUES ('".$line[0]."','".$newDate."','".$line[1]."','".$line[2]."','Y','Y','".$ReadingDay."')");
                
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
header("Location: transupload.php".$qstring);
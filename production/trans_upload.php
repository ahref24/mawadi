<?php 
 error_reporting(0);
 $host = "localhost";
 $user = "root";
 $pass = "";
 $db   = "mawadi";
 
 // Create connection
 $con = new mysqli($host, $user, $pass, $db);
 
 // Check connection
 if ($con->connect_error) {
     die("Connection failed: " . $con->connect_error);
 }else{
 
echo "Success! <a href=transupload.php>back</a>";
 }
 
 $ReadingDate = $_POST['gidate'];    
 $DueDate = $_POST['dudate'];    
 $newDate = date("d-m-Y", strtotime($ReadingDate));
 $ReadingDay = substr($newDate,0,2);

use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;
 
// Include Spout library 
require_once 'library/spout-2.4.3/src/Spout/Autoloader/autoload.php';
 
// check file name is not empty
if (!empty($_FILES['file']['name'])) {
      
    // Get File extension eg. 'xlsx' to check file is excel sheet
    $pathinfo = pathinfo($_FILES["file"]["name"]);
     
    // check file has extension xlsx, xls and also check 
    // file is not empty
   if (($pathinfo['extension'] == 'xlsx' || $pathinfo['extension'] == 'xls') 
           && $_FILES['file']['size'] > 0 ) {
         
        // Temporary file name
        $inputFileName = $_FILES['file']['tmp_name']; 
    
        // Read excel file by using ReadFactory object.
        $reader = ReaderFactory::create(Type::XLSX);
 
        // Open file
        $reader->open($inputFileName);
        $count = 1;
 
        // Number of sheet in excel file
        foreach ($reader->getSheetIterator() as $sheet) {
             
            // Number of Rows in Excel sheet
            foreach ($sheet->getRowIterator() as $row) {
 
                // It reads data after header. In the my excel sheet, 
                // header is in the first row. 
                if ($count > 1) { 
 
                    // Data of excel sheet
                    $data['a'] = $row[0];
                    $data['b'] = $row[1];
                    $data['c'] = $row[2];
                    $data['d'] = $row[3];
                    $data['e'] = $row[4];
                     
                    $prevQuery = "SELECT consumer_id FROM `mawadi_transaction` WHERE `consumer_id` = '".$data['a']."'";
                    $prevResult = $con->query($prevQuery);
                    if($prevResult->num_rows > 0){
                        echo "";
                    }else{
                        //Here, You can insert data into database. 
                        $con->query("INSERT INTO `mawadi_transaction` (
                            `consumer_id`,
                            `prev_reading_date`, 
                            `prev_reading`,  
                            `new_register`,
                            `arrears`, 
                            `due_date`, 
                            `isdelete`, 
                            `tran_show`, 
                            `start_day`) 
                            VALUES (
                                '".$data['a']."',
                                '".$newDate."',
                                '".$data['b']."',
                                '".$data['d']."',
                                '".$data['c']."',
                                '".$DueDate."',
                                'Y',
                                'Y',
                                '".$ReadingDay."')
                                ");

                       // print_r(data);
                    }
                     
                }
                $count++;
            }
        
        }
 
        // Close excel file
        $reader->close();
 
    } else {
 
        echo "Please Select Valid Excel File";
    }
 
} else {
 
    echo "Please Select Excel File";
     
}
?>
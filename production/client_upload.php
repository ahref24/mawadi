<?php 
 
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
                    $data['f'] = $row[5];
                    $data['g'] = $row[6];
                    $data['h'] = $row[7];
                    $data['i'] = $row[8];
                    if($data['a'] == '1'){
                        $Ctype = "Residential";
                    }elseif ($data['a'] == '3') {
                        $Ctype = "Government";
                    }else{$Ctype = "Commercial";}
                    if($data['g'] == 'Y'){
                        $newC = "N";
                    }else{$newC = "Y";}
                    if($data['h'] == 'Y'){
                        $disSC = "Y";
                    }else{$disSC = "N";}
                    if($data['i'] == 'Y'){
                        $disFS = "Y";
                    }else{$disFS = "N";}
                    
                    $prevQuery = "SELECT consumer_id FROM `mawadi_consumer_info` WHERE `consumer_id` = '".$data['b']."'";
                    $prevResult = $con->query($prevQuery);
                    if($prevResult->num_rows > 0){
                        echo "ACCOUNT NUMBER ALREADY EXIST";
                    }else{
                        //Here, You can insert data into database. 
                        $query = "insert into mawadi_consumer_info
                        (consumer_type,
                        consumer_id,
                        consumer_name,
                        consumer_location,
                        consumer_reader_id,
                        meter_id,
                        isregistered,
                        isdisc,
                        isdiscountfranchise,
                        isdelete_info) 
                        values
                        ('".$Ctype."',
                        '".$data['b']."',
                        '".$data['c']."',
                        '".$data['d']."',
                        '".$data['e']."',
                        '".$data['f']."',
                        '".$newC."',
                        '".$disSC."',
                        '".$disFS."',
                        'Y')";
                        $result = mysqli_query($con, $query);
                        if($result == TRUE){
                            echo "ayos";
                        }
                    }
                   // print_r(data);
                     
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
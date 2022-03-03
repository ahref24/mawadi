<?php
include 'includes/connect.php';
//============================================================+
// File name   : example_048.php
// Begin       : 2009-03-20
// Last Update : 2013-05-14
//
// Description : Example 048 for TCPDF class
//               HTML tables and table headers
//
// Author: Nicola Asuni
//
// (c) Copyright:
//               Nicola Asuni
//               Tecnick.com LTD
//               www.tecnick.com
//               info@tecnick.com
//============================================================+

/**
 * Creates an example PDF TEST document using TCPDF
 * @package com.tecnick.tcpdf
 * @abstract TCPDF - Example: HTML tables and table headers
 * @author Nicola Asuni
 * @since 2009-03-20
 */
$PgTransactionID = $_GET['gtrid'];
$PgClientID = $_GET['gconid'];
date_default_timezone_set('Asia/Manila');
$dateprint = date("d-m-Y h:i:sa");
$datenow = date("m/d/y");
$adddate = date('M-d-Y', strtotime($datenow. ' + 12 days'));
$startdate = date("Y-m-d");
$numberofdays = 10;



$SelectTransaction = "SELECT prev_reading_date,
                             prev_reading,
                             new_reading_date,
                             consumer_new_reading,
                             consume, rates,
                             scdiscount,
                             ftdiscount,
                             arrears,
                             mawadi_transaction.consumer_id as ctranID,
                             mawadi_consumer_info.consumer_name as cname,
                             mawadi_consumer_info.consumer_type as ctype2,
                             mawadi_consumer_info.consumer_location as cloc,
                             mawadi_consumer_info.meter_id as cmetid,
                             mawadi_consumer_info.consumer_reader_id as cuszone
                      FROM mawadi_transaction
                      INNER JOIN mawadi_consumer_info
                      ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                      WHERE id = '{$PgTransactionID}'
                     ";
$qSelectTransaction = $con->query($SelectTransaction);
while($row = mysqli_fetch_array($qSelectTransaction)){
   $pClientName = $row['cname'];
   $pClientType = $row['ctype2'];
   $pTranConsumerID = $row['ctranID'];
   $pClientLocation = $row['cloc'];
   $pClientMeterID = $row['cmetid'];
   $pClientZoning = $row['cuszone'];
   $pPrevReadDate = $row['prev_reading_date'];
   $pPrevRead = $row['prev_reading'];
   $newprevDate = date("d-M-y", strtotime($pPrevReadDate)); 
   $pLatestReadDate = $row['new_reading_date'];
   $pLatestReadDate2 = $row['new_reading_date'];
   $pLatestRead = $row['consumer_new_reading'];
   $newLatestDate = date("d-M-y", strtotime($pLatestReadDate));
   $newLatestDate2 = date("Y-m-d", strtotime($pLatestReadDate2));
   $pGetConsum = $row['consume']; 
   $pRates = $row['rates']; 
   $pIsDiscount = $row['scdiscount']; 
   $pIsFTDis = $row['ftdiscount']; 
   $Parrears = $row['arrears']; 
   $pTotalamountDue1 = $pRates - $pIsDiscount;
   $pTotalamountDue = $pTotalamountDue1 - $pIsFTDis + $Parrears;
   $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis;
   $penalty = $pTotalamountDue2*'.10';
   $tamountdueafterduedate = $penalty + $pTotalamountDue;
   
   // weekdays count
      
         $holidayDates = array('2019-02-25','2019-03-21','2019-02-13','2019-04-03','2019-04-09','2019-04-18','2019-04-19','2019-05-01','2019-06-06','2019-06-12','2019-06-21','2019-08-12','2019-08-13','2019-08-21','2019-08-26','2019-09-01','2019-09-23','2019-11-01','2019-11-02','2019-11-10','2019-11-30','2019-12-08','2019-12-22','2019-12-24','2019-12-25','2019-12-30','2019-12-31');
         
         $count5WD = 0;
         $datesss = date('Y-m-d');
         $temp = strtotime($datesss); //example as today is 2016-03-25
         while($count5WD<10){
            $next1WD = strtotime('+1 weekday', $temp);
            $next1WDDate = date('Y-m-d', $next1WD);
            if(!in_array($next1WDDate, $holidayDates)){
                  $count5WD++;
            }
            $temp = $next1WD;
         }
         
         $next5WD = date("F/d/Y", $temp);
         $next5WD2 = date("d-m-Y", $temp);
         
        //if toda
   // weekdays count -end-
}
date_default_timezone_set('Asia/Manila');
$date2 = date("d-m-Y");
$dateDay = date("d");
$newLatestDate3 = date("d", strtotime($pLatestReadDate2));
$newLatestDate4 = date("d-m-Y", strtotime($pLatestReadDate2));


$prevQuery = "SELECT consumer_id,prev_reading_date FROM `mawadi_transaction` WHERE `consumer_id`='{$pTranConsumerID}' && prev_reading_date='{$newLatestDate4}'";
$prevResult = $con->query($prevQuery);
if($prevResult->num_rows > 0){
    //echo "Transaction ALREADY EXIST Please Refresh the Page";
}else{
   $InsertTransaction2 = "INSERT INTO `mawadi_transaction` SET  `consumer_id`='{$PgClientID}',`start_day`='{$newLatestDate3}', `prev_reading_date`='{$newLatestDate4}', `prev_reading`='{$pLatestRead}', new_register ='N', `isdelete`='Y', `tran_show`='Y'";
   $qInsertTransaction2 = $con->query($InsertTransaction2);
   if($qInsertTransaction2 == TRUE)
   {
   $insertDueDate = "UPDATE `mawadi_transaction` SET `due_date`='{$next5WD2}' WHERE `id` = '{$PgTransactionID}'";
   $qinsertDueDate = $con->query($insertDueDate);
   }
}
// Include the main TCPDF library (search for installation path).
require_once('tcpdf.php');

// create new PDF document
$width =93;  
$height = 154; 
$pageLayout = array($width, $height);
//$pdf = new TCPDF('p', 'pt', $pageLayout, true, 'UTF-8', false);
$pdf = new TCPDF('L', PDF_UNIT, $pageLayout, true, 'UTF-8', false);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
//$orientation = ($height>$width) ? 'P' : 'L';  
//$pdf->addFormat("custom", $width, $height);  
//$pdf->reFormat("custom", $orientation);  
// set document information
$pdf->SetCreator(PDF_CREATOR);
//$pdf->SetAuthor('Nicola Asuni');
//$pdf->SetTitle('TCPDF Example 048');
///$pdf->SetSubject('TCPDF Tutorial');
//$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
// set default header data
//$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE.' 048', PDF_HEADER_STRING);

// set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
//
// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, 20.5, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
//$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
	require_once(dirname(__FILE__).'/lang/eng.php');
	$pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', 'B', 20);

// add a page
$pdf->AddPage();

$pdf->SetFont('helvetica', '', 8);


// Table with rowspans and THEAD
$tbl = <<<EOD
<table  cellpadding="2" cellspacing="2">
<thead>

</thead>
<tbody>
<tr>
   <td style="white-space: normal; width:90px;">ACCOUNT NO.</td>
   <td style="white-space: normal; width:100px;">$PgClientID</td>
   <td></td>
   <td></td>
   <td></td>
   <td></td>
</tr>
<tr>
   <td>NAME</td>
   <td style="white-space: normal; width:100px;">$pClientName</td>
   <td></td>
   <td></td>
   <td></td>
   <td></td>
   <td></td>
</tr>
<tr>
   <td>ADDRESS</td>
   <td>$pClientLocation</td>
   <td></td>
   <td></td>
   <td></td>
   <td></td>
   
</tr>  

<tr>
<td>Meter No.</td>
<td> $pClientMeterID </td>
<td style="white-space: normal; width:100px;">Period Covered </td>
<td style="white-space: normal; width:150px;">$newprevDate TO $newLatestDate</td>
</tr>
<tr>

   <td></td>
   
</tr>  
<tr>
   <td style="font-size: 7.1px;">Current Reading</td>
   <td style="font-size: 7.1px;">$pLatestRead</td>
   <td style="font-size: 7.1px;">Current Bill</td>
   <td style="font-size: 7.1px;">Php $pRates</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>
<tr>
   <td style="font-size: 7.1px;">Previous Reading</td>
   <td style="font-size: 7.1px;">$pPrevRead</td>
   <td style="font-size: 7.1px;">SC Disc</td>
   <td style="font-size: 7.1px;">$pIsDiscount</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>  
<tr>
   <td style="font-size: 7.1px;">Usage</td>
   <td style="font-size: 7.1px;">$pGetConsum</td>
   <td style="font-size: 7.1px;">FRANCHISE TAX</td>
   <td style="font-size: 7.1px;">$pIsFTDis</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr> 
<tr>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;">Arrears</td>
   <td style="font-size: 7.1px;">Php $Parrears</td>
</tr>
<tr>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;">TOTAL AMMOUNT DUE</td>
   <td style="font-size: 7.1px;">Php $pTotalamountDue</td>
</tr>
<tr>
   <td style="font-size: 7.1px;">PENALTY 10%</td>
   <td style="font-size: 7.1px;">Php $penalty</td>
   <td style="font-size: 7.1px; width:150px;">TOTAL AMMOUNT AFTER DUE DATE</td>
   <td style="font-size: 7.1px;">Php $tamountdueafterduedate</td>
   <td style="font-size: 7.1px;"></td>
</tr>  

</tbody>
</table>
EOD;
    
$pdf->writeHTML($tbl, true, false, false, false, '');

$clientName = $pClientName.".pdf";
// -----------------------------------------------------------------------------
    
//Close and output PDF document
$pdf->Output($clientName, 'I');
    
//============================================================+
// END OF FILE
//============================================================+
  
?>
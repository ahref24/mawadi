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
//$PgClientID = $_GET['gconid'];
$ClientCash = $_GET['ccash'];
$ClientChange = $_GET['cchange'];
date_default_timezone_set('Asia/Manila');
$dateprint = date("d-m-Y h:i:sa");
$datenow = date("m/d/y");
$datenow2 = date("d/m/y");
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
                             due_date,
                             insbal,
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
   $pTranDueDate = $row['due_date'];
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
   $pInsbal = $row['insbal']; 
   $pTotalamountDue1 = $pRates - $pIsDiscount;
   $pTotalamountDue = $pTotalamountDue1 - $pIsFTDis + $Parrears + $pInsbal;
   $pTotalamountDuenoA = $pTotalamountDue1 - $pIsFTDis;
   $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis+ $Parrears;
   $pTotalamountDue2noA = $pTotalamountDue1 - $pIsFTDis;
   $penalty = $pTotalamountDue2*'.10';
   $getroundedpenalty2 = number_format((float)$penalty, 2, '.', '');
   $tamountdueafterduedate = $getroundedpenalty2 + $pTotalamountDue;
   date_default_timezone_set('Asia/Manila');
   $newDtes = date("d-m-Y");
   $ifdate = new DateTime($newDtes);
   $ifdate2 = new DateTime($pTranDueDate);
   if($ifdate2 > $ifdate){
      $getThisPrice = $pTotalamountDue;
      $getroundedprice = number_format((float)$getThisPrice, 2, '.', '');
      $getroundedpenalty = "0";
   }else{
      $getThisPrice = $tamountdueafterduedate;
      $getroundedprice = number_format((float)$getThisPrice, 2, '.', '');
      $getroundedpenalty = number_format((float)$penalty, 2, '.', '');
   }
}
   
// Include the main TCPDF library (search for installation path).
require_once('tcpdf.php');

// create new PDF document
$width =254;  
$height = 254; 
$pageLayout = array($width, $height);
//$pdf = new TCPDF('p', 'pt', $pageLayout, true, 'UTF-8', false);
$pdf = new TCPDF('P', PDF_UNIT, $pageLayout, true, 'UTF-8', false);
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

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(FALSE, PDF_MARGIN_BOTTOM);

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
   <td style="white-space: normal; width:100px;">$pTranConsumerID</td>
   <td></td>
   <td></td>
   <td></td>
   <td>$datenow2</td>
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
   <td></td>
</tr>  
<tr>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
<td></td>
</tr>
<tr>
   <td style="font-size: 7.1px;">PAYMENT BREAKDOWN</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;">AMOUNT DUE</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>
<tr>
   <td style="font-size: 7.1px;">CURRENT</td>
   <td style="font-size: 7.1px;">Php $pRates</td>
   <td style="font-size: 7.1px;">W.TAX</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>  
<tr>
   <td style="font-size: 7.1px;">ARREARS</td>
   <td style="font-size: 7.1px;">Php $Parrears</td>
   <td style="font-size: 7.1px;">AMOUNT ENTERED</td>
   <td style="font-size: 7.1px;">Php $ClientCash</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr> 
<tr>
   <td style="font-size: 7.1px;">PENALTY</td>
   <td style="font-size: 7.1px;">Php $getroundedpenalty</td>
   <td style="font-size: 7.1px;">AMOUNT PAID</td>
   <td style="font-size: 7.1px;">Php $getroundedprice</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr> 
<tr>
   <td style="font-size: 7.1px;">INST. BAL.</td>
   <td style="font-size: 7.1px;">Php $pInsbal</td>
   <td style="font-size: 7.1px;">CHANGE</td>
   <td style="font-size: 7.1px;">Php $ClientChange</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr> 
<tr>
   <td style="font-size: 7.1px;">Disc. SC/FT</td>
   <td style="font-size: 7.1px;">Php $pIsDiscount / $pIsFTDis</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>  
<tr>
   <td style="font-size: 7.1px;">-----------------------</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>
<tr>
   <td style="font-size: 9.1px;">TOTAL:</td>
   <td style="font-size: 9.1px;">Php $getroundedprice</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>  
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px;">Received By: ______________</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>   
</tbody>
</table>
EOD;
    
$pdf->writeHTML($tbl, true, false, false, false, '');


// -----------------------------------------------------------------------------
    
//Close and output PDF document
$pdf->Output('RECEIPT.pdf', 'I');
    
//============================================================+
// END OF FILE
//============================================================+
  
?>
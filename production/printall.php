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


date_default_timezone_set('Asia/Manila');
$dateprint = date("d-m-Y h:i:sa");
$datenow = date("m/d/y");
$adddate = date('M-d-Y', strtotime($datenow. ' + 12 days'));
$startdate = date("Y-m-d");
$numberofdays = 10;
$tbl = "<table>";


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
                             mawadi_transaction.extra_mat as exmats,
                             mawadi_consumer_info.consumer_name as cname,
                             mawadi_consumer_info.consumer_type as ctype2,
                             mawadi_consumer_info.consumer_location as cloc,
                             mawadi_consumer_info.meter_id as cmetid,
                             mawadi_consumer_info.consumer_reader_id as cuszone
                      FROM mawadi_transaction
                      INNER JOIN mawadi_consumer_info
                      ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                      WHERE tran_show='NP'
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
   $pGetConsum = (int)$row['consume']; 
   $pRates = number_format((float)$row['rates'], 2, '.', ''); 
   $pIsDiscount = number_format((float)$row['scdiscount'], 2, '.', ''); 
   $pIsFTDis = number_format((float)$row['ftdiscount'], 2, '.', ''); 
   $pInsBal = number_format((float)$row['insbal'], 2, '.', ''); 
   $Parrears = number_format((float)$row['arrears'], 2, '.', '');    
   $PDueDate = $row['due_date']; 
   $pExMats = number_format((float)$row['exmats'], 2, '.', ''); 
   $next5WD = date("F/d/Y", strtotime($PDueDate));
   $pTotalamountDue1 = $pRates - $pIsDiscount;
   $pTotalamountDues = $pTotalamountDue1 - $pIsFTDis + $Parrears + $pInsBal + $pExMats;
   $pTotalamountDue = number_format((float)$pTotalamountDues, 2, '.', '');
   $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis;
   $penaltyss = number_format((float)$pRates, 2, '.', '')*'.10';
   $penalty = number_format((float)$penaltyss, 2, '.', '');
   $tamountdueafterduedatesss = $penalty + $pTotalamountDue;
   $tamountdueafterduedate = number_format((float)$tamountdueafterduedatesss, 2, '.', '');

   $UpdateArrNewTransaction = "UPDATE mawadi_transaction
                            SET arrears = '{$tamountdueafterduedate}'
                            WHERE consumer_id='{$pTranConsumerID}' && tran_show='Y' && prev_reading='{$pLatestRead}'";
   $qUpdateArrNewTransaction = $con->query($UpdateArrNewTransaction);
   if ($qUpdateArrNewTransaction == TRUE) {
       $UpdateArrNewTransaction2 = "UPDATE mawadi_transaction
                            SET penalty = '{$penalty}'
                            WHERE consumer_id='{$pTranConsumerID}' && tran_show='NP'";
       $qUpdateArrNewTransaction2 = $con->query($UpdateArrNewTransaction2);
   }
   // weekdays count

         
        //if toda
   // weekdays count -end-
$tbl .= <<<EOD
<table border="1" cellpadding="2" cellspacing="2">
<thead>
 <tr style="background-color:#00cccc;font-size:1em">
  <th width="300" align="center"><b>MABITAC WATER DISTRICT</b></th>
 </tr>
 <tr align="center">
    <th width="300">BRGY. LIBIS NG NAYON MABITAC, LAGUNA <BR> <B>BILLING STATEMENT</B></th>
 </tr>
 <tr align="center" border="0" style="border:0px">
    <th width="300"></th>
 </tr>
</thead>
<tbody>
 <tr>
    <td width="100" align="center" style="background-color:#00cccc;">ACCOUNT NO.</td>
    <td width="100" align="center" style="background-color:#00cccc;">METER NO.</td>
    <td width="98" align="center" style="background-color:#00cccc;">DATE</td>
 </tr>
 <tr>
    <td width="100" align="center">$pTranConsumerID</td>
    <td width="100" align="center">$pClientMeterID</td>
    <td width="98" align="center">$datenow</td>
 </tr>
 <tr>
 <td width="100" style="background-color:#00cccc;">NAME</td>
 <td width="200" align="center"><b>$pClientName</b></td>
 </tr>
 <tr>
 <td width="100" style="background-color:#00cccc;">TYPE</td>
 <td width="200" align="center"><b>$pClientType</b></td>
 </tr>
 <tr>
 <td width="100" style="background-color:#00cccc;">ADDRESS</td>
 <td width="200" align="center"><b>$pClientLocation</b></td>
 </tr>
 <tr>
 <td width="100" style="background-color:#00cccc;">DUE DATE</td>
 <td width="200" align="center"><b>$next5WD</b></td>
 </tr>
 <tr align="center" border="0">
    <th width="302"></th>
 </tr>
 <tr>
    <td width="100" align="center" style="background-color:#00cccc;">PERIOD COVERED</td>
    <td width="100" align="center" style="background-color:#00cccc;">READING</td>
    <td width="98" align="center" style="background-color:#00cccc;">CU.M.</td>
 </tr>
 <tr>
    <td width="50" align="center" style="font-size:7">FROM</td>
    <td width="50" align="center" style="font-size:7">TO</td>
    <td width="50" align="center" style="font-size:7">PREV.</td>
    <td width="50" align="center" style="font-size:7">PRESENT</td>
    <td width="96" align="center" style="font-size:7">USED</td>
 </tr>
 <tr>
    <td width="50" align="center" style="font-size:7">$newprevDate</td>
    <td width="50" align="center" style="font-size:7">$newLatestDate</td>
    <td width="50" align="center" style="font-size:7">$pPrevRead</td>
    <td width="50" align="center" style="font-size:7">$pLatestRead</td>
    <td width="96" align="center" style="font-size:7">$pGetConsum</td>
 </tr>
 <tr>
 <td width="150" align="right"><b>CURRENT</b></td>
 <td width="150" align="center"><b>$pRates</b></td>
 </tr>
 <tr>
 <td width="150" align="right">SC DISCT 5%</td>
 <td width="150" align="center"><b>$pIsDiscount</b></td>
 </tr>
 <tr>
 <td width="150" align="right">FRANCHISE TAX 2%</td>
 <td width="150" align="center">$pIsFTDis</td>
 </tr>
 <tr>
 <td width="150" align="right">INST. BAL.</td>
 <td width="150" align="center">$pInsBal</td>
 </tr>
 <tr>
 <td width="150" align="right">Extra Materials</td>
 <td width="150" align="center">$pExMats</td>
 </tr>
 <tr>
 <td width="150" align="right">ARREARS</td>
 <td width="150" align="center">$Parrears</td>
 </tr>
 <tr>
 <td width="150" align="right"><b>TOTAL AMMOUNT DUE</b></td>
 <td width="150" align="center"><b>$pTotalamountDue</b></td>
 </tr>
 <tr>
 <td width="150" align="right">PENALTY 10%</td>
 <td width="150" align="center">$penalty</td>
 </tr>
 <tr>
 <td width="150" align="right">TOTAL AMMOUNT AFTER DUE DATE</td>
 <td width="150" align="center"><b>$tamountdueafterduedate</b></td>
 </tr>
 </tbody>
</table>
<table>
<tr>
<td><br> </td>
</tr>
<tr style="font-size:1em">
    <td><br>* A PENALTY CHARGE will be added to your current bill if</td>
</tr>
<tr style="font-size:1em">
    <td>payment is received after the due Dates.</td>
</tr>
<tr style="font-size:1em">
    <td>* MAWADI reserves the right to discontinue service in case the</td>
</tr>
<tr style="font-size:1em">
    <td>Customer is in arrears in the payment of bills for two(2)</td>
</tr>
<tr style="font-size:1em">
    <td>cummulative months.</td>
</tr>
<tr style="font-size:1em">
    <td>*For your billing inquiries and other concerns, you can come to</td>
</tr>
<tr style="font-size:1em">
    <td>our business office</td>
</tr>
<tr style="font-size:1em;color:red">
    <td><u>Paki dala po ang ating bill. Sa tuwing tayo po ay mag babayad</u></td>
</tr>
<tr>
    <td></td>
</tr>
</table>

EOD;
}
date_default_timezone_set('Asia/Manila');
$date2 = date("d-m-Y");
$dateDay = date("d");
$newLatestDate3 = date("d", strtotime($pLatestReadDate2));
$newLatestDate4 = date("d-m-Y", strtotime($pLatestReadDate2));


// Include the main TCPDF library (search for installation path).
require_once('tcpdf.php');

// create new PDF document
$width =226;  
$height = 356; 
$pageLayout = array($width, $height);
// create new PDF document
//$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf = new TCPDF('P', PDF_UNIT, $pageLayout, true, 'UTF-8', false);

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
//$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
//$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
//$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
  require_once(dirname(__FILE__).'/lang/eng.php');
  $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', 'B', 8);

// add a page
$pdf->AddPage();
$pdf->resetColumns();
$pdf->setEqualColumns(2, 100);  // KEY PART -  number of cols and width
$pdf->selectColumn();

// Table with rowspans and THEAD
$tbl .="</table>";


$pdf->writeHTML($tbl, true, false, false, false, '');
$pdf->resetColumns();
$pdf->SetFont('helvetica', '', 8);


// -----------------------------------------------------------------------------
    
//Close and output PDF document
$pdf->Output('example_048.pdf', 'I');
    
//============================================================+
// END OF FILE
//============================================================+
  
?> 
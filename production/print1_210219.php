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
$ides = $_GET['idto'];
$ides2 = $_GET['idito2'];
$amm = $_GET['aamm'];
$ammdis = $_GET['aamm']*'.05';
$diss = $_GET['diss'];
$suser = $_GET['snduser'];
date_default_timezone_set('Asia/Manila');
$dateprint = date("d-m-Y h:i:sa");
$datenow = date("m/d/y");
$adddate = date('M-d-Y', strtotime($datenow. ' + 12 days'));
$startdate = date("Y-m-d");
$numberofdays = 10;

$d = new DateTime( $startdate );
$t = $d->getTimestamp();

// loop for X days
for($i=0; $i<$numberofdays; $i++){

    // add 1 day to timestamp
    $addDay = 86400;

    // get what day it is next day
    $nextDay = date('w', ($t+$addDay));

    // if it's Saturday or Sunday get $i-1
    if($nextDay == 0 || $nextDay == 6) {
        $i--;
    }

    // modify timestamp, add 1 day
    $t = $t+$addDay;
}

$d->setTimestamp($t);

//echo $d->format('Y-m-d'). "\n";
$bisnesDay = $d->format('M-d-Y');

if ($diss == "Y"){
    $InsertAmmountS = mysqli_query($con, "UPDATE mawadi_transaction SET rates = '{$amm}', scdiscount = '{$ammdis}', printdatentime = '{$dateprint}', printusername = '{$suser}' WHERE id = '{$ides2}'");
}elseif($diss == 'N'){
    $InsertAmmountS2=mysqli_query($con, "UPDATE mawadi_transaction SET rates = '{$amm}', printdatentime = '{$dateprint}', printusername = '{$suser}' WHERE id = '{$ides2}'");
}
$SelectTrans = mysqli_query($con, "SELECT *,
                                    mawadi_consumer_info.meter_id as mid,
                                    mawadi_consumer_info.consumer_name as cname,
                                    mawadi_consumer_info.consumer_location as cloc,
                                    mawadi_consumer_info.isdisc as dis
                                   FROM 
                                    mawadi_transaction 
                                   INNER JOIN mawadi_consumer_info
                                   ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                                   WHERE id = '{$ides}'");

    while($row = mysqli_fetch_array($SelectTrans))
    {
       $consumer_ID = $row['consumer_id'];
       $meterID     = $row['mid'];
       $Cnames      = $row['cname'];
       $Clocs       = $row['cloc'];
       $originalDate = $row['prev_reading_date'];
       $newDate = date("d-M-y", strtotime($originalDate)); 
       $originalDateto = $row['new_reading_date'];
       $newDateto = date("d-M-y", strtotime($originalDateto)); 
       $prevRead = $row['prev_reading'];
       $newRead  = $row['consumer_new_reading'];
       $consume  = $row['consume'];
       $discount = $row['dis'];
       $prices   = $row['rates'];
       $scdisc   = $row['scdiscount'];
       $tad      = $prices - $scdisc;
       $penalty  = $tad*'.10';
       $ifpenalty = $penalty+$tad;
    }
// Include the main TCPDF library (search for installation path).
require_once('tcpdf.php');

// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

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
$pdf->SetFont('helvetica', 'B', 20);

// add a page
$pdf->AddPage();

$pdf->SetFont('helvetica', '', 8);


// Table with rowspans and THEAD
$tbl = <<<EOD
<table border="1" cellpadding="2" cellspacing="2">
<thead>
 <tr style="background-color:#00cccc;font-size:2em">
  <th width="450" align="center"><b>MABITAC WATER DISTRICT</b></th>
 </tr>
 <tr align="center">
    <th width="450">BRGY. LIBIS NG NAYON MABITAC, LAGUNA <BR> <B>BILLING STATEMENT</B></th>
 </tr>
 <tr align="center" border="0" style="border:0px">
    <th width="450"></th>
 </tr>
 <tr align="center" border="0" style="border:0px">
    <th width="450"></th>
 </tr>
</thead>
<tbody>
 <tr>
    <td width="150" align="center" style="background-color:#00cccc;">ACCOUNT NO.</td>
    <td width="149" align="center" style="background-color:#00cccc;">METER NO.</td>
    <td width="149" align="center" style="background-color:#00cccc;">DATE</td>
 </tr>
 <tr>
    <td width="150" align="center">$consumer_ID</td>
    <td width="149" align="center">$meterID</td>
    <td width="149" align="center">$datenow</td>
 </tr>
 <tr>
 <td width="175" style="background-color:#00cccc;">NAME</td>
 <td width="275" align="center"><b>$Cnames</b></td>
 </tr>
 <tr>
 <td width="175" style="background-color:#00cccc;">ADDRESS</td>
 <td width="275" align="center"><b>$Clocs</b></td>
 </tr>
 <tr>
 <td width="175" style="background-color:#00cccc;">DUE DATE</td>
 <td width="275" align="center"><b>$bisnesDay</b></td>
 </tr>
 <tr align="center" border="0">
    <th width="451"></th>
 </tr>
 <tr>
    <td width="150" align="center" style="background-color:#00cccc;">PERIOD COVERED</td>
    <td width="149" align="center" style="background-color:#00cccc;">READING</td>
    <td width="149" align="center" style="background-color:#00cccc;">CU.M.</td>
 </tr>
 <tr>
    <td width="75" align="center">FROM</td>
    <td width="73" align="center">TO</td>
    <td width="75" align="center">PREV.</td>
    <td width="72" align="center">PRESENT</td>
    <td width="149" align="center">USED</td>
 </tr>
 <tr>
    <td width="75" align="center">$newDate</td>
    <td width="73" align="center">$newDateto</td>
    <td width="75" align="center">$prevRead</td>
    <td width="72" align="center">$newRead</td>
    <td width="149" align="center">$consume</td>
 </tr>
 <tr>
 <td width="225" align="right"><b>CURRENT</b></td>
 <td width="225" align="center"><b>$prices</b></td>
 </tr>
 <tr>
 <td width="225" align="right">SC DISCT 5%</td>
 <td width="225" align="center"><b>$scdisc</b></td>
 </tr>
 <tr>
 <td width="225" align="right">FRANCHISE TAX 2%</td>
 <td width="225" align="center">-</td>
 </tr>
 <tr>
 <td width="225" align="right">INST. BAL.</td>
 <td width="225" align="center">-</td>
 </tr>
 <tr>
 <td width="225" align="right">ARREARS</td>
 <td width="225" align="center">-</td>
 </tr>
 <tr>
 <td width="225" align="right"><b>TOTAL AMMOUNT DUE</b></td>
 <td width="225" align="center"><b>$tad</b></td>
 </tr>
 <tr>
 <td width="225" align="right">PENALTY 10%</td>
 <td width="225" align="center">$penalty</td>
 </tr>
 <tr>
 <td width="225" align="right">TOTAL AMMOUNT AFTER DUE DATE</td>
 <td width="225" align="center"><b>$ifpenalty</b></td>
 </tr>
 </tbody>
</table>
<table>
<tr>
<td><br> </td>
</tr>
<tr style="font-size:1.5em">
    <td><br>* A PENALTY CHARGE will be added to your current bill if</td>
</tr>
<tr style="font-size:1.5em">
    <td>payment is received after the due Dates.</td>
</tr>
<tr style="font-size:1.5em">
    <td>* MAWADI reserves the right to discontinue service in case the</td>
</tr>
<tr style="font-size:1.5em">
    <td>Customer is in arrears in the payment of bills for two(2)</td>
</tr>
<tr style="font-size:1.5em">
    <td>cummulative months.</td>
</tr>
<tr style="font-size:1.5em">
    <td>*For your billing inquiries and other concerns, you can come to</td>
</tr>
<tr style="font-size:1.5em">
    <td>our business office</td>
</tr>
<tr style="font-size:1.5em;color:red">
    <td><u>Paki dala po ang ating bill. Sa tuwing tayo po ay mag babayad</u></td>
</tr>
</table>
EOD;
    
$pdf->writeHTML($tbl, true, false, false, false, '');


// -----------------------------------------------------------------------------
    
//Close and output PDF document
$pdf->Output('example_048.pdf', 'I');
    
//============================================================+
// END OF FILE
//============================================================+
  
?>
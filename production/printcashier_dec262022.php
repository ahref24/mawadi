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
$CashtoWord = $_GET['mtw'];
$csword2 = str_replace('_', ' ', $CashtoWord);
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
                             penalty,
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
   $pRates = (float)$row['rates']; 
   $pIsDiscount = number_format((float)$row['scdiscount'], 2, '.', ''); 
   $pIsFTDis = number_format((float)$row['ftdiscount'], 2, '.', '');  
   $Parrears = number_format((float)$row['arrears'], 2, '.', '');  
   $pInsbal = number_format((float)$row['insbal'], 2, '.', '');  
   $pExMats = number_format((float)$row['exmats'], 2, '.', ''); 
   $pently = number_format((float)$row['penalty'], 2, '.', ''); 
   $pTotalamountDue1 = $pRates - $pIsDiscount;
   $pTotalamountDues = $pTotalamountDue1 - $pIsFTDis + $Parrears + $pInsbal + $pExMats;
   $pTotalamountDue = number_format((float)$pTotalamountDues, 2, '.', '');
   $pTotalamountDuenoA = $pTotalamountDue1 - $pIsFTDis;
   $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis+ $Parrears;
   $pTotalamountDue2noA = $pTotalamountDue1 - $pIsFTDis;
   $penalty = $pTotalamountDue2 + $pently;
   $getroundedpenalty2 = number_format((float)$penalty, 2, '.', '');
   $tamountdueafterduedate = $getroundedpenalty2 + $pTotalamountDue;
   date_default_timezone_set('Asia/Manila');
   $newDtes = date("d-m-Y");
   $ifdate = new DateTime($newDtes);
   $ifdate2 = new DateTime($pTranDueDate);
   $space = " ";
   if($ifdate2 > $ifdate){
      $getThisPrice = $pTotalamountDue;
      $getroundedprice = number_format((float)$getThisPrice, 2, '.', '');
      $getroundedpenalty = "0";
   }else{
      $getThisPrice = $getroundedpenalty2;
      $getroundedprice = number_format((float)$getThisPrice, 2, '.', '');
      $getroundedpenalty = number_format((float)$penalty, 2, '.', '');
   }
}
 //  $f = new NumberFormatter("en", NumberFormatter::SPELLOUT);

function convert_number_to_words($number) {

$hyphen      = '-';
$conjunction = ' and ';
$separator   = ', ';
$negative    = 'negative ';
$decimal     = ' point ';
$dictionary  = array(
    0                   => 'zero',
    1                   => 'one',
    2                   => 'two',
    3                   => 'three',
    4                   => 'four',
    5                   => 'five',
    6                   => 'six',
    7                   => 'seven',
    8                   => 'eight',
    9                   => 'nine',
    10                  => 'ten',
    11                  => 'eleven',
    12                  => 'twelve',
    13                  => 'thirteen',
    14                  => 'fourteen',
    15                  => 'fifteen',
    16                  => 'sixteen',
    17                  => 'seventeen',
    18                  => 'eighteen',
    19                  => 'nineteen',
    20                  => 'twenty',
    30                  => 'thirty',
    40                  => 'fourty',
    50                  => 'fifty',
    60                  => 'sixty',
    70                  => 'seventy',
    80                  => 'eighty',
    90                  => 'ninety',
    100                 => 'hundred',
    1000                => 'thousand',
    1000000             => 'million',
    1000000000          => 'billion',
    1000000000000       => 'trillion',
    1000000000000000    => 'quadrillion',
    1000000000000000000 => 'quintillion'
);

if (!is_numeric($number)) {
    return false;
}

if (($number >= 0 && (int) $number < 0) || (int) $number < 0 - PHP_INT_MAX) {
    // overflow
    trigger_error(
        'convert_number_to_words only accepts numbers between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX,
        E_USER_WARNING
    );
    return false;
}

if ($number < 0) {
    return $negative . convert_number_to_words(abs($number));
}

$string = $fraction = null;

if (strpos($number, '.') !== false) {
    list($number, $fraction) = explode('.', $number);
}

switch (true) {
    case $number < 21:
        $string = $dictionary[$number];
        break;
    case $number < 100:
        $tens   = ((int) ($number / 10)) * 10;
        $units  = $number % 10;
        $string = $dictionary[$tens];
        if ($units) {
            $string .= $hyphen . $dictionary[$units];
        }
        break;
    case $number < 1000:
        $hundreds  = $number / 100;
        $remainder = $number % 100;
        $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
        if ($remainder) {
            $string .= $conjunction . convert_number_to_words($remainder);
        }
        break;
    default:
        $baseUnit = pow(1000, floor(log($number, 1000)));
        $numBaseUnits = (int) ($number / $baseUnit);
        $remainder = $number % $baseUnit;
        $string = convert_number_to_words($numBaseUnits) . ' ' . $dictionary[$baseUnit];
        if ($remainder) {
            $string .= $remainder < 100 ? $conjunction : $separator;
            $string .= convert_number_to_words($remainder);
        }
        break;
}

if (null !== $fraction && is_numeric($fraction)) {
    $string .= $decimal;
    $words = array();
    foreach (str_split((string) $fraction) as $number) {
        $words[] = $dictionary[$number];
    }
    $string .= implode(' ', $words);
}

return $string;
}

//$nop = convert_number_to_words($pTotalamountDue);
$wp = convert_number_to_words($getroundedprice);
$removeZero = substr($wp,0,-4);
//$obb = preg_replace('/\s+/', '_', $nop);
$obb2 = preg_replace('/\s+/', '_', $wp);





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
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 10.1px;">$pTranConsumerID</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;"></td>
</tr>   
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;"></td>
</tr>  
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;">$datenow2</td>
</tr>
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;">$pClientName</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;">$pClientLocation</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;">$removeZero</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr> 
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;">$getroundedprice</td>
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
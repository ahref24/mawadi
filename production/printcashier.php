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
$ClientCash = $_GET['ccash'];
$ClientChange = $_GET['cchange'];
$CashtoWord = $_GET['mtw'];
$prevBmoth = $_GET['bmonth'];
$csword2 = str_replace('_', ' ', $CashtoWord);
date_default_timezone_set('Asia/Manila');
$dateprint = date("d-m-Y h:i:sa");
$datenow = date("m/d/y");
$datenow2 = date("m/d/y");
$adddate = date('M-d-Y', strtotime($datenow . ' + 12 days'));
$startdate = date("Y-m-d");
$dateForBM = date("d-m-Y");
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
while ($row = mysqli_fetch_array($qSelectTransaction)) {
   $pClientName = $row['cname'];
   $pTranDueDate = $row['due_date'];
   $pClientType = $row['ctype2'];
   $pTranConsumerID = $row['ctranID'];
   $pClientLocation = $row['cloc'];
   $pClientMeterID = $row['cmetid'];
   $pClientZoning = $row['cuszone'];
   $pPrevReadDate = $row['new_reading_date'];
   $pPrevReadDateBM = $row['prev_reading_date'];
   $pPrevRead = $row['prev_reading'];
   $newprevDate = date("d-M-y", strtotime($pPrevReadDate));
   $newprevDateBM = date("M-Y", strtotime($pPrevReadDate));
   $newprevDateBMIF = date("Y", strtotime($pPrevReadDate));
   $pLatestReadDate = $row['new_reading_date'];
   $pLatestReadDate2 = $row['new_reading_date'];
   $pLatestRead = $row['consumer_new_reading'];
   $newLatestDate = date("d-M-y", strtotime($pLatestReadDate));
   $newLatestDate2 = date("Y-m-d", strtotime($pLatestReadDate2));
   $pGetConsum = $row['consume'];
   $pRates = (float) $row['rates'];
   $pIsDiscount = number_format((float) $row['scdiscount'], 2, '.', '');
   $pIsFTDis = number_format((float) $row['ftdiscount'], 2, '.', '');
   $Parrears = number_format((float) $row['arrears'], 2, '.', '');
   $pInsbal = number_format((float) $row['insbal'], 2, '.', '');
   $pExMats = number_format((float) $row['exmats'], 2, '.', '');
   $pently = number_format((float) $row['penalty'], 2, '.', '');
   $pTotalamountDue1 = $pRates - $pIsDiscount;
   $pTotalamountDues = $pTotalamountDue1 - $pIsFTDis + $Parrears + $pInsbal + $pExMats;
   $pTotalamountDue = number_format((float) $pTotalamountDues, 2, '.', '');
   $pTotalamountDuenoA = $pTotalamountDue1 - $pIsFTDis;
   $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis + $Parrears;
   $pTotalamountDue2noA = $pTotalamountDue1 - $pIsFTDis;
   $penalty = $pTotalamountDue2 + $pently;
   $getroundedpenalty2 = number_format((float) $penalty, 2, '.', '');
   $tamountdueafterduedate = $getroundedpenalty2 + $pTotalamountDue;
   date_default_timezone_set('Asia/Manila');
   $newDtes = date("d-m-Y");
   $ifdate = new DateTime($newDtes);
   $ifdate2 = new DateTime($pTranDueDate);
   $space = " ";
   if ($ifdate2 >= $ifdate) {
      $getThisPrice = $pTotalamountDue;
      $getroundedprice = number_format((float) $getThisPrice, 2, '.', '');
      $getroundedpenalty = "0";
   } else {
      $getThisPrice = $getroundedpenalty2;
      $getroundedprice = number_format((float) $getThisPrice, 2, '.', '');
      $getroundedpenalty = number_format((float) $penalty, 2, '.', '');
   }
   $getTheBilingMonth =
      "SELECT transaction_id ,billing_month,
               mawadi_transaction.new_reading_date as getYear
         FROM cash_collection
            INNER JOIN mawadi_transaction
            ON mawadi_transaction.id = cash_collection.transaction_id
         WHERE client_id = '{$pTranConsumerID}'
         AND date_inserted = '{$dateForBM}'
         ORDER BY transaction_id asc";
   $qGetTheBilingMonth = $con->query($getTheBilingMonth);
   while ($rowBM = mysqli_fetch_array($qGetTheBilingMonth)) {
      $finalBM = $rowBM['billing_month'];
      $finalBM2 = date("M", strtotime($finalBM));
      $transIDss = $rowBM['transaction_id'];
      $lastBM = $rowBM['getYear'];
      $newprevDateBM2 = date("M", strtotime($pPrevReadDateBM));
      $newprevDateBMIF;
      $prevBMIF = date("Y", strtotime($lastBM));
      if($prevBMIF == $newprevDateBMIF)
      {
         $prevBM = "";
      }else{$prevBM = date("Y-", strtotime($lastBM));}
      if($prevBmoth == "00"){
         $showBM = "";
      }else{ $showBM=$prevBmoth."-";}
   }
}
//  $f = new NumberFormatter("en", NumberFormatter::SPELLOUT);

function convert_number_to_words($number)
{

   $hyphen = '-';
   $conjunction = ' ';
   $separator = ', ';
   $negative = 'negative ';
   $decimal = ' Pesos and ';
   $dictionary = array(
      0 => 'Zero',
      1 => 'One',
      2 => 'Two',
      3 => 'Three',
      4 => 'Four',
      5 => 'Five',
      6 => 'Six',
      7 => 'Seven',
      8 => 'Eight',
      9 => 'Nine',
      10 => 'Ten',
      11 => 'Eleven',
      12 => 'Twelve',
      13 => 'Thirteen',
      14 => 'Fourteen',
      15 => 'Fifteen',
      16 => 'Sixteen',
      17 => 'Seventeen',
      18 => 'Eighteen',
      19 => 'Nineteen',
      20 => 'Twenty',
      30 => 'Thirty',
      40 => 'Forty',
      50 => 'Fifty',
      60 => 'Sixty',
      70 => 'Seventy',
      80 => 'Eighty',
      90 => 'Ninety',
      100 => 'Hundred',
      1000 => 'Thousand',
      1000000 => 'Million',
      1000000000 => 'Billion',
      1000000000000 => 'Trillion',
      1000000000000000 => 'Quadrillion',
      1000000000000000000 => 'Quintillion'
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
         $tens = ((int) ($number / 10)) * 10;
         $units = $number % 10;
         $string = $dictionary[$tens];
         if ($units) {
            $string .= $hyphen . $dictionary[$units];
         }
         break;
      case $number < 1000:
         $hundreds = $number / 100;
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
      $fractionAsNumber = (int) $fraction; // Convert fraction to integer
      if ($fractionAsNumber > 0) { // Check if fraction is greater than 0
         $string .= $decimal;
         $words = array();
         foreach (str_split((string) $fraction) as $number) {
            $words[] = $dictionary[$number];
         }
         $string .= implode(' ', $words);
      }
   }

   return $string;
}

//$nop = convert_number_to_words($pTotalamountDue);
$wp = convert_number_to_words($getroundedprice);
$removeZero = substr($wp, 0, -4);
//$obb = preg_replace('/\s+/', '_', $nop);
$obb2 = preg_replace('/\s+/', '_', $wp);





// Include the main TCPDF library (search for installation path).
require_once('tcpdf.php');

// create new PDF document
$width = 620;
$height = 420;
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
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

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
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
   require_once(dirname(__FILE__) . '/lang/eng.php');
   $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('times', 'B', 20);

// add a page
$pdf->AddPage();

$pdf->SetFont('times', '', 14);
$pdf->SetXY(15, 8);

// Table with rowspans and THEAD
$tbl = <<<EOD
<table cellpadding="2" cellspacing="2" border="0">
<thead>

</thead>
<tbody> 
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 45.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 12px;"></td>
</tr> 
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 24.1px; width:155px;">$pTranConsumerID</td>	
   <td style="font-size: 24.1px; width:190px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;"></td>
</tr>   
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px; width:100px;"></td>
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
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; height:40px; font-size: 15px;"></td>
</tr> 
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px; width:200px;"></td>
   <td style="white-space: normal; width:250px; font-size: 27.1px;">$datenow2</td>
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
   <td style="white-space: normal; width:550px; font-size: 24.1px;">$pClientName</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
</tr>
<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 24.1px;">$pClientLocation</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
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
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:300px; font-size: 15px;"></td>
</tr> 

<tr>
   <td style="font-size: 9.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="white-space: normal; width:700px; font-size: 24.1px;">$wp</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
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
   <td style="font-size: 7.1px; width:160px;"></td>
   <td style="white-space: normal; width:510px; font-size: 25.1px;">$getroundedprice</td>
   <td style="white-space: normal; width:300px; font-size: 25.1px;">BM $showBM$newprevDateBM</td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
   <td style="font-size: 7.1px;"></td>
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
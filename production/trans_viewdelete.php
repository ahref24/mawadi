<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'includes/connect.php';


  $pNewID     = mysqli_real_escape_string($con,$_GET['tid']);
  $pRegStatus     = mysqli_real_escape_string($con,$_GET['rstatus']);
  $pStartDay2     = mysqli_real_escape_string($con,$_GET['sday']);
  $pManualInput     = mysqli_real_escape_string($con,$_GET['minput']);
  $pLatestReading     = mysqli_real_escape_string($con,$_GET['glatest']);
  $pTransID           = mysqli_real_escape_string($con,$_GET['trid']);
  $pConID           = mysqli_real_escape_string($con,$_GET['cnmerid']);
  $pPrevRead           = mysqli_real_escape_string($con,$_GET['pred']);
  $pDateReading           = mysqli_real_escape_string($con,$_GET['dread']);
  $pSCDiscount           = mysqli_real_escape_string($con,$_GET['gsc']);
  $pFTDiscount           = mysqli_real_escape_string($con,$_GET['gft']);
  $pConsumerType           = mysqli_real_escape_string($con,$_GET['gcctype']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("m-d-Y");
  $adddate = date('m-d-Y', strtotime($datenow. ' + 10 days'));
  $newDate = date("d-M-y", strtotime($originalDate));
  $newDategReaddate = date("d-m-Y", strtotime($pDateReading));
  $pConsume =   $pLatestReading -  $pPrevRead;
      $date3 = date("d-m-Y");
    $dateDay = date("d");
  if($pConsumerType == 'Residential')
  {
    if( $pRegStatus == "Y" && ($pStartDay2 >= "11")&& ($pConsume >= "1" && $pConsume <= "10")&& ($pConsume >= "1" && $pConsume <= "10"))
    {
      $rateG = $pManualInput;
      if($pSCDiscount == 'Y')
      {
        $TotalRates = $rateG*'.05';
      }else{ $TotalRates = "-"; }
      if($pFTDiscount == 'Y')
      {
        $TotalRatesft = $rateG*'.020';
      }else{ $TotalRatesft = "-";}


      
    }else{
    $GetResidentialRate = "SELECT rate FROM consume_rate WHERE consume='{$pConsume}'";
    $qGetResidentialRate = $con->query($GetResidentialRate);
    while($resirow = mysqli_fetch_array($qGetResidentialRate)){
        $rateG = $resirow['rate'];
        if($pSCDiscount == 'Y')
        {
          $TotalRates = $rateG*'.05';
        }else{ $TotalRates = "-"; }
        if($pFTDiscount == 'Y')
        {
          $TotalRatesft = $rateG*'.020';
        }else{ $TotalRatesft = "-";}
      } 
      
    }
  }
  
  if($pConsumerType == 'Commercial')
  {
    if( $pRegStatus == "Y" && ($pStartDay2 >= "11")&& ($pConsume >= "1" && $pConsume <= "10"))
    {
      $rateG = $pManualInput;
      if($pSCDiscount == 'Y')
      {
        $TotalRates = $rateG*'.05';
      }else{ $TotalRates = "-"; }
      if($pFTDiscount == 'Y')
      {
        $TotalRatesft = $rateG*'.020';
      }else{ $TotalRatesft = "-";}
    }else{
    $GetCommercialRate = "SELECT rate FROM consume_rate_comercial WHERE consume='{$pConsume}'";
    $qGetCommercialRate = $con->query($GetCommercialRate);
    while($comirow = mysqli_fetch_array($qGetCommercialRate)){
        $rateG = $comirow['rate'];
        if($pSCDiscount == 'Y')
        {
          $TotalRates = $rateG*'.05';
        }else{ $TotalRates = "-";}
        if($pFTDiscount == 'Y')
        {
          $TotalRatesft = $rateG*'.020';
        }else{ $TotalRatesft = "-";}
      }
    }
  }

  $UpdateTransaction = "UPDATE mawadi_transaction SET new_reading_date='{$newDategReaddate}', consumer_new_reading='{$pLatestReading}', tran_show = 'NP', ar = 'Y', consume = '{$pConsume}', scdiscount = '{$TotalRates}', ftdiscount = '{$TotalRatesft}', rates = '{$rateG}'  WHERE id = '{$pTransID}'";
  $qUpdateTransaction = $con->query($UpdateTransaction);
  if ($qUpdateTransaction == TRUE) {
    $InsertNewTransaction2 ="INSERT INTO `mawadi_transaction` SET  `consumer_id`='{$pConID}',`start_day`='{$dateDay}', `prev_reading_date`='{$newDategReaddate}', `prev_reading`='{$pLatestReading}', new_register ='N', `isdelete`='Y', `tran_show`='Y'";
      $qInsertNewTransaction2 = $con->query($InsertNewTransaction2);


  }




?>
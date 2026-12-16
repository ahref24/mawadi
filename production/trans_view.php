<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])) {
  header('location:index.php');
} elseif ($_SESSION['status'] != 'AD') {
  header('location:index.php');
}

if (isset($_GET['action']) == 'getype1') {

  $SelectBilling = "SELECT DISTINCT mawadi_transaction.consumer_id, mawadi_consumer_info.consumer_name as cname FROM mawadi_transaction INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id WHERE tran_show = 'Y' ORDER BY mawadi_transaction.consumer_id ";
  $qSelectBilling = $con->query($SelectBilling);

  $data = "<div class=col-md-12 col-sm-12 col-xs-12 form-group has-feedback>";
  $data .= "<select class=select2_single form-control tabindex=-1 name=select2_single id=paymentType2 onchange=getClient(this);>";
  $data .= "<option>SELECT CLIENT</option>";
  while ($row = mysqli_fetch_array($qSelectBilling)) {
    $CListPayID = $row['consumer_id'];
    $CListPayName = $row['cname'];
    $data .= "<option value=" . $CListPayID . ">" . $CListPayID . " " . $CListPayName . "</option>";
  }
  $data .= "</select></div>";
  echo $data;

  exit();
}

if (isset($_GET['actionshow']) == 'showclient') {

  $pConID = mysqli_real_escape_string($con, $_GET['clientidnum']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("m-d-Y");
  $adddate2 = date('m-d-Y', strtotime($date2 . ' + 10 days'));


  $SelectCustomerZone = "SELECT *,mawadi_consumer_info.consumer_name as cname,
                                mawadi_transaction.id as tranid,
                                mawadi_transaction.consumer_id as consumerID,
                                mawadi_consumer_info.isdisc as sc,
                                mawadi_consumer_info.isdiscountfranchise as ft,
                                mawadi_consumer_info.consumer_type as contype
                         FROM mawadi_transaction
                         INNER JOIN mawadi_consumer_info
                         ON mawadi_consumer_info.consumer_reader_id = '{$pConID}' && mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                         WHERE tran_show = 'Y' && `mawadi_consumer_info`.`isdelete_info`='Y'
                         ORDER BY RIGHT(mawadi_transaction.consumer_id, 4) ASC, mawadi_transaction.consumer_id ASC";
  $qSelectCustomerZone = $con->query($SelectCustomerZone);
  if ($qSelectCustomerZone == TRUE) {
    //   $data = "
    //   <thead>
    //   <tr>
    //     <th>Consumer's ID</th>
    //     <th>Name</th>
    //     <th>Previous Reading Date</th>
    //     <th>Previous Reading</th>
    //     <th>Latest Reading</th>
    //     <th>Manual Ammount</th>
    //   </tr>
    // </thead>
    // <tbody>";
    while ($row = mysqli_fetch_array($qSelectCustomerZone)) {

      $pStartDay = $row['sday'];
      $pStartDays = $row['mawadi_transaction.start_day'];
      $pNewRegister = $row['mawadi_transaction.new_register'];
      $transID = $row['tranid'];
      $ConsuID = $row['consumerID'];
      $prevR = $row['prev_reading'];
      $scDis = $row['sc'];
      $ftDis = $row['ft'];
      $pctype = $row['contype'];
      $Showoldtrans = $row['show_trans'];
      $newreading = $row['newread'];

      if ($pNewRegister == "Y" && ($pStartDays >= "11")) {
        //has manual ammount
        $data = "<tr align=>";
        $data .= "<td>" . $row['consumer_id'] . "</td>";
        $data .= "<td>" . $row['cname'] . "</td>";
        $data .= "<td>" . $row['prev_reading_date'] . "</td>";
        $data .= "<td>" . $row['prev_reading'] . "</td>";
        $data .= "<td><input type=number id=latestrd" . $transID . " name=latestrd" . $transID . " onclick=validt(" . $transID . ")><input type=hidden id=conid" . $transID . " name=conid" . $transID . " value=" . $ConsuID . "><input type=hidden id=prev" . $transID . " name=prev" . $transID . " value=" . $prevR . "><input type=hidden id=scdis" . $transID . " name=scdis" . $transID . " value=" . $scDis . "><input type=hidden id=ftdis" . $transID . " name=ftdis" . $transID . " value=" . $ftDis . "><input type=hidden id=ctpye" . $transID . " name=ctpye" . $transID . " value=" . $pctype . "><input type=hidden id=newReg" . $transID . " name=newReg" . $transID . " value=" . $pNewRegister . "><input type=hidden id=startDay" . $transID . " name=startDay" . $transID . " value=" . $pStartDays . "></td>";
        $data .= "<td><input type=text name=manamount" . $transID . " id=manamount" . $transID . "></td>";

        $data .= "<td><input type='checkbox' id=chk" . $transID . " onchange=newtrans(" . $transID . ")></td></tr>";
      } else {
        //no manual ammount
        $data .= "<tr align=>";
        $data .= "<td>" . $row['consumer_id'] . "</td>";
        $data .= "<td>" . $row['cname'] . "</td>";
        $data .= "<td>" . $row['prev_reading_date'] . "</td>";
        $data .= "<td>" . $row['prev_reading'] . "</td>";
        $data .= "<td><input type=number id=latestrd" . $transID . " name=latestrd" . $transID . " onclick=validt(" . $transID . ")><input type=hidden id=conid" . $transID . " name=conid" . $transID . " value=" . $ConsuID . "><input type=hidden id=prev" . $transID . " name=prev" . $transID . " value=" . $prevR . "><input type=hidden id=scdis" . $transID . " name=scdis" . $transID . " value=" . $scDis . "><input type=hidden id=ftdis" . $transID . " name=ftdis" . $transID . " value=" . $ftDis . "><input type=hidden id=ctpye" . $transID . " name=ctpye" . $transID . " value=" . $pctype . "><input type=hidden id=newReg" . $transID . " name=newReg" . $transID . " value=N><input type=hidden id=startDay" . $transID . " name=startDay" . $transID . " value=no><input type=hidden id=prvrd" . $transID . " name=prvrd" . $transID . " value=" . $row['prev_reading'] . "></td>";
        $data .= "<td></td>";
        $data .= "<td><input type='checkbox' id=chk" . $transID . " onchange=newtrans(" . $transID . ")></td></tr>";
      }
    }
    // $data .= "  </tbody>";
    echo $data;
  }



  exit();
}


if (isset($_GET['actionlatest']) == 'latestread') {
  $pRegStatus = mysqli_real_escape_string($con, $_GET['rstatus']);
  $pStartDay2 = mysqli_real_escape_string($con, $_GET['sday']);
  $pManualInput = mysqli_real_escape_string($con, $_GET['minput']);
  $pLatestReading = mysqli_real_escape_string($con, $_GET['glatest']);
  $pTransID = mysqli_real_escape_string($con, $_GET['trid']);
  $pConID = mysqli_real_escape_string($con, $_GET['cnmerid']);
  $pPrevRead = mysqli_real_escape_string($con, $_GET['pred']);
  $pDateReading = mysqli_real_escape_string($con, $_GET['dread']);
  $pSCDiscount = mysqli_real_escape_string($con, $_GET['gsc']);
  $pFTDiscount = mysqli_real_escape_string($con, $_GET['gft']);
  $pConsumerType = mysqli_real_escape_string($con, $_GET['gcctype']);
  $pNewDueDate = mysqli_real_escape_string($con, $_GET['grddate']);
  $pFromieDate = mysqli_real_escape_string($con, $_GET['ufdate']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("m-d-Y");
  $adddate = date('m-d-Y', strtotime($datenow . ' + 10 days'));
  $newDate = date("d-M-y", strtotime($originalDate));
  $newDategReaddate = date("d-m-Y", strtotime($pDateReading));
  $pConsume = $pLatestReading - $pPrevRead;
  $date3 = date("d-m-Y");
  $dateDay = date("d");
  if ($pConsumerType == 'Residential') {
    if ($pRegStatus == "Y" && ($pStartDay2 >= "11") && ($pConsume >= "1" && $pConsume <= "9") && ($pConsume >= "1" && $pConsume <= "9")) {
      $rateG = number_format((float) $pManualInput, 2, '.', '');
      if ($pSCDiscount == 'Y' && $pConsume <= '30') {
        $TotalRates = $rateG * '.05';
      } else {
        $TotalRates = "";
      }
      if ($pFTDiscount == 'Y') {
        $TotalRatesft = $rateG * '.02';
      } else {
        $TotalRatesft = "";
      }



    } else {
      $GetResidentialRate = "SELECT rate FROM consume_rate WHERE consume='{$pConsume}'";
      $qGetResidentialRate = $con->query($GetResidentialRate);
      while ($resirow = mysqli_fetch_array($qGetResidentialRate)) {
        $rateG = number_format((float) $resirow['rate'], 2, '.', '');
        if ($pSCDiscount == 'Y' && $pConsume <= '30') {
          $TotalRates = $rateG * '.05';
        } else {
          $TotalRates = "";
        }
        if ($pFTDiscount == 'Y') {
          $TotalRatesft = $rateG * '.02';
        } else {
          $TotalRatesft = "";
        }
      }
    }
  }

  if ($pConsumerType == 'Commercial') {
    if ($pRegStatus == "Y" && ($pStartDay2 >= "11") && ($pConsume >= "1" && $pConsume <= "9")) {
      $rateG = number_format((float) $pManualInput, 2, '.', '');
      if ($pSCDiscount == 'Y' && $pConsume <= '30') {
        $TotalRates = $rateG * '.05';
      } else {
        $TotalRates = "";
      }
      if ($pFTDiscount == 'Y') {
        $TotalRatesft = $rateG * '.02';
      } else {
        $TotalRatesft = "";
      }
    } else {
      $GetCommercialRate = "SELECT rate FROM consume_rate_comercial WHERE consume='{$pConsume}'";
      $qGetCommercialRate = $con->query($GetCommercialRate);
      while ($comirow = mysqli_fetch_array($qGetCommercialRate)) {
        $rateG = number_format((float) $comirow['rate'], 2, '.', '');
        if ($pSCDiscount == 'Y' && $pConsume <= '30') {
          $TotalRates = $rateG * '.05';
        } else {
          $TotalRates = "";
        }
        if ($pFTDiscount == 'Y') {
          $TotalRatesft = $rateG * '.02';
        } else {
          $TotalRatesft = "";
        }
      }
    }
  }
  $SalectLatestArr = "SELECT * FROM mawadi_transaction WHERE id <='{$pTransID}' && consumer_id ='{$pConID}' && tran_show = 'C'";
  $qSalectLatestArr = $con->query($SalectLatestArr);
  while ($arRow = mysqli_fetch_array($qSalectLatestArr)) {

    $pRates = number_format((float) $arRow['rates'], 2, '.', '');
    $pIsDiscount = number_format((float) $arRow['scdiscount'], 2, '.', '');
    $pIsFTDis = number_format((float) $arRow['ftdiscount'], 2, '.', '');
    $pInsBal = number_format((float) $arRow['insbal'], 2, '.', '');
    $Parrears = number_format((float) $arRow['arrears'], 2, '.', '');
    $ExMat = number_format((float) $arRow['extra_mat'], 2, '.', '');
    $pPenalty = number_format((float) $arRow['penalty'], 2, '.', '');
    $PDueDate = $arRow['due_date'];
    $next5WD = date("F/d/Y", strtotime($PDueDate));
    $pTotalamountDue1s = $pRates - $pIsDiscount;
    $pTotalamountDue1 = number_format((float) $pTotalamountDue1s, 2, '.', '');
    $pTotalamountDues = $pTotalamountDue1 - $pIsFTDis + $Parrears + $pInsBal;
    $pTotalamountDue = number_format((float) $pTotalamountDues, 2, '.', '');
    $pTotalamountDue2s = $pTotalamountDue1 - $pIsFTDis;
    $pTotalamountDue2 = number_format((float) $pTotalamountDue2s, 2, '.', '');
    $penaltys = $pTotalamountDue2 * '.10';
    $penalty = number_format((float) $penaltys, 2, '.', '');
    $pTotalamountDueNews = $Parrears + $pInsBal + $pRates + $ExMat - $pIsDiscount + $pIsFTDis;
    $noInsbalForNextTran = $Parrears + $pRates + $ExMat - $pIsDiscount + $pIsFTDis;
    $pTotalamountDueNew = number_format((float) $pTotalamountDueNews, 2, '.', '');
    $noArrearsForNextTrans = number_format((float) $noInsbalForNextTran, 2, '.', '');
    $tamountdueafterduedates = $pPenalty + $pTotalamountDueNew;
    $noArrearsForNextTransss = $pPenalty + $noArrearsForNextTrans;
    $tamountdueafterduedate = number_format((float) $tamountdueafterduedates, 2, '.', '');
    $noArrearsForNextTranssss = number_format((float) $noArrearsForNextTransss, 2, '.', '');
  }

  $UpdateTransaction = "UPDATE mawadi_transaction SET new_reading_date='{$newDategReaddate}', consumer_new_reading='{$pLatestReading}', tran_show = 'NP', ar = 'Y', consume = '{$pConsume}', scdiscount = '{$TotalRates}', ftdiscount = '{$TotalRatesft}', rates = '{$rateG}', due_date = '{$pNewDueDate}', prev_reading_date='{$pFromieDate}'   WHERE id = '{$pTransID}'";
  $qUpdateTransaction = $con->query($UpdateTransaction);
  if ($qUpdateTransaction == TRUE) {
    $prevQuery = "SELECT consumer_id, prev_reading, tran_show FROM `mawadi_transaction` WHERE `prev_reading` = '" . $pLatestReading . "' && `consumer_id` = '" . $pConID . "' && tran_show = 'Y'";
    $prevResult = $con->query($prevQuery);
    if ($prevResult->num_rows > 0) {
      // echo "ID NUMBER ALREADY EXIST";
      $InsertNewTransaction2 = "UPDATE `mawadi_transaction` SET  `consumer_id`='{$pConID}',`start_day`='{$dateDay}', `prev_reading_date`='{$newDategReaddate}', `arrears`='{$noArrearsForNextTranssss}', `insbal`='{$pInsBal}', `prev_reading`='{$pLatestReading}', new_register ='N', `isdelete`='Y', `tran_show`='Y' WHERE `prev_reading` = '" . $pLatestReading . "' && `consumer_id` = '" . $pConID . "' && tran_show = 'Y'";
      $qInsertNewTransaction2 = $con->query($InsertNewTransaction2);
    } else {
      // echo "ten";
      $InsertNewTransaction2 = "INSERT INTO `mawadi_transaction` SET  `consumer_id`='{$pConID}',`start_day`='{$dateDay}', `prev_reading_date`='{$newDategReaddate}', `arrears`='{$noArrearsForNextTranssss}', `insbal`='{$pInsBal}', `prev_reading`='{$pLatestReading}', new_register ='N', `isdelete`='Y', `tran_show`='Y'";
      $qInsertNewTransaction2 = $con->query($InsertNewTransaction2);

    }
  }

  exit();
}

if (isset($_GET['actionlatest2']) == 'latestread2') {
  $pRegStatus = mysqli_real_escape_string($con, $_GET['rstatus']);
  $pStartDay2 = mysqli_real_escape_string($con, $_GET['sday']);
  $pManualInput = mysqli_real_escape_string($con, $_GET['minput']);
  $pLatestReading = mysqli_real_escape_string($con, $_GET['glatest']);
  $pTransID = mysqli_real_escape_string($con, $_GET['trid']);
  $pConID = mysqli_real_escape_string($con, $_GET['cnmerid']);
  $pPrevRead = mysqli_real_escape_string($con, $_GET['pred']);
  if ($pPrevRead == "0") {
    $pConsume = $pLatestReading;
  } else {
    $pConsume = $pLatestReading - $pPrevRead;
  }

  $pDateReading = mysqli_real_escape_string($con, $_GET['dread']);
  $pSCDiscount = mysqli_real_escape_string($con, $_GET['gsc']);
  $pFTDiscount = mysqli_real_escape_string($con, $_GET['gft']);
  $pConsumerType = mysqli_real_escape_string($con, $_GET['gcctype']);
  $pNewDueDate = mysqli_real_escape_string($con, $_GET['grddate']);
  $pFromieDate = mysqli_real_escape_string($con, $_GET['ufdate']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("m-d-Y");
  $adddate = date('m-d-Y', strtotime($datenow . ' + 10 days'));
  $newDate = date("d-M-y", strtotime($originalDate));
  $newDategReaddate = date("d-m-Y", strtotime($pDateReading));

  $date3 = date("d-m-Y");
  $dateDay = date("d");
  if ($pConsumerType == 'Residential') {
    if ($pRegStatus == "Y" && ((int) $pStartDay2 >= "11") && ((int) $pConsume >= "1" && (int) $pConsume <= "9") && ((int) $pConsume >= "1" && (int) $pConsume <= "9")) {
      $rateG = $pManualInput;
      if ($pSCDiscount == 'Y' && (int) $pConsume <= '30') {
        $TotalRates = (float) $rateG * '.05';
      } else {
        $TotalRates = "";
      }
      if ($pFTDiscount == 'Y') {
        $TotalRatesft = (float) $rateG * '.02';
      } else {
        $TotalRatesft = "";
      }



    } else {
      $GetResidentialRate = "SELECT rate FROM consume_rate WHERE consume='{$pConsume}'";
      $qGetResidentialRate = $con->query($GetResidentialRate);
      while ($resirow = mysqli_fetch_array($qGetResidentialRate)) {
        $rateG = $resirow['rate'];
        if ($pSCDiscount == 'Y' && $pConsume <= '30') {
          $TotalRates = $rateG * '.05';
        } else {
          $TotalRates = "";
        }
        if ($pFTDiscount == 'Y') {
          $TotalRatesft = $rateG * '.02';
        } else {
          $TotalRatesft = "";
        }
      }
    }
  }

  if ($pConsumerType == 'Commercial') {
    if ($pRegStatus == "Y" && ($pStartDay2 >= "11") && ($pConsume >= "1" && $pConsume <= "9")) {
      $rateG = $pManualInput;
      if ($pSCDiscount == 'Y' && $pConsume <= '30') {
        $TotalRates = $rateG * '.05';
      } else {
        $TotalRates = "";
      }
      if ($pFTDiscount == 'Y') {
        $TotalRatesft = $rateG * '.02';
      } else {
        $TotalRatesft = "";
      }
    } else {
      $GetCommercialRate = "SELECT rate FROM consume_rate_comercial WHERE consume='{$pConsume}'";
      $qGetCommercialRate = $con->query($GetCommercialRate);
      while ($comirow = mysqli_fetch_array($qGetCommercialRate)) {
        $rateG = $comirow['rate'];
        if ($pSCDiscount == 'Y' && $pConsume <= '30') {
          $TotalRates = $rateG * '.05';
        } else {
          $TotalRates = "";
        }
        if ($pFTDiscount == 'Y') {
          $TotalRatesft = $rateG * '.02';
        } else {
          $TotalRatesft = "";
        }
      }
    }
  }

  $SalectLatestArr = "SELECT * FROM mawadi_transaction WHERE id <='{$pTransID}' && consumer_id ='{$pConID}' && tran_show = 'C'";
  $qSalectLatestArr = $con->query($SalectLatestArr);
  while ($arRow = mysqli_fetch_array($qSalectLatestArr)) {

    $pRates = number_format((float) $arRow['rates'], 2, '.', '');
    $pIsDiscount = number_format((float) $arRow['scdiscount'], 2, '.', '');
    $pIsFTDis = number_format((float) $arRow['ftdiscount'], 2, '.', '');
    $pInsBal = number_format((float) $arRow['insbal'], 2, '.', '');
    $Parrears = number_format((float) $arRow['arrears'], 2, '.', '');
    $ExMat = number_format((float) $arRow['extra_mat'], 2, '.', '');
    $pPenalty = number_format((float) $arRow['penalty'], 2, '.', '');
    $PDueDate = $arRow['due_date'];
    $next5WD = date("F/d/Y", strtotime($PDueDate));
    $pTotalamountDue1s = $pRates - $pIsDiscount;
    $pTotalamountDue1 = number_format((float) $pTotalamountDue1s, 2, '.', '');
    $pTotalamountDues = $pTotalamountDue1 - $pIsFTDis + $Parrears + $pInsBal;
    $pTotalamountDue = number_format((float) $pTotalamountDues, 2, '.', '');
    $pTotalamountDue2s = $pTotalamountDue1 - $pIsFTDis;
    $pTotalamountDue2 = number_format((float) $pTotalamountDue2s, 2, '.', '');
    $penaltys = $pTotalamountDue2 * '.10';
    $penalty = number_format((float) $penaltys, 2, '.', '');
    $pTotalamountDueNews = $Parrears + $pInsBal + $pRates + $ExMat - $pIsDiscount + $pIsFTDis;
    $noInsbalForNextTran = $Parrears + $pRates + $ExMat - $pIsDiscount + $pIsFTDis;
    $pTotalamountDueNew = number_format((float) $pTotalamountDueNews, 2, '.', '');
    $noArrearsForNextTrans = number_format((float) $noInsbalForNextTran, 2, '.', '');
    $tamountdueafterduedates = $pPenalty + $pTotalamountDueNew;
    $noArrearsForNextTransss = $pPenalty + $noArrearsForNextTrans;
    $tamountdueafterduedate = number_format((float) $tamountdueafterduedates, 2, '.', '');
    $noArrearsForNextTranssss = number_format((float) $noArrearsForNextTransss, 2, '.', '');
  }

  $UpdateTransaction = "UPDATE mawadi_transaction SET new_reading_date='{$newDategReaddate}', consumer_new_reading='{$pLatestReading}', tran_show = 'NP', ar = 'Y', consume = '{$pConsume}', scdiscount = '{$TotalRates}', ftdiscount = '{$TotalRatesft}', rates = '{$rateG}', due_date = '{$pNewDueDate}', prev_reading_date='{$pFromieDate}'   WHERE id = '{$pTransID}'";
  $qUpdateTransaction = $con->query($UpdateTransaction);
  if ($qUpdateTransaction == TRUE) {
    $prevQuery = "SELECT consumer_id, prev_reading, tran_show FROM `mawadi_transaction` WHERE `prev_reading` = '" . $pLatestReading . "' && `consumer_id` = '" . $pConID . "' && tran_show = 'Y'";
    $prevResult = $con->query($prevQuery);
    if ($prevResult->num_rows > 0) {
      // echo "ID NUMBER ALREADY EXIST";
      $InsertNewTransaction2 = "UPDATE `mawadi_transaction` SET  `consumer_id`='{$pConID}',`start_day`='{$dateDay}', `prev_reading_date`='{$newDategReaddate}', `arrears`='{$noArrearsForNextTranssss}', `insbal`='{$pInsBal}', `prev_reading`='{$pLatestReading}', new_register ='N', `isdelete`='Y', `tran_show`='Y' WHERE `prev_reading` = '" . $pLatestReading . "' && `consumer_id` = '" . $pConID . "' && tran_show = 'Y'";
      $qInsertNewTransaction2 = $con->query($InsertNewTransaction2);
    } else {
      // echo "noten";
      $InsertNewTransaction2 = "INSERT INTO `mawadi_transaction` SET  `consumer_id`='{$pConID}',`start_day`='{$dateDay}', `prev_reading_date`='{$newDategReaddate}', `arrears`='{$noArrearsForNextTranssss}', `insbal`='{$pInsBal}', `prev_reading`='{$pLatestReading}', new_register ='N', `isdelete`='Y', `tran_show`='Y'";
      $qInsertNewTransaction2 = $con->query($InsertNewTransaction2);
    }
  }


  exit();
}



?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <!-- Meta, title, CSS, favicons, etc. -->
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Transaction | Mawadi</title>

  <!-- Bootstrap -->
  <link href="../vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="../vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
  <!-- NProgress -->
  <link href="../vendors/nprogress/nprogress.css" rel="stylesheet">
  <!-- iCheck -->
  <link href="../vendors/iCheck/skins/flat/green.css" rel="stylesheet">
  <!-- bootstrap-wysiwyg -->
  <link href="../vendors/google-code-prettify/bin/prettify.min.css" rel="stylesheet">
  <!-- Select2 -->
  <link href="../vendors/select2/dist/css/select2.min.css" rel="stylesheet">
  <!-- Switchery -->
  <link href="../vendors/switchery/dist/switchery.min.css" rel="stylesheet">
  <!-- starrr -->
  <link href="../vendors/starrr/dist/starrr.css" rel="stylesheet">
  <!-- bootstrap-daterangepicker -->
  <link href="../vendors/bootstrap-daterangepicker/daterangepicker.css" rel="stylesheet">
  <!-- Custom Theme Style -->
  <link href="../build/css/custom.min.css" rel="stylesheet">
  <script>

    function validt(intid) {
      var gReadingDate = $("#insdate").val();
      var gDueDate = $("#dudit").val();
      var gltsRD = $("#latestrd" + intid).val();
      var gprvRD = $("#prvrd" + intid).val();
      if (gReadingDate == "") {
        $("#insdate").css({ "border": "2px solid red", "border-radius": "4px" });
        $("#fromdate").css({ "border": "2px solid red", "border-radius": "4px" });

        alert("Please Select Reading Date!");
      } else if (gDueDate == "") {
        $("#dudit").css({ "border": "2px solid red", "border-radius": "4px" });
        alert("Please Select Due Date!");
      }
    }


    function getClient() {
      $("#myBtn").removeAttr('disabled');
      var consumerSelect = $("select[id=clist]").val();
      var url = "<?php echo $_SERVER['']; ?>?actionshow=showclient&clientidnum=" + consumerSelect;
      //alert(url);
      $.ajax
        ({
          type: 'GET',
          url: url,
          success: function (res) {
            $("#transactionlisthere").html(res);
          }

        })
    }

    function newtrans(tid) {
      // $("#chk"+tid).attr('disabled', true);
      //alert("test");
      var NewRegStatus = $("#newReg" + tid).val();
      var jStartDay = $("#startDay" + tid).val();
      var latestRead = $("#latestrd" + tid).val();
      var jManualAmount = $("#manamount" + tid).val();
      var jConsumerID = $("#conid" + tid).val();
      var jPrevRead = $("#prev" + tid).val();
      var jScDis = $("#scdis" + tid).val();
      var jFtDis = $("#ftdis" + tid).val();
      var jConsumerType = $("#ctpye" + tid).val();
      // var jPayMode = $("#paymode"+tid).val();
      // alert(jStartDay);
      var gReadingDate = $("#insdate").val();
      var gFromDate = $("#fromdate").val();
      var gDueDate = $("#dudit").val();
      // alert(jConsumerType);
      if (parseInt(latestRead) < parseInt(jPrevRead)) {
        alert("Latest Reading need to be Higher!"); $("#chk" + tid).prop('checked', false);
      } else if (latestRead == '') {
        alert("Input latest reading!");
      }
      else {

        $("#chk" + tid).prop('checked', true);

        if (parseInt(latestRead) > parseInt("10")) {
          var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionlatest=latestread&glatest=" + latestRead + "&trid=" + tid + "&cnmerid=" + jConsumerID + "&pred=" + jPrevRead + "&dread=" + gReadingDate + "&gsc=" + jScDis + "&gft=" + jFtDis + "&gcctype=" + jConsumerType + "&minput=" + jManualAmount + "&rstatus=" + NewRegStatus + "&sday=" + jStartDay + "&grddate=" + gDueDate + "&ufdate=" + gFromDate;
          // alert("test1");
        } else {
          var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionlatest2=latestread2&glatest=" + latestRead + "&trid=" + tid + "&cnmerid=" + jConsumerID + "&pred=" + jPrevRead + "&dread=" + gReadingDate + "&gsc=" + jScDis + "&gft=" + jFtDis + "&gcctype=" + jConsumerType + "&minput=" + jManualAmount + "&rstatus=" + NewRegStatus + "&sday=" + jStartDay + "&grddate=" + gDueDate + "&ufdate=" + gFromDate;
          //  alert("test2");
        }

        if (gReadingDate == "") {
          $("#insdate").css({ "border": "2px solid red", "border-radius": "4px" });
          alert("Please Select Date!");
        } else if (gFromDate == "") {
          $("#fromdate").css({ "border": "2px solid red", "border-radius": "4px" });
          alert("Please Select Date!");
        } else if (gDueDate == "") {
          $("#dudit").css({ "border": "2px solid red", "border-radius": "4px" });
          alert("Please Select Due Date!");
        } else {
          //  $('#transactionlisthere').html(' ');
          // location.reload();
          //searchClientlist();
          $.ajax
            ({
              type: 'GET',
              url: url,
              success: function (res) {
                //  alert(res);
              }
            })
        }
      }
    }


    function changedate(e) {
      var rdateval = $("input[id=insdate]").val();
      //alert(rdateval);
      $("#insdate").css({ "border": "2px solid green", "border-radius": "4px" });
      $("#fromdate").css({ "border": "2px solid green", "border-radius": "4px" });
      localStorage.setItem('readdate', rdateval);
    }

    function changedudate() {
      $("#dudit").css({ "border": "2px solid green", "border-radius": "4px" });
    }

    function printReading() {
      var consumerSelect = $("select[id=clist]").val();
      // alert(consumerSelect);
      window.open('printreading.php?gtrid='+consumerSelect, '_blank');
      location.reload()
    }


  </script>
</head>

<body class="nav-md" onload=searchClientlist()>
  <div class="container body">
    <div class="main_container">
      <div class="col-md-3 left_col">
        <div class="left_col scroll-view">
          <div class="navbar nav_title" style="border: 0;">
            <a href="index.php" class="site_title"><span>MAWADI SYSTEM</span></a>
          </div>

          <div class="clearfix"></div>

          <br />

          <!-- sidebar menu -->
          <?php
          include 'menu.php';
          ?>
          <!-- /sidebar menu -->

          <!-- /menu footer buttons 
            <div class="sidebar-footer hidden-small">
              <a data-toggle="tooltip" data-placement="top" title="Settings">
                <span class="glyphicon glyphicon-cog" aria-hidden="true"></span>
              </a>
              <a data-toggle="tooltip" data-placement="top" title="FullScreen">
                <span class="glyphicon glyphicon-fullscreen" aria-hidden="true"></span>
              </a>
              <a data-toggle="tooltip" data-placement="top" title="Lock">
                <span class="glyphicon glyphicon-eye-close" aria-hidden="true"></span>
              </a>
              <a data-toggle="tooltip" data-placement="top" title="Logout" href="login.html">
                <span class="glyphicon glyphicon-off" aria-hidden="true"></span>
              </a>
            </div>
             /menu footer buttons -->
        </div>
      </div>

      <!-- top navigation -->
      <div class="top_nav">
        <div class="nav_menu">
          <nav>
            <div class="nav toggle">
              <a id="menu_toggle"><i class="fa fa-bars"></i></a>
            </div>

            <ul class="nav navbar-nav navbar-right">
              <li class="">
                <a href="javascript:;" class="user-profile dropdown-toggle" data-toggle="dropdown"
                  aria-expanded="false">
                  <?php echo $_SESSION['username']; ?>
                  <span class=" fa fa-angle-down"></span>
                </a>
                <ul class="dropdown-menu dropdown-usermenu pull-right">
                  <li><a href="javascript:;"> Profile</a></li>
                  <li>
                    <a href="javascript:;">
                      <span class="badge bg-red pull-right">50%</span>
                      <span>Settings</span>
                    </a>
                  </li>
                  <li><a href="javascript:;">Help</a></li>
                  <li><a href="exit.php"><i class="fa fa-sign-out pull-right"></i> Log Out</a></li>
                </ul>
              </li>
            </ul>
          </nav>
        </div>
      </div>
      <!-- /top navigation -->

      <!-- page content -->
      <div class="right_col" role="main">
        <div class="">
          <div class="page-title">
            <div class="title_left">
            </div>

            <div class="title_right">
              <div class="col-md-5 col-sm-5 col-xs-12 form-group pull-right top_search">
                <div class="input-group">
                  <span class="input-group-btn">
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div class="clearfix"></div>

          <div class="col-md-12 col-sm-12 col-xs-12">
            <div class="x_panel">
              <div class="x_title">
                <h2>Consume Dates<small></small></h2>
                <ul class="nav navbar-right panel_toolbox">
                  <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                  </li>
                  <li class="dropdown">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false"><i
                        class="fa fa-wrench"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li><a href="#">Settings 1</a>
                      </li>
                      <li><a href="#">Settings 2</a>
                      </li>
                    </ul>
                  </li>
                  <li><a class="close-link"><i class="fa fa-close"></i></a>
                  </li>
                </ul>
                <div class="clearfix"></div>
              </div>
              <div class="x_content">
                <label class="control-label col-md-1 col-sm-3 col-xs-12">FROM</label>
                <div class="col-md-2 col-sm-6 col-xs-12">
                  <input type=date id=fromdate name=fromdate required="required" onchange=changedate(this);>
                </div>
                <label class="control-label col-md-1 col-sm-3 col-xs-12">TO</label>
                <div class="col-md-2 col-sm-6 col-xs-12">
                  <input type=date id=insdate name=insdate required="required" onchange=changedate(this);>
                </div>

                <label class="control-label col-md-1 col-sm-3 col-xs-12">Due Date</label>
                <div class="col-md-2 col-sm-6 col-xs-12">
                  <input type=date id=dudit name=dudit required="required" onchange=changedudate()>
                </div>
                <div class="form-group">
                  <div class="col-md-2 col-sm-6 col-xs-12">
                    <select class="select2_single form-control" tabindex="-1" id=clist onchange=getClient(this);>
                      <option>SELECT ZONE</option>
                      <?php
                      $SelectReader = "SELECT mobile_id FROM `mobile_account` WHERE `isdelete`='N'";
                      $QSelectReader = $con->query($SelectReader);
                      if ($QSelectReader == TRUE) {
                        while ($mid = mysqli_fetch_array($QSelectReader)) {
                          $data = "<option value=" . $mid['mobile_id'] . ">" . $mid['mobile_id'] . "</option>";
                          echo $data;
                        }
                      }
                      ?>
                    </select>
                  </div>
                </div>

                <label class="control-label col-md-1 col-sm-3 col-xs-12"></label>
                <div class="col-md-2 col-sm-6 col-xs-12">
                  <input type="button" value="Print for reading" onclick="printReading()" id="myBtn" disabled>
                </div>
              </div>
            </div>
          </div>


          <div class="col-md-12 col-sm-12 col-xs-12">
            <div class="x_panel">
              <div class="x_title">
                <h2>Transaction List<small></small></h2>
                <ul class="nav navbar-right panel_toolbox">
                  <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                  </li>
                  <li class="dropdown">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false"><i
                        class="fa fa-wrench"></i></a>
                    <ul class="dropdown-menu" role="menu">
                      <li><a href="#">Settings 1</a>
                      </li>
                      <li><a href="#">Settings 2</a>
                      </li>
                    </ul>
                  </li>
                  <li><a class="close-link"><i class="fa fa-close"></i></a>
                  </li>
                </ul>
                <div class="clearfix"></div>
              </div>
              <div class="x_content">
                <table id="datatable-buttons" class="table">
                  <thead>
                    <tr>
                      <th>Consumer's ID</th>
                      <th>Name</th>
                      <th>Previous Reading Date</th>
                      <th>Previous Reading</th>
                      <th>Latest Reading</th>
                      <th>Manual Ammount</th>
                    </tr>
                  </thead>
                  <tbody id="transactionlisthere">
                  </tbody>

                </table>
                <!-- <div id="transactionlisthere"></div> -->
              </div>
            </div>
          </div>


        </div>
      </div>
    </div>
    <!-- /page content -->


    <!-- footer content -->
    <footer>
      <div class="pull-right">
        Gentelella - Bootstrap Admin Template by <a href="https://colorlib.com">Colorlib</a>
      </div>
      <div class="clearfix"></div>
    </footer>
    <!-- /footer content -->
  </div>
  </div>

  <!-- jQuery -->
  <script src="../vendors/jquery/dist/jquery.min.js"></script>
  <!-- Bootstrap -->
  <script src="../vendors/bootstrap/dist/js/bootstrap.min.js"></script>
  <!-- FastClick -->
  <script src="../vendors/fastclick/lib/fastclick.js"></script>
  <!-- NProgress -->
  <script src="../vendors/nprogress/nprogress.js"></script>
  <!-- bootstrap-progressbar -->
  <script src="../vendors/bootstrap-progressbar/bootstrap-progressbar.min.js"></script>
  <!-- iCheck -->
  <script src="../vendors/iCheck/icheck.min.js"></script>
  <!-- bootstrap-daterangepicker -->
  <script src="../vendors/moment/min/moment.min.js"></script>
  <script src="../vendors/bootstrap-daterangepicker/daterangepicker.js"></script>
  <!-- bootstrap-wysiwyg -->
  <script src="../vendors/bootstrap-wysiwyg/js/bootstrap-wysiwyg.min.js"></script>
  <script src="../vendors/jquery.hotkeys/jquery.hotkeys.js"></script>
  <script src="../vendors/google-code-prettify/src/prettify.js"></script>
  <!-- jQuery Tags Input -->
  <script src="../vendors/jquery.tagsinput/src/jquery.tagsinput.js"></script>
  <!-- Switchery -->
  <script src="../vendors/switchery/dist/switchery.min.js"></script>
  <!-- Select2 -->
  <script src="../vendors/select2/dist/js/select2.full.min.js"></script>
  <!-- Parsley -->
  <script src="../vendors/parsleyjs/dist/parsley.min.js"></script>
  <!-- Autosize -->
  <script src="../vendors/autosize/dist/autosize.min.js"></script>
  <!-- jQuery autocomplete -->
  <script src="../vendors/devbridge-autocomplete/dist/jquery.autocomplete.min.js"></script>
  <!-- starrr -->
  <script src="../vendors/starrr/dist/starrr.js"></script>
  <!-- Custom Theme Scripts -->
  <script src="../build/js/custom.min.js"></script>
  <script>
    $(".select2_single").select2({
      placeholder: "Select a state",
      allowClear: true
    });
  </script>

  <!-- <script src="../vendors/datatables.net/js/jquery.dataTables.min.js"></script>
  <script src="../vendors/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
  <script src="../vendors/datatables.net-buttons/js/dataTables.buttons.min.js"></script>
  <script src="../vendors/datatables.net-buttons-bs/js/buttons.bootstrap.min.js"></script>
  <script src="../vendors/datatables.net-buttons/js/buttons.flash.min.js"></script>
  <script src="../vendors/datatables.net-buttons/js/buttons.html5.min.js"></script>
  <script src="../vendors/datatables.net-buttons/js/buttons.print.min.js"></script>
  <script src="../vendors/datatables.net-fixedheader/js/dataTables.fixedHeader.min.js"></script>
  <script src="../vendors/datatables.net-keytable/js/dataTables.keyTable.min.js"></script>
  <script src="../vendors/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
  <script src="../vendors/datatables.net-responsive-bs/js/responsive.bootstrap.js"></script>
  <script src="../vendors/datatables.net-scroller/js/dataTables.scroller.min.js"></script>
  <script src="../vendors/jszip/dist/jszip.min.js"></script>
  <script src="../vendors/pdfmake/build/pdfmake.min.js"></script>
  <script src="../vendors/pdfmake/build/vfs_fonts.js"></script> -->

</body>

</html>
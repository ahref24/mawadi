<?php
include 'includes/connect.php';
//error_reporting(0);
session_start();
if (!isset($_SESSION['username'])) {
  header('location:index.php');
} elseif ($_SESSION['status'] != 'CS') {
  header('location:index.php');
}

if (isset($_GET['action']) == 'getype1') {

  $SelectBilling = "SELECT DISTINCT mawadi_transaction.consumer_id, mawadi_consumer_info.consumer_name as cname FROM mawadi_transaction INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id WHERE tran_show = 'C' ORDER BY mawadi_transaction.consumer_id ";
  $qSelectBilling = $con->query($SelectBilling);

  $data = "<div class=col-md-6 col-sm-6 col-xs-12 form-group has-feedback>";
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

if (isset($_GET['action2']) == 'getype2') {

  $SelectBilling = "SELECT DISTINCT(other_receivables.client_id), mawadi_consumer_info.consumer_name as cname FROM other_receivables INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = other_receivables.client_id WHERE exportme = 'Y'";
  $qSelectBilling = $con->query($SelectBilling);

  $data = "<div class=col-md-6 col-sm-6 col-xs-12 form-group has-feedback>";
  $data .= "<select class=select2_single form-control tabindex=-1 name=select2_single id=paymentType2 onchange=getClient(this);>";
  $data .= "<option>SELECT CLIENT</option>";
  while ($row = mysqli_fetch_array($qSelectBilling)) {
    $CListPayID = $row['client_id'];
    $CListPayName = $row['cname'];
    $data .= "<option value=" . $CListPayID . ">" . $CListPayID . " " . $CListPayName . "</option>";
  }
  $data .= "</select></div>";
  echo $data;
  exit();
}

if (isset($_GET['action3']) == 'getype3') {

  $SelectBilling = "SELECT DISTINCT(other_deffered_credits.client_id), mawadi_consumer_info.consumer_name as cname FROM other_deffered_credits INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = other_deffered_credits.client_id WHERE exportme = 'Y'";
  $qSelectBilling = $con->query($SelectBilling);

  $data = "<div class=col-md-6 col-sm-6 col-xs-12 form-group has-feedback>";
  $data .= "<select class=select2_single form-control tabindex=-1 name=select2_single id=paymentType2 onchange=getClient(this);>";
  $data .= "<option>SELECT CLIENT</option>";
  while ($row = mysqli_fetch_array($qSelectBilling)) {
    $CListPayID = $row['client_id'];
    $CListPayName = $row['cname'];
    $data .= "<option value=" . $CListPayID . ">" . $CListPayID . " " . $CListPayName . "</option>";
  }
  $data .= "</select></div>";
  echo $data;
  exit();
}

if (isset($_GET['action4']) == 'getype4') {



  exit();
}

if (isset($_GET['2action']) == 'getcli1') {

  $pConID = mysqli_real_escape_string($con, $_GET['agcusid']);

  $SelectBilling = "SELECT *, (select count(*) from mawadi_transaction
                    where consumer_id='{$pConID}' && tran_show='C') as numberOfClient 
                    FROM mawadi_transaction
                    WHERE consumer_id='{$pConID}' && tran_show='C'";
  $qSelectBilling = $con->query($SelectBilling);

  $data = "<form  method=get><table id=datatable-buttons class=table table-striped table-bordered dt-responsive nowrap cellspacing=0 width=100%><thead><tr>
  <th>Action</th>
  <th>Transaction</th>
  <th>Consumer's ID</th>
  <th>Consume</th>
  <th>Rate</th>
  <th>Arrears</th>
  <th>INST. BAL.</th>
  <th>Total</th>
  </tr></thead><tbody>";
  while ($rows = mysqli_fetch_array($qSelectBilling)) {
    $tranIDsss = $rows['id'];
    $pRates = (float) $rows['rates'];
    $pIsDiscount = number_format((float) $rows['scdiscount'], 2, '.', '');
    $pIsFTDis = number_format((float) $rows['ftdiscount'], 2, '.', '');
    $Parrears = number_format((float) $rows['arrears'], 2, '.', '');
    $pgDueDate = $rows['due_date'];
    $pInstBal = number_format((float) $rows['insbal'], 2, '.', '');
    $PregOR = number_format((float) $rows['regor'], 2, '.', '');
    $PregOdc = number_format((float) $rows['regodc'], 2, '.', '');
    $getExtraMats = number_format((float) $rows['extra_mat'], 2, '.', '');
    $pLatestReading = $rows['consumer_new_reading'];
    $pTotalamountDue0 = $pIsDiscount + $pIsFTDis;
    $pTotalamountDue1 = $pRates - $pTotalamountDue0;
    $pTotalamountDue = $Parrears + $pInstBal + $getExtraMats + $pTotalamountDue1;
    $pTotalamountDue2 = $pTotalamountDue1 - $Parrears;
    $penaltyssss = $pRates * '0.10';
    $penalty = number_format((float) $rows['penalty'], 2, '.', '');
    $tamountdueafterduedate = $penalty + $pTotalamountDue;
    date_default_timezone_set('Asia/Manila');
    $dateprint = date("d");
    $dateprintm = date("m");
    $dateprinty = date("Y");
    $dday = substr($pgDueDate, 0, 2);
    $dmonth = substr($pgDueDate, 3, -5);
    $dyear = substr($pgDueDate, 6, 10);
    $newDtes = date("d-m-Y");
    $ifdate = new DateTime($newDtes);
    $ifdate2 = new DateTime($pgDueDate);
    $pPrevReadDate = $rows['new_reading_date'];
    $newprevDate = date("M", strtotime($pPrevReadDate));

    // $selectAllPrev = "SELECT * FROM mawadi_transaction WHERE consumer_id='{$pConID}' && id IN (
    //                   (SELECT MAX(id) FROM mawadi_transaction WHERE id < '{$tranIDsss}')
    //                   )";
    // $qselectAllPrev






    if ($ifdate2 >= $ifdate) {

      if ($rows['numberOfClient'] >= 3) {
        $data .= "<tr align=center onclick=getamm(" . $tranIDsss . ");>
                <td>
                  <input type='checkbox' id=chk" . $tranIDsss . " onchange=utangito(" . $tranIDsss . ") disabled>
                </td>";
        $data .= "<td>" . $newprevDate . "</td>";
        $data .= "<td>" . $rows['consumer_id'] . "</td>";
        $data .= "<td>" . $rows['consume'] . "</td>";
        $data .= "<td>" . $rows['rates'] . "</td>";
        $data .= "<td>" . $Parrears . "</td>";
        $data .= "<td>" . $pInstBal . "</td>";
        $data .= "<td>" . number_format((float) $pTotalamountDue, 2, '.', '') . "</td></tr>
                <input type=hidden id=con" . $tranIDsss . " name=con" . $tranIDsss . " value=" . $rows['consume'] . ">
                <input type=hidden id=rate" . $tranIDsss . " name=rate" . $tranIDsss . " value=" . $rows['rates'] . ">
                <input type=hidden id=sc" . $tranIDsss . " name=sc" . $tranIDsss . " value=" . $pIsDiscount . ">
                <input type=hidden id=ft" . $tranIDsss . " name=ft" . $tranIDsss . " value=" . $pIsFTDis . ">
                <input type=hidden id=arr" . $tranIDsss . " name=arr" . $tranIDsss . " value=" . $rows['arrears'] . ">
                <input type=hidden id=inbal" . $tranIDsss . " name=inbal" . $tranIDsss . " value=" . $rows['insbal'] . ">
                <input type=hidden id=amm" . $tranIDsss . " name=amm" . $tranIDsss . " value=" . $pTotalamountDue . ">
                <input type=hidden id=cid" . $tranIDsss . " name=cid" . $tranIDsss . " value=" . $rows['consumer_id'] . ">
                <input type=hidden id=transids" . $tranIDsss . " name=transids" . $tranIDsss . " value=" . $rows['id'] . ">
                <input type=hidden id=newread" . $tranIDsss . " name=newread" . $tranIDsss . " value=" . $pLatestReading . ">
                <input type=hidden id=regor" . $tranIDsss . " name=regor" . $tranIDsss . " value=" . $PregOR . ">
                <input type=hidden id=regodc" . $tranIDsss . " name=regodc" . $tranIDsss . " value=" . $PregOdc . ">
                <input type=hidden id=billm" . $tranIDsss . " name=billm" . $tranIDsss . " value=" . $newprevDate . ">
                <input type=hidden id=exmat" . $tranIDsss . " name=exmat" . $tranIDsss . " value=" . $getExtraMats . ">
                ";
      } else {
        $data .= "<tr align=center onclick=getamm(" . $tranIDsss . ");>
                <td>
                  -
                </td>";
        $data .= "<td>" . $newprevDate . "</td>";
        $data .= "<td>" . $rows['consumer_id'] . "</td>";
        $data .= "<td>" . $rows['consume'] . "</td>";
        $data .= "<td>" . $rows['rates'] . "</td>";
        $data .= "<td>" . $Parrears . "</td>";
        $data .= "<td>" . $pInstBal . "</td>";
        $data .= "<td>" . number_format((float) $pTotalamountDue, 2, '.', '') . "</td></tr>
                <input type=hidden id=con" . $tranIDsss . " name=con" . $tranIDsss . " value=" . $rows['consume'] . ">
                <input type=hidden id=rate" . $tranIDsss . " name=rate" . $tranIDsss . " value=" . $rows['rates'] . ">
                <input type=hidden id=sc" . $tranIDsss . " name=sc" . $tranIDsss . " value=" . $pIsDiscount . ">
                <input type=hidden id=ft" . $tranIDsss . " name=ft" . $tranIDsss . " value=" . $pIsFTDis . ">
                <input type=hidden id=arr" . $tranIDsss . " name=arr" . $tranIDsss . " value=" . $rows['arrears'] . ">
                <input type=hidden id=inbal" . $tranIDsss . " name=inbal" . $tranIDsss . " value=" . $rows['insbal'] . ">
                <input type=hidden id=amm" . $tranIDsss . " name=amm" . $tranIDsss . " value=" . $pTotalamountDue . ">
                <input type=hidden id=cid" . $tranIDsss . " name=cid" . $tranIDsss . " value=" . $rows['consumer_id'] . ">
                <input type=hidden id=transids" . $tranIDsss . " name=transids" . $tranIDsss . " value=" . $rows['id'] . ">
                <input type=hidden id=newread" . $tranIDsss . " name=newread" . $tranIDsss . " value=" . $pLatestReading . ">
                <input type=hidden id=regor" . $tranIDsss . " name=regor" . $tranIDsss . " value=" . $PregOR . ">
                <input type=hidden id=regodc" . $tranIDsss . " name=regodc" . $tranIDsss . " value=" . $PregOdc . ">
                <input type=hidden id=billm" . $tranIDsss . " name=billm" . $tranIDsss . " value=" . $newprevDate . ">
                <input type=hidden id=exmat" . $tranIDsss . " name=exmat" . $tranIDsss . " value=" . $getExtraMats . ">
                ";
      }

    } else {
      if ($rows['numberOfClient'] >= 2) {
        $data .= "<tr align=center onclick=getamm(" . $tranIDsss . ");>
                <td>
                  <input type='checkbox' id=chk" . $tranIDsss . " onchange=utangito(" . $tranIDsss . ") disabled>
                </td>";
        $data .= "<td>" . $newprevDate . "</td>";
        $data .= "<td>" . $rows['consumer_id'] . "</td>";
        $data .= "<td>" . $rows['consume'] . "</td>";
        $data .= "<td>" . $rows['rates'] . "</td>";
        $data .= "<td>" . $Parrears . "</td>";
        $data .= "<td>" . $pInstBal . "</td>";
        $data .= "<td><font color=red><b>" . number_format($tamountdueafterduedate, 2, '.', '') . "</b></font></td></tr>
                <input type=hidden id=con" . $tranIDsss . " name=con" . $tranIDsss . " value=" . $rows['consume'] . ">
                <input type=hidden id=rate" . $tranIDsss . " name=rate" . $tranIDsss . " value=" . $rows['rates'] . ">
                <input type=hidden id=sc" . $tranIDsss . " name=sc" . $tranIDsss . " value=" . $pIsDiscount . ">
                <input type=hidden id=ft" . $tranIDsss . " name=ft" . $tranIDsss . " value=" . $pIsFTDis . ">
                <input type=hidden id=arr" . $tranIDsss . " name=arr" . $tranIDsss . " value=" . $rows['arrears'] . ">
                <input type=hidden id=inbal" . $tranIDsss . " name=inbal" . $tranIDsss . " value=" . $rows['insbal'] . ">
                <input type=hidden id=pena" . $tranIDsss . " name=pena" . $tranIDsss . " value=" . $penalty . ">
                <input type=hidden id=amm" . $tranIDsss . " name=amm" . $tranIDsss . " value=" . $tamountdueafterduedate . ">
                <input type=hidden id=cid" . $tranIDsss . " name=cid" . $tranIDsss . " value=" . $rows['consumer_id'] . ">
                <input type=hidden id=transids" . $tranIDsss . " name=transids" . $tranIDsss . " value=" . $rows['id'] . ">
                <input type=hidden id=newread" . $tranIDsss . " name=newread" . $tranIDsss . " value=" . $pLatestReading . ">
                <input type=hidden id=regor" . $tranIDsss . " name=regor" . $tranIDsss . " value=" . $PregOR++ . ">
                <input type=hidden id=regodc" . $tranIDsss . " name=regodc" . $tranIDsss . " value=" . $PregOdc . ">
                <input type=hidden id=billm" . $tranIDsss . " name=billm" . $tranIDsss . " value=" . $newprevDate . ">
                <input type=hidden id=exmat" . $tranIDsss . " name=exmat" . $tranIDsss . " value=" . $getExtraMats . ">
                ";
      } else {
        $data .= "<tr align=center onclick=getamm(" . $tranIDsss . ");>
                <td>
                  -
                </td>";
        $data .= "<td>" . $newprevDate . "</td>";
        $data .= "<td>" . $rows['consumer_id'] . "</td>";
        $data .= "<td>" . $rows['consume'] . "</td>";
        $data .= "<td>" . $rows['rates'] . "</td>";
        $data .= "<td>" . $Parrears . "</td>";
        $data .= "<td>" . $pInstBal . "</td>";
        $data .= "<td><font color=red><b>" . number_format($tamountdueafterduedate, 2, '.', '') . "</b></font></td></tr>
                <input type=hidden id=con" . $tranIDsss . " name=con" . $tranIDsss . " value=" . $rows['consume'] . ">
                <input type=hidden id=rate" . $tranIDsss . " name=rate" . $tranIDsss . " value=" . $rows['rates'] . ">
                <input type=hidden id=sc" . $tranIDsss . " name=sc" . $tranIDsss . " value=" . $pIsDiscount . ">
                <input type=hidden id=ft" . $tranIDsss . " name=ft" . $tranIDsss . " value=" . $pIsFTDis . ">
                <input type=hidden id=arr" . $tranIDsss . " name=arr" . $tranIDsss . " value=" . $rows['arrears'] . ">
                <input type=hidden id=inbal" . $tranIDsss . " name=inbal" . $tranIDsss . " value=" . $rows['insbal'] . ">
                <input type=hidden id=pena" . $tranIDsss . " name=pena" . $tranIDsss . " value=" . $penalty . ">
                <input type=hidden id=amm" . $tranIDsss . " name=amm" . $tranIDsss . " value=" . $tamountdueafterduedate . ">
                <input type=hidden id=cid" . $tranIDsss . " name=cid" . $tranIDsss . " value=" . $rows['consumer_id'] . ">
                <input type=hidden id=transids" . $tranIDsss . " name=transids" . $tranIDsss . " value=" . $rows['id'] . ">
                <input type=hidden id=newread" . $tranIDsss . " name=newread" . $tranIDsss . " value=" . $pLatestReading . ">
                <input type=hidden id=regor" . $tranIDsss . " name=regor" . $tranIDsss . " value=" . $PregOR++ . ">
                <input type=hidden id=regodc" . $tranIDsss . " name=regodc" . $tranIDsss . " value=" . $PregOdc . ">
                <input type=hidden id=billm" . $tranIDsss . " name=billm" . $tranIDsss . " value=" . $newprevDate . ">
                <input type=hidden id=exmat" . $tranIDsss . " name=exmat" . $tranIDsss . " value=" . $getExtraMats . ">
                ";
      }

    }
  }
  $data .= "</tbody></table></form>";
  echo $data;
  exit();
}

if (isset($_GET['2action2']) == 'getcli2') {

  $pConID = mysqli_real_escape_string($con, $_GET['agcusid']);

  $SelectRegfee = "SELECT client_id,
                          amount_r,
                          id
                   FROM other_receivables
                   WHERE exportme = 'Y' && client_id='{$pConID}'";
  $qSelectRegfee = $con->query($SelectRegfee);
  $data = "<form  method=get><table id=datatable-buttons class=table table-striped table-bordered dt-responsive nowrap cellspacing=0 width=100%><thead><tr>
  <th>Transaction ID</th>
  <th>Consumer's ID</th>
  <th>Amount</th>
  </tr></thead><tbody>";
  while ($row = mysqli_fetch_array($qSelectRegfee)) {
    $hereID = $row['id'];
    $Ammy = $row['amount_r'];


    if ($Ammy <= 0) {
      $SelectUpdateTrans = "UPDATE other_receivables SET exportme='N' WHERE id='{$hereID}'";
      $qSelectUpdateTrans = $con->query($SelectUpdateTrans);
    } else {
      $data .= "<tr align=center onclick=getreg(" . $hereID . ");><td>" . $row['id'] . "</td>";
      $data .= "<td>" . $row['client_id'] . "</td>";
      $data .= "<td>" . number_format((float) $row['amount_r'], 2, '.', '') . "</td></tr>
    <input type=hidden id=regid" . $hereID . " name=regid" . $hereID . " value=" . $row['client_id'] . ">
    <input type=hidden id=regamm" . $hereID . " name=regamm" . $hereID . " value=" . number_format((float) $row['amount_r'], 2, '.', '') . ">
    ";
    }
  }
  $data .= "</tbody></table></form>";
  echo $data;
  exit();
}

if (isset($_GET['2action3']) == 'getcli3') {

  $pConID = mysqli_real_escape_string($con, $_GET['agcusid']);

  $SelectRegfee = "SELECT client_id,
                          amount_r,
                          id,
                          credit_tags
                   FROM other_deffered_credits
                   WHERE exportme = 'Y' && client_id='{$pConID}'";
  $qSelectRegfee = $con->query($SelectRegfee);
  $data = "<form  method=get><table id=datatable-buttons class=table table-striped table-bordered dt-responsive nowrap cellspacing=0 width=100%><thead><tr>
  <th>Consumer's ID</th>
  <th>Amount</th>
  <th>Credit Type</th>
  </tr></thead><tbody>";
  while ($row = mysqli_fetch_array($qSelectRegfee)) {
    $hereID = $row['id'];
    $Ammy = $row['amount_r'];

    $data .= "<tr align=center onclick=getmat(" . $hereID . ");><td>" . $row['client_id'] . "</td>";
    $data .= "<td>" . $row['amount_r'] . "</td>";
    $data .= "<td>" . $row['credit_tags'] . "</td></tr>
    <input type=hidden id=matid" . $hereID . " name=matid" . $hereID . " value=" . $row['client_id'] . ">
    <input type=hidden id=regamm" . $hereID . " name=regamm" . $hereID . " value=" . $row['amount_r'] . ">
    <input type=hidden id=mptype" . $hereID . " name=mptype" . $hereID . " value=" . $row['credit_tags'] . ">
    ";
  }
  $data .= "</tbody></table></form>";
  echo $data;
  exit();
}


if (isset($_GET['thisaction1']) == 'bayad1') { //billing
  $pTransID = mysqli_real_escape_string($con, $_GET['atid']);
  $pTranConsume = mysqli_real_escape_string($con, $_GET['btcon']);
  $pTranRate = mysqli_real_escape_string($con, $_GET['ctra']);
  $pTranSC = mysqli_real_escape_string($con, $_GET['dtsc']);
  $pTranFT = mysqli_real_escape_string($con, $_GET['etft']);
  $pTranARR = mysqli_real_escape_string($con, $_GET['ftar']);
  $pTranInstbal = mysqli_real_escape_string($con, $_GET['cinsbal']);
  $pTranAmm = mysqli_real_escape_string($con, $_GET['gtam']);
  $pTranPenalty = mysqli_real_escape_string($con, $_GET['htpen']);
  $finaltotal = $pTranPenalty + $pTranAmm;
  $pConsumerID = mysqli_real_escape_string($con, $_GET['icid']);
  $pNewReadCom = mysqli_real_escape_string($con, $_GET['cnewread']);
  $pNewRegor = mysqli_real_escape_string($con, $_GET['cregor']);
  $pNewRegodc = mysqli_real_escape_string($con, $_GET['cregodc']);
  $pNewBillmonth = mysqli_real_escape_string($con, $_GET['crbm']);
  $pExtraMats = mysqli_real_escape_string($con, $_GET['emats']);
  date_default_timezone_set('Asia/Manila');
  $dateprint2 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');
  $bawassainsbal = $pTranInstbal - '100';

  $prevQuery = "SELECT client_id, transaction_id FROM `cash_collection` WHERE `client_id` = '" . $pConsumerID . "' && `transaction_id` = '" . $pTransID . "'";
  $prevResult = $con->query($prevQuery);
  if ($prevResult->num_rows > 0) {
    echo "ACCOUNT NUMBER ALREADY EXIST";
    $SelectUpdateTrans = "UPDATE mawadi_transaction SET tran_show='P', ar='N', account_status='PAID', printcashierdate='{$dateprint2}' WHERE id<='{$pTransID}' && consumer_id='{$pConsumerID}'";
    $qSelectUpdateTrans = $con->query($SelectUpdateTrans);
  } else {
    $InsertCollection = "INSERT INTO cash_collection  SET client_id = '{$pConsumerID}', transaction_id = '{$pTransID}', amount_r = '{$pTranAmm}', penalty = '{$pTranPenalty}',insbal = '{$pTranInstbal}',rates = '{$pTranRate}',tran_arrears = '{$pTranARR}',scdisc = '{$pTranSC}',ftdisc = '{$pTranFT}',extra_materials = '{$pExtraMats}', payment_status = 'AR', billing_month = '{$pNewBillmonth}' , date_inserted = '{$dateprint2}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
    $qInsertCollection = $con->query($InsertCollection);
    if ($qInsertCollection == TRUE) {
      $SelectUpdateTrans = "UPDATE mawadi_transaction SET tran_show='P', ar='N', account_status='PAID', printcashierdate='{$dateprint2}' WHERE id<='{$pTransID}' && consumer_id='{$pConsumerID}'";
      $qSelectUpdateTrans = $con->query($SelectUpdateTrans);
      if ($qSelectUpdateTrans == TRUE) {
        $UpdateReg = "UPDATE other_deffered_credits SET amount_r = amount_r - '{$pNewRegodc}' WHERE client_id = '{$pConsumerID}' && credit_tags = 'REG'";
        $qUpdateReg = $con->query($UpdateReg);
        if ($qUpdateReg == TRUE) {
          $UpdateFullReg = "UPDATE other_receivables SET amount_r = amount_r - '{$pNewRegor}' WHERE client_id = '{$pConsumerID}'";
          $qUpdateFullReg = $con->query($UpdateFullReg);
          if ($qUpdateFullReg == TRUE) {
            // $UpdateLatestTrans = "UPDATE mawadi_transaction SET arrears = '0' WHERE consumer_id = '{$pConsumerID}' && prev_reading = '{$pNewReadCom}'";
            // $qUpdateLatestTrans = $con->query($UpdateLatestTrans);
            // if($qUpdateLatestTrans == TRUE){
            $UpdateEmat = "UPDATE other_deffered_credits SET amount_r = amount_r - '{$pExtraMats}' WHERE client_id = '{$pConsumerID}' && credit_tags = 'EMAT'";
            $qUpdateEmat = $con->query($UpdateEmat);
            if ($qUpdateEmat == TRUE) { //update latest utang

            }
            // }

          }
        }
      }
    }
  }
  exit();
}

if (isset($_GET['checkboxtrue']) == 'true') { //billing
  $pTransID = mysqli_real_escape_string($con, $_GET['atid']);
  $pTranConsume = mysqli_real_escape_string($con, $_GET['btcon']);
  $pTranRate = mysqli_real_escape_string($con, $_GET['ctra']);
  $pTranSC = mysqli_real_escape_string($con, $_GET['dtsc']);
  $pTranFT = mysqli_real_escape_string($con, $_GET['etft']);
  $pTranARR = mysqli_real_escape_string($con, $_GET['ftar']);
  $pTranInstbal = mysqli_real_escape_string($con, $_GET['cinsbal']);
  $pTranAmm = mysqli_real_escape_string($con, $_GET['gtam']);
  $pTranPenalty = mysqli_real_escape_string($con, $_GET['htpen']);
  $finaltotal = $pTranPenalty + $pTranAmm;
  $pConsumerID = mysqli_real_escape_string($con, $_GET['icid']);
  $pNewReadCom = mysqli_real_escape_string($con, $_GET['cnewread']);
  $pNewRegor = mysqli_real_escape_string($con, $_GET['cregor']);
  $pNewRegodc = mysqli_real_escape_string($con, $_GET['cregodc']);
  $pNewBillmonth = mysqli_real_escape_string($con, $_GET['crbm']);
  $pExtraMats = mysqli_real_escape_string($con, $_GET['emats']);
  date_default_timezone_set('Asia/Manila');
  $dateprint2 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');
  $bawassainsbal = $pTranInstbal - '100';

  $prevQuery = "SELECT client_id, transaction_id FROM `cash_collection` WHERE `client_id` = '" . $pConsumerID . "' && `transaction_id` = '" . $pTransID . "'";
  $prevResult = $con->query($prevQuery);
  if ($prevResult->num_rows > 0) {
    echo "ACCOUNT NUMBER ALREADY EXIST";
  } else {
    $InsertCollection = "INSERT INTO cash_collection  SET client_id = '{$pConsumerID}', transaction_id = '{$pTransID}', amount_r = '{$pTranAmm}', penalty = '{$pTranPenalty}',insbal = '{$pTranInstbal}',rates = '{$pTranRate}',tran_arrears = '{$pTranARR}',scdisc = '{$pTranSC}',ftdisc = '{$pTranFT}',extra_materials = '{$pExtraMats}', payment_status = 'AR', billing_month = '{$pNewBillmonth}' , date_inserted = '{$dateprint2}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
    $qInsertCollection = $con->query($InsertCollection);
    if ($qInsertCollection == TRUE) {
      // $SelectUpdateTrans = "UPDATE mawadi_transaction SET tran_show='P', ar='N', account_status='PAID', printcashierdate='{$dateprint2}' WHERE id<='{$pTransID}' && consumer_id='{$pConsumerID}'";
      // $qSelectUpdateTrans = $con->query($SelectUpdateTrans);
      // if ($qSelectUpdateTrans == TRUE) {
      $UpdateReg = "UPDATE other_deffered_credits SET amount_r = amount_r - '{$pNewRegodc}' WHERE client_id = '{$pConsumerID}' && credit_tags = 'REG'";
      $qUpdateReg = $con->query($UpdateReg);
      if ($qUpdateReg == TRUE) {
        $UpdateFullReg = "UPDATE other_receivables SET amount_r = amount_r - '{$pNewRegor}' WHERE client_id = '{$pConsumerID}'";
        $qUpdateFullReg = $con->query($UpdateFullReg);
        if ($qUpdateFullReg == TRUE) {
          // $UpdateLatestTrans = "UPDATE mawadi_transaction SET arrears = '0' WHERE consumer_id = '{$pConsumerID}' && prev_reading = '{$pNewReadCom}'";
          // $qUpdateLatestTrans = $con->query($UpdateLatestTrans);
          // if($qUpdateLatestTrans == TRUE){
          $UpdateEmat = "UPDATE other_deffered_credits SET amount_r = amount_r - '{$pExtraMats}' WHERE client_id = '{$pConsumerID}' && credit_tags = 'EMAT'";
          $qUpdateEmat = $con->query($UpdateEmat);
          if ($qUpdateEmat == TRUE) { //update latest utang

          }
          // }

        }
      }
      // }
    }
  }
  exit();
}

if (isset($_GET['checkboxfalse']) == 'false') { //billing
  $pTransID = mysqli_real_escape_string($con, $_GET['atid']);
  $pTranConsume = mysqli_real_escape_string($con, $_GET['btcon']);
  $pTranRate = mysqli_real_escape_string($con, $_GET['ctra']);
  $pTranSC = mysqli_real_escape_string($con, $_GET['dtsc']);
  $pTranFT = mysqli_real_escape_string($con, $_GET['etft']);
  $pTranARR = mysqli_real_escape_string($con, $_GET['ftar']);
  $pTranInstbal = mysqli_real_escape_string($con, $_GET['cinsbal']);
  $pTranAmm = mysqli_real_escape_string($con, $_GET['gtam']);
  $pTranPenalty = mysqli_real_escape_string($con, $_GET['htpen']);
  $finaltotal = $pTranPenalty + $pTranAmm;
  $pConsumerID = mysqli_real_escape_string($con, $_GET['icid']);
  $pNewReadCom = mysqli_real_escape_string($con, $_GET['cnewread']);
  $pNewRegor = mysqli_real_escape_string($con, $_GET['cregor']);
  $pNewRegodc = mysqli_real_escape_string($con, $_GET['cregodc']);
  $pNewBillmonth = mysqli_real_escape_string($con, $_GET['crbm']);
  $pExtraMats = mysqli_real_escape_string($con, $_GET['emats']);
  date_default_timezone_set('Asia/Manila');
  $dateprint2 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');
  $bawassainsbal = $pTranInstbal - '100';
  echo $pTransID;

  $InsertCollection = "DELETE FROM cash_collection WHERE transaction_id = '{$pTransID}'";
  $qInsertCollection = $con->query($InsertCollection);
  if ($qInsertCollection == TRUE) {
    $SelectUpdateTrans = "UPDATE mawadi_transaction SET tran_show='C', ar='Y', account_status='', printcashierdate='' WHERE id<='{$pTransID}' && consumer_id='{$pConsumerID}'";
    $qSelectUpdateTrans = $con->query($SelectUpdateTrans);
    if ($qSelectUpdateTrans == TRUE) {
      $UpdateReg = "UPDATE other_deffered_credits SET amount_r = amount_r + '{$pNewRegodc}' WHERE client_id = '{$pConsumerID}' && credit_tags = 'REG'";
      $qUpdateReg = $con->query($UpdateReg);
      if ($qUpdateReg == TRUE) {
        $UpdateFullReg = "UPDATE other_receivables SET amount_r = amount_r + '{$pNewRegor}' WHERE client_id = '{$pConsumerID}'";
        $qUpdateFullReg = $con->query($UpdateFullReg);
        if ($qUpdateFullReg == TRUE) {
          // $UpdateLatestTrans = "UPDATE mawadi_transaction SET arrears = '0' WHERE consumer_id = '{$pConsumerID}' && prev_reading = '{$pNewReadCom}'";
          // $qUpdateLatestTrans = $con->query($UpdateLatestTrans);
          // if($qUpdateLatestTrans == TRUE){
          $UpdateEmat = "UPDATE other_deffered_credits SET amount_r = amount_r + '{$pExtraMats}' WHERE client_id = '{$pConsumerID}' && credit_tags = 'EMAT'";
          $qUpdateEmat = $con->query($UpdateEmat);
          if ($qUpdateEmat == TRUE) { //update latest utang

          }
          // }

        }
      }
    }
  }

  exit();
}


if (isset($_GET['thisaction2']) == 'bayad2') {

  $pTranID2 = mysqli_real_escape_string($con, $_GET['atid']);
  $pTranAmm2 = mysqli_real_escape_string($con, $_GET['gtam']);
  $pConID2 = mysqli_real_escape_string($con, $_GET['hcid']);
  date_default_timezone_set('Asia/Manila');
  $dateprint3 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');

  $InsertCollection = "INSERT INTO cash_collection SET client_id = '{$pConID2}', transaction_id = '{$pTranID2}', amount_r = '{$pTranAmm2}', payment_status = 'OR', date_inserted = '{$dateprint3}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
  $qInsertCollection = $con->query($InsertCollection);
  if ($qInsertCollection == TRUE) {
    $UpdateOR = "UPDATE other_receivables SET amount_r = amount_r - '{$pTranAmm2}' WHERE id='{$pTranID2}'";
    $qUpdateOR = $con->query($UpdateOR);
  }
  exit();
}

if (isset($_GET['thisaction3']) == 'bayad3') {

  $pTranID3 = mysqli_real_escape_string($con, $_GET['atid']);
  $pTranAmm3 = mysqli_real_escape_string($con, $_GET['gtam']);
  $pConsumerID3 = mysqli_real_escape_string($con, $_GET['hcid']);
  $pPayTypes = mysqli_real_escape_string($con, $_GET['ipt']);
  date_default_timezone_set('Asia/Manila');
  $dateprint4 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');


  $InsertCollection = "INSERT INTO cash_collection SET client_id = '{$pConsumerID3}', transaction_id = '{$pTranID3}', amount_r = '{$pTranAmm3}', payment_status = 'ODC', date_inserted = '{$dateprint4}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
  $qInsertCollection = $con->query($InsertCollection);
  if ($qInsertCollection == TRUE) {
    $SelectUpdateTrans = "UPDATE other_deffered_credits SET exportme='N', amount_r=amount_r-'{$pTranAmm3}' WHERE id='{$pTranID3}'";
    $qSelectUpdateTrans = $con->query($SelectUpdateTrans);
  }
  exit();
}

if (isset($_GET['thisaction4']) == 'bayad4') {

  $pPayerName = mysqli_real_escape_string($con, $_GET['apname']);
  $pTranAmm3 = mysqli_real_escape_string($con, $_GET['gtam']);
  date_default_timezone_set('Asia/Manila');
  $dateprint4 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');


  $InsertCollection = "INSERT INTO cash_collection SET client_id = '{$pPayerName}', transaction_id = ' ', amount_r = '{$pTranAmm3}', payment_status = 'OBI', date_inserted = '{$dateprint4}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
  $qInsertCollection = $con->query($InsertCollection);
  if ($qInsertCollection == TRUE) {
  }
  exit();
}

if (isset($_GET['actionBody']) == 'equalBody') {
  $selectAllTransaction = "SELECT * FROM mawadi_transaction";
  $qselectAllTransaction = $con->query($selectAllTransaction);
  while ($rows = mysqli_fetch_array($qselectAllTransaction)) {
    $tranIDsss = $rows['id'];
    $clientIDsss = $rows['consumer_id'];
    $pRates = (float) $rows['rates'];
    $pIsDiscount = number_format((float) $rows['scdiscount'], 2, '.', '');
    $pIsFTDis = number_format((float) $rows['ftdiscount'], 2, '.', '');
    $Parrears = number_format((float) $rows['arrears'], 2, '.', '');
    $pgDueDate = $rows['due_date'];
    $pInstBal = number_format((float) $rows['insbal'], 2, '.', '');
    $PregOR = number_format((float) $rows['regor'], 2, '.', '');
    $PregOdc = number_format((float) $rows['regodc'], 2, '.', '');
    $getExtraMats = number_format((float) $rows['extra_mat'], 2, '.', '');
    $pLatestReading = $rows['consumer_new_reading'];
    $pTotalamountDue0 = $pIsDiscount + $pIsFTDis;
    $pTotalamountDue1 = $pRates - $pTotalamountDue0;
    $pTotalamountDue = $Parrears + $pInstBal + $getExtraMats + $pTotalamountDue1;
    $pTotalamountDue2 = $pTotalamountDue1 - $Parrears;
    $penaltyssss = $pRates * '0.10';
    $penalty = number_format((float) $rows['penalty'], 2, '.', '');
    $tamountdueafterduedate = $penalty + $pTotalamountDue;
    $finalpay = number_format((float) $tamountdueafterduedate, 2, '.', '');
    date_default_timezone_set('Asia/Manila');
    $dateprint = date("d");
    $dateprintm = date("m");
    $dateprinty = date("Y");
    $dday = substr($pgDueDate, 0, 2);
    $dmonth = substr($pgDueDate, 3, -5);
    $dyear = substr($pgDueDate, 6, 10);
    $newDtes = date("d-m-Y");
    $ifdate = new DateTime($newDtes);
    $ifdate2 = new DateTime($pgDueDate);
    $bodyTranShow = $rows['tran_show'];

    if ($bodyTranShow == 'P') {
      $updateDown = "UPDATE mawadi_transaction SET arrears = '0' WHERE id IN ( (SELECT MIN(id) FROM mawadi_transaction WHERE id > '{$tranIDsss}' && consumer_id='{$clientIDsss}' && tran_show = 'C' && account_status = '') )";
      $qUpdateDown = $con->query($updateDown);
    } else {
      $updateDown = "UPDATE mawadi_transaction SET arrears = '{$finalpay}' WHERE id IN ( (SELECT MIN(id) FROM mawadi_transaction WHERE id > '{$tranIDsss}' && consumer_id='{$clientIDsss}' && tran_show = 'C' && account_status = '') )";
      $qUpdateDown = $con->query($updateDown);
    }


  }
  exit();
}

if (isset($_GET['actionfine']) == 'fine') {

  $pTransID = mysqli_real_escape_string($con, $_GET['td']);
  $pFine = mysqli_real_escape_string($con, $_GET['fn']);
  date_default_timezone_set('Asia/Manila');
  $dateprint4 = date("d-m-Y");
  $dateforcheck = date('d-m-Y H:i:s');

  $updateTransFine = "UPDATE `mawadi_transaction` SET `penalty` = '{$pFine}' WHERE `id` = '{$pTransID}'";
  $qUpdateTransFine = $con->query($updateTransFine);
  if ($qUpdateTransFine == TRUE) {
    $SelectBilling = "SELECT *
    FROM mawadi_transaction
    WHERE id='{$pTransID}' && tran_show='C'";
    $qSelectBilling = $con->query($SelectBilling);

    while ($rows = mysqli_fetch_array($qSelectBilling)) {
      $tranIDsss = $rows['id'];
      $pRates = (float) $rows['rates'];
      $pIsDiscount = number_format((float) $rows['scdiscount'], 2, '.', '');
      $pIsFTDis = number_format((float) $rows['ftdiscount'], 2, '.', '');
      $Parrears = number_format((float) $rows['arrears'], 2, '.', '');
      $pgDueDate = $rows['due_date'];
      $pInstBal = number_format((float) $rows['insbal'], 2, '.', '');
      $PregOR = number_format((float) $rows['regor'], 2, '.', '');
      $PregOdc = number_format((float) $rows['regodc'], 2, '.', '');
      $getExtraMats = number_format((float) $rows['extra_mat'], 2, '.', '');
      $pLatestReading = $rows['consumer_new_reading'];
      $pTotalamountDue0 = $pIsDiscount + $pIsFTDis;
      $pTotalamountDue1 = $pRates - $pTotalamountDue0;
      $pTotalamountDue = $Parrears + $pInstBal + $getExtraMats + $pTotalamountDue1;
      $pTotalamountDue2 = $pTotalamountDue1 - $Parrears;
      $penaltyssss = $pRates * '0.10';
      $penalty = number_format((float) $rows['penalty'], 2, '.', '');
      $tamountdueafterduedate = $penalty + $pTotalamountDue;
      date_default_timezone_set('Asia/Manila');
      $dateprint = date("d");
      $dateprintm = date("m");
      $dateprinty = date("Y");
      $dday = substr($pgDueDate, 0, 2);
      $dmonth = substr($pgDueDate, 3, -5);
      $dyear = substr($pgDueDate, 6, 10);
      $newDtes = date("d-m-Y");
      $ifdate = new DateTime($newDtes);
      $ifdate2 = new DateTime($pgDueDate);
      $pPrevReadDate = $rows['prev_reading_date'];
      $newprevDate = date("M", strtotime($pPrevReadDate));

      echo $tamountdueafterduedate;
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

  <title>Cashier Page | </title>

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


    function getreg(id2) {
      var jRegfee = $("#regamm" + id2).val();
      var jRegconsumerID2 = $("#regid" + id2).val();
      var jToword = $("#toword" + id2).val();
      //alert(jRegfee);
      $("#into").val(jRegfee);
      $("#hconid").val(jRegconsumerID2);
      $("#htranid").val(id2);
      $("#cashwords").val(jToword);
      $("#subme").removeAttr('disabled');
      $("#into").removeAttr('disabled');
      $("#inputSuccess4").val(" ");
      $("#inputSuccess5").val(" ");
      $("#insc").val(" ");
      $("#inft").val(" ");
      $("#inarr").val(" ");
      $("#paytype").val(" ");
      var TheURL = "<?php echo $_SERVER['PHP_SELF']; ?>?regac=inregfee&agetamm=" + jRegfee + "&bidd=" + id2 + "&crid=" + jRegconsumerID2;
      $.ajax
        ({
          type: 'GET',
          url: TheURL,
          success: function (res) {
            // alert(res);

          }
        })
    }

    function getmat(id3) {
      var jRegfee = $("#regamm" + id3).val();
      var jRegconsumerID = $("#matid" + id3).val();
      var jmPtype = $("#mptype" + id3).val();
      var jToword = $("#toword" + id3).val();
      //alert(jRegfee);
      $("#into").val(jRegfee);
      $("#hconid").val(jRegconsumerID);
      $("#htranid").val(id3);
      $("#paytype").val(jmPtype);
      $("#cashwords").val(jToword);
      $("#subme").removeAttr('disabled');
      $("#into").prop('disabled', true);
      $("#inputSuccess4").val(" ");
      $("#inputSuccess5").val(" ");
      $("#insc").val(" ");
      $("#inft").val(" ");
      $("#inarr").val(" ");
      $("#paytype").val(" ");
      var TheURL = "<?php echo $_SERVER['PHP_SELF']; ?>?matac=inmatfee&agetamm=" + jRegfee + "&bidd=" + id3 + "&crid=" + jRegconsumerID;
      $.ajax
        ({
          type: 'GET',
          url: TheURL,
          success: function (res) {
            // alert(res);

          }
        })
    }
    function getpType(sel) {
      var jPtypeSelect = sel.value;
      if (jPtypeSelect == '1') {
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action=getype1";
      } else if (jPtypeSelect == '2') {
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action2=getype2";
      } else if (jPtypeSelect == '3') {
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action3=getype3";
      } else if (jPtypeSelect == '4') {
        $("#subme").removeAttr('disabled');
        $("#into").removeAttr('disabled');
        $("#clist2").hide("fast");
        $("#clist3").show("fast");
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action4=getype4";
      } else { //alert("not this");
      }

      $.ajax
        ({
          type: 'GET',
          url: tUrl,
          success: function (res) {
            $("#clist").html(res);
          }
        })
    }

    function getClient(sel) {
      var consumerSelect = $("select[id=paymentType]").val();
      var jSelectClient = sel.value;
      //alert(jSelectClient);
      if (consumerSelect == '1') {//billing
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?2action=getcli1&agcusid=" + jSelectClient;
      } else if (consumerSelect == '2') {
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?2action2=getcli2&agcusid=" + jSelectClient;
      } else if (consumerSelect == '3') {
        var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?2action3=getcli3&agcusid=" + jSelectClient;
      } else { //alert("not this");
      }
      // alert(tUrl);
      $.ajax
        ({
          type: 'GET',
          url: tUrl,
          success: function (res) {
            $("#makehere").html(res);
            //alert(res);
          }
        })
    }

    function getamm(id) {
      $("#chk" + id).removeAttr("disabled");
      var jCon = $("#con" + id).val();
      var jRate = $("#rate" + id).val();
      var jSC = $("#sc" + id).val();
      var jFT = $("#ft" + id).val();
      var jArr = $("#arr" + id).val();
      var jAmm = $("#amm" + id).val();
      var jCid = $("#cid" + id).val();
      var jInbal = $("#inbal" + id).val();
      var jPenn = $("#pena" + id).val();
      var jTransactionID = $("#transids" + id).val();
      var jTowords = $("#toword" + id).val();
      var jLatestread = $("#newread" + id).val();
      var jRegor = $("#regor" + id).val();
      var jRegodc = $("#regodc" + id).val();
      var jBillmonth = $("#billm" + id).val();
      var jExtraMats = $("#exmat" + id).val();

      if (jFT == '-') {
        var njFT = "0";
      } else {

      }
      if (jFT == '-') {
        var njFT = "0";
      }

      var jwSC = parseInt(jRate) - parseInt(jSC) - parseInt(njFT) + parseInt(jArr);


      $("#hconid").val(jCid);
      $("#htranid").val(id);
      $("#inputSuccess4").val(jCon);
      $("#inputSuccess5").val(jRate);
      $("#insc").val(jSC);
      $("#inft").val(jFT);
      $("#inarr").val(jArr);
      $("#into").val(jAmm);
      $("#inpen").val(jPenn);
      $("#instbal").val(jInbal);
      $("#cashwords").val(jTowords);
      $("#latestread").val(jLatestread);
      $("#hregor").val(jRegor);
      $("#hregodc").val(jRegodc);
      $("#htbillm").val(jBillmonth);
      $("#exmats").val(jExtraMats);
      $("#subme").removeAttr('disabled');
      $("#into").prop('disabled', true);
      var Urls = "<?php echo $_SERVER['PHP_SELF']; ?>?abill=billing&acon=" + jCon + "&br=" + jRate + "&csc=" + jSC + "&dft=" + jFT + "&eamm=" + jAmm + "&fcid=" + jCid + "&gtid=" + id;
      $.ajax
        ({
          type: 'GET',
          url: Urls,
          success: function (res) {
            // alert(res);
            //  utangito(id);
          }
        })

      // alert(jRate);
    }
    function utangito(id) {

      var checkBoxChecker = $("#chk" + id).is(':checked');
      var jCon = $("#con" + id).val();
      var jRate = $("#rate" + id).val();
      var jSC = $("#sc" + id).val();
      var jFT = $("#ft" + id).val();
      var jArr = $("#arr" + id).val();
      var jAmm = $("#amm" + id).val();
      var jCid = $("#cid" + id).val();
      var jInbal = $("#inbal" + id).val();
      var jPenn = $("#pena" + id).val();
      var jTransactionID = $("#transids" + id).val();
      var jTowords = $("#toword" + id).val();
      var jLatestread = $("#newread" + id).val();
      var jRegor = $("#regor" + id).val();
      var jRegodc = $("#regodc" + id).val();
      var jBillmonth = $("#billm" + id).val();
      var jExtraMats = $("#exmat" + id).val();
      if (checkBoxChecker == true) {
        // alert("this is true");
        var TheURLs = "<?php echo $_SERVER['PHP_SELF']; ?>?checkboxtrue=true&atid=" + id + "&btcon=" + jCon + "&ctra=" + jRate + "&dtsc=" + jSC + "&etft=" + jFT + "&ftar=" + jArr + "&gtam=" + jAmm + "&htpen=" + jPenn + "&icid=" + jCid + "&cinsbal=" + jInbal + "&cnewread=" + jLatestread + "&cregor=" + jRegor + "&cregodc=" + jRegodc + "&crbm=" + jBillmonth + "&emats=" + jExtraMats;
      } else {
        // alert("this is false");
        var TheURLs = "<?php echo $_SERVER['PHP_SELF']; ?>?checkboxfalse=false&atid=" + id + "&btcon=" + jCon + "&ctra=" + jRate + "&dtsc=" + jSC + "&etft=" + jFT + "&ftar=" + jArr + "&gtam=" + jAmm + "&htpen=" + jPenn + "&icid=" + jCid + "&cinsbal=" + jInbal + "&cnewread=" + jLatestread + "&cregor=" + jRegor + "&cregodc=" + jRegodc + "&crbm=" + jBillmonth + "&emats=" + jExtraMats;
      }
      $.ajax
        ({
          type: 'GET',
          url: TheURLs,
          success: function (res) {
            // alert(res);

          }
        })
    }

    function valueChanged() {
      if ($("#chkpen").is(":checked"))
        $("#inpen").removeAttr('disabled');
      else
        $("#inpen").prop('disabled', true);
    }
    function bodyload() {
      //$("#inpen").hide();
      $("#subme").prop('disabled', true);
    }
    function fpenalty() {
      var gTotal = $("#into").val();
      var gpenal = $("#inpen").val();
      var pluspenalty = parseInt(gTotal) + parseInt(gpenal);
      $("#into").val(pluspenalty);
    }

    function submitall() {
      // alert("testing"); 
      var Ptype = $("select[id=paymentType]").val();
      var Bmonth = $("select[id=bmonth]").val();
      //var Ptype = $("select[id=paymentType]").val();
      var jPayerName = $("#paysname").val();
      var jTranID = $("#htranid").val();
      var jTranConsume = $("#inputSuccess4").val();
      var jTranRate = $("#inputSuccess5").val();
      var jTranSC = $("#insc").val();
      var jTranFT = $("#inft").val();
      var jTranArr = $("#inarr").val();
      var jTranAmm = $("#into").val();
      var jTranCash = $("#intocash").val();
      var jTranChange = $("#intochange").val();
      var jTranPen = $("#inpen").val();
      var jConID = $("#hconid").val();
      var jPtypes = $("#paytype").val();
      var jIbal = $("#instbal").val();
      var jCword = $("#cashwords").val();
      var jnewRead = $("#latestread").val();
      var jnewRegor = $("#hregor").val();
      var jnewRegodc = $("#hregodc").val();
      var jnewBillM = $("#htbillm").val();
      var jExtraMats = $("#exmats").val();
      if (jConID == '') {

      } else {
        $("#subme").removeAttr('disabled');
      }
      if (Ptype == '1') { //billing
        var TheURLs = "<?php echo $_SERVER['PHP_SELF']; ?>?thisaction1=bayad1&atid=" + jTranID + "&btcon=" + jTranConsume + "&ctra=" + jTranRate + "&dtsc=" + jTranSC + "&etft=" + jTranFT + "&ftar=" + jTranArr + "&gtam=" + jTranAmm + "&htpen=" + jTranPen + "&icid=" + jConID + "&ccash=" + jTranCash + "&cchange=" + jTranChange + "&cinsbal=" + jIbal + "&cnewread=" + jnewRead + "&cregor=" + jnewRegor + "&cregodc=" + jnewRegodc + "&crbm=" + jnewBillM + "&emats=" + jExtraMats;

        $.ajax
          ({
            type: 'GET',
            url: TheURLs,
            success: function (res) {
              window.open('printcashier.php?gtrid=' + jTranID + "&ccash=" + jTranCash + "&cchange=" + jTranChange + "&mtw=" + jCword + "&gconid=" + jConID + "&bmonth=" + Bmonth, '_blank');
              location.reload();
            }
          })
      } else if (Ptype == '2') { //registration
        var TheURLs2 = "<?php echo $_SERVER['PHP_SELF']; ?>?thisaction2=bayad2&atid=" + jTranID + "&gtam=" + jTranAmm + "&hcid=" + jConID;

        $.ajax
          ({
            type: 'GET',
            url: TheURLs2,
            success: function (res) {

              var jTranCash2 = $("#intocash").val();
              var jTranID2 = $("#htranid").val();
              //alert(jTranID);
              window.open('printcashierreg.php?gtrid=' + jTranID2 + "&ccash=" + jTranCash2 + "&cchange=" + jTranChange + "&totalpaid=" + jTranAmm + "&mtw=" + jCword, '_blank');
              location.reload();
            }
          })
      } else if (Ptype == '3') { //odc
        var TheURLs3 = "<?php echo $_SERVER['PHP_SELF']; ?>?thisaction3=`bayad3`&atid=" + jTranID + "&gtam=" + jTranAmm + "&hcid=" + jConID + "&ipt=" + jPtypes;
        $.ajax
          ({
            type: 'GET',
            url: TheURLs3,
            success: function (res) {

              var jTranCash3 = $("#intocash").val();
              var jTranID3 = $("#htranid").val();
              //alert(jTranID);
              window.open('printcashierodef.php?gtrid=' + jTranID3 + "&ccash=" + jTranCash3 + "&cchange=" + jTranChange + "&totalpaid=" + jTranAmm + "&mtw=" + jCword, '_blank');
              location.reload();
            }
          })
      } else if (Ptype == '4') {
        var TheURLs = "<?php echo $_SERVER['PHP_SELF']; ?>?thisaction4=bayad4&apname=" + jPayerName + "&gtam=" + jTranAmm;
      }
      // alert(TheURLs); 


    }
    function bodyload() {
      $("#clist3").hide("fast");
      // alert("testing");

      var urlBody = "<?php echo $_SERVER['PHP_SELF']; ?>?actionBody=equalBody";
      $.ajax
        ({
          type: 'GET',
          url: urlBody,
          success: function (res) {
            //  alert(res);
            if (location.href.indexOf('reload') == -1) {
              location.href = location.href + '?reload';
            }
          }
        })

    }
    function cashchange() {
      var jTranCash = $("#intocash").val();
      var jTranChange = $("#intochange").val();
      var jTranAmm = $("#into").val();
      var totalChange = jTranCash - jTranAmm;
      var tchange = totalChange.toFixed(2);
      $("#intochange").val(tchange);

      //alert(jTranAmm);
    }

    function changeFine() {
      var getTransId = $("#htranid").val();
      var getFine = $("#inpen").val();
      var getTotal = $("#into").val();
      // var totalChange = parseInt(getTotal) + parseInt(getFine);
      // var tchange = totalChange.toFixed(2);
      // $("#into").val(totalChange);
      var urls = "<?php echo $_SERVER['PHP_SELF']; ?>?actionfine=fine&td=" + getTransId + "&fn=" + getFine;
      $.ajax
        ({
          type: 'GET',
          url: urls,
          success: function (res) {
            //  alert(res);
            $("#into").val(res);
          }
        })
    }
  </script>
</head>

<body class="nav-md" onload=bodyload()>
  <div class="container body">
    <div class="main_container">
      <div class="col-md-3 left_col">
        <div class="left_col scroll-view">
          <div class="navbar nav_title" style="border: 0;">
            <a href="index.php" class="site_title"><span>MAWADI SYSTEM</span></a>
          </div>

          <div class="clearfix"></div>

          <br />

          <!-- menu profile quick info -
            <div class="profile clearfix">
              <div class="profile_pic">
                <img src="images/img.jpg" alt="..." class="img-circle profile_img">
              </div>
              <div class="profile_info">
                <span>Welcome,</span>
                <h2>John Doe</h2>
              </div>
            </div>
             /menu profile quick info -->

          <br />

          <!-- sidebar menu -->
          <?php
          include 'menucashier.php';
          ?>
          <!-- /sidebar menu -->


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
              <h3>Cashier Page</h3>
            </div>

            <div class="title_right">
              <div class="col-md-5 col-sm-5 col-xs-12 form-group pull-right top_search">
                <div class="input-group">
                  </span>
                </div>
              </div>
            </div>
          </div>
          <div class="clearfix"></div>

          <div class="row">
            <div class="col-md-6 col-xs-12">
              <div class="x_panel">
                <div class="x_title">
                  <h2> <small></small></h2>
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
                  <br />
                  <form class="form-horizontal form-label-left input_mask">

                    <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                      <select class="select2_single form-control" tabindex="-1" id="paymentType"
                        onchange=getpType(this);>
                        <option>SELECT PAYMENT TYPE</option>
                        <option value="1">BILLING</option>
                        <option value="2">REGISTRATION</option>
                        <option value="3">OTHER DEFFERED CREDITS</option>
                      </select>
                    </div>

                    <div id=clist2 class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                      <select class="select2_single form-control" tabindex="-1" id=clist onchange=getClient(this);>
                        <option>SELECT CLIENT</option>
                      </select>
                    </div>

                    <div id=clist3 class="col-md-7 col-sm-6 col-xs-12 form-group has-feedback">
                      <input type="text" class="form-control has-feedback-left" id="paysname"
                        placeholder="PAYER'S NAME">
                    </div>

                    <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                      <input type="text" class="form-control has-feedback-left" id="inputSuccess4" placeholder="Cubic"
                        disabled="disabled">
                      <span class="fa fa-tint form-control-feedback left" aria-hidden="true"></span>
                    </div>

                    <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                      <input type="text" class="form-control" id="inputSuccess5" placeholder="Rates"
                        disabled="disabled">
                      <span class="fa fa-money form-control-feedback right" aria-hidden="true"></span>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">Previous BM:</label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <select name="bmonth" id="bmonth" class="form-control">
                          <option value="00">-----</option>
                          <option value="Jan">January</option>
                          <option value="Feb">February</option>
                          <option value="Mar">March</option>
                          <option value="Apr">April</option>
                          <option value="May">May</option>
                          <option value="Jun">June</option>
                          <option value="Jul">July</option>
                          <option value="Aug">August</option>
                          <option value="Sep">September</option>
                          <option value="Oct">October</option>
                          <option value="Nov">November</option>
                          <option value="Dec">December</option>
                        </select>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">SC Discount</label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input type="text" class="form-control" disabled="disabled" id=insc>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">Franchise Tax</label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input type="text" class="form-control" disabled="disabled" id=inft>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">Arrears</label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input type="text" class="form-control" readonly="readonly" id=inarr>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">INST BAL</label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input type="text" class="form-control" readonly="readonly" id=instbal>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">Extra Materials</label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input type="text" class="form-control" readonly="readonly" id=exmats>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">Fine</label>
                      <div class="col-md-8 col-sm-9 col-xs-12">
                        <input type="number" class="form-control" id=inpen disabled="disabled" onchange=changeFine();>
                      </div>
                      <div class="col-md-1 col-sm-9 col-xs-12">
                        <input type="checkbox" class="form-control" id=chkpen onchange=valueChanged();>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">Total<span class="required"></span>
                      </label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input class="date-picker form-control col-md-7 col-xs-12" required="required" type="text"
                          id=into disabled="disabled">
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">CASH<span class="required"></span>
                      </label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input class="date-picker form-control col-md-7 col-xs-12" required="required" type="text"
                          id="intocash" onkeyup=cashchange();>
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="control-label col-md-3 col-sm-3 col-xs-12">CHANGE<span class="required"></span>
                      </label>
                      <div class="col-md-9 col-sm-9 col-xs-12">
                        <input class="date-picker form-control col-md-7 col-xs-12" required="required" type="text"
                          id=intochange disabled="disabled">
                      </div>
                    </div>
                    <div class="ln_solid"></div>
                    <div class="form-group">
                      <div class="col-md-9 col-sm-9 col-xs-12 col-md-offset-3">
                        <button type="submit" class="btn btn-primary">Cancel</button>
                        <button type="button" id=subme class="btn btn-success" onclick=submitall();
                          disabled>Submit</button>
                      </div>
                    </div>

                  </form>
                </div>
              </div>
              <input type=hidden name=htranid id=htranid>
              <input type=hidden name=hconid id=hconid>
              <input type=hidden name=paytype id=paytype>
              <input type=hidden name=cashwords id=cashwords>
              <input type=hidden name=latestread id=latestread>
              <input type=hidden name=hregor id=hregor>
              <input type=hidden name=hregodc id=hregodc>
              <input type=hidden name=htbillm id=htbillm>
              <input type=hidden name=instbal id=instbal>
              <input type=hidden name=inarr id=inarr>




            </div>

            <div class="col-md-6 col-xs-12">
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
                <div class="x_content"><!--- -->

                  <div id=makehere></div>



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
</body>

</html>
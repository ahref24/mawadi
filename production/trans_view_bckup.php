<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD') {
	header('location:index.php');
}

if(isset($_GET['actionlatest'])== 'latestread'){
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

  exit();
}

if(isset($_GET['actionlatest2'])== 'latestread2'){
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

      $rateG = $pManualInput;
      if($pSCDiscount == 'Y')
      {
        $TotalRates = $rateG*'.05';
      }else{ $TotalRates = "-"; }
      if($pFTDiscount == 'Y')
      {
        $TotalRatesft = $rateG*'.020';
      }else{ $TotalRatesft = "-";}


  $UpdateTransaction = "UPDATE mawadi_transaction SET new_reading_date='{$newDategReaddate}', consumer_new_reading='{$pLatestReading}', tran_show = 'NP', ar = 'Y', consume = '{$pConsume}', scdiscount = '{$TotalRates}', ftdiscount = '{$TotalRatesft}', rates = '{$rateG}'  WHERE id = '{$pTransID}'";
  $qUpdateTransaction = $con->query($UpdateTransaction);
  if ($qUpdateTransaction == TRUE) {

    $InsertNewTransaction2 ="INSERT INTO `mawadi_transaction` SET  `consumer_id`='{$pConID}',`start_day`='{$dateDay}', `prev_reading_date`='{$newDategReaddate}', `prev_reading`='{$pLatestReading}', new_register ='N', `isdelete`='Y', `tran_show`='Y'";
      $qInsertNewTransaction2 = $con->query($InsertNewTransaction2);

  }

  exit();
}


if(isset($_GET['actionselect'])== 'zone')
{ 
  $GetZone     = mysqli_real_escape_string($con,$_GET['szone']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("m-d-Y");
  $adddate2 = date('m-d-Y', strtotime($date2. ' + 10 days'));


  $SelectCustomerZone = "SELECT *,mawadi_consumer_info.consumer_name as cname,
                                mawadi_transaction.id as tranid,
                                mawadi_transaction.tran_show as show_trans,
                                mawadi_transaction.consumer_id as consumerID,
                                mawadi_transaction.consumer_new_reading as newread,
                                mawadi_transaction.rates as newrate,
                                mawadi_consumer_info.isdisc as sc,
                                mawadi_consumer_info.isdiscountfranchise as ft,
                                mawadi_consumer_info.consumer_type as contype,
                                mawadi_transaction.start_day as stday
                         FROM mawadi_transaction
                         INNER JOIN mawadi_consumer_info
                         ON mawadi_consumer_info.consumer_reader_id = '{$GetZone}' && mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                         WHERE tran_show = 'Y' || tran_show = 'NP'                    
                         ";
  $qSelectCustomerZone = $con->query($SelectCustomerZone);
  if($qSelectCustomerZone == TRUE)
  {
    $data ="  <thead>
    <tr>
      <th>Consumer's ID</th>
      <th>Name</th>
      <th>Previous Reading Date</th>
      <th>Previous Reading</th>
      <th>Latest Reading</th>
      <th>Amount</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>";
    while($row = mysqli_fetch_array($qSelectCustomerZone))
    {

                $pStartDay = $row['stday'];
                $pNewRegister = $row['new_register'];
                $transID = $row['tranid'];
                $ConsuID = $row['consumerID'];
                $prevR = $row['prev_reading'];
                $scDis = $row['sc'];
                $ftDis = $row['ft'];
                $pctype = $row['contype'];
                $Showoldtrans = $row['show_trans'];
                $newreading = $row['newread'];

                if($Showoldtrans == "NP")
                {
                      $data.="<tr align=><td>".$row['consumer_id']."</td>";         
                      $data.="<td>".$row['cname']."</td>";           
                      $data.="<td>".$row['prev_reading_date']."</td>";            
                      $data.="<td>".$row['prev_reading']."</td>";     
                      $data.="<td>".$newreading."<input type=hidden id=conid".$transID." name=conid".$transID." value=".$ConsuID."><input type=hidden id=prev".$transID." name=prev".$transID." value=".$prevR."><input type=hidden id=scdis".$transID." name=scdis".$transID." value=".$scDis."><input type=hidden id=ftdis".$transID." name=ftdis".$transID." value=".$ftDis."><input type=hidden id=ctpye".$transID." name=ctpye".$transID." value=".$pctype."><input type=hidden id=newReg".$transID." name=newReg".$transID." value=".$pNewRegister."><input type=hidden id=startDay".$transID." name=startDay".$transID." value=".$pStartDay."></td>";
                      $data.= "<td>".$row['newrate']."</td>";
                      $data.= "<td></td></tr>";

                }else{
                  if($pNewRegister == "Y" && ($pStartDay >= "11"))
                  {
                    $data.="<tr align=><td>".$row['consumer_id']."</td>";         
                    $data.="<td>".$row['cname']."</td>";           
                    $data.="<td>".$row['prev_reading_date']."</td>";            
                    $data.="<td>".$row['prev_reading']."</td>";     
                    $data.="<td><input type=text id=latestrd".$transID." name=latestrd".$transID." ><input type=hidden id=conid".$transID." name=conid".$transID." value=".$ConsuID."><input type=hidden id=prev".$transID." name=prev".$transID." value=".$prevR."><input type=hidden id=scdis".$transID." name=scdis".$transID." value=".$scDis."><input type=hidden id=ftdis".$transID." name=ftdis".$transID." value=".$ftDis."><input type=hidden id=ctpye".$transID." name=ctpye".$transID." value=".$pctype."><input type=hidden id=newReg".$transID." name=newReg".$transID." value=".$pNewRegister."><input type=hidden id=startDay".$transID." name=startDay".$transID." value=".$pStartDay."></td>";
                    $data.= "<td><input type=text name=manamount".$transID." id=manamount".$transID."></td>";
                      $data.= "<td></td>";
                      $data.= "<td><button type='button' name='newsub_btn2' data-id2=".$transID." class='btn btn-xs btn btn_delete'>Submit</button></td></tr>";
                  }else{
                    $data.="<tr align=><td>".$row['consumer_id']."</td>";         
                    $data.="<td>".$row['cname']."</td>";            
                    $data.="<td>".$row['prev_reading_date']."</td>";            
                    $data.="<td>".$row['prev_reading']."</td>";     
                    $data.="<td><input type=text id=latestrd".$transID." name=latestrd".$transID."><input type=hidden id=conid".$transID." name=conid".$transID." value=".$ConsuID."><input type=hidden id=prev".$transID." name=prev".$transID." value=".$prevR."><input type=hidden id=scdis".$transID." name=scdis".$transID." value=".$scDis."><input type=hidden id=ftdis".$transID." name=ftdis".$transID." value=".$ftDis."><input type=hidden id=ctpye".$transID." name=ctpye".$transID." value=".$pctype."><input type=hidden id=newReg".$transID." name=newReg".$transID." value=N><input type=hidden id=startDay".$transID." name=startDay".$transID." value=no></td>";                      
                      $data.= "<td></td>";
                      $data.= "<td><button type='button' id='newsub_btn3' data-id3=".$transID." class='btn btn-xs btn btn_delete'>Submit</button></td></tr>";   
                  } 
                }
                
 
    }
    $data.="  </tbody>";
    echo $data;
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
    <!-- Datatables -->
    <link href="../vendors/datatables.net-buttons-bs/css/buttons.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-fixedheader-bs/css/fixedHeader.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-responsive-bs/css/responsive.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-scroller-bs/css/scroller.bootstrap.min.css" rel="stylesheet">
 
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

    <!-- Custom Theme Style -->
    <link href="../build/css/custom.min.css" rel="stylesheet">
    <script>
      function insertme(){
        var conID    = $("#cid").val();
        var meterNo  = $("#mname").val();
        var conName  = $("#mauname").val();
        var conLOC   = $("#maupass").val();
        var jUrl    = "<?php echo $_SERVER['PHP_SELF']; ?>?action=conreg&acid="+conID+"&bmeterno="+meterNo+"&cname="+conName+"&dlocation="+conLOC;
        //alert(jUrl);
            if(conID == "" || meterNo == "" || conName == "" || conLOC == ""){
                alert("Please fill-up empty fields!");
            }else{
                $.ajax
                ({
                    type : 'GET',
                    url  : jUrl,
                    success : function(res)
                    {
                        alert(res);
                        location.reload();
                    }
                })
            }
      }
      function res(id)
      {
        //alert(id);
        //window.location.href = "print1.php?idto="+id;
        var samm = $("#sendamm"+id).val();
        var sid = $("#sendid"+id).val();
        var dis = $("#senddis"+id).val();
        var url = "printview.php?idto="+id+"&idito2="+sid+"&aamm="+samm+"&diss="+dis
       // alert(url);
        window.open('printview.php?idto='+id+'&idito2='+sid+'&aamm='+samm+'&diss='+dis, '_blank');
      }

      function newtrans(tid){
        function delay(callback, ms) {
          var timer = 0;
          return function() {
            var context = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
              callback.apply(context, args);
            }, ms || 0);
          };
        }
                $('#latestrd'+tid).keyup(delay(function (e) {
          console.log('Time elapsed!', this.value);
        }, 900));

        
        var NewRegStatus = $("#newReg"+tid).val();
        var jStartDay = $("#startDay"+tid).val();
        var latestRead = $("#latestrd"+tid).val();
        var jManualAmount = $("#manamount"+tid).val();
        var jConsumerID = $("#conid"+tid).val();
        var jPrevRead = $("#prev"+tid).val();
        var jScDis = $("#scdis"+tid).val();
        var jFtDis = $("#ftdis"+tid).val();
        var jConsumerType = $("#ctpye"+tid).val();
        var dReading = $("#insdate").val();
        var dDuedate = $("#dudit").val();
        if(jManualAmount == ""){
          alert("Manual Amount is Empty");
        }else{
        if(!dReading&&!dDuedate){
          alert("Please Exact Reading Date!");
          $("#insdate").css({"border": "2px solid red", "border-radius": "4px"});
          $("#latestrd"+tid).val(" ");
        }else{
          var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionlatest=latestread&glatest="+latestRead+"&trid="+tid+"&cnmerid="+jConsumerID+"&pred="+jPrevRead+"&dread="+dReading+"&gsc="+jScDis+"&gft="+jFtDis+"&gcctype="+jConsumerType+"&minput="+jManualAmount+"&rstatus="+NewRegStatus+"&sday="+jStartDay;
          $.ajax
            ({
                type : 'GET',
                url  : url,
                success : function(res)
                {
                  // alert(res);
                }
            })
          }
        }
      }

       function newtrans2(tid){
        function delay(callback, ms) {
          var timer = 0;
          return function() {
            var context = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
              callback.apply(context, args);
            }, ms || 0);
          };
        }
                $('#latestrd'+tid).keyup(delay(function (e) {
          console.log('Time elapsed!', this.value);
        }, 900));

        
        var NewRegStatus = $("#newReg"+tid).val();
        var jStartDay = $("#startDay"+tid).val();
        var latestRead = $("#latestrd"+tid).val();
        var jManualAmount = $("#manamount"+tid).val();
        var jConsumerID = $("#conid"+tid).val();
        var jPrevRead = $("#prev"+tid).val();
        var jScDis = $("#scdis"+tid).val();
        var jFtDis = $("#ftdis"+tid).val();
        var jConsumerType = $("#ctpye"+tid).val();
        var dReading = $("#insdate").val();
        var dDuedate = $("#dudit").val();
        if(jManualAmount == ""){
          alert("Manual Amount is Empty");
        }else{
        if(!dReading&&!dDuedate){
          alert("Please Exact Reading Date!");
          $("#insdate").css({"border": "2px solid red", "border-radius": "4px"});
          $("#latestrd"+tid).val(" ");
        }else{
          var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionlatest2=latestread2&glatest="+latestRead+"&trid="+tid+"&cnmerid="+jConsumerID+"&pred="+jPrevRead+"&dread="+dReading+"&gsc="+jScDis+"&gft="+jFtDis+"&gcctype="+jConsumerType+"&minput="+jManualAmount+"&rstatus="+NewRegStatus+"&sday="+jStartDay;
          $.ajax
            ({
                type : 'GET',
                url  : url,
                success : function(res)
                {
                  // alert(res);
                }
            })
          }
        }
      }
      
      function zoneselect()
      {
        var zoneSelected = $("#zselect").val();
        //alert(zoneSelected);
        var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionselect=zone&szone="+zoneSelected;
        $.ajax
          ({
              type : 'GET',
              url  : url,
              success : function(res)
              {
                  //alert(res);
                  $("#datatable-buttons").html(res);
              }
          })
      }
      function changedate()
      {
        $("#insdate").css({"border": "2px solid green", "border-radius": "4px"});
        //alert("yes");
      }      
      function changedudate()
      {
        $("#dudit").css({"border": "2px solid green", "border-radius": "4px"});
        //alert("yes");
      }

      $(document).on('click', '#newsub_btn3', function(){
        var tid=$(this).data("id3"); 
       // alert(tid);
        var NewRegStatus = $("#newReg"+tid).val();
        var jStartDay = $("#startDay"+tid).val();
        var latestRead = $("#latestrd"+tid).val();
        var jManualAmount = $("#manamount"+tid).val();
        var jConsumerID = $("#conid"+tid).val();
        var jPrevRead = $("#prev"+tid).val();
        var jScDis = $("#scdis"+tid).val();
        var jFtDis = $("#ftdis"+tid).val();
        var jConsumerType = $("#ctpye"+tid).val();
        var dReading = $("#insdate").val();
        var dDuedate = $("#dudit").val();
        //alert(dDuedate);
        if (dDuedate == ""){
          $("#dudit").css({"border": "2px solid red", "border-radius": "4px"});
        }else if (dReading == "") {
          $("#insdate").css({"border": "2px solid red", "border-radius": "4px"});
          $("#dudit").css({"border": "2px solid green", "border-radius": "4px"});
        }

      });
    </script>
  </head>

  <body class="nav-md">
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
                  <a href="javascript:;" class="user-profile dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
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
                    <h2>Transaction List<small></small></h2>
                    <ul class="nav navbar-right panel_toolbox">
                      <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                      </li>
                      <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false"><i class="fa fa-wrench"></i></a>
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
                  <label class="control-label col-md-1 col-sm-3 col-xs-12">Reading Date</label>
                        <div class="col-md-2 col-sm-6 col-xs-12">
                          <input type=date id=insdate name=insdate required="required" onchange=changedate()>
                        </div>

                  <label class="control-label col-md-1 col-sm-3 col-xs-12">Due Date</label>
                        <div class="col-md-2 col-sm-6 col-xs-12">
                          <input type=date id=dudit name=dudit required="required" onchange=changedudate()>
                        </div>
                  <div class="form-group">
                        <label class="control-label col-md-2 col-sm-3 col-xs-12">SELECT ZONE</label>
                        <div class="col-md-2 col-sm-6 col-xs-12">
                          <select class="select2_single form-control" tabindex="-1" id="zselect" onchange=zoneselect()>
                            <option></option>
                            <?php
                              $SelectReader = "SELECT mobile_id FROM `mobile_account` WHERE `isdelete`='N'";
                              $QSelectReader = $con->query($SelectReader);
                              if($QSelectReader == TRUE){
                                while($mid=mysqli_fetch_array($QSelectReader)){
                                    $data = "<option value=".$mid['mobile_id'].">".$mid['mobile_id']."</option>";
                                    echo $data;
                                }
                              }
                            ?>
                          </select>
                          </div>
                          </div>

                          <form  method=get>
      <table id=datatable-buttons class=table table-striped table-bordered cellspacing=0 width=100%>
					</table>
          </form>
          <div id="translist">
          </div>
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
    <!-- iCheck -->
    <script src="../vendors/iCheck/icheck.min.js"></script>
    <!-- Datatables -->
    <script src="../vendors/datatables.net/js/jquery.dataTables.min.js"></script>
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
    <script src="../vendors/pdfmake/build/vfs_fonts.js"></script>

    <!-- Custom Theme Scripts -->
    <script src="../build/js/custom.min.js"></script>


  </body>
</html>
    <script>
      $(document).ready(function(){  
          function fetch_data()  
          {         
            $.ajax({  
                url:"trans_viewselect.php",  
                method:"POST",  
                success:function(data){  
                  $('#translist').html(data);  
                }  
            });  
          }  
          fetch_data(); 

      });
    </script>
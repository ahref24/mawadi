<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD') {
	header('location:index.php');
}

if(isset($_GET['action'])== 'conreg'){
  $pConID     = mysqli_real_escape_string($con,$_GET['acid']);
  $pMetNo     = mysqli_real_escape_string($con,$_GET['bmeterno']);
  $pConName   = mysqli_real_escape_string($con,$_GET['cname']);
  $pcLoc      = mysqli_real_escape_string($con,$_GET['dlocation']);

  $prevQuery = "SELECT mobile_id FROM `mobile_account` WHERE `mobile_id` = '".$pConID."'";
  $prevResult = $con->query($prevQuery);
  if($prevResult->num_rows > 0){
      echo "ID NUMBER ALREADY EXIST";
  }else{

    $InsertConsumer = "INSERT INTO `mobile_account` SET `mobile_id` = '{$pConID}', `mobile_name` = '{$pMetNo}', `mobile_username` = '{$pConName}', `mobile_password` = '{$pcLoc}', `isdelete` = 'N'";

    $qInsertConsumer = $con->query($InsertConsumer);
    if($qInsertConsumer == TRUE){
        echo "Success!";
    }
  }
  exit();
}

//Print
if(isset($_GET['actionPrint'])== 'printhere'){
  $pClientID          = mysqli_real_escape_string($con,$_GET['pcid']);
  $pTransactionID     = mysqli_real_escape_string($con,$_GET['tcid']);
  $pgUserPrint     = mysqli_real_escape_string($con,$_SESSION['username']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");
    
    $Selectarrears = "SELECT amount_r FROM `other_receivables` WHERE client_id = '{$pClientID}'";
    $qSelectarrears = $con->query($Selectarrears);
    $arrow = mysqli_fetch_array($qSelectarrears);
    $arresult = $arrow['amount_r'];
    if ($arresult < 0) {
      $Updatedarr = "0";
    }else{$Updatedarr = "100";}
    

    $AddArrearsTransaction = "UPDATE mawadi_transaction
                              SET arrears = '{$Updatedarr}',
                                  tran_show = 'C',
                                  printdatentime = '{$dateprint}',
                                  printusername = '{$pgUserPrint}'
                              WHERE id = '{$pTransactionID}'
                             ";
    $qAddArrearsTransaction = $con->query($AddArrearsTransaction);
  

  exit();
}

if (isset($_GET['actionforprint']) == 'donprint') {



  $SelectAllArrears = "SELECT other_receivables.amount_r as otamm, 
                        other_receivables.client_id, 
                        other_deffered_credits.exportme as expodc, 
                        other_receivables.exportme as expor, 
                        other_deffered_credits.amount_r as diffam,
                        mawadi_consumer_info.payment_mode as pMode,
                        other_deffered_credits.credit_tags as cTags,
                        extra_materials_counter.amount as extramatam,
                        extra_materials_counter.count as extramatcount
                      FROM other_receivables 
                      INNER JOIN other_deffered_credits ON other_deffered_credits.client_id = other_receivables.client_id 
                      INNER JOIN mawadi_transaction ON mawadi_transaction.consumer_id = other_receivables.client_id
                      INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = other_receivables.client_id
                      LEFT JOIN extra_materials_counter ON extra_materials_counter.client_id = other_receivables.client_id
                      WHERE other_receivables.exportme = 'Y' && mawadi_transaction.tran_show='NP'";
  $qSelectAllArrears = $con->query($SelectAllArrears);
  while ($row = mysqli_fetch_array($qSelectAllArrears)) {
    $allarr = $row['otamm'];
    $allclieid = $row['client_id'];
    $pexpodc = $row['expodc'];
    $pexpor = $row['expor'];
    $pDiffAm = $row['diffam'];
    $paymentMode = $row['pMode'];
    $creditTags = $row['cTags'];
    $extraMatAmount = $row['extramatam'];
    $extraMatCount = $row['extramatcount'];

    
    if(($pexpodc == 'Y')and($creditTags == 'EMAT')and($extraMatCount != '3')and($extraMatCount == '0'))
    {
      $extraMat = $extraMatAmount;
      $extraMatCounts = 1;
    }
    else if(($pexpodc == 'Y')and($creditTags == 'EMAT')and($extraMatCount != '3')and($extraMatCount == '1'))
    {
      $extraMat = $extraMatAmount;
      $extraMatCounts = 2;
    }
    else if(($pexpodc == 'Y')and($creditTags == 'EMAT')and($extraMatCount != '3')and($extraMatCount == '2'))
    {
      $extraMat = $extraMatAmount;
      $extraMatCounts = 3;
    }
    else if (($pexpodc = 'Y')and($creditTags = 'EMAT')and($extraMatCount == '3'))
    {          
      $extraMatCounts = 3;
      $updateMat1 = "UPDATE extra_materials_counter SET `isshow`='N' WHERE client_id='{$allclieid}'";
      $qupdateMat1 = $con->query($updateMat1);
    }
 
    $updateMatS = "UPDATE extra_materials_counter SET `count`='{$extraMatCounts}' WHERE client_id='{$allclieid}'";
    $qupdateMatS = $con->query($updateMatS);
    $UpdateToCashier = "UPDATE mawadi_transaction SET tran_show = 'C' WHERE tran_show = 'NP'";
    $qUpdateToCashier = $con->query($UpdateToCashier);
  }

  exit();
}

if(isset($_GET['actionPrintall'])== 'printhereall'){
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");

  $SelectAllArrears = "SELECT other_receivables.amount_r as otamm, 
                        other_receivables.client_id, 
                        other_deffered_credits.exportme as expodc, 
                        other_receivables.exportme as expor, 
                        other_deffered_credits.amount_r as diffam,
                        mawadi_consumer_info.payment_mode as pMode,
                        other_deffered_credits.credit_tags as cTags,
                        extra_materials_counter.amount as extramatam,
                        extra_materials_counter.count as extramatcount
                      FROM other_receivables 
                      INNER JOIN other_deffered_credits ON other_deffered_credits.client_id = other_receivables.client_id 
                      INNER JOIN mawadi_transaction ON mawadi_transaction.consumer_id = other_receivables.client_id
                      INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = other_receivables.client_id
                      LEFT JOIN extra_materials_counter ON extra_materials_counter.client_id = other_receivables.client_id
                      WHERE other_receivables.exportme = 'Y' && mawadi_transaction.tran_show='NP'";
  $qSelectAllArrears = $con->query($SelectAllArrears);
  while ($row = mysqli_fetch_array($qSelectAllArrears)) {
      $allarr = $row['otamm'];
      $allclieid = $row['client_id'];
      $pexpodc = $row['expodc'];
      $pexpor = $row['expor'];
      $pDiffAm = $row['diffam'];
      $paymentMode = $row['pMode'];
      $creditTags = $row['cTags'];
      $extraMatAmount = $row['extramatam'];
      $extraMatCount = $row['extramatcount'];

        if(($allarr <= 0)and($pexpor = 'Y')){
           $newarr = "0";
        }
        else if (($allarr <= 100)and($pexpor = 'Y')){
           $newarr = $allarr;
        }
        else if (($allarr >= 100)and($pexpor = 'Y')){
           $newarr = "100";
        }

        // if(($pDiffAm <= 0)and($pexpodc = 'Y')){
        //   echo $newinbal = "0";
        // }
        // else if (($pDiffAm <= 180)and($pexpodc = 'Y')){
        //   echo $newinbal = $pDiffAm;
        // }
        // else if (($pDiffAm >= 180)and($pexpodc = 'Y')and($paymentMode == 'true')){
        //   echo $newinbal = "0";
        // }
        // else if (($pDiffAm >= 180)and($pexpodc = 'Y')and($paymentMode == 'false')){
        //   echo $newinbal = "180";
        // }

        if(($pexpodc = 'Y')and($creditTags = 'EMAT')and($extraMatCount != '3'))
        {
          $extraMat = $extraMatAmount;
        }else if (($pexpodc = 'Y')and($creditTags = 'EMAT')and($extraMatCount == '3'))
        {          
          $extraMat = 0;
        }else
        {
          $extraMat = 0;
          $extraMatCount = 0;
        }


       

     $finalInsaBal = $newarr;
     // $finalInsaBal = $allclieid;
    $AddAllArr = "UPDATE mawadi_transaction 
                  SET insbal = '{$finalInsaBal}',
                      regor = '{$newarr}',
                      extra_mat = '{$extraMat}'
                  WHERE consumer_id='{$allclieid}' && tran_show='NP'";
    $qAddAllArr = $con->query($AddAllArr);

  }

  exit();
}

if(isset($_GET['actionBody']) == 'equalBody'){
  $selectAllTransaction = "SELECT * FROM mawadi_transaction";
  $qselectAllTransaction = $con->query($selectAllTransaction);
  while($rows = mysqli_fetch_array($qselectAllTransaction)){
    $tranIDsss = $rows['id'];
    $clientIDsss = $rows['consumer_id'];
    $pRates = (float)$rows['rates']; 
    $pIsDiscount = number_format((float)$rows['scdiscount'], 2, '.', ''); 
    $pIsFTDis = number_format((float)$rows['ftdiscount'], 2, '.', ''); 
    $Parrears = number_format((float)$rows['arrears'], 2, '.', '');             
    $pgDueDate = $rows['due_date'];             
    $pInstBal = number_format((float)$rows['insbal'], 2, '.', '');             
    $PregOR = number_format((float)$rows['regor'], 2, '.', '');             
    $PregOdc = number_format((float)$rows['regodc'], 2, '.', '');        
    $getExtraMats = number_format((float)$rows['extra_mat'], 2, '.', '');     
    $pLatestReading = $rows['consumer_new_reading'];             
    $pTotalamountDue0 =$pIsDiscount + $pIsFTDis;
    $pTotalamountDue1 = $pRates - $pTotalamountDue0;
    $pTotalamountDue =  $Parrears + $pInstBal + $getExtraMats + $pTotalamountDue1;
    $pTotalamountDue2 = $pTotalamountDue1 -  $Parrears;
    $penaltyssss = $pRates*'0.10';
    $penalty = number_format((float)$rows['penalty'], 2, '.', '');
    $tamountdueafterduedate = $penalty + $pTotalamountDue;
    $finalpay = number_format((float)$tamountdueafterduedate, 2, '.', '');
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

    if($bodyTranShow == 'NP'){
      $updateDown = "UPDATE mawadi_transaction SET arrears = '{$finalpay}' WHERE id IN ( (SELECT MIN(id) FROM mawadi_transaction WHERE id > '{$tranIDsss}' && consumer_id='{$clientIDsss}' && tran_show = 'NP' && account_status = '') )";
      $qUpdateDown = $con->query($updateDown);
    }else{
      $updateDown = "UPDATE mawadi_transaction SET arrears = '{$finalpay}' WHERE id IN ( (SELECT MIN(id) FROM mawadi_transaction WHERE id > '{$tranIDsss}' && consumer_id='{$clientIDsss}' && tran_show = 'NP' && account_status = '') )";
      $qUpdateDown = $con->query($updateDown);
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
    <!-- Datatables -->
    <link href="../vendors/datatables.net-bs/css/dataTables.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-buttons-bs/css/buttons.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-fixedheader-bs/css/fixedHeader.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-responsive-bs/css/responsive.bootstrap.min.css" rel="stylesheet">
    <link href="../vendors/datatables.net-scroller-bs/css/scroller.bootstrap.min.css" rel="stylesheet">
  <script src="js/jquery.min.js"></script>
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
      function Printres(id)
      {
       var jConsumerId = $("#consumerId"+id).val();
       var url = "<?php echo $_SERVER['PHP_SELF'];?>?actionPrint=printhere&pcid="+jConsumerId+"&tcid="+id;
       $.ajax
        ({
            type : 'GET',
            url  : url,
            success : function(res)
            {
                //alert(res);
                window.open('print1.php?gtrid='+id+'&gconid='+jConsumerId, '_blank');
                location.reload();
            }
        })
      }

      function lahat(){
        
       var url = "<?php echo $_SERVER['PHP_SELF'];?>?actionPrintall=printhereall";
          //window.open('printall.php', '_blank');
        $.ajax
        ({
            type : 'GET',
            url  : url,
             beforeSend: function(){
               $("#loader").show();
             },
             complete: function(){
               $("#loader").hide();
             },
            success : function(res)
            {
               //alert(res); 
                // window.open('printall.php', '_blank');
                //location.reload();
                $("#myModal").modal();
                window.open('printall.php', '_blank');
            }
        })

      }

      function openprintall()
      {
        window.open('printall.php', '_blank');
      }

      function doneprintall()
      {
        var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionforprint=donprint";
        $.ajax
        ({
          type : 'GET',
          url: url,
          success: function(res){
            location.reload();
          }
        })
      }
      function loadbody()
      {
        //alert("test");
        $("#loader").hide();
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?actionBody=equalBody";
          //window.open('printall.php', '_blank');
        $.ajax
        ({
            type : 'GET',
            url  : url,
             beforeSend: function(){
               $("#loader").show();
             },
             complete: function(){
               $("#loader").hide();
             },
            success : function(res)
            {
              //  alert(res); 
                // window.open('printall.php', '_blank');
                //location.reload();
                if (location.href.indexOf('reload')==-1)
                {
                  location.href=location.href+'?reload';
                }

            }
        })
      }


      // if (window.location.hash === '#loadbody') {
      //   //loadbody();
      //   location.reload();
      // }

    </script>
  </head>

  <body id="loadbody" class="nav-md" onload=loadbody()>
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

            <!-- form -
            <div class="row">
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Consumer's Form <small></small></h2>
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

                    <form class="form-horizontal form-label-left" novalidate>
                      <span class="section">Personal Info</span>

                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Meter Reader ID <span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <input type="text" id="cid" name="cid" required="required" data-validate-minmax="10,100" class="form-control col-md-7 col-xs-12">
                        </div>
                      </div>
                      <div class="item form-group">
                          <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Name <span class="required">*</span>
                          </label>
                          <div class="col-md-6 col-sm-6 col-xs-12">
                            <input type="text" id="mname" name="mname" required="required" data-validate-minmax="10,100" class="form-control col-md-7 col-xs-12">
                          </div>
                        </div>
                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="name">Mobile App Username <span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <input id="mauname" class="form-control col-md-7 col-xs-12" data-validate-length-range="6" data-validate-words="2" name="mauname" placeholder="both name(s) e.g Jon Doe" required="required" type="text">
                        </div>
                      </div>
                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="email">Mobile App Password <span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <input type="password" id="maupass" name="maupass" required="maupass" class="form-control col-md-7 col-xs-12">
                        </div>
                      </div>
                      
                      <div class="ln_solid"></div>
                      <div class="form-group">
                        <div class="col-md-6 col-md-offset-3">
                          <button type="submit" class="btn btn-primary">Cancel</button>
                          <button id="send" type="submit" class="btn btn-success" onclick="insertme()">Submit</button>
                        </div>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </div> -->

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
                  <div>

                      <input type="button" value="Print All" onclick="lahat()" id="myBtn"><img src="images/LoaderIcon.gif" id="loader"> <br>
                  </div>


                    <!-- Modal -->
                    <div class="modal fade" id="myModal" role="dialog">
                      <div class="modal-dialog">
                      
                        <!-- Modal content-->
                        <div class="modal-content">
                          <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"></h4>
                          </div>
                          <div class="modal-body">
                            <p><b>Are you done Printing all billing?</b></p>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-success" data-dismiss="modal" onclick="doneprintall()">YES!</button>
                          </div>
                        </div>
                        
                      </div>
                    </div>
  
                  <div class="x_content">
                    <form  method=get>
                    <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap" cellspacing="0" width="100%">
                      <thead>
                        <tr>
                          <th>Consumer's ID</th>
                          <th>Zone</th>
                          <th>Name</th>
                          <th>Type</th>
                          <th>Previous Reading</th>
                          <th>Latest Reading</th>
                          <th>Consumed</th>
                          <th>Rates</th>
                          <th>Arrears</th>
                          <th>Extra Materials</th>
                          <th>Initial Balance</th>
                          <th>SC Discount</th>
                          <th>FT Discount</th>
                          <th>Penalty</th>
                          <th>Amount</th>
                          <th>After Due Date</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          $Meter ="SELECT *,
                                          mawadi_consumer_info.consumer_name as cname,
                                          mawadi_consumer_info.consumer_type as ctype2,
                                          mawadi_consumer_info.consumer_reader_id as czone,
                                          mawadi_consumer_info.payment_mode as pay_mode,
                                          other_receivables.amount_r - 100 as otherRec,
                                          mawadi_consumer_info.isdisc as isSenior,
                                          mawadi_consumer_info.isdiscountfranchise as isFran,
                                          other_receivables.amount_r as otamm, 
                                          other_receivables.exportme as expor, 
                                          mawadi_transaction.id as tranid         
                          FROM mawadi_transaction
                          INNER JOIN mawadi_consumer_info
                          ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                          INNER JOIN other_receivables
                          ON other_receivables.client_id = mawadi_transaction.consumer_id
                          WHERE tran_show='NP'";
                          $qMeter = $con->query($Meter);
                          if($qMeter == TRUE){
                            while($row = mysqli_fetch_array($qMeter)){
                              if(empty($row['consumer_new_reading'])){
                                $prered = $row['consumer_id'];
                                $updtZero = "UPDATE `mawadi_transaction` SET `tran_show` = 'Y' WHERE consumer_id = '{$prered}'";
                                $qupdtZero = $con->query($updtZero);
                              }else{
                                $senior = $row['isSenior'];
                                $disFranc = $row['isFran'];
                                $pConsume = $row['consume'];
                                $updateOtherReceivables = $row['otherRec'];
                                $transactionID = $row['tranid'];
                                $ConsumersID = $row['consumer_id'];
                                $ConsumeRates = number_format((float)$row['rates'], 2, '.', '');
                                $pIsDiscount = number_format((float)$row['scdiscount'], 2, '.', '');
                                $pIsFtDiscount = number_format((float)$row['ftdiscount'], 2, '.', '');
                                $pExMat = number_format((float)$row['extra_mat'], 2, '.', '');
                                $pRatess = number_format((float)$row['rates'], 2, '.', '');
                                $penalty = $ConsumeRates*'.10';
                                $finalPenalty = number_format((float)$penalty, 2, '.', '');
                                $allarr = $row['otamm'];
                                $pexpor = $row['expor'];
                                $pMode = $row['pay_mode'];
                                // $pTotalamountDue1 = $row['rates'] - (int)$row['scdiscount'];
                                // $pTotalamountDue11 = $row['rates'] - (int)$row['ftdiscount'];

                                if(($allarr <= 0)and($pexpor = 'Y')and($pMode = 'false')){
                                   $newarr = "0";
                                }
                                else if (($allarr <= 100)and($pexpor = 'Y')and($pMode = 'false')){
                                   $newarr = $allarr;
                                }
                                else if (($allarr >= 100)and($pexpor = 'Y')and($pMode = 'false')){
                                   $newarr = "100";
                                }
                                $finalInsaBal = $newarr;
                                $pTotalamountDue1 = $pIsFtDiscount + $pIsDiscount;
                                $pTotalamountDue11 = (float)$row['arrears'] + (float)$finalInsaBal+$pRatess + $pExMat;
                                $pTotalamountDue = $pTotalamountDue11 - $pTotalamountDue1;
                                // $pTotalamountDue2 = $pTotalamountDue1 - $pIsFtDiscount;
                                $tamountdueafterduedate = $penalty + $pTotalamountDue;
                                if ( $updateOtherReceivables >= 0){ 
                                  $data ="<tr align=center><td>".$row['consumer_id']."</td>";					
                                  $data.="<td>".$row['czone']."</td>";            
                                  $data.="<td>".$row['cname']."</td>";						
                                  $data.="<td>".$row['ctype2']."</td>";						
                                  $data.="<td>".$row['prev_reading']."</td>";			
                                  $data.="<td>".$row['consumer_new_reading']."</td>";		
                                  $data.="<td>".$row['consume']."</td>";		
                                  $data.="<td>".$ConsumeRates."</td>";		
                                  $data.="<td>".number_format((float)$row['arrears'], 2, '.', '')."</td>";		
                                  $data.="<td>".number_format((float)$row['extra_mat'], 2, '.', '')."</td>";		
                                  $data.="<td>".number_format((float)$finalInsaBal, 2, '.', '')."</td>";		
                                  $data.="<td>".$pIsDiscount."</td>";		
                                  $data.="<td>".$pIsFtDiscount."</td>";		
                                  $data.="<td>".$finalPenalty."</td>";		
                                  $data.="<td>".number_format((float)$pTotalamountDue, 2, '.', '')."</td>";		
                                  $data.="<td>".number_format((float)$tamountdueafterduedate, 2, '.', '')."</td>";		
                                  $data.="</tr>
                                  <input type=text name=consumerId".$transactionID." id=consumerId".$transactionID." value=".$ConsumersID." style='display: none;'>
                                  
                                  ";
                                  echo $data;
                                } else{ 
                                  $data ="<tr align=center><td>".$row['consumer_id']."</td>";					
                                  $data.="<td>".$row['czone']."</td>";            
                                  $data.="<td>".$row['cname']."</td>";						
                                  $data.="<td>".$row['ctype2']."</td>";						
                                  $data.="<td>".$row['prev_reading']."</td>";			
                                  $data.="<td>".$row['consumer_new_reading']."</td>";		
                                  $data.="<td>".$row['consume']."</td>";		
                                  $data.="<td>".$ConsumeRates."</td>";	
                                  $data.="<td>".number_format((float)$row['arrears'], 2, '.', '')."</td>";
                                  $data.="<td>".number_format((float)$row['extra_mat'], 2, '.', '')."</td>";		
                                  $data.="<td>".number_format((float)$finalInsaBal, 2, '.', '')."</td>";		
                                  $data.="<td>".$pIsDiscount."</td>";		
                                  $data.="<td>".$pIsFtDiscount."</td>";	
                                  $data.="<td>".$finalPenalty."</td>";		
                                  $data.="<td>".number_format((float)$pTotalamountDue, 2, '.', '')."</td>";		
                                  $data.="<td>".number_format((float)$tamountdueafterduedate, 2, '.', '')."</td>";		
                                  $data.="</tr>
                                  <input type=text name=consumerId".$transactionID." id=consumerId".$transactionID." value=".$ConsumersID." style='display: none;'>
                                  
                                  ";
                                  echo $data;
                                }


                              }
                            }
                          }
                        ?>
                      </tbody>
                    </table>
                    </form>
					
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
    <script src="../vendors/datatables.net/js/jquery.dataTables.min.js"></script><!-- -->
    <script src="../vendors/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
    <script src="../vendors/datatables.net-buttons/js/dataTables.buttons.min.js"></script><!-- -->
    <script src="../vendors/datatables.net-buttons-bs/js/buttons.bootstrap.min.js"></script><!-- -->
    <script src="../vendors/datatables.net-buttons/js/buttons.flash.min.js"></script><!-- -->
    <script src="../vendors/datatables.net-buttons/js/buttons.html5.min.js"></script><!-- -->
    <script src="../vendors/datatables.net-buttons/js/buttons.print.min.js"></script><!-- -->
    <script src="../vendors/datatables.net-fixedheader/js/dataTables.fixedHeader.min.js"></script>
    <script src="../vendors/datatables.net-keytable/js/dataTables.keyTable.min.js"></script>
    <script src="../vendors/datatables.net-responsive/js/dataTables.responsive.min.js"></script><!-- ok-->
    <script src="../vendors/datatables.net-responsive-bs/js/responsive.bootstrap.js"></script>
    <script src="../vendors/datatables.net-scroller/js/dataTables.scroller.min.js"></script>
    <script src="../vendors/jszip/dist/jszip.min.js"></script>
    <script src="../vendors/pdfmake/build/pdfmake.min.js"></script>
    <script src="../vendors/pdfmake/build/vfs_fonts.js"></script>

    <!-- Custom Theme Scripts -->
    <script src="../build/js/custom.min.js"></script>

  </body>
</html>
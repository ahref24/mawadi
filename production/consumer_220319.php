<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD') {
	header('location:index.php');
}

if(isset($_GET['action'])== 'conreg'){
  $pConID          = mysqli_real_escape_string($con,$_GET['acid']);
  $pMetNo          = mysqli_real_escape_string($con,$_GET['bmeterno']);
  $pConName        = mysqli_real_escape_string($con,$_GET['cname']);
  $pcLoc           = mysqli_real_escape_string($con,$_GET['dlocation']);
  $pContNo         = mysqli_real_escape_string($con,$_GET['ecnum']);
  $pReaderID       = mysqli_real_escape_string($con,$_GET['fmrid']);
  $pFCheck         = mysqli_real_escape_string($con,$_GET['ftc']);
  $pScCheck        = mysqli_real_escape_string($con,$_GET['sc']);
  $pConsumerType   = mysqli_real_escape_string($con,$_GET['ctype']);

 // if(){
    $prevQuery = "SELECT consumer_id FROM `mawadi_consumer_info` WHERE `consumer_id` = '".$pConID."'";
    $prevResult = $con->query($prevQuery);
    if($prevResult->num_rows > 0){
        echo "ACCOUNT NUMBER ALREADY EXIST";
    }else{

    $InsertConsumer = "INSERT INTO `mawadi_consumer_info` SET `consumer_id` = '{$pConID}', `consumer_name` = '{$pConName}', `consumer_location` = '{$pcLoc}', `consumer_contacts` = '{$pContNo}', `consumer_reader_id` = '{$pReaderID}', `meter_id` = '{$pMetNo}', `isdelete_info` = 'Y', `isregistered` = 'N', isdisc = '{$pScCheck}', isdiscountfranchise = '{$pFCheck}', consumer_type = '{$pConsumerType}'";

      $qInsertConsumer = $con->query($InsertConsumer);
      if($qInsertConsumer == TRUE){
        date_default_timezone_set('Asia/Manila');
        $date = date("d-m-Y");
        $InsertTransaction = "INSERT INTO `other_receivables` SET `client_id`='{$pConID}', `amount_r`='1200', `date_inserted`='{$date}', `exportme`='Y'";
        $qInsertTransaction = $con->query($InsertTransaction);
        if($qInsertTransaction == TRUE){
          $InsertDefCred = "INSERT INTO other_deffered_credits SET `client_id`='{$pConID}', `amount_r`='540',credit_tags = 'REG', `date_inserted`='{$date}', `exportme`='Y'";
          $qInsertDefCred = $con->query($InsertDefCred);
          echo "Success!";
        }
      }
    }
//  }
  exit();
}



if(isset($_GET['action1'])== 'regmat'){
  $pConID     = mysqli_real_escape_string($con,$_GET['atam']);
  $pConID2     = mysqli_real_escape_string($con,$_GET['atam']);
  $pMetNo     = mysqli_real_escape_string($con,$_GET['bconse']);

  $pMatQts1     = mysqli_real_escape_string($con,$_GET['cqts1']);
  $pMatQts2     = mysqli_real_escape_string($con,$_GET['cqts2']);
  $pMatQts3     = mysqli_real_escape_string($con,$_GET['cqts3']);
  $pMatQts4     = mysqli_real_escape_string($con,$_GET['cqts4']);
  $pMatQts5     = mysqli_real_escape_string($con,$_GET['cqts5']);
  $pMatQts6     = mysqli_real_escape_string($con,$_GET['cqts6']);
  $pMatQts7     = mysqli_real_escape_string($con,$_GET['cqts7']);
  $pMatQts8     = mysqli_real_escape_string($con,$_GET['cqts8']);
  $pMatQts9     = mysqli_real_escape_string($con,$_GET['cqts9']);
  $pMatQts10     = mysqli_real_escape_string($con,$_GET['cqts10']);
  $pMatQts11     = mysqli_real_escape_string($con,$_GET['cqts11']);
  $pMatQts12     = mysqli_real_escape_string($con,$_GET['cqts12']);
  $pMatQts13     = mysqli_real_escape_string($con,$_GET['cqts13']);
  $pMatQts14     = mysqli_real_escape_string($con,$_GET['cqts14']);
  $pMatQts15     = mysqli_real_escape_string($con,$_GET['cqts15']);
  $pMatQts16     = mysqli_real_escape_string($con,$_GET['cqts16']);

  $pMatname1     = mysqli_real_escape_string($con,$_GET['dmtname1']);
  $pMatname2     = mysqli_real_escape_string($con,$_GET['dmtname2']);
  $pMatname3     = mysqli_real_escape_string($con,$_GET['dmtname3']);
  $pMatname4     = mysqli_real_escape_string($con,$_GET['dmtname4']);
  $pMatname5     = mysqli_real_escape_string($con,$_GET['dmtname5']);
  $pMatname6     = mysqli_real_escape_string($con,$_GET['dmtname6']);
  $pMatname7     = mysqli_real_escape_string($con,$_GET['dmtname7']);
  $pMatname8     = mysqli_real_escape_string($con,$_GET['dmtname8']);
  $pMatname9     = mysqli_real_escape_string($con,$_GET['dmtname9']);
  $pMatname10     = mysqli_real_escape_string($con,$_GET['dmtname10']);
  $pMatname11     = mysqli_real_escape_string($con,$_GET['dmtname11']);
  $pMatname12     = mysqli_real_escape_string($con,$_GET['dmtname12']);
  $pMatname13     = mysqli_real_escape_string($con,$_GET['dmtname13']);
  $pMatname14     = mysqli_real_escape_string($con,$_GET['dmtname14']);
  $pMatname15     = mysqli_real_escape_string($con,$_GET['dmtname15']);
  $pMatname16     = mysqli_real_escape_string($con,$_GET['dmtname16']);

  date_default_timezone_set('Asia/Manila');
  $date2 = date("d-m-Y");

  $prevQuery = "SELECT * FROM `other_deffered_credits` WHERE `client_id` = '".$pMetNo."' && credit_tags = 'MAT'";
  $prevResult = $con->query($prevQuery);
  if($prevResult->num_rows > 0){
      echo "ACCOUNT NUMBER ALREADY EXIST FOR MATERIALS";
  }else{
  $InsertDefCred = "INSERT INTO other_deffered_credits SET `client_id`='{$pMetNo}', `amount_r`='{$pConID}',credit_tags = 'MAT', `date_inserted`='{$date2}', `exportme`='Y'";
  $qInsertDefCred = $con->query($InsertDefCred);
  if($qInsertDefCred == TRUE){
    $UpdateConsumersReg = "UPDATE mawadi_consumer_info SET `isregistered` = 'Y' WHERE `consumer_id` = '{$pMetNo}'";
    $qUpdateConsumer = $con->query($UpdateConsumersReg);
    date_default_timezone_set('Asia/Manila');
    $date2 = date("d-m-Y");
    $dateDay = date("d");

    $prevQuery = "SELECT consumer_id,prev_reading_date FROM `mawadi_transaction` WHERE `consumer_id`='{$pMetNo}' && prev_reading_date='{$date2}'";
    $prevResult = $con->query($prevQuery);
    if($prevResult->num_rows > 0){
        echo "Transaction ALREADY EXIST Please Refresh the Page";
    }else{
  
      $InsertTransaction2 = "INSERT INTO `mawadi_transaction` SET  `consumer_id`='{$pMetNo}',`start_day`='{$dateDay}', `prev_reading_date`='{$date2}', `prev_reading`='0', new_register ='Y', `isdelete`='Y', `tran_show`='Y'";
      $qInsertTransaction2 = $con->query($InsertTransaction2);
      echo "Success!";

      $InsertInventoryMats1 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname1}','{$pMatQts1}','{$date2}','Y')");
      $InsertInventoryMats2 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname2}','{$pMatQts2}','{$date2}','Y')");                      
      $InsertInventoryMats3 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname3}','{$pMatQts3}','{$date2}','Y')");                      
      $InsertInventoryMats4 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname4}','{$pMatQts4}','{$date2}','Y')");                      
      $InsertInventoryMats5 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname5}','{$pMatQts5}','{$date2}','Y')");                      
      $InsertInventoryMats6 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname6}','{$pMatQts6}','{$date2}','Y')");                      
      $InsertInventoryMats7 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname7}','{$pMatQts7}','{$date2}','Y')");                      
      $InsertInventoryMats8 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname8}','{$pMatQts8}','{$date2}','Y')");                      
      $InsertInventoryMats9 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname9}','{$pMatQts9}','{$date2}','Y')");                      
      $InsertInventoryMats10 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname10}','{$pMatQts10}','{$date2}','Y')");                     
      $InsertInventoryMats11 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname11}','{$pMatQts11}','{$date2}','Y')");
      $InsertInventoryMats12 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname12}','{$pMatQts12}','{$date2}','Y')");                      
      $InsertInventoryMats13 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname13}','{$pMatQts13}','{$date2}','Y')");                      
      $InsertInventoryMats14 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname14}','{$pMatQts14}','{$date2}','Y')");                      
      $InsertInventoryMats15 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname15}','{$pMatQts15}','{$date2}','Y')");                      
      $InsertInventoryMats16 = mysqli_query($con, "INSERT INTO `mat_inventory` (`mat_name`, `mat_qty`, `date_inserted`, `export`)VALUES('{$pMatname16}','{$pMatQts16}','{$date2}','Y')"); 
    }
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

    <title>Consumer's Form | Mawadi</title>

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
    <style>
      /* The Modal (background) */
      .modal {
        display: none; /* Hidden by default */
        position: fixed; /* Stay in place */
        z-index: 1; /* Sit on top */
        left: 0;
        top: 0;
        width: 100%; /* Full width */
        height: 100%; /* Full height */
        overflow: auto; /* Enable scroll if needed */
        background-color: rgb(0,0,0); /* Fallback color */
        background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
      }

      /* Modal Content/Box */
      .modal-content {
        background-color: #fefefe;
        margin: 15% auto; /* 15% from the top and centered */
        padding: 20px;
        border: 1px solid #888;
        width: 80%; /* Could be more or less, depending on screen size */
      }

      /* The Close Button */
      .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
      }

      .close:hover,
      .close:focus {
        color: black;
        text-decoration: none;
        cursor: pointer;
      }  
    </style>
    <!-- Custom Theme Style -->
    <link href="../build/css/custom.min.css" rel="stylesheet">
    <script>
      function insertme(){
        
        var conID    = $("#cid").val();
        var meterNo  = $("#meterno").val();
        var conName  = $("#name").val();
        var conLOC   = $("#location").val();
        var contact  = $("#cnum").val();
        var readerID = $("#mrid").val();   
        var jContype = $("#contype").val();   
        if ($('#ftcheck').is(":checked"))
        {
          var jftCheck = "Y";
        }else{var jftCheck = "N";}   
        if ($('#sccheck').is(":checked"))
        {
          var jScCheck = "Y";
        }else{var jScCheck = "N";} 
        var jUrl    = "<?php echo $_SERVER['PHP_SELF']; ?>?action=conreg&acid="+conID+"&bmeterno="+meterNo+"&cname="+conName+"&dlocation="+conLOC+"&ecnum="+contact+"&fmrid="+readerID+"&ftc="+jftCheck+"&sc="+jScCheck+"&ctype="+jContype;
        //alert(jUrl);
            if(conID == "" || meterNo == "" || conName == "" || conLOC == "" || contact == "" || readerID == ""){
                alert("Please fill-up empty fields!");
            }else{
                $.ajax
                ({
                    type : 'GET',
                    url  : jUrl,
                    success : function(res)
                    {
                        alert(res);
                        if(res == "Success!"){
                        location.reload();
                        }
                    }
                })
            }
      }

      function qts01(id2)
      {
 

        var amo11 = $("#am11");
        var amo12 = $("#am12");
        var amo13 = $("#am13");
        var amo14 = $("#am14");
        var amo15 = $("#am15");
        var amo16 = $("#am16");
        var amo17 = $("#am17");
        var amo18 = $("#am18");
        var amo19 = $("#am19");
        var amo110 = $("#am110");
        var amo111 = $("#am111");
        var amo112 = $("#am112");
        var amo113 = $("#am113");
        var amo114 = $("#am114");
        var amo115 = $("#am115");
        var amo116 = $("#am116");

        //var amtotal = parseInt(amo11)+parseInt(amo12);
        //alert(ammount);
        var totalincome = parseInt(amo11.val()||0) + parseInt(amo12.val()||0) + parseInt(amo13.val()||0) + parseInt(amo14.val()||0) + parseInt(amo15.val()||0) + parseInt(amo16.val()||0) + parseInt(amo17.val()||0) + parseInt(amo18.val()||0) + parseInt(amo19.val()||0) + parseInt(amo110.val()||0) + parseInt(amo111.val()||0) + parseInt(amo112.val()||0) + parseInt(amo113.val()||0) + parseInt(amo114.val()||0) + parseInt(amo115.val()||0) + parseInt(amo116.val()||0);

        $("#totl").val(totalincome);

        var Quan = $("#qts1"+id2).val(); 
        var am   = $("#amms"+id2).val();
        var ammount = Quan * am;
        $("#am1"+id2).val(ammount);
      }  




      function valueChanged(id)
      {
        //alert(id);
          if($("#wm"+id).is(":checked"))   
              $("#mts01"+id).hide();
          else
              $("#mts01"+id).show();
      }
      function regme(id3)
      {
         
        var jMatQts1 = $("#qts11").val();
        var jMatQts2 = $("#qts12").val();
        var jMatQts3 = $("#qts13").val();
        var jMatQts4 = $("#qts14").val();
        var jMatQts5 = $("#qts15").val();
        var jMatQts6 = $("#qts16").val();
        var jMatQts7 = $("#qts17").val();
        var jMatQts8 = $("#qts18").val();
        var jMatQts9 = $("#qts19").val();
        var jMatQts10 = $("#qts110").val();
        var jMatQts11 = $("#qts111").val();
        var jMatQts12 = $("#qts112").val();
        var jMatQts13 = $("#qts113").val();
        var jMatQts14 = $("#qts114").val();
        var jMatQts15 = $("#qts115").val();
        var jMatQts16 = $("#qts116").val();
        var jMatName1 = $("#matname1").val();
        var jMatName2 = $("#matname2").val();
        var jMatName3 = $("#matname3").val();
        var jMatName4 = $("#matname4").val();
        var jMatName5 = $("#matname5").val();
        var jMatName6 = $("#matname6").val();
        var jMatName7 = $("#matname7").val();
        var jMatName8 = $("#matname8").val();
        var jMatName9 = $("#matname9").val();
        var jMatName10 = $("#matname10").val();
        var jMatName11 = $("#matname11").val();
        var jMatName12 = $("#matname12").val();
        var jMatName13 = $("#matname13").val();
        var jMatName14 = $("#matname14").val();
        var jMatName15 = $("#matname15").val();
        var jMatName16 = $("#matname16").val();
        var tammount =  $("#totl").val();
        var consumerSelect =  $("select[id=regselect]").val();
        var urls = "<?php echo $_SERVER['PHP_SELF']; ?>?action1=regmat&atam="+tammount+"&bconse="+consumerSelect+"&cqts1="+jMatQts1+"&dmtname1="+jMatName1+"&cqts2="+jMatQts2+"&dmtname2="+jMatName2+"&cqts3="+jMatQts3+"&dmtname3="+jMatName3+"&cqts4="+jMatQts4+"&dmtname4="+jMatName4+"&cqts5="+jMatQts5+"&dmtname5="+jMatName5+"&cqts6="+jMatQts6+"&dmtname6="+jMatName6+"&cqts7="+jMatQts7+"&dmtname7="+jMatName7+"&cqts8="+jMatQts8+"&dmtname8="+jMatName8+"&cqts9="+jMatQts9+"&dmtname9="+jMatName9+"&cqts10="+jMatQts10+"&dmtname10="+jMatName10+"&cqts11="+jMatQts11+"&dmtname11="+jMatName11+"&cqts12="+jMatQts12+"&dmtname12="+jMatName12+"&cqts13="+jMatQts13+"&dmtname13="+jMatName13+"&cqts14="+jMatQts14+"&dmtname14="+jMatName14+"&cqts15="+jMatQts15+"&dmtname15="+jMatName15+"&cqts16="+jMatQts16+"&dmtname16="+jMatName16;
        alert(urls);
        if(consumerSelect == ""){
                alert("Please Select Consumer");
            }else{
                $.ajax
                ({
                    type : 'GET',
                    url  : urls,
                    success : function(res)
                    {
                        alert(res);
                        window.open("consumer.php");
                    }
                })
            }

      }

      function editcon(id){
        alert(id)
      }
    </script>
  </head>

  <body class="nav-md" onload="hidemats()">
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
            <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
              <div class="menu_section">
                <h3>General</h3>
                <ul class="nav side-menu">
                  <li><a><i class="fa fa-home"></i> Home <span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                      <li><a href="consumer.php">Consumer</a></li>
                      <li><a href="trans_view.php">Transaction</a></li>
                      <li><a href="transaction.php">Billing Invoice</a></li>
                      <li><a href="printbilling.php">Billing Invoice Print</a></li>
                      <li><a href="show_disc.php">Disconnection</a></li>
                    </ul>
                  </li>
                  <li><a><i class="fa fa-cog"></i>Managable<span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                      <li><a href="mat_price.php">Materials</a></li>
                      <li><a href="master_list_edit.php">Consumer List</a></li>
                    </ul>
                  </li>
                  <li><a><i class="fa fa-edit"></i>Sign-up<span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                      <li><a href="reg.php">Registration</a></li>
                    </ul>
                  </li>
                  <li><a><i class="fa fa-bar-chart"></i>Reports<span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                      <li><a href="transaction_report.php">Collection Summary</a></li>
                      <li><a href="transaction_report_ar.php">Accounts Receivable Summary</a></li>
                      <li><a href="transaction_report_cubic_meter.php">Consumed Cubic Meter Summary</a></li>
                      <li><a href="transaction_report_cubic_range.php">Consumed Cubic Meter Range Summary</a></li>
                      <li><a href="transaction_report_mat_inventory.php">Issued Materials Summary</a></li>
                      <li><a href="transaction_report_outar.php">Outstanding Accounts Receivable</a></li>
                    </ul>
                  </li>
                </ul>
              </div>
            </div>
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

            <!-- form -->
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
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Account No.<span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <?php
                            $SelectLatestID = mysqli_query($con, "SELECT idinfo FROM mawadi_consumer_info ORDER BY idinfo DESC");
                            $rowID = mysqli_fetch_array($SelectLatestID);
                            
                              $latestID = $rowID['idinfo'];
                              $newLatestID = $latestID+"1";
                              $heythisislast = str_pad($newLatestID, 4, '0', STR_PAD_LEFT);
                              date_default_timezone_set('Asia/Manila');
                              $date = date("Y-m");
                              $realID = $newLatestID;
                              echo"
                              <input type=text id=cid name=cid required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=".$date."-".$heythisislast." >
                              ";
                            
                          ?>
                          
                        </div>
                      </div>
                      <div class="item form-group">
                          <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Meter No. <span class="required">*</span>
                          </label>
                          <div class="col-md-6 col-sm-6 col-xs-12">
                            <input type="text" id="meterno" name="meterno" required="required" data-validate-minmax="10,100" class="form-control col-md-7 col-xs-12">
                          </div>
                        </div>
                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="name">Name <span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <input id="name" class="form-control col-md-7 col-xs-12" data-validate-length-range="6" data-validate-words="2" name="name" placeholder="both name(s) e.g Jon Doe" required="required" type="text">
                        </div>
                      </div>
                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="email">Location <span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <input type="text" id="location" name="location" required="required" class="form-control col-md-7 col-xs-12">
                        </div>
                      </div>
                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="email">Contact No.<span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <input type="number" id="cnum" name="cnum" data-validate-linked="email" required="required" class="form-control col-md-7 col-xs-12">
                        </div>
                      </div>
                      <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="email">Consumer Type<span class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                            <select class="select2_single form-control" tabindex="-1" id="contype">
                              <option>Residential</option>
                              <option>Commercial</option>
                            </select>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">ZONE</label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <select class="select2_single form-control" tabindex="-1" id="mrid">
                            <option></option>
                            <?php
                              $SelectReader = "SELECT mobile_id FROM `mobile_account` WHERE `isdelete`='N'";
                              $QSelectReader = $con->query($SelectReader);
                              if($QSelectReader == TRUE){
                                while($mid=mysqli_fetch_array($QSelectReader)){
                                    $data = "<option>".$mid['mobile_id']."</option>";
                                    echo $data;
                                }
                              }
                            ?>
                          </select>
                        </div>
                      </div><br>
                      <span class="section">Discounts</span>
                        <div class="item form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Senior Citizen
                          </label>
                          <div class="col-md-1 col-sm-2 col-xs-12">
                          <input type="checkbox" id="sccheck" name="sccheck" class="form-control col-md-7 col-xs-12">
                          </div>
                          <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">FRANCHISE TAX
                          </label>
                          <div class="col-md-1 col-sm-2 col-xs-12">
                          <input type="checkbox" id="ftcheck" name="ftcheck" class="form-control col-md-7 col-xs-12">
                          </div>
                        </div>
                        <span class="section">Registration Fee</span>
                        <div class="item form-group">
                          <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Amount
                          </label>
                          <div class="col-md-6 col-sm-6 col-xs-12">
                            <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Php   1,740.00</label>
                          </div>
                        </div>
                        <div class=form-group>
                                   <div class=col-md-6 col-md-offset-3>
                                     <button type=submit class=btn btn-primary>Cancel</button>
                                     <input id=send type=button class=btn btn-success onclick=insertme() value=Submit>
                                     </div>
                                     </form>
                  </div>
                </div>
              </div>
            </div>


            <div class="row">
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Consumer Material's Form <small></small></h2>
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



                      <div class="ln_solid"></div>
                        <div class="item form-group">
                          <span class="section">Supplies and Materials*</span>
                          <!-- Trigger/Open The Modal -->
                          <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Select Consumer*</label>
                        <div class="col-md-6 col-sm-6 col-xs-12">
                          <select class="select2_single form-control" tabindex="-1" id="regselect">
                            <option></option>
                            <?php
                              $SelectReader = "SELECT consumer_id,consumer_name FROM `mawadi_consumer_info` WHERE `isregistered`='N'";
                              $QSelectReader = $con->query($SelectReader);
                              if($QSelectReader == TRUE){
                                while($mid=mysqli_fetch_array($QSelectReader)){
                                    $data = "<option value=".$mid['consumer_id'].">".$mid['consumer_id']." ".$mid['consumer_name']."</option>";
                                    echo $data;
                                }
                              }
                            ?>
                          </select>
                          </div>
                          </div>
                          <input type="button" id="myBtn" value="Change Materials">

                          <!-- The Modal -->
                          <div id="myModal1" class="modal">

                            <!-- Modal content -->
                            <div class="modal-content">
                              <span class="close">&times;</span>
                              <span class="section">Materials <br><small><font color=red>*Kindly check the not needed materials.*</font></small></span>
                              <div class="item form-group" \>
                              <?php
                                $SetectMats = mysqli_query($con,"SELECT * FROM matss WHERE isshow='Y'");
                                while($Matrow = mysqli_fetch_array($SetectMats))
                                {
                                  $MatName = $Matrow['mat_name'];
                                  $id = $Matrow['id'];
                                  echo "
                                  <label class='control-label col-md-3 col-sm-3 col-xs-12' for='wm'>".$MatName."
                                  </label>
                                  <div class='col-md-1 col-sm-6 col-xs-12'>
                                    <input type=checkbox id=wm".$id." name=wm".$id." class='form-control col-md-3  col-xs-12' onchange=valueChanged(".$id.")>
                                  </div>
                                  ";
                                }
                              ?>
                              </div>
                            </div>

                          </div>
                        </div>
                        <div class="item form-group">
                              <?php
                                 $SetectMats2 = mysqli_query($con,"SELECT * FROM matss WHERE isshow='Y'");
                                 while($Matrow2 = mysqli_fetch_array($SetectMats2))
                                 {
                                   $MatName2 = $Matrow2['mat_name'];
                                   $id2 = $Matrow2['id'];
                                   $matamm = $Matrow2['mat_amount'];
                                   $newMatname = str_replace("-", " ",$MatName2);
                                   echo "
                                   <div id=mts01".$id2.">
                                   <div class=item form-group \>                                  
                                   <input type=hidden id=amms".$id2." name=amms".$id2." value=".$matamm."  placeholder=AMOUNT>
                             
                                   <label class='control-label col-md-3 col-sm-3 col-xs-12' for='email'>".$newMatname."
                                    </label><input type=hidden id=matname".$id2." value=".$MatName2." disabled>
                                    <div class='col-md-1 col-sm-6 col-xs-12'>
                                      <input type=number id=qts1".$id2." name=qts1".$id2." required=required class='form-control col-md-7 col-xs-12' placeholder=QTY onkeyup=qts01(".$id2.")>
                                    </div>
                                    <div class=col-md-2 col-sm-6 col-xs-12>
                                      <input type=text id=am1".$id2." name=am1".$id2." required=required class=form-control col-md-7 col-xs-12 placeholder=Amount disabled>
                                    </div>  
                                    </div>
                                    </div>
                                   ";
                                 }
                                 echo "

                         
                                 
                                 </div>
                                 <div class=ln_solid></div>
                                 <div class=form-group>
                                   <div class=col-md-3 col-md-offset-3>
                                   <input type=text id=totl name=totl required=required class=form-control col-md-3 col-xs-12 placeholder=Total disabled><br>
                                     <button type=submit class=btn btn-primary>Cancel</button>
                                     <input id=send type=submit class=btn btn-success onclick=regme(".$id2.") value=Submit>                              
                                 
                            
                                 ";
                              ?>
                           

                        </div>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </div>

            <div class="clearfix"></div>

              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Consumer's List<small></small></h2>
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
					
                    <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap" cellspacing="0" width="100%">
                      <thead>
                        <tr>
                          <th>Account No.</th>
                          <th>Account Name</th>
                          <th>Location</th>
                          <th>Contacts</th>
                          <th>Zone ID</th>
                          <th>Meter ID</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          $Meter ="SELECT *
                          FROM mawadi_consumer_info
                          WHERE isdelete_info='Y'";
                          $qMeter = $con->query($Meter);
                          if($qMeter == TRUE){
                            while($row = mysqli_fetch_array($qMeter)){
                              $mid = $row['idinfo'];
                              $data ="<tr align=center><td>".$row['consumer_id']."</td>";					
                              $data.="<td>".$row['consumer_name']."</td>";						
                              $data.="<td>".$row['consumer_location']."</td>";						
                              $data.="<td>".$row['consumer_contacts']."</td>";						
                              $data.="<td>".$row['consumer_reader_id']."</td>";
                              $data.="<td>".$row['meter_id']."</td></tr>";
                              echo $data;
                            }
                          }
                        ?>
                      </tbody>
                    </table>

  

					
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
    <script>
      // Get the modal
      var modal = document.getElementById('myModal1');

      // Get the button that opens the modal
      var btn = document.getElementById("myBtn");

      // Get the <span> element that closes the modal
      var span = document.getElementsByClassName("close")[0];

      // When the user clicks on the button, open the modal 
      btn.onclick = function() {
        modal.style.display = "block";
      }

      // When the user clicks on <span> (x), close the modal
      span.onclick = function() {
        modal.style.display = "none";
      }

      // When the user clicks anywhere outside of the modal, close it
      window.onclick = function(event) {
        if (event.target == modal) {
          modal.style.display = "none";
        }
      }
      
    </script>
  </body>
</html>
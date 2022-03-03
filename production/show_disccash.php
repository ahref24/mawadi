<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'CS') {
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

  
  
$UpdateTransaction = "UPDATE mawadi_transaction SET new_reading_date='{$newDategReaddate}', consumer_new_reading='{$pLatestReading}', tran_show = 'N', ar = 'Y', consume = '{$pConsume}', scdiscount = '{$TotalRates}', ftdiscount = '{$TotalRatesft}', rates = '{$rateG}'  WHERE id = '{$pTransID}'";
$qUpdateTransaction = $con->query($UpdateTransaction);


  exit();
}

if(isset($_GET['actionselect'])== 'zone')
{ 
  $GetZone     = mysqli_real_escape_string($con,$_GET['szone']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("d-m-Y");
  $adddate2 = date('m-d-Y', strtotime($date2. ' + 10 days'));


  $SelectCustomerZone = "SELECT COUNT(mawadi_transaction.consumer_id) as countid,
                                        mawadi_consumer_info.consumer_name AS cnamae,
                                        mawadi_consumer_info.idinfo AS tranid,
                                        mawadi_consumer_info.consumer_id as cid2,
                                        mawadi_transaction.due_date as duedate1,
                                        mawadi_transaction.id as tdisid
                         FROM mawadi_transaction
                         INNER JOIN mawadi_consumer_info
                         ON mawadi_consumer_info.consumer_reader_id = '{$GetZone}' && mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                         WHERE tran_show = 'DC' Group By mawadi_transaction.consumer_id        
                         ";
  $qSelectCustomerZone = $con->query($SelectCustomerZone);
  if($qSelectCustomerZone == TRUE)
  {
    $data ="  <thead>
    <tr>
      <th>Consumer's ID</th>
      <th>Name</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>";
    while($row = mysqli_fetch_array($qSelectCustomerZone))
    {
      date_default_timezone_set('Asia/Manila');
      $date23 = date("d-m-Y");
      $duedate = $row['duedate1'];
      $duedatedb = new DateTime($duedate);
      $datenow = new DateTime($date23);
  
                $pConsuIDa = $row['cid2'];
                $occurences = array_count_values($pConsuIDa);

                $pStartDay = $row['countid'];
                $transID = mysqli_real_escape_string($con,$row['tranid']);

                  

                  $data.="<tr align=><td>".$pConsuIDa."</td>";					
                  $data.="<td>".$row['cnamae']."</td>";			
                  $data.="<td><input type=button id=latestrd".$transID." name=latestrd".$transID." value=Re-Connect onclick=newtrans(".$transID.")>
                  <input type=hidden id=conid".$transID." name=conid".$transID." value=".$pConsuIDa.">
                  </td></tr>";	 
                
                
                  
    }
  }
    $data.="  </tbody>";
    echo $data;
  

  exit();
}

if (isset($_GET['actionins']) =='obi') {
  $GetUID = mysqli_real_escape_string($con,$_GET['a']);
  $dateOR = date("d-m-Y");
 // echo $GetUID;
  $SelectClientName = "
                      SELECT 
                        consumer_name,
                        consumer_id
                      FROM
                        mawadi_consumer_info
                      WHERE
                        consumer_id = '{$GetUID}'
  ";
  $qSelectClientName = $con->query($SelectClientName);
  while ($row=mysqli_fetch_array($qSelectClientName)) {
    $cCName = $row['consumer_name'];
    $cCid = $row['consumer_id'];
    $InsertCashCollection = "
                            INSERT INTO cash_collection
                            SET
                              client_id = '{$cCid}',
                              client_name = '{$cCName}',
                              amount_r = '100',
                              payment_status = 'OBI',
                              exportme = 'Y',
                              mat_name = 'RE-CONNECTION',
                              date_inserted = '{$dateOR}'
    ";
    $qInsertCashCollection = $con->query($InsertCashCollection);
    if ($qInsertCashCollection == TRUE) {
      $UpdateTransactionReconnect = "
                                    UPDATE 
                                      mawadi_transaction
                                    SET
                                      tran_show = 'C'
                                    WHERE
                                      tran_show = 'DC'
                                    AND
                                      consumer_id = '{$cCid}'
      ";
      $qUpdateTransactionReconnect = $con->query($UpdateTransactionReconnect);
      if ($qUpdateTransactionReconnect == TRUE) {
        $updateLatestTrans = "
                              UPDATE
                                mawadi_transaction
                              SET
                                tran_show = 'Y'
                              WHERE
                                tran_show = 'C'
                              AND
                                consumer_id = '{$cCid}'
                              AND
                                consumer_new_reading = ''
        ";
        $qupdateLatestTrans = $con->query($updateLatestTrans);
        if ($qupdateLatestTrans == TRUE) {
          echo "Success";
        }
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

    <title>Disconnection List | Mawadi</title>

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
                       // alert(res);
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
       
       //alert(tid);
         var CnsuID = $("#conid"+tid).val();
        // var CnsuName = $("#coname"+tid).val();
         var urlnew = "<?php echo $_SERVER['PHP_SELF']; ?>?actionins=obi&a="+CnsuID;
          //alert(CnsuID);
         $.ajax
         ({
            type : 'GET',
            url  : urlnew,
            success : function(res)
            {
                alert(res);
                zoneselect();
            }
         })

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
      }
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
            <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
              <div class="menu_section">
                <h3>General</h3>
                <ul class="nav side-menu">
                  <li><a><i class="fa fa-home"></i> Home <span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                      <li><a href="othersegment.php">OTHER DEFERRED CREDITS</a></li>
                      <li><a href="srindex.php">BILLING</a></li>
                      <li><a href="show_disccash.php">RE-CONNECTION</a></li>
                      <li><a href="client_history.php">CLIENT HISTORY</a></li>
                    </ul>
                  </li>
                  <li><a><i class="fa fa-bar-chart"></i>Reports<span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                      <li><a href="transaction_report_cash.php">Collection Summary</a></li>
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
                  <div class="x_content">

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
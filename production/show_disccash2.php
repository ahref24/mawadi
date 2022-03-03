<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'CS') {
	header('location:index.php');
}


if(isset($_GET['actions2'])== 'tdisc'){
  $pConID          = mysqli_real_escape_string($con,$_GET['acid']);
  $pCostZone          = mysqli_real_escape_string($con,$_GET['bzone']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR2 = date("d-m-Y");
  $ifdate = new DateTime($dateOR2);
  $ifdate2 = new DateTime($pgDueDate);
  
  $GetCollection2 = "SELECT mawadi_transaction.*,
        mawadi_consumer_info.consumer_name as cname,
        mawadi_consumer_info.consumer_type as ctype2,
        mawadi_consumer_info.meter_id as meterid,
        mawadi_consumer_info.consumer_location as costumerloc,
        mawadi_consumer_info.consumer_reader_id as costumerzone,
        mawadi_consumer_info.consumer_id as clientid,
        mawadi_transaction.id as tranid,
        mawadi_transaction.rates as tranrates,
        mawadi_transaction.scdiscount as tscdiscount,
        mawadi_transaction.ftdiscount as tftdiscount,
        mawadi_transaction.arrears as tarrears,
        mawadi_transaction.consume as tranconsume,
        mawadi_transaction.due_date as tduedate
      FROM mawadi_transaction
      INNER JOIN mawadi_consumer_info
      ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
      WHERE mawadi_consumer_info.idinfo ='{$pConID}' && mawadi_transaction.tran_show = 'D' 
      ORDER BY mawadi_transaction.consume ASC";
  $qGetCollection2 = $con->query($GetCollection2);
  while($row = mysqli_fetch_array($qGetCollection2)){
    $pGetConsum = $row['id'];

    $pClientID = $row['clientid'];
    $pTransacID = $row['tranid'];
    $pTranConsumerID = $row['ctranID'];
   
    $pGetConsum2 = $row['tranconsume']; 
    $pRates = $row['tranrates']; 
    $pIsDiscount = $row['tscdiscount']; 
    $pIsFTDis = $row['tftdiscount']; 
    $Parrears = $row['tarrears']; 
    $ptDuedate = $row['tduedate']; 
    $pTotalamountDue1 = $pRates - $pIsDiscount;
    $pTotalamountDue = $pTotalamountDue1 - $pIsFTDis + $Parrears;
    $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis;
    $penalty = $pTotalamountDue2*'.10';
    $tamountdueafterduedate = $penalty + $pTotalamountDue;
    
    date_default_timezone_set('Asia/Manila');
    $newDtes = date("d-m-Y");
    $ifdate = new DateTime($newDtes);
    $ifdate2 = new DateTime($ptDuedate);
    if($ifdate2 > $ifdate){
       $getThisPrice = $pTotalamountDue;
    }else{
       $getThisPrice = $tamountdueafterduedate;
    }
    date_default_timezone_set('Asia/Manila');
    $dateprint2 = date("d-m-Y");
    $dateforcheck = date('d-m-Y H:i:s');

  $UpdateTransactionDisconnect = "UPDATE mawadi_transaction SET tran_show = 'P', ar='N',  account_status='PAID' WHERE id ='{$pGetConsum}'";
  $qUpdateTransactionDisconnect = $con->query($UpdateTransactionDisconnect);

  $InsertCollection = "INSERT INTO cash_collection SET client_id = '{$pConsumerID}', transaction_id = '{$pTransID}', amount_r = '{$getThisPrice}', payment_status = 'AR', date_inserted = '{$dateprint2}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
  $qInsertCollection = $con->query($InsertCollection);

  $InsertCollection2 = "INSERT INTO cash_collection SET client_id = 'RECONNECTION', amount_r = '100', payment_status = 'OBI', date_inserted = '{$dateprint2}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
  $qInsertCollection2 = $con->query($InsertCollection2);
    echo "success";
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
 
    <!-- Custom Theme Style -->
    <link href="../build/css/custom.min.css" rel="stylesheet">
    <script>
      

      function discona(id){
        var jCosZone = $("#hcoszone").val();
        
        var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actions2=tdisc&acid="+id+"&bzone="+jCosZone;
       // alert(url);
        $.ajax
          ({
              type : 'GET',
              url  : url,
              success : function(res)
              {
                  //alert(res);
                  location.reload();
              }
          })
      }
      
    </script>
  </head>

  <body class="nav-md" onload=loadbody()>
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
                    <form  method=get>
                    <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap" cellspacing="0" width="100%">
                      <thead>
                        <tr>
                          <th>Name</th>
                          <th>Meter No.</th>
                          <th>Address</th>
                          <th>Account No.</th>
                          <th>Consumption Date</th>
                          <th>Bill Amount</th>
                          <th>Penalty</th>
                          <th>Registration Fee/Installment</th>
                          <th>Total Amount</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      <?php
                        //Print
                        if(isset($_GET['actions'])== 'report'){
                            $pConsumerInfoID= mysqli_real_escape_string($con,$_GET['aex']);
                            date_default_timezone_set('Asia/Manila');
                            $dateprint = date("d-m-Y h:i:sa");
                            $dateOR = date("d-m-Y");
                            
                            $GetCollection = "SELECT mawadi_transaction.*,
                                  mawadi_consumer_info.consumer_name as cname,
                                  mawadi_consumer_info.consumer_type as ctype2,
                                  mawadi_consumer_info.meter_id as meterid,
                                  mawadi_consumer_info.consumer_location as costumerloc,
                                  mawadi_consumer_info.consumer_reader_id as costumerzone,
                                  mawadi_transaction.id as tranid
                              FROM mawadi_transaction
                              INNER JOIN mawadi_consumer_info
                              ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                              WHERE mawadi_consumer_info.idinfo ='{$pConsumerInfoID}' && mawadi_transaction.tran_show = 'D'
                              ORDER BY mawadi_transaction.consume ASC";
                            $qGetCollection = $con->query($GetCollection);
                            
                                while($row = mysqli_fetch_array($qGetCollection)){
                                  $pGetConsum = $row['consume']; 
                                  $pRates = $row['rates']; 
                                  $pIsDiscount = $row['scdiscount']; 
                                  $pIsFTDis = $row['ftdiscount']; 
                                  $Parrears = $row['arrears']; 
                                  $pTotalamountDue1 = $pRates - $pIsDiscount;
                                  $pTotalamountDue = $pTotalamountDue1 - $pIsFTDis + $Parrears;
                                  $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis;
                                  $penalty = $pTotalamountDue2*'.10';
                                  $tamountdueafterduedate = $penalty + $pTotalamountDue;
                                  date_default_timezone_set('Asia/Manila');
                                  $dateprint = date("d-m-Y h:i:sa");
                                  $dateOR = date("d-m-Y");

                                  $data ="<tr align=center><td>".$row['cname']."</td>";		
                                  $data.="<td>".$row['meterid']."</td>";						
                                  $data.="<td>".$row['costumerloc']."</td>";						
                                  $data.="<td>".$row['consumer_id']."</td>";			
                                  $data.="<td>".$row['due_date']."</td>";		
                                  $data.="<td>".$pTotalamountDue."</td>";		
                                  $data.="<td>".$penalty."</td>";		
                                  $data.="<td>".$Parrears."</td>";		
                                  $data.="<td>".$tamountdueafterduedate."</td>";		
                                  $data.="</tr><input type=hidden id=hcoszone value=".$row['costumerzone'].">";		
                                echo $data;
                                }
                                
                              }
                              echo " <input type=button id=disco value=Re-Connect onclick=discona('$pConsumerInfoID')>";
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
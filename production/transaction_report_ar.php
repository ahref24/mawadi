<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD') {
	header('location:index.php');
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
        function getAll(){
            //alert("test");
            var jExSelect =  $("select[id=extype]").val();
            var jFromDate =  $("#fromdate").val();
            var jToDate =  $("#todate").val();
            if(jExSelect == '1'){
                var url = "transaction_report_ar.php?actions=report&afd="+jFromDate+"&btd="+jToDate;
            }else if(jExSelect == '2'){
                var url = "transaction_report_ar.php?actions=report&afd="+jFromDate+"&btd="+jToDate;
            }else if(jExSelect == "SELECT"){
                alert("SELECT TYPE OF REPORT!");
                var url = "transaction_report_ar.php";
                //window.location.replace(url);
            }  
 
            window.location.replace(url);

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

        
            
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Selections<small></small></h2>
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
                        <div class="item form-group">
                            <div class="col-md-2 col-sm-1 col-xs-1">
                                <select class="select2_single form-control" tabindex="-1" id=extype>
                                    <option>SELECT</option>
                                    <option value = "1">BY-CONSUMER</option>
                                    <option value = "2">BY-MONTH</option>
                                </select>
                            </div>
                        </div>
                        <div class="item form-group">
                                <label class="control-label col-md-1 col-sm-1" for="cnum">FROM</label>
                            <div class="col-md-2 col-sm-3 col-xs-12">                           
                                <input type="date" id="fromdate" name="fromdate" data-validate-linked="email" required="required" class="form-control col-md-5 col-xs-12">
                            </div>
                        </div>
                        <div class="item form-group">
                                <label class="control-label col-md-1 col-sm-1" for="cnum">TO</label>
                            <div class="col-md-2 col-sm-3 col-xs-12">                           
                                <input type="date" id="todate" name="todate" data-validate-linked="email" required="required" class="form-control col-md-5 col-xs-12">
                            </div>
                        </div>
                        <div class="item form-group">
                                <label class="control-label col-md-1 col-sm-1" for="cnum"></label>
                            <div class="col-md-2 col-sm-3 col-xs-12">                           
                                <input type="button" id="todate" name="todate" data-validate-linked="email" required="required" class="form-control col-md-5 col-xs-12" value=SEARCH onclick=getAll()>
                            </div>
                        </div>
                    </form>
					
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
                    <form  method=get>
                    <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap" cellspacing="0" width="100%">
                    <thead><tr>
                    <th>Consumer's ID</th>
                    <th>Name</th>
                    <th>Receivable Type</th>
                    <th>Amount</th>
                    <th>W/PENALTY</th>
                    <th>Date</th>
                    </tr></thead><tbody>
                    <?php
                    //Print
                    if(isset($_GET['actions'])== 'report'){
                        $pFromDate          = mysqli_real_escape_string($con,$_GET['afd']);
                        $pToDate     = mysqli_real_escape_string($con,$_GET['btd']);
                        date_default_timezone_set('Asia/Manila');
                        $dateprint = date("d-m-Y h:i:sa");
                        $dateOR = date("m-d-Y");
                        $newFDate = date("d-m-Y", strtotime($pFromDate));
                        $newTDate = date("d-m-Y", strtotime($pToDate));
                        
                        $GetCollection = "SELECT *,
                                                mawadi_consumer_info.consumer_name as cname
                                          FROM mawadi_transaction
                                          INNER JOIN mawadi_consumer_info
                                          ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                                          WHERE ar = 'Y' && STR_TO_DATE(new_reading_date,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y')";
                        $qGetCollection = $con->query($GetCollection);

                        while($row = mysqli_fetch_array($qGetCollection)){

                          $pGetConsum = $row['consume']; 
                          $pRates = (float)$row['rates']; 
                          $pIsDiscount = (float)$row['scdiscount']; 
                          $pIsFTDis = (float)$row['ftdiscount']; 
                          $Parrears = (float)$row['arrears']; 
                          $pTotalamountDue1 = $pRates - $pIsDiscount;
                          $pTotalamountDue = $pTotalamountDue1 - $pIsFTDis + $Parrears;
                          $pTotalamountDue2 = $pTotalamountDue1 - $pIsFTDis;
                          $penalty = $pTotalamountDue2*'.10';
                          $tamountdueafterduedate = $penalty + $pTotalamountDue;


                            $data ="<tr>";
                            $data.="<td>".$row['consumer_id']."</td>";
                            $data.="<td>".$row['cname']."</td>";
                            $data.="<td>ACCOUNT RECEIVABLE</td>";
                            $data.="<td>".$pTotalamountDue."</td>";
                            $data.="<td>".$tamountdueafterduedate."</td>";
                            $data.="<td>".$row['new_reading_date']."</td>";
                            $data.="</tr>";
                            echo $data;
                        } 
                        $GetORNow = "SELECT other_receivables.*,
                                            mawadi_consumer_info.consumer_name as cnameor
                                     FROM other_receivables
                                     INNER JOIN mawadi_consumer_info
                                     ON mawadi_consumer_info.consumer_id = other_receivables.client_id
                                     WHERE exportme='Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y')";
                        $qGetORNow = $con->query($GetORNow);
                        while($rowOR = mysqli_fetch_array($qGetORNow)){

                          $data ="<tr>";
                          $data.="<td>".$rowOR['client_id']."</td>";
                          $data.="<td>".$rowOR['cnameor']."</td>";
                          $data.="<td>OTHER RECEIVABLE</td>";
                          $data.="<td>".$rowOR['amount_r']."</td>";
                          $data.="<td> </td>";
                          $data.="<td>".$rowOR['date_inserted']."</td>";
                          $data.="</tr>";
                          echo $data;

                        }
                        $GetODiffnow = "SELECT other_deffered_credits.*,
                                               mawadi_consumer_info.consumer_name as cnameod
                                        FROM other_deffered_credits
                                        INNER JOIN mawadi_consumer_info
                                        ON mawadi_consumer_info.consumer_id = other_deffered_credits.client_id
                                        WHERE exportme='Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y')";
                        $qGetODiffnow = $con->query($GetODiffnow);
                        while($rowOD = mysqli_fetch_array($qGetODiffnow)){

                          $data ="<tr>";
                          $data.="<td>".$rowOD['client_id']."</td>";
                          $data.="<td>".$rowOD['cnameod']."</td>";
                          $data.="<td>OTHER DIFFERED CREDITS</td>";
                          $data.="<td>".$rowOD['amount_r']."</td>";
                          $data.="<td> </td>";
                          $data.="<td>".$rowOD['date_inserted']."</td>";
                          $data.="</tr>";
                          echo $data;

                        }

                    }

/////////////////////////////////PER DATE///////////////////////////////

                    if(isset($_GET['actions2'])== 'report2'){
                        $pFromDate          = mysqli_real_escape_string($con,$_GET['afd']);
                        $pToDate     = mysqli_real_escape_string($con,$_GET['btd']);
                        date_default_timezone_set('Asia/Manila');
                        $dateprint = date("d-m-Y h:i:sa");
                        $dateOR = date("m-d-Y");
                        $newFDate = date("d-m-Y", strtotime($pFromDate));
                        $newTDate = date("d-m-Y", strtotime($pToDate));
                        
                        $GetCollection = "SELECT *,
                                                mawadi_consumer_info.consumer_name as cname
                                          FROM mawadi_transaction
                                          INNER JOIN mawadi_consumer_info
                                          ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                                          WHERE ar = 'Y' && STR_TO_DATE(new_reading_date,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y')";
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


                            $data ="<tr>";
                            $data.="<td>".$row['consumer_id']."</td>";
                            $data.="<td>".$row['cname']."</td>";
                            $data.="<td>ACCOUNT RECEIVABLE</td>";
                            $data.="<td>".$pTotalamountDue."</td>";
                            $data.="<td>".$tamountdueafterduedate."</td>";
                            $data.="<td>".$row['new_reading_date']."</td>";
                            $data.="</tr>";
                            echo $data;
                        } 
                        $GetORNow = "SELECT other_receivables.*,
                                            mawadi_consumer_info.consumer_name as cnameor
                                     FROM other_receivables
                                     INNER JOIN mawadi_consumer_info
                                     ON mawadi_consumer_info.consumer_id = other_receivables.client_id
                                     WHERE exportme='Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y')";
                        $qGetORNow = $con->query($GetORNow);
                        while($rowOR = mysqli_fetch_array($qGetORNow)){

                          $data ="<tr>";
                          $data.="<td>".$rowOR['client_id']."</td>";
                          $data.="<td>".$rowOR['cnameor']."</td>";
                          $data.="<td>OTHER RECEIVABLE</td>";
                          $data.="<td>".$rowOR['amount_r']."</td>";
                          $data.="<td> </td>";
                          $data.="<td>".$rowOR['date_inserted']."</td>";
                          $data.="</tr>";
                          echo $data;

                        }
                        $GetODiffnow = "SELECT other_deffered_credits.*,
                                               mawadi_consumer_info.consumer_name as cnameod
                                        FROM other_deffered_credits
                                        INNER JOIN mawadi_consumer_info
                                        ON mawadi_consumer_info.consumer_id = other_deffered_credits.client_id
                                        WHERE exportme='Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y')";
                        $qGetODiffnow = $con->query($GetODiffnow);
                        while($rowOD = mysqli_fetch_array($qGetODiffnow)){

                          $data ="<tr>";
                          $data.="<td>".$rowOD['client_id']."</td>";
                          $data.="<td>".$rowOD['cnameod']."</td>";
                          $data.="<td>OTHER DIFFERED CREDITS</td>";
                          $data.="<td>".$rowOD['amount_r']."</td>";
                          $data.="<td> </td>";
                          $data.="<td>".$rowOD['date_inserted']."</td>";
                          $data.="</tr>";
                          echo $data;

                        }

                    }
/////////////////////////////////PER DATE CLOSE/////////////////////////
?>
                   <tbody>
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
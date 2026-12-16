<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD' && 'CS') {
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

    <title>Reports | Mawadi</title>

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
            var url = "transaction_report.php?actions=report&afd="+jFromDate+"&atd="+jToDate;
 
            window.location.replace(url);

        }   
        
        $(document).ready(function() {
          $('#datatable-buttons').DataTable({
              "footerCallback": function(row, data, start, end, display) {
                  var api = this.api();
                  $(api.column(1).footer()).html(
                      api.column(1, { page: 'current' }).data().sum()
                  );
              }
          });
      });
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
                             <!--   <select class="select2_single form-control" tabindex="-1" id=extype>
                                    <option>SELECT</option>
                                    <option value = "1">By CONSUMER</option>
                                    <option value = "2">By Date</option>
                                </select> -->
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
                    <th>Transaction</th>
                    <th>Accounts Receivable Payment</th>
                    <th>Initial Balance</th>
                    <th>Other Receivable</th>
                    <th>Other Deffered Credits</th>
                    <th>Other Business Income</th>
                    <th>Other Business Segment</th>
                    <th>Penalty</th>
                    <th>Payment Date</th>
                    </tr></thead>
                    <tbody>
                    <?php
                    //Print
                    if(isset($_GET['actions'])== 'report'){
                        $pFromDate          = $_GET['afd'];
                        $pToDate          = $_GET['atd'];
                        date_default_timezone_set('Asia/Manila');
                        $dateprint = date("d-m-Y h:i:sa");
                        $dateOR = date("m-d-Y");

                        $newFDate = date("d-m-Y", strtotime($pFromDate));
                        $newTDate = date("d-m-Y", strtotime($pToDate));
                        $ifromdate = new DateTime($pFromDate);
                        date_default_timezone_set('Asia/Manila');
                        $dateprint = date("d-m-Y h:i:sa");
                        $dateOR = date("m-d-Y");
                        
                        
                        $GetCollection = "SELECT client_id,
                                                    amount_r,
                                                    transaction_id,
                                                    payment_status,
                                                    billing_month,
                                                    mawadi_transaction.penalty as npenlty,
                                                    mawadi_transaction.scdiscount as sdis,
                                                    mawadi_transaction.ftdiscount as fdis,
                                                    mawadi_transaction.insbal as cinsbal,
                                                    date_inserted as date_payed,
                                                    mawadi_consumer_info.consumer_name as cname,
                                                    mawadi_transaction.rates as totalrate
                                            FROM cash_collection
                                            INNER JOIN mawadi_consumer_info
                                            ON mawadi_consumer_info.consumer_id = cash_collection.client_id
                                            INNER JOIN mawadi_transaction
                                            ON mawadi_transaction.id = cash_collection.transaction_id and mawadi_transaction.tran_show='P'
                                            WHERE exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status in ('AR','OR','OBS')";
                        $qGetCollection = $con->query($GetCollection);

                        while($row = mysqli_fetch_array($qGetCollection)){
                            $pIsDiscount = number_format((float)$row['sdis'], 2, '.', ''); 
                            $pRates = number_format((float)$row['totalrate'], 2, '.', ''); 
                            $pIsFTDis = number_format((float)$row['fdis'], 2, '.', ''); 
                            $freshRateSR = $pRates - $pIsDiscount;
                            $freshRateFinal = $freshRateSR - $pIsFTDis;
                            $CheckingStatus = $row['payment_status'];
                            if ($CheckingStatus == 'AR') {
                              $data ="<tr>";
                              $data.="<td>".$row['client_id']."</td>";
                              $data.="<td>".$row['cname']."</td>";
                              $data.="<td>Billing-".$row['billing_month']."</td>";
                              $data.="<td>".$freshRateFinal."</td>";
                              $data.="<td>".$row['cinsbal']."</td>";
                              $data.="<td></td>";
                              $data.="<td></td>";
                              $data.="<td></td>";
                              $data.="<td></td>";
                              $data.="<td>".$row['npenlty']."</td>";
                              $data.="<td>".$row['date_payed']."</td>";
                              $data.="</tr>";
                              echo $data;
                            }
                        }

                        $GetCollectionOR = "SELECT client_name,
                                                amount_r,
                                                transaction_id,
                                                payment_status,
                                                mat_name,
                                                mawadi_consumer_info.consumer_name as cname,
                                                date_inserted as date_payed
                                        FROM cash_collection
                                        INNER JOIN mawadi_consumer_info
                                            ON mawadi_consumer_info.consumer_id = cash_collection.client_id
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'OR'";
                        $qGetCollectionOR = $con->query($GetCollectionOR);

                        while($row2 = mysqli_fetch_array($qGetCollectionOR)){

                          $data ="<tr>";
                          $data.="<td>".$row2['transaction_id']."</td>";
                          $data.="<td>".$row2['cname']."</td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td>".$row2['amount_r']."</td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td>".$row2['date_payed']."</td>";
                          $data.="</tr>";
                          echo $data;
                        }

                         $GetCollection = "SELECT client_name,
                                                amount_r,
                                                transaction_id,
                                                payment_status,
                                                mat_name,
                                                date_inserted as date_payed
                                        FROM cash_collection
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'OBS'";
                        $qGetCollection = $con->query($GetCollection);

                        while($row2 = mysqli_fetch_array($qGetCollection)){

                        $data ="<tr>";
                        $data.="<td></td>";
                        $data.="<td>".$row2['client_name']."</td>";
                        $data.="<td>".$row2['mat_name']."</td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td>".$row2['amount_r']."</td>";
                        $data.="<td></td>";
                        $data.="<td>".$row2['date_payed']."</td>";
                        $data.="</tr>";
                        echo $data;
                        }


                        $GetReconnection = "SELECT client_name,
                                                amount_r,
                                                mat_name,
                                                transaction_id,
                                                payment_status,
                                                client_id,
                                                date_inserted as date_payed
                                        FROM cash_collection
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'OBI'";
                        $qGetReconnection = $con->query($GetReconnection);
                        while($row3 = mysqli_fetch_array($qGetReconnection)){

                        $data ="<tr>";
                        $data.="<td>".$row3['client_id']."</td>";
                        $data.="<td>".$row3['client_name']."</td>";
                        $data.="<td>".$row3['mat_name']."</td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td></td>";
                        $data.="<td>".$row3['amount_r']."</td>";
                        $data.="<td></td>";
                        $data.="<td>".$row3['date_payed']."</td>";
                        $data.="</tr>";
                        echo $data;
                        }

                        $GetReconnection = "SELECT client_name,
                                                amount_r,
                                                mat_name,
                                                transaction_id,
                                                payment_status,
                                                client_id,
                                                date_inserted as date_payed,
                                                mawadi_consumer_info.consumer_name as cname
                                        FROM cash_collection
                                        INNER JOIN mawadi_consumer_info
                                            ON mawadi_consumer_info.consumer_id = cash_collection.client_id
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'ODC'";
                        $qGetReconnection = $con->query($GetReconnection);
                        while($row4 = mysqli_fetch_array($qGetReconnection)){

                          $data ="<tr>";
                          $data.="<td>".$row4['client_id']."</td>";
                          $data.="<td>".$row4['cname']."</td>";
                          $data.="<td>Materials</td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td>".$row4['amount_r']."</td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td></td>";
                          $data.="<td>".$row4['date_payed']."</td>";
                          $data.="</tr>";
                          echo $data;
                        }

                        $GetCollection0 = "SELECT client_id,
                                                amount_r as totalCount,
                                                transaction_id,
                                                payment_status,
                                                billing_month,
                                                cash_collection.penalty as npenlty,
                                                SUM(cash_collection.insbal) as cinsbal,
                                                scdisc as sdis,
                                                ftdisc as fdis,
                                                date_inserted as date_payed,
                                                -- mawadi_consumer_info.consumer_name as cname,
                                                SUM(rates) as totalrate
                                        FROM cash_collection
                                        -- INNER JOIN mawadi_consumer_info
                                        -- ON mawadi_consumer_info.consumer_id = cash_collection.client_id
                                        WHERE exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') AND payment_status = 'AR'";
                        $qGetCollection0 = $con->query($GetCollection0);

                        while($row = mysqli_fetch_array($qGetCollection0)){
                          $pIsDiscount = number_format((float)$row['sdis'], 2, '.', ''); 
                          $pRates = number_format((float)$row['totalrate'], 2, '.', ''); 
                          $pIsFTDis = number_format((float)$row['fdis'], 2, '.', ''); 
                          $totalPenalty = number_format((float)$row['npenlty'], 2, '.', ''); 
                          $freshRateSR = $pRates - $pIsDiscount;
                          $freshRateFinal = $freshRateSR - $pIsFTDis;
                          $CheckingStatus = $row['payment_status'];
                          if ($CheckingStatus == 'OR') {
                            $totalOR = $row['totalCount'];
                          }
                           
                              $data ="<tr>";
                              $data.="<td><b>Total:</td>";
                              $data.="<td></td>";
                              $data.="<td></td>";
                              $data.="<td><b>".$freshRateFinal."</td>";
                              $data.="<td><b>".$row['cinsbal']."</td>";
                              // $data.="<td>".$CheckingStatus."</td>";
                              // $data.="<td></td>";
                              // $data.="<td></td>";
                              // $data.="<td><b>".$totalPenalty."</td>";
                              // $data.="<td></td>";
                              // $data.="</tr>";
                              // echo $data;
                            
                        }

                        
                        $GetCollection1 = "SELECT client_name,
                                                SUM(amount_r) as totalCount,
                                                transaction_id,
                                                payment_status,
                                                mat_name,
                                                date_inserted as date_payed
                                        FROM cash_collection
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'OR'";
                        $qGetCollection1 = $con->query($GetCollection1);

                        while($row2 = mysqli_fetch_array($qGetCollection1)){

                        // $data ="<tr>";
                        // $data.="<td><b>OR Total:</td>";
                        $data.="<td><b>".$row2['totalCount']."</td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="</tr>";
                        // echo $data;
                        }



                        $GetReconnection2 = "SELECT client_name,
                                                SUM(amount_r) as totalCount,
                                                mat_name,
                                                transaction_id,
                                                payment_status,
                                                client_id,
                                                date_inserted as date_payed,
                                                mawadi_consumer_info.consumer_name as cname
                                        FROM cash_collection
                                        INNER JOIN mawadi_consumer_info
                                            ON mawadi_consumer_info.consumer_id = cash_collection.client_id
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'ODC'";
                        $qGetReconnection2 = $con->query($GetReconnection2);
                        while($row4 = mysqli_fetch_array($qGetReconnection2)){

                          // $data ="<tr>";
                          // $data.="<td><b>ODC Total:</td>";
                          $data.="<td><b>".$row4['totalCount']."</td>";
                          // $data.="<td><b>".$row4['totalCount']."</td>";
                          // $data.="<td></td>";
                          // $data.="<td></td>";
                          // $data.="<td></td>";
                          // $data.="</tr>";
                          // echo $data;
                        }
                        // echo $data;


                        $GetReconnection = "SELECT client_name,
                                                SUM(amount_r) as totalCount,
                                                mat_name,
                                                transaction_id,
                                                payment_status,
                                                client_id,
                                                date_inserted as date_payed
                                        FROM cash_collection
                                        WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'OBI'";
                        $qGetReconnection = $con->query($GetReconnection);
                        while($row3 = mysqli_fetch_array($qGetReconnection)){

                        // $data ="<tr>";
                        // $data.="<td><b>OBI Total:</td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        $data.="<td><b>".$row3['totalCount']."</td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="<td></td>";
                        // $data.="</tr>";
                        // echo $data;
                        }

                        $GetCollection = "SELECT client_name,
                                              SUM(amount_r) as totalCount,
                                              transaction_id,
                                              payment_status,
                                              mat_name,
                                              date_inserted as date_payed
                                      FROM cash_collection
                                      WHERE  exportme = 'Y' && STR_TO_DATE(date_inserted,'%d-%m-%Y') between STR_TO_DATE('{$newFDate}','%d-%m-%Y') and STR_TO_DATE('{$newTDate}','%d-%m-%Y') && payment_status = 'OBS'";
                      $qGetCollection = $con->query($GetCollection);

                      while($row2 = mysqli_fetch_array($qGetCollection)){

                      // $data ="<tr>";
                      // $data.="<td></td>";
                      // $data.="<td>".$row2['client_name']."</td>";
                      // $data.="<td>".$row2['mat_name']."</td>";
                      $data.="<td>".$row2['totalCount'];
                      $data.="<td>".$totalPenalty."</td>";
                      $data.="<td></td>";
                      // $data.="<td></td>";
                      // $data.="<td>".$row2['date_payed']."</td>";
                      $data.="</tr>";
                      echo $data;
                      }
                    }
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
        <!--- page content -->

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
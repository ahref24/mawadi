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
            var jRangeSelect =  $("select[id=selrange]").val();
            var jFromDate =  $("#fromdate").val();
            var jToDate =  $("#todate").val();
            if(jExSelect == '1'){

                var url = "transaction_report_cubic_range.php?actions=report&aex="+jExSelect+"&bsr="+jRangeSelect+"&cfd="+jFromDate+"&dtd="+jToDate

            }else if(jExSelect == '2'){
              var url = "transaction_report_cubic_range.php?actions2=report2&aex="+jExSelect+"&bsr="+jRangeSelect+"&cfd="+jFromDate+"&dtd="+jToDate
            }else if(jExSelect == "SELECT"){
                alert("SELECT CONSUMER TYPE!");
                var url = "transaction_report_cubic_range.php";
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
            <!---Choose Transaction --->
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
                                    <option value = "1">Residential</option>
                                    <option value = "2">Commercial</option>
                                </select>
                            </div>
                        </div>                        
                        <div class="item form-group">
                            <div class="col-md-2 col-sm-1 col-xs-1">
                                <select class="select2_single form-control" tabindex="-1" id=selrange>
                                    <option>SELECT RANGE</option>
                                    <option value = "1">0 - 10</option>
                                    <option value = "2">11 - 20</option>
                                    <option value = "3">21 - 30</option>
                                    <option value = "4">31 - 40</option>
                                    <option value = "5">41 - 50</option>
                                    <option value = "6">51 - Above</option>
                                </select>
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


            <!---Choose Transaction end--->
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
                    <th>Consume Range</th>
                    <th>Count</th>
                    <th>Amount</th>
                    </tr></thead><tbody>
                    <?php
                    //Residential
                    if(isset($_GET['actions'])== 'report'){
                        $pConType          = mysqli_real_escape_string($con,$_GET['aex']);
                        $pSelRange     = mysqli_real_escape_string($con,$_GET['bsr']);
                        $pFromDate     = mysqli_real_escape_string($con,$_GET['cfd']);
                        $pToDate     = mysqli_real_escape_string($con,$_GET['dtd']);
                        if($pSelRange == '1'){
                        $GetCollection = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                          FROM mawadi_consumer_info
                                          LEFT JOIN mawadi_transaction
                                          ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                          WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 0 and 10 && consumer_type = 'Residential'";
                        $qGetCollection = $con->query($GetCollection);
                        while($row = mysqli_fetch_array($qGetCollection)){
                            $CountCon = $row['CNT'] * '170';
                            $data ="<tr>";
                            $data.="<td>0 - 10</td>";
                            $data.="<td>".$row['CNT']."</td>";
                            $data.="<td>".$CountCon."</td>";
                            $data.="</tr>";
                            echo $data;
                        }
                      }elseif($pSelRange == '2'){
                        $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                          FROM mawadi_consumer_info
                                          LEFT JOIN mawadi_transaction
                                          ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                          WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 11 and 20 && consumer_type = 'Residential'";
                        $qGetCollection2 = $con->query($GetCollection2);
                        while($row2 = mysqli_fetch_array($qGetCollection2)){
                            $CountCon2 = $row2['CNT'] * '17.50';
                            $data ="<tr>";
                            $data.="<td>11 - 20</td>";
                            $data.="<td>".$row2['CNT']."</td>";
                            $data.="<td>".$CountCon2."</td>";
                            $data.="</tr>";
                            echo $data;
                        }
                      }elseif($pSelRange == '3'){
                        $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                            FROM mawadi_consumer_info
                                            LEFT JOIN mawadi_transaction
                                            ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                            WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 21 and 30 && consumer_type = 'Residential'";
                          $qGetCollection2 = $con->query($GetCollection2);
                          while($row2 = mysqli_fetch_array($qGetCollection2)){
                              $CountCon2 = $row2['CNT'] * '18.25';
                              $data ="<tr>";
                              $data.="<td>21 - 30</td>";
                              $data.="<td>".$row2['CNT']."</td>";
                              $data.="<td>".$CountCon2."</td>";
                              $data.="</tr>";
                              echo $data;
                          }
                      }elseif($pSelRange == '4'){
                        $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                            FROM mawadi_consumer_info
                                            LEFT JOIN mawadi_transaction
                                            ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                            WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 31 and 40 && consumer_type = 'Residential'";
                          $qGetCollection2 = $con->query($GetCollection2);
                          while($row2 = mysqli_fetch_array($qGetCollection2)){
                              $CountCon2 = $row2['CNT'] * '19.25';
                              $data ="<tr>";
                              $data.="<td>31 - 40</td>";
                              $data.="<td>".$row2['CNT']."</td>";
                              $data.="<td>".$CountCon2."</td>";
                              $data.="</tr>";
                              echo $data;
                          }
                      }elseif($pSelRange == '5'){
                        $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                            FROM mawadi_consumer_info
                                            LEFT JOIN mawadi_transaction
                                            ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                            WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 41 and 50 && consumer_type = 'Residential'";
                          $qGetCollection2 = $con->query($GetCollection2);
                          while($row2 = mysqli_fetch_array($qGetCollection2)){
                              $CountCon2 = $row2['CNT'] * '20.50';
                              $data ="<tr>";
                              $data.="<td>41 - 50</td>";
                              $data.="<td>".$row2['CNT']."</td>";
                              $data.="<td>".$CountCon2."</td>";
                              $data.="</tr>";
                              echo $data;
                          }
                      }elseif($pSelRange == '6'){
                        $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                            FROM mawadi_consumer_info
                                            LEFT JOIN mawadi_transaction
                                            ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                            WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  >= 51 && consumer_type = 'Residential'";
                          $qGetCollection2 = $con->query($GetCollection2);
                          while($row2 = mysqli_fetch_array($qGetCollection2)){
                              $CountCon2 = $row2['CNT'] * '22';
                              $data ="<tr>";
                              $data.="<td>51 above</td>";
                              $data.="<td>".$row2['CNT']."</td>";
                              $data.="<td>".$CountCon2."</td>";
                              $data.="</tr>";
                              echo $data;
                          }
                      }
                    }
                    //Residential END

                    //Commercial
                    if(isset($_GET['actions2'])== 'report2'){
                      $pConType          = mysqli_real_escape_string($con,$_GET['aex']);
                      $pSelRange     = mysqli_real_escape_string($con,$_GET['bsr']);
                      $pFromDate     = mysqli_real_escape_string($con,$_GET['cfd']);
                      $pToDate     = mysqli_real_escape_string($con,$_GET['dtd']);
                      if($pSelRange == '1'){
                      $GetCollection = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                        FROM mawadi_consumer_info
                                        LEFT JOIN mawadi_transaction
                                        ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                        WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 0 and 10 && consumer_type = 'Commercial'";
                      $qGetCollection = $con->query($GetCollection);
                      while($row = mysqli_fetch_array($qGetCollection)){
                          $CountCon = $row['CNT'] * '212.50';
                          $data ="<tr>";
                          $data.="<td>0 - 10</td>";
                          $data.="<td>".$row['CNT']."</td>";
                          $data.="<td>".$CountCon."</td>";
                          $data.="</tr>";
                          echo $data;
                      }
                    }elseif($pSelRange == '2'){
                      $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                        FROM mawadi_consumer_info
                                        LEFT JOIN mawadi_transaction
                                        ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                        WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 11 and 20 && consumer_type = 'Commercial'";
                      $qGetCollection2 = $con->query($GetCollection2);
                      while($row2 = mysqli_fetch_array($qGetCollection2)){
                          $CountCon2 = $row2['CNT'] * '21.85';
                          $data ="<tr>";
                          $data.="<td>11 - 20</td>";
                          $data.="<td>".$row2['CNT']."</td>";
                          $data.="<td>".$CountCon2."</td>";
                          $data.="</tr>";
                          echo $data;
                      }
                    }elseif($pSelRange == '3'){
                      $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                          FROM mawadi_consumer_info
                                          LEFT JOIN mawadi_transaction
                                          ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                          WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 21 and 30 && consumer_type = 'Commercial'";
                        $qGetCollection2 = $con->query($GetCollection2);
                        while($row2 = mysqli_fetch_array($qGetCollection2)){
                            $CountCon2 = $row2['CNT'] * '22.80';
                            $data ="<tr>";
                            $data.="<td>21 - 30</td>";
                            $data.="<td>".$row2['CNT']."</td>";
                            $data.="<td>".$CountCon2."</td>";
                            $data.="</tr>";
                            echo $data;
                        }
                    }elseif($pSelRange == '4'){
                      $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                          FROM mawadi_consumer_info
                                          LEFT JOIN mawadi_transaction
                                          ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                          WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 31 and 40 && consumer_type = 'Commercial'";
                        $qGetCollection2 = $con->query($GetCollection2);
                        while($row2 = mysqli_fetch_array($qGetCollection2)){
                            $CountCon2 = $row2['CNT'] * '24.05';
                            $data ="<tr>";
                            $data.="<td>31 - 40</td>";
                            $data.="<td>".$row2['CNT']."</td>";
                            $data.="<td>".$CountCon2."</td>";
                            $data.="</tr>";
                            echo $data;
                        }
                    }elseif($pSelRange == '5'){
                      $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                          FROM mawadi_consumer_info
                                          LEFT JOIN mawadi_transaction
                                          ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                          WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  BETWEEN 41 and 50 && consumer_type = 'Commercial'";
                        $qGetCollection2 = $con->query($GetCollection2);
                        while($row2 = mysqli_fetch_array($qGetCollection2)){
                            $CountCon2 = $row2['CNT'] * '25.60';
                            $data ="<tr>";
                            $data.="<td>41 - 50</td>";
                            $data.="<td>".$row2['CNT']."</td>";
                            $data.="<td>".$CountCon2."</td>";
                            $data.="</tr>";
                            echo $data;
                        }
                    }elseif($pSelRange == '6'){
                      $GetCollection2 = "SELECT *, COUNT(mawadi_transaction.consume) AS CNT
                                          FROM mawadi_consumer_info
                                          LEFT JOIN mawadi_transaction
                                          ON mawadi_transaction.consumer_id = mawadi_consumer_info.consumer_id
                                          WHERE mawadi_transaction.tran_show = 'C' && mawadi_transaction.consume  >= 51 && consumer_type = 'Commercial'";
                        $qGetCollection2 = $con->query($GetCollection2);
                        while($row2 = mysqli_fetch_array($qGetCollection2)){
                            $CountCon2 = $row2['CNT'] * '25.60';
                            $data ="<tr>";
                            $data.="<td>51 above</td>";
                            $data.="<td>".$row2['CNT']."</td>";
                            $data.="<td>".$CountCon2."</td>";
                            $data.="</tr>";
                            echo $data;
                        }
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
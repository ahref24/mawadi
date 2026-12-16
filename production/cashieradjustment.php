<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])) {
  header('location:index.php');
} elseif ($_SESSION['status'] != 'AD') {
  header('location:index.php');
}
//Print
if (isset($_GET['actione']) == 'edit') {
  $pMatID = mysqli_real_escape_string($con, $_GET['amid']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");
  $SelectMatID = "SELECT * FROM mawadi_transaction WHERE id='{$pMatID}'";
  $qSelectMatID = $con->query($SelectMatID);
  while ($row = mysqli_fetch_array($qSelectMatID)) {
    $pIDinFo = $row['id'];
    $GRates = $row['rates'];
    $prevRead = $row['prev_reading'];
    $latestRead = $row['consumer_new_reading'];
    $consumes = $row['consume'];
    $arrearses = $row['arrears'];
    $scdiscount = $row['scdiscount'];
    $ftdiscount = $row['ftdiscount'];
    $penalty = $row['penalty'];


    $data = " 
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>Rates
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=meterno name=meterno required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $GRates . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>Prev Reading
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=prevRead name=prevRead required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $prevRead . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>Latest Reading
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=latestRead name=latestRead required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $latestRead . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>Consume
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=consume name=consume required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $consumes . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>Arrears
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=arrearses name=arrearses required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $arrearses . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>SC Discount
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=scdiscount name=scdiscount required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $scdiscount . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>FT Discount
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=ftdiscount name=ftdiscount required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $ftdiscount . ">
      </div>
    </div><br>
    <div class=item form-group>
      <label class=control-label col-md-3 col-sm-3 col-xs-12 for=number>Penalty
      </label>
      <div class=col-md-5 col-sm-6 col-xs-12>
        <input type=text id=penalty name=penalty required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=" . $penalty . ">
      </div>
    </div><br>
  ";

    $data .= "
</div><br><input type=hidden id=consumerID value=" . $pIDinFo . ">";
  }
  echo $data;

  exit();
}

if (isset($_GET['actionf']) == 'updateprice') {
  $pMeterNo = mysqli_real_escape_string($con, $_GET['amno']);
  $pConsumerID = mysqli_real_escape_string($con, $_GET['ecid']);
  $pPrevRead = mysqli_real_escape_string($con, $_GET['fpread']);
  $pLatestRead = mysqli_real_escape_string($con, $_GET['lread']);
  $pConsume = mysqli_real_escape_string($con, $_GET['consume']);
  $pArrearses = mysqli_real_escape_string($con, $_GET['arrearses']);
  $pScdiscount = mysqli_real_escape_string($con, $_GET['scdiscount']);
  $pFtdiscount = mysqli_real_escape_string($con, $_GET['ftdiscount']);
  $pPenalty = mysqli_real_escape_string($con, $_GET['penalty']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");

  $UpdatePrice = "UPDATE mawadi_transaction SET rates='{$pMeterNo}', prev_reading='{$pPrevRead}', consumer_new_reading='{$pLatestRead}', consume='{$pConsume}', arrears='{$pArrearses}', scdiscount='{$pScdiscount}', ftdiscount='{$pFtdiscount}', penalty='{$pPenalty}' WHERE id='{$pConsumerID}'";
  $qUpdatePrice = $con->query($UpdatePrice);
  if ($qUpdatePrice == TRUE) {
    echo "Success";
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

  <title>Consumer List | Mawadi</title>

  <!-- Bootstrap -->
  <link href="../vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- w3modal -->
  <link href="css/w3modal.css" rel="stylesheet">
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
    function edprice(id) {
      var conId = $("#consumerId").val();
      var tranMid = $("#mid").val();
      //  alert(id);
      var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actione=edit&amid=" + id;
      $.ajax
        ({
          type: 'GET',
          url: url,
          success: function (res) {
            //alert(res);
            $("#there").html(res);
          }
        })
    }

    function updatemat() {

      var jMterNo = $("#meterno").val();
      var jConsumerID = $("#consumerID").val();
      var jPrevRead = $("#prevRead").val();
      var jLatestRead = $("#latestRead").val();
      var jConsume = $("#consume").val();
      var jArrearses = $("#arrearses").val();
      var jScdiscount = $("#scdiscount").val();
      var jFtdiscount = $("#ftdiscount").val();
      var jPenalty = $("#penalty").val();
      //alert(jConsumerID);
      var url = "<?php echo $_SERVER['PHP_SELF']; ?>?actionf=updateprice&amno=" + jMterNo + "&ecid=" + jConsumerID + "&fpread=" + jPrevRead + "&lread=" + jLatestRead + "&consume=" + jConsume + "&arrearses=" + jArrearses + "&scdiscount=" + jScdiscount + "&ftdiscount=" + jFtdiscount + "&penalty=" + jPenalty;
      $.ajax
        ({
          type: 'GET',
          url: url,
          success: function (res) {
            alert(res);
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
                <h2>Consumer List<small></small></h2>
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
                <form method=get>
                  <table id="datatable-buttons" class="table table-striped table-bordered dt-responsive nowrap"
                    cellspacing="0" width="100%">
                    <thead>
                      <tr>
                        <th>Consumer's ID</th>
                        <th>Name</th>
                        <th>Previous Reading</th>
                        <th>Latest Reading</th>
                        <th>Consumed</th>
                        <th>Amount</th>
                        <th>SC Discount</th>
                        <th>FT Discount</th>
                        <th>Penalty</th>
                        <th>ARREARS</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $Meter = "SELECT *,
                                          mawadi_consumer_info.consumer_name as cname,
                                          mawadi_consumer_info.consumer_type as ctype2,
                                          other_receivables.amount_r - 100 as otherRec,
                                          mawadi_transaction.id as tranid
                          FROM mawadi_transaction
                          INNER JOIN mawadi_consumer_info
                          ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                          INNER JOIN other_receivables
                          ON other_receivables.client_id = mawadi_transaction.consumer_id";
                      // -- WHERE tran_show='C' && tran_show='P'";
                      $qMeter = $con->query($Meter);
                      if ($qMeter == TRUE) {
                        while ($row = mysqli_fetch_array($qMeter)) {

                          $updateOtherReceivables = $row['otherRec'];
                          $transactionID = $row['tranid'];
                          $ConsumersID = $row['consumer_id'];
                          $Parrears = $row['arrears'];
                          $mid = $row['id'];

                          $data = "<tr align=center><td>" . $row['consumer_id'] . "</td>";
                          $data .= "<td>" . $row['cname'] . "</td>";
                          $data .= "<td>" . $row['prev_reading'] . "</td>";
                          $data .= "<td>" . $row['consumer_new_reading'] . "</td>";
                          $data .= "<td>" . $row['consume'] . "</td>";
                          $data .= "<td>" . $row['rates'] . "</td>";
                          $data .= "<td>" . $row['scdiscount'] . "</td>";
                          $data .= "<td>" . $row['ftdiscount'] . "</td>";
                          $data .= "<td>" . $row['penalty'] . "</td>";
                          $data .= "<td>" . $Parrears . "</td>";
                          $data .= "<td><button type=button class=btn btn-info btn-lg data-toggle=modal data-target=#myModal onclick=edprice(" . $transactionID . ")>Adjust</button></td></tr>
                                  <input type=text name=consumerId" . $transactionID . " id=consumerId" . $transactionID . " value=" . $ConsumersID . " style='display: none;'>
                                  <input type=text name=mid" . $transactionID . " id=mid" . $transactionID . " value=" . $transactionID . " style='display: none;'>
                                  ";
                          echo $data;



                        }
                      }




                      ?>
                    </tbody>
                  </table>
                </form>
                <div class="container">
                  <div class=modal fade id=myModal role=dialog>
                    <div class=modal-dialog>

                      <!-- Modal content-->


                      <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                          <div class="x_title">
                            <h2>Consume Rate<small></small></h2>
                            <ul class="nav navbar-right panel_toolbox">
                              <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                              </li>
                              <li class="dropdown">
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
                                  aria-expanded="false"></a>
                                <ul class="dropdown-menu" role="menu">
                                </ul>
                              </li>
                              <li><a href="cashieradjustment.php" class="close-link"><i class="fa fa-close"></i></a>
                              </li>
                            </ul>
                            <div class="clearfix"></div>
                          </div>
                          <div class="x_content" id=there>
                            <div class=modal-content>


                            </div>

                          </div>
                          <div class=modal-footer>
                            <button type=button class=btn btn-default data-dismiss=modal
                              onclick=updatemat()>Update</button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>


                </div>

              </div>

            </div>
          </div>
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
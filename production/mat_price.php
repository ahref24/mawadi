<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD') {
	header('location:index.php');
}
//Print
if(isset($_GET['actione'])== 'edit'){
  $pMatID          = mysqli_real_escape_string($con,$_GET['amid']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");
  $SelectMatID = "SELECT * FROM matss WHERE id='{$pMatID}'";
  $qSelectMatID = $con->query($SelectMatID);
  while($row = mysqli_fetch_array($qSelectMatID)){
    $data = $row['mat_name']."<br> <b>Price:</b> <input type=text id=matprice value=".$row['mat_amount']."><input type=hidden id=matid value=".$pMatID.">";
  }
  echo $data;

  exit();
}

if(isset($_GET['actionf'])== 'updateprice'){
  $pMatID2          = mysqli_real_escape_string($con,$_GET['bmid']);
  $pUpPrice          = mysqli_real_escape_string($con,$_GET['anmprice']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");

  $UpdatePrice = "UPDATE matss SET mat_amount='{$pUpPrice}' WHERE id='{$pMatID2}'";
  $qUpdatePrice = $con->query($UpdatePrice);
  if($qUpdatePrice == TRUE){
    echo "Success";
  }

  exit();
}

if(isset($_GET['action'])== 'insert1'){
  $pMatCode          = mysqli_real_escape_string($con,$_GET['mcode']);
  $pMatAmount          = mysqli_real_escape_string($con,$_GET['mamount']);
  $pMatName          = mysqli_real_escape_string($con,$_GET['mname']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");

  
    $prevQuery = "SELECT mat_code, mat_name FROM `matss` WHERE `isshow` = 'Y' && mat_code='{$pMatCode}'";
    $prevResult = $con->query($prevQuery);
    if($prevResult->num_rows > 0){
        echo "ACCOUNT NUMBER ALREADY EXIST";
    }else{
      $InsertConsumer = "INSERT INTO `matss` SET `mat_code` = '{$pMatCode}', `mat_name` = '{$pMatName}', `mat_amount` = '{$pMatAmount}', `isshow` = 'Y'";
      $qInsertConsumer = $con->query($InsertConsumer);
      if($qInsertConsumer == TRUE){
          echo "Success!";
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

    <title>Material Price | Mawadi</title>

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
      function edprice(id)
      {
        //alert(id);
       var url = "<?php echo $_SERVER['PHP_SELF'];?>?actione=edit&amid="+id;
       $.ajax
        ({
            type : 'GET',
            url  : url,
            success : function(res)
            {
                //alert(res);
                $("#there").html(res);
            }
        })
      }

      function updatemat(){
        var jmPrice = $("#matprice").val();
        var jmID = $("#matid").val();
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?actionf=updateprice&anmprice="+jmPrice+"&bmid="+jmID;
        $.ajax
        ({
            type : 'GET',
            url  : url,
            success : function(res)
            {
                alert(res);
                location.reload();
            }
        })
      }
      function insertme(){
        var matCode = $("#matcode").val();
        var matAmount = $("#matamount").val();
        var matName = $("#matname").val();
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?action=insert1&mcode="+matCode+"&mamount="+matAmount+"&mname="+matName;
        if(matAmount == "" || matName == "" || matCode == ""){
                alert("Please fill-up empty fields!");
        }else{
          $.ajax
          ({
              type : 'GET',
              url  : url,
              success : function(res)
              {
                  alert(res);
                  location.reload();
              }
          })
        }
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

            <div class="clearfix"></div>

              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Add Materials<small></small></h2>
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
                              <span class="section"></span>

                              <div class="item form-group">
                                <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Material's Code <span class="required">*</span>
                                </label>

                                <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                              
                                  <?php
                                    $SelectLatestID = mysqli_query($con, "SELECT mat_code FROM matss ORDER BY mat_code DESC");
                                    $rowID = mysqli_fetch_array($SelectLatestID);
                                    
                                      $matCode = $rowID['mat_code'];
                                     $heythisislastnumber = substr($matCode, -3, 3);
                                     $heythisislastletter = substr($matCode, 0, -3);
                                     $latestMatCode = $heythisislastnumber+"1";
                                      date_default_timezone_set('Asia/Manila');
                                      $date = date("Y-m");
                                      // $realID = $newLatestID;
                                      echo"
                                      <input type=text id=matcode name=matcode required=required data-validate-minmax=10,100 class=form-control col-md-7 col-xs-12 value=".$heythisislastletter."0".$latestMatCode." disabled >
                                      ";
                                    
                                  ?>
                                
                                </div>

                              </div>
                              <div class="item form-group">
                                <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Material's Name<span class="required">*</span>
                                </label>
                                <div class="col-md-6 col-sm-6 col-xs-12">
                                  <input type="text" id="matname" name="matname" required="required" class="form-control col-md-7 col-xs-12">
                                </div>
                              </div>
                              <div class="item form-group">
                                <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Material's Amount<span class="required">*</span>
                                </label>
                                <div class="col-md-6 col-sm-6 col-xs-12">
                                  <input type="text" id="matamount" name="matamount" required="required" data-validate-minmax="10,100" class="form-control col-md-7 col-xs-12">
                                </div>
                              </div>
                              <br>
                                <div class=form-group>
                                  <div class=col-md-6 col-md-offset-3>
                                    <button type=submit class=btn btn-primary>Cancel</button>
                                    <input id=send type=button class=btn btn-success onclick=insertme() value=Submit>
                                  </div>

                        </form>
                          
                          <div class="container">
                          
                      
                    </div>

                  </div>
                </div>
              </div><!-- extra materials list -->

            <div class="clearfix"></div>

              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Materials List<small></small></h2>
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
                          <th>Material's Name</th>
                          <th>Material's Code</th>
                          <th>Amount</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          $Meter ="SELECT *
                          FROM matss
                          WHERE isshow='Y'";
                          $qMeter = $con->query($Meter);
                          if($qMeter == TRUE){
                            while($row = mysqli_fetch_array($qMeter)){ 
                              $mid = $row['id'];
                              $data ="<tr align=center><td>".$row['mat_name']."</td>";				
                              $data.="<td>".$row['mat_code']."</td>";		
                              $data.="<td>".$row['mat_amount']."</td>";		
                              $data.="<td><button type=button class=btn btn-info btn-lg data-toggle=modal data-target=#myModal onclick=edprice(".$mid.")>Edit Price</button></tr>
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
        <div class=modal-content>
          <div class=modal-header>
            <button type=button class=close data-dismiss=modal>&times;</button>
            <h4 class=modal-title>Modal Header</h4>
          </div>
          <div class=modal-body  id=there>

          </div>
          <div class=modal-footer>
            <button type=button class=btn btn-default data-dismiss=modal onclick=updatemat()>Update</button>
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
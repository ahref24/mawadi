<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'CS') {
	header('location:index.php');
}
//Print
if(isset($_GET['actione'])== 'edit'){
  $pMatID          = mysqli_real_escape_string($con,$_GET['amid']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");
  $SelectMatID = "SELECT *, matss.mat_name as mname FROM other_deffered_credits 
                  INNER JOIN matss ON other_deffered_credits.items = matss.mat_code
                  WHERE other_deffered_credits.id='{$pMatID}'";
  $qSelectMatID = $con->query($SelectMatID);
  while($row = mysqli_fetch_array($qSelectMatID)){
    $data = $row['mname']."<br> <b>Amount:</b> <input type=text id=matprice value=".$row['amount_r']."><input type=hidden id=matid value=".$pMatID.">";
  }
  echo $data;

  exit();
}

if(isset($_GET['actionf'])== 'updateprice'){
  $cClient          = mysqli_real_escape_string($con,$_GET['selclient']);
  $cAmount          = mysqli_real_escape_string($con,$_GET['selamount']);
  $cMaterials          = mysqli_real_escape_string($con,$_GET['selmat']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");

  $UpdatePrice = "UPDATE matss SET mat_amount='{$pUpPrice}' WHERE id='{$pMatID2}'";
  $qUpdatePrice = $con->query($UpdatePrice);
  if($qUpdatePrice == TRUE){
    $updateCounter = "UPDATE `extra_materials_counter` SET `count`='4', `amount`='0', `isshow`='N' WHERE client_id='{$cClient}'";
    $qupdateCounter = $con->query($updateCounter);
    if($qupdateCounter == TRUE){
      echo "Success";
    }
  }

  exit();
}

if(isset($_GET['action'])== 'insert1'){
  $cClient          = mysqli_real_escape_string($con,$_GET['selclient']);
  $cAmount          = mysqli_real_escape_string($con,$_GET['selamount']);
  $cAmountCounter   =$cAmount/3 ;
  $cMaterials          = mysqli_real_escape_string($con,$_GET['selmat']);
  date_default_timezone_set('Asia/Manila');
  $dateprint = date("d-m-Y h:i:sa");
  $dateOR = date("m-d-Y");

  
    $prevQuery = "SELECT client_id, credit_tags FROM `other_deffered_credits` WHERE `client_id` = '".$cClient."' && `credit_tags` = 'EMAT' && exportme = 'Y'";
    $prevResult = $con->query($prevQuery);
    if($prevResult->num_rows > 0){
        echo "ACCOUNT NUMBER ALREADY EXIST";
    }else{
      $InsertConsumer = "INSERT INTO `other_deffered_credits` SET `client_id` = '{$cClient}', `credit_tags` = 'EMAT', `amount_r` = '{$cAmount}', `items` = '{$cMaterials}', `date_inserted` = '{$dateOR}', `exportme` = 'Y'";
      $qInsertConsumer = $con->query($InsertConsumer);
      if($qInsertConsumer == TRUE){

        $extraMaterialsCount = "INSERT INTO `extra_materials_counter` SET `client_id` = '{$cClient}', `amount` = '{$cAmountCounter}', `count` = '0', `isshow` = 'Y'";
        $qextraMaterialsCount = $con->query($extraMaterialsCount);
        if($qextraMaterialsCount == TRUE)
        {
          echo "Success!";
        }

      }
    }
  exit();
}

if(isset($_GET['actiona'])== 'ammount'){
  $clientDataId = mysqli_real_escape_string($con,$_GET['did']);

  $SelectAm = "SELECT amount_r, id, client_id FROM other_deffered_credits WHERE client_id='{$clientDataId}' && exportme='Y' && credit_tags='EMAT'";
  $qSelectAm = $con->query($SelectAm);
  if($qSelectAm == TRUE){
    while($row = mysqli_fetch_array($qSelectAm)){
      $data = number_format((float)$row['amount_r'], 2, '.', '');
      // $data .= "<input type=text name=hclientid id=hclientid value=".$row['client_id'  ].">";
    }
    echo $data;
  }

  exit();
}


if(isset($_GET['actionpay'])== 'tamm'){
  $clientDataId = mysqli_real_escape_string($con,$_GET['did']);
  $clientMatAm = mysqli_real_escape_string($con,$_GET['dam']);
  $dateforcheck = date('d-m-Y H:i:s');
  $dateprint2 = date("d-m-Y");

  $SelectAm = "UPDATE other_deffered_credits SET amount_r=amount_r-'{$clientMatAm}', exportme='N' WHERE client_id='{$clientDataId}' and exportme='Y' and credit_tags='EMAT'";
  $qSelectAm = $con->query($SelectAm);
  if($qSelectAm == TRUE){
    $updateCounter = "UPDATE `extra_materials_counter` SET `count`='4', `amount`='0', `isshow`='N' WHERE client_id='{$clientDataId}'";
    $qupdateCounter = $con->query($updateCounter);
    if($qupdateCounter == TRUE){
      
      $updateTransaction = "UPDATE `mawadi_transaction` SET `extra_mat`='0'WHERE client_id='{$clientDataId}' and tran_show='NP'";
      $qupdateTransaction = $con->query($updateTransaction);
      $matCashier = "INSERT INTO `cash_collection` SET `client_id` = '{$clientDataId}', `amount_r` = '{$clientMatAm}', payment_status = 'ODC', date_inserted = '{$dateprint2}', exportme = 'Y', dateNtimeinserted = '{$dateforcheck}', username_inserted = '{$_SESSION['username']}'";
      $qMatCashier = $con->query($matCashier);
      echo "Success";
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

    <title>Extra Materials Payment | Mawadi</title>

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
    <!-- Select2 -->
    <link href="../vendors/select2/dist/css/select2.min.css" rel="stylesheet">
 
    <!-- Custom Theme Style -->
    <link href="../build/css/custom.min.css" rel="stylesheet">
    <script>
      function delitem(id)
      {
        var selectedClient = $("#hclienid"+id).val();
        //alert(selectedClient);
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?actioned=delete&amid="+id+"&hclienid="+selectedClient;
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
                // alert(res);
                $("#there").html(res);
            }
        })
      }

      function updatemat(){
        var selectedClient = $("#selectClient").val();
        var selectedAmount = $("#matamount").val();
        var selectedMats = $("#selectMats").val();
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?actionf=updateprice&selclient="+selectedClient+"&selamount="+selectedAmount+"&selmat="+selectedMats;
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
        var selectedClients = $("#selectClient").val();
        var selectedAmount = $("#matamount").val();
        window.open('print_extramat.php?dataId='+selectedClients+"&dataAm="+selectedAmount, '_blank');
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?actionpay=tamm&did="+selectedClients+"&dam="+selectedAmount;
        // alert(selectedClient);
        if(selectedClients == "SELECT CLIENT"){
          alert("Please select a Client");
        }else{
          $.ajax
          ({
              type : 'GET',
              url  : url,
              success : function(res)
              {
                  // if(res = "Success"){
                    alert(res);
                    
                    location.reload();
                  // }
              }
          })
        }
        // alert(url);
      }
      
      function getpType(){
        // alert("test");
        var selectedClient = $("#selectClient").val();
        // alert(selectedClient);
        var url = "<?php echo $_SERVER['PHP_SELF'];?>?actiona=ammount&did="+selectedClient;
        if(selectedClient = ""){
          alert("Select a Client");
        }else{
          $.ajax
          ({
              type : 'GET',
              url  : url,
              success : function(res)
              {
                  // alert(res);
                  $("#matamount").val(res);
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
              include 'menucashier.php';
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
                    <h2>Extra Materials Payment<small></small></h2>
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
                                <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Client <span class="required">*</span>
                                </label>

                                <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                                  <select class="select2_single form-control" tabindex="-1" id="selectClient" onchange=getpType(this);>
                                    <?php
                                      $Meter ="SELECT *, 
                                      other_deffered_credits.id as odcId,
                                      mawadi_consumer_info.consumer_name as cname,
                                      matss.mat_name as maname                            
                                      FROM other_deffered_credits
                                      INNER JOIN mawadi_consumer_info ON other_deffered_credits.client_id = mawadi_consumer_info.consumer_id 
                                      INNER JOIN matss ON other_deffered_credits.items = matss.mat_code
                                      WHERE exportme='Y' && credit_tags='EMAT'";
                                      $qMeter = $con->query($Meter);
                                      if($qMeter == TRUE){
                                        $data = "<option>SELECT CLIENT</option>";
                                        while($row = mysqli_fetch_array($qMeter)){ 
                                          $dataID = $row['odcId'];
                                          $CListPayID = $row['client_id'];
                                          $CListPayName = $row['cname'];
                                          $data.= "<option value=".$CListPayID.">".$CListPayID." ".$CListPayName."</option>
                                          ";
                                        }
                                        $data.= "";
                                        echo $data;
                                      }
                                      
                                    ?>
                                  </select>
                                </div>

                              </div>
                              <div class="item form-group">
                                <label class="control-label col-md-3 col-sm-3 col-xs-12" for="number">Amount<span class="required">*</span>
                                </label>
                                <div class="col-md-6 col-sm-6 col-xs-12">
                                  <input type="text" id="matamount" name="matamount" required="required" data-validate-minmax="10,100" class="form-control col-md-7 col-xs-12" disabled>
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
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Extra Materials List<small></small></h2>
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
                          <th>Client ID</th>
                          <th>Client Name</th>
                          <th>Materials</th>
                          <th>Amount</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          $Meter ="SELECT *, 
                          other_deffered_credits.id as odcId,
                          mawadi_consumer_info.consumer_name as cname,
                          matss.mat_name as maname                            
                          FROM other_deffered_credits
                          INNER JOIN mawadi_consumer_info ON other_deffered_credits.client_id = mawadi_consumer_info.consumer_id 
                          INNER JOIN matss ON other_deffered_credits.items = matss.mat_code
                          WHERE exportme='Y' && credit_tags='EMAT'";
                          $qMeter = $con->query($Meter);
                          if($qMeter == TRUE){
                            while($row = mysqli_fetch_array($qMeter)){ 
                              $mid = $row['odcId'];
                              $data ="<tr align=center><td>".$row['client_id']."</td>";				
                              $data.="<td>".$row['cname']."</td>";		
                              $data.="<td>".$row['maname']."</td>";		
                              $data.="<td>".number_format((float)$row['amount_r'], 2, '.', '')."</td></tr>";		
                              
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
                                  <h4 class=modal-title>Update</h4>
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
              </div><!-- extra materials list -->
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
    <!-- Select2 -->
    <script src="../vendors/select2/dist/js/select2.full.min.js"></script>

    <!-- Custom Theme Scripts -->
    <script src="../build/js/custom.min.js"></script>
    <script>
      $(".select2_single").select2({
        placeholder: "Select a state",
        allowClear: true
      });
    </script>
  </body>
</html>
<?php
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'CS') {
	header('location:index.php');
}

if(isset($_GET['action'])== 'getype1'){

  $SelectBilling = "SELECT DISTINCT mawadi_transaction.consumer_id, mawadi_consumer_info.consumer_name as cname FROM mawadi_transaction INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id WHERE tran_show = 'C' ORDER BY mawadi_transaction.consumer_id ";
  $qSelectBilling = $con->query($SelectBilling);
  
    $data = "<div class=col-md-6 col-sm-6 col-xs-12 form-group has-feedback>";
    $data.= "<select class=select2_single form-control tabindex=-1 name=select2_single id=paymentType2 onchange=getClient(this);>";
    $data.= "<option>SELECT CLIENT</option>";
  while($row = mysqli_fetch_array($qSelectBilling)){
    $CListPayID = $row['consumer_id'];
    $CListPayName = $row['cname'];
    $data.= "<option value=".$CListPayID.">".$CListPayID." ".$CListPayName."</option>";
  }
    $data.= "</select></div>";
    echo $data;
  exit();
}

if(isset($_GET['action2'])== 'getype2'){

  $SelectBilling = "SELECT DISTINCT(other_receivables.client_id), mawadi_consumer_info.consumer_name as cname FROM other_receivables INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = other_receivables.client_id WHERE exportme = 'Y'";
  $qSelectBilling = $con->query($SelectBilling);
  
    $data = "<div class=col-md-6 col-sm-6 col-xs-12 form-group has-feedback>";
    $data.= "<select class=select2_single form-control tabindex=-1 name=select2_single id=paymentType2 onchange=getClient(this);>";
    $data.= "<option>SELECT CLIENT</option>";
  while($row = mysqli_fetch_array($qSelectBilling)){
    $CListPayID = $row['client_id'];
    $CListPayName = $row['cname'];
    $data.= "<option value=".$CListPayID.">".$CListPayID." ".$CListPayName."</option>";
  }
    $data.= "</select></div>";
    echo $data;
  exit();
}

if(isset($_GET['action3'])== 'getype3'){

  $SelectBilling = "SELECT DISTINCT(other_deffered_credits.client_id), mawadi_consumer_info.consumer_name as cname FROM other_deffered_credits INNER JOIN mawadi_consumer_info ON mawadi_consumer_info.consumer_id = other_deffered_credits.client_id WHERE exportme = 'Y'";
  $qSelectBilling = $con->query($SelectBilling);
  
    $data = "<div class=col-md-6 col-sm-6 col-xs-12 form-group has-feedback>";
    $data.= "<select class=select2_single form-control tabindex=-1 name=select2_single id=paymentType2 onchange=getClient(this);>";
    $data.= "<option>SELECT CLIENT</option>";
  while($row = mysqli_fetch_array($qSelectBilling)){
    $CListPayID = $row['client_id'];
    $CListPayName = $row['cname'];
    $data.= "<option value=".$CListPayID.">".$CListPayID." ".$CListPayName."</option>";
  }
    $data.= "</select></div>";
    echo $data;
  exit();
}

if(isset($_GET['2action'])== 'getcli1'){
  
  $pConID     = mysqli_real_escape_string($con,$_GET['agcusid']);

  $SelectBilling = "SELECT *
                    FROM mawadi_transaction
                    WHERE consumer_id='{$pConID}' && tran_show='C'";
  $qSelectBilling = $con->query($SelectBilling);
  
  $data = "<form  method=get><table id=datatable-buttons class=table table-striped table-bordered dt-responsive nowrap cellspacing=0 width=100%><thead><tr>
  <th>Transaction ID</th>
  <th>Consumer's ID</th>
  <th>Consume</th>
  <th>Rate</th>
  <th>SC</th>
  <th>FTax</th>
  <th>Arrears</th>
  <th>Total</th>
  </tr></thead><tbody>";
    while($rows = mysqli_fetch_array($qSelectBilling)){
            $tranIDsss = $rows['id'];
            $pRates = $rows['rates']; 
            $pIsDiscount = $rows['scdiscount']; 
            $pIsFTDis = $rows['ftdiscount']; 
            $Parrears = $rows['arrears'];             
            $pgDueDate = $rows['due_date'];             
            $pTotalamountDue1 = $pRates - $pIsDiscount;
            $pTotalamountDue = $pTotalamountDue1 - $pIsFTDis + $Parrears;
            $penalty = $pTotalamountDue*'.10';
            $tamountdueafterduedate = $penalty + $pTotalamountDue;
            date_default_timezone_set('Asia/Manila');
            $dateprint = date("d");
            $dateprintm = date("m");
            $dateprinty = date("Y");
            $dday = substr($pgDueDate, 0, 2);
            $dmonth = substr($pgDueDate, 3, -5);
            $dyear = substr($pgDueDate, 6, 10);
            if($dday < $dateprint || $dmonth < $dateprintm || $dyear < $dateprinty)
            {

            $data.="<tr align=center onclick=getamm(".$tranIDsss.");><td>".$rows['id']."</td>";					
            $data.="<td>".$rows['consumer_id']."</td>";						
            $data.="<td>".$rows['consume']."</td>";		
            $data.="<td>".$rows['rates']."</td>";		
            $data.="<td>".$pIsDiscount."</td>";		
            $data.="<td>".$pIsFTDis."</td>";		
            $data.="<td>".$Parrears."</td>";			
            $data.="<td><font color=red><b>".$tamountdueafterduedate."</b></font></td></tr>
            <input type=hidden id=con".$tranIDsss." name=con".$tranIDsss." value=".$rows['consume'].">
            <input type=hidden id=rate".$tranIDsss." name=rate".$tranIDsss." value=".$rows['rates'].">
            <input type=hidden id=sc".$tranIDsss." name=sc".$tranIDsss." value=".$pIsDiscount.">
            <input type=hidden id=ft".$tranIDsss." name=ft".$tranIDsss." value=".$pIsFTDis.">
            <input type=hidden id=arr".$tranIDsss." name=arr".$tranIDsss." value=".$rows['arrears'].">
            <input type=hidden id=amm".$tranIDsss." name=amm".$tranIDsss." value=".$tamountdueafterduedate.">
            <input type=hidden id=cid".$tranIDsss." name=cid".$tranIDsss." value=".$rows['consumer_id'].">
            ";
            }else{
              $data.="<tr align=center onclick=getamm(".$tranIDsss.");><td>".$rows['id']."</td>";					
              $data.="<td>".$rows['consumer_id']."</td>";						
              $data.="<td>".$rows['consume']."</td>";		
              $data.="<td>".$rows['rates']."</td>";		
              $data.="<td>".$pIsDiscount."</td>";		
              $data.="<td>".$pIsFTDis."</td>";		
              $data.="<td>".$Parrears."</td>";			
              $data.="<td>".$pTotalamountDue."</td></tr>
              <input type=hidden id=con".$tranIDsss." name=con".$tranIDsss." value=".$rows['consume'].">
              <input type=hidden id=rate".$tranIDsss." name=rate".$tranIDsss." value=".$rows['rates'].">
              <input type=hidden id=sc".$tranIDsss." name=sc".$tranIDsss." value=".$pIsDiscount.">
              <input type=hidden id=ft".$tranIDsss." name=ft".$tranIDsss." value=".$pIsFTDis.">
              <input type=hidden id=arr".$tranIDsss." name=arr".$tranIDsss." value=".$rows['arrears'].">
              <input type=hidden id=amm".$tranIDsss." name=amm".$tranIDsss." value=".$tamountdueafterduedate.">
              <input type=hidden id=cid".$tranIDsss." name=cid".$tranIDsss." value=".$rows['consumer_id'].">
              ";
            }
    }
   $data.="</tbody></table></form>";
    echo $data;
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
	  
    <title>Cashier Page | </title>

    <!-- Bootstrap -->
    <link href="../vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="../vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <!-- NProgress -->
    <link href="../vendors/nprogress/nprogress.css" rel="stylesheet">
    <!-- iCheck -->
    <link href="../vendors/iCheck/skins/flat/green.css" rel="stylesheet">
    <!-- bootstrap-wysiwyg -->
    <link href="../vendors/google-code-prettify/bin/prettify.min.css" rel="stylesheet">
    <!-- Select2 -->
    <link href="../vendors/select2/dist/css/select2.min.css" rel="stylesheet">
    <!-- Switchery -->
    <link href="../vendors/switchery/dist/switchery.min.css" rel="stylesheet">
    <!-- starrr -->
    <link href="../vendors/starrr/dist/starrr.css" rel="stylesheet">
    <!-- bootstrap-daterangepicker -->
    <link href="../vendors/bootstrap-daterangepicker/daterangepicker.css" rel="stylesheet">
    <!-- Custom Theme Style -->
    <link href="../build/css/custom.min.css" rel="stylesheet">
    <script>


      function getpType(sel)
      {
        var jPtypeSelect = sel.value;
        if(jPtypeSelect == '1')
        {
          var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action=getype1";
        }else if(jPtypeSelect == '2')
        {
          var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action2=getype2";
        }else if(jPtypeSelect == '3')
        {
          var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?action3=getype3";
        }else{ //alert("not this");
        }

        $.ajax
          ({
              type : 'GET',
              url  : tUrl,
              success : function(res)
              {
                $("#clist").html(res);
              }
          })
      }

      function getClient(sel)
      {        
        var consumerSelect =  $("select[id=paymentType]").val();
        var jSelectClient = sel.value;
        //alert(jSelectClient);
        if(consumerSelect == '1')
        {
          var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?2action=getcli1&agcusid="+jSelectClient;
        }else if(consumerSelect == '2')
        {
          var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?2action2=getcli2&agcusid="+jSelectClient;
        }else if(consumerSelect == '3')
        {
          var tUrl = "<?php echo $_SERVER['PHP_SELF']; ?>?2action3=getcli3&agcusid="+jSelectClient;
        }else{ //alert("not this");
        }
        //alert(tUrl);
        $.ajax
          ({
              type : 'GET',
              url  : tUrl,
              success : function(res)
              {
                $("#makehere").html(res);
                //alert(res);
              }
          })
      }

      function getamm(id)
      {
        var jCon = $("#con"+id).val();
        var jRate = $("#rate"+id).val();
        var jSC = $("#sc"+id).val();
        var jFT = $("#ft"+id).val();
        var jArr = $("#arr"+id).val();
        var jAmm = $("#amm"+id).val();
        var jCid = $("#cid"+id).val();
        if(jFT == '-')
        {
          var njFT = "0";
        }else{

        }
        if(jFT == '-')
        {
          var njFT = "0";
        }

        var jwSC = parseInt(jRate) - parseInt(jSC) - parseInt(njFT) + parseInt(jArr);


        $("#inputSuccess4").val(jCon);
        $("#inputSuccess5").val(jRate);
        $("#insc").val(jSC);
        $("#inft").val(jFT);
        $("#inarr").val(jArr);
        $("#into").val(jAmm);
        var Urls = "<?php echo $_SERVER['PHP_SELF']; ?>?abill=billing&acon="+jCon+"&br="+jRate+"&csc="+jSC+"&dft="+jFT+"&eamm="+jAmm+"&fcid="+jCid+"&gtid="+id;
        $.ajax
          ({
              type : 'GET',
              url  : Urls,
              success : function(res)
              {
               // alert(res);
               
              }
          })

       // alert(jRate);
      }

      function valueChanged(){
        if($("#chkpen").is(":checked"))   
              $("#inpen").removeAttr('disabled');
          else
              $("#inpen").prop('disabled', true);
      }
      function bodyload(){
        //$("#inpen").hide();
      }
      function fpenalty()
      {
        var gTotal = $("#into").val();
        var gpenal = $("#inpen").val();
        var pluspenalty = parseInt(gTotal) + parseInt(gpenal);
        $("#into").val(pluspenalty);
      }
    </script>
  </head>

  <body class="nav-md" onload=bodyload()>
    <div class="container body">
      <div class="main_container">
        <div class="col-md-3 left_col">
          <div class="left_col scroll-view">
            <div class="navbar nav_title" style="border: 0;">
              <a href="index.php" class="site_title"><span>MAWADI SYSTEM</span></a>
            </div>

            <div class="clearfix"></div>

            <br />

            <!-- menu profile quick info -
            <div class="profile clearfix">
              <div class="profile_pic">
                <img src="images/img.jpg" alt="..." class="img-circle profile_img">
              </div>
              <div class="profile_info">
                <span>Welcome,</span>
                <h2>John Doe</h2>
              </div>
            </div>
             /menu profile quick info -->

            <br />

            <!-- sidebar menu -->
            <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
              <div class="menu_section">
                <h3>General</h3>
                <ul class="nav side-menu">
                  <li><a><i class="fa fa-home"></i> Home <span class="fa fa-chevron-down"></span></a>
                    <ul class="nav child_menu">
                    </ul>
                  </li>
                  
                </ul>
              </div>
            </div>
            <!-- /sidebar menu -->

            <!-- /menu footer buttons -->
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
            <!-- /menu footer buttons -->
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
                <h3>Cashier Page</h3>
              </div>

              <div class="title_right">
                <div class="col-md-5 col-sm-5 col-xs-12 form-group pull-right top_search">
                  <div class="input-group">
                    </span>
                  </div>
                </div>
              </div>
            </div>
            <div class="clearfix"></div>

            <!------>
            <div class="row">
              <div class="col-md-6 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Step 1 <small></small></h2>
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
                    <br />
                    <form class="form-horizontal form-label-left input_mask">

                      <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                        <select class="select2_single form-control" tabindex="-1" id="paymentType" onchange=getpType(this);>
                          <option>SELECT PAYMENT TYPE</option>
                          <option value="1">BILLING</option>
                          <option value="2">REGISTRATION</option>
                          <option value="3">MATERIALS</option>
                        </select>
                      </div>

                      <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback" >
                        <select class="select2_single form-control" tabindex="-1" id=clist onchange=getClient(this);>
                            <option>SELECT CLIENT</option>
                        </select>
                      </div>

                      <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                        <input type="text" class="form-control has-feedback-left" id="inputSuccess4" placeholder="Cubic" disabled="disabled">
                        <span class="fa fa-tint form-control-feedback left" aria-hidden="true"></span>
                      </div>

                      <div class="col-md-6 col-sm-6 col-xs-12 form-group has-feedback">
                        <input type="text" class="form-control" id="inputSuccess5" placeholder="Rates" disabled="disabled">
                        <span class="fa fa-money form-control-feedback right" aria-hidden="true"></span>
                      </div>

                      <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">SC Discount</label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
                          <input type="text" class="form-control" disabled="disabled" id=insc>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Franchise Tax</label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
                          <input type="text" class="form-control" disabled="disabled" id=inft>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Arrears</label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
                          <input type="text" class="form-control" readonly="readonly" id=inarr>
                        </div>
                      </div>                      
                      <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Penalty</label>
                        <div class="col-md-8 col-sm-9 col-xs-12">
                          <input type="number" class="form-control" id=inpen disabled="disabled" onkeyup=fpenalty();>
                        </div>
                        <div class="col-md-1 col-sm-9 col-xs-12">
                          <input type="checkbox" class="form-control" id=chkpen onchange=valueChanged();>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="control-label col-md-3 col-sm-3 col-xs-12">Total<span class="required"></span>
                        </label>
                        <div class="col-md-9 col-sm-9 col-xs-12">
                          <input class="date-picker form-control col-md-7 col-xs-12" required="required" type="text" disabled="disabled" id=into>
                        </div>
                      </div>
                      <div class="ln_solid"></div>
                      <div class="form-group">
                        <div class="col-md-9 col-sm-9 col-xs-12 col-md-offset-3">
                          <button type="button" class="btn btn-primary">Cancel</button>
						   <button class="btn btn-primary" type="reset">Reset</button>
                          <button type="submit" class="btn btn-success">Submit</button>
                        </div>
                      </div>

                    </form>
                  </div>
                </div>

                <!--- --->



              </div>

              <div class="col-md-6 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Transaction List<small>different form elements</small></h2>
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
                  <div class="x_content"><!--- -->
                  <!--- Content --->
                  <div id=makehere></div>
                 

                  <!--- Content end--->
                  </div>
                </div>
              </div>

            </div>

              <!--- --->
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
    <!-- bootstrap-progressbar -->
    <script src="../vendors/bootstrap-progressbar/bootstrap-progressbar.min.js"></script>
    <!-- iCheck -->
    <script src="../vendors/iCheck/icheck.min.js"></script>
    <!-- bootstrap-daterangepicker -->
    <script src="../vendors/moment/min/moment.min.js"></script>
    <script src="../vendors/bootstrap-daterangepicker/daterangepicker.js"></script>
    <!-- bootstrap-wysiwyg -->
    <script src="../vendors/bootstrap-wysiwyg/js/bootstrap-wysiwyg.min.js"></script>
    <script src="../vendors/jquery.hotkeys/jquery.hotkeys.js"></script>
    <script src="../vendors/google-code-prettify/src/prettify.js"></script>
    <!-- jQuery Tags Input -->
    <script src="../vendors/jquery.tagsinput/src/jquery.tagsinput.js"></script>
    <!-- Switchery -->
    <script src="../vendors/switchery/dist/switchery.min.js"></script>
    <!-- Select2 -->
    <script src="../vendors/select2/dist/js/select2.full.min.js"></script>
    <!-- Parsley -->
    <script src="../vendors/parsleyjs/dist/parsley.min.js"></script>
    <!-- Autosize -->
    <script src="../vendors/autosize/dist/autosize.min.js"></script>
    <!-- jQuery autocomplete -->
    <script src="../vendors/devbridge-autocomplete/dist/jquery.autocomplete.min.js"></script>
    <!-- starrr -->
    <script src="../vendors/starrr/dist/starrr.js"></script>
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

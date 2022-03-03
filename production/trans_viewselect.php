<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'includes/connect.php';

$GetZone     = mysqli_real_escape_string($con,$_POST['szone']);
  date_default_timezone_set('Asia/Manila');
  $date2 = date("m-d-Y");
  $adddate2 = date('m-d-Y', strtotime($date2. ' + 10 days'));
//echo $GetZone;

  $SelectCustomerZone = "SELECT *,mawadi_consumer_info.consumer_name as cname,
                                mawadi_transaction.id as tranid,
                                mawadi_transaction.tran_show as show_trans,
                                mawadi_transaction.consumer_id as consumerID,
                                mawadi_transaction.consumer_new_reading as newread,
                                mawadi_transaction.rates as newrate,
                                mawadi_consumer_info.isdisc as sc,
                                mawadi_consumer_info.isdiscountfranchise as ft,
                                mawadi_consumer_info.consumer_type as contype,
                                mawadi_consumer_info.consumer_reader_id as conzon,
                                mawadi_transaction.start_day as stday
                         FROM mawadi_transaction
                         INNER JOIN mawadi_consumer_info
                         ON mawadi_consumer_info.consumer_reader_id = '{$GetZone}' && mawadi_consumer_info.consumer_id = mawadi_transaction.consumer_id
                         WHERE tran_show = 'Y' || tran_show = 'NP'        
                         ";
  $qSelectCustomerZone = $con->query($SelectCustomerZone);
  if($qSelectCustomerZone == TRUE)
  {

    while($row = mysqli_fetch_array($qSelectCustomerZone))
    {

                $pStartDay = $row['stday'];
                $pNewRegister = $row['new_register'];
                $transID = $row['tranid'];
                $ConsuID = $row['consumerID'];
                $prevR = $row['prev_reading'];
                $scDis = $row['sc'];
                $ftDis = $row['ft'];
                $pctype = $row['contype'];
                $Showoldtrans = $row['show_trans'];
                $newreading = $row['newread'];

                if($Showoldtrans == "NP")
                {
                      $data="<tr align=><td>".$row['consumer_id']."</td>";         
                      $data.="<td>".$row['consumer_reader_id']."</td>";           
                      $data.="<td>".$row['cname']."</td>";           
                      $data.="<td>".$row['prev_reading_date']."</td>";            
                      $data.="<td>".$row['prev_reading']."</td>";     
                      $data.="<td>".$newreading."<input type=hidden id=conid".$transID." name=conid".$transID." value=".$ConsuID."><input type=hidden id=prev".$transID." name=prev".$transID." value=".$prevR."><input type=hidden id=scdis".$transID." name=scdis".$transID." value=".$scDis."><input type=hidden id=ftdis".$transID." name=ftdis".$transID." value=".$ftDis."><input type=hidden id=ctpye".$transID." name=ctpye".$transID." value=".$pctype."><input type=hidden id=newReg".$transID." name=newReg".$transID." value=".$pNewRegister."><input type=hidden id=startDay".$transID." name=startDay".$transID." value=".$pStartDay."></td>";
                      $data.= "<td>".$row['newrate']."</td>";
                      $data.= "<td></td></tr>";

                }else{
                  if($pNewRegister == "Y" && ($pStartDay >= "11"))
                  {
                    $data.="<tr align=><td>".$row['consumer_id']."</td>";         
                      $data.="<td>".$row['consumer_reader_id']."</td>";          
                    $data.="<td>".$row['cname']."</td>";           
                    $data.="<td>".$row['prev_reading_date']."</td>";            
                    $data.="<td>".$row['prev_reading']."</td>";     
                    $data.="<td><input type=text id=latestrd".$transID." name=latestrd".$transID." ><input type=hidden id=conid".$transID." name=conid".$transID." value=".$ConsuID."><input type=hidden id=prev".$transID." name=prev".$transID." value=".$prevR."><input type=hidden id=scdis".$transID." name=scdis".$transID." value=".$scDis."><input type=hidden id=ftdis".$transID." name=ftdis".$transID." value=".$ftDis."><input type=hidden id=ctpye".$transID." name=ctpye".$transID." value=".$pctype."><input type=hidden id=newReg".$transID." name=newReg".$transID." value=".$pNewRegister."><input type=hidden id=startDay".$transID." name=startDay".$transID." value=".$pStartDay."></td>";
                    $data.= "<td><input type=text name=manamount".$transID." id=manamount".$transID."></td>";
                      $data.= "<td></td>";
                      $data.= "<td><button type='button' name='newsub_btn3' data-id2=".$transID." class='btn btn-xs btn btn_delete'>Submit</button></td></tr>";
                  }else{
                    $data.="<tr align=><td>".$row['consumer_id']."</td>";         
                      $data.="<td>".$row['consumer_reader_id']."</td>";          
                    $data.="<td>".$row['cname']."</td>";            
                    $data.="<td>".$row['prev_reading_date']."</td>";            
                    $data.="<td>".$row['prev_reading']."</td>";     
                    $data.="<td><input type=text id=latestrd".$transID." name=latestrd".$transID."><input type=hidden id=conid".$transID." name=conid".$transID." value=".$ConsuID."><input type=hidden id=prev".$transID." name=prev".$transID." value=".$prevR."><input type=hidden id=scdis".$transID." name=scdis".$transID." value=".$scDis."><input type=hidden id=ftdis".$transID." name=ftdis".$transID." value=".$ftDis."><input type=hidden id=ctpye".$transID." name=ctpye".$transID." value=".$pctype."><input type=hidden id=newReg".$transID." name=newReg".$transID." value=N><input type=hidden id=startDay".$transID." name=startDay".$transID." value=no></td>";                      
                      $data.= "<td></td>";
                      $data.= "<td><button type='button' id='newsub_btn3' data-id3=".$transID." class='btn btn-xs btn btn_delete'>Submit</button></td></tr>";   
                  } 
                }
                
 
    }
}
    echo $data;



?>
